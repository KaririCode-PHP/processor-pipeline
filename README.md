# KaririCode Processor Pipeline

[![CI](https://github.com/KaririCode-PHP/processor-pipeline/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/processor-pipeline/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/processor-pipeline)](https://packagist.org/packages/kariricode/processor-pipeline)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Immutable, observable processor pipelines with a fail-closed builder, per-stage metrics and resilience decorators.

A form field, an imported row or an API answer passes through several small steps:
clean, check, convert, enrich. Written by hand, the steps end up in one method that
no other code reuses, and a failure does not say which step it came from. This
library runs small processors in order, as one object that you build once and reuse.

Use it to clean and validate request data, report every error of a form in one
answer, let configuration choose the steps of an import, or call an external API
behind a retry, a rate limit and a circuit breaker. It runs in the calling process:
no framework and no running service.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Specification format](#specification-format)
- [Handling failures](#handling-failures)
- [Metrics](#metrics)
- [Resilience](#resilience)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

A step is a class with one method, `process(mixed $input): mixed`: the `Processor`
interface of kariricode/contract. The API calls a step in a pipeline a *stage*. A
pipeline gives each step the output of the one before it. You put the steps
together in PHP, or register them under names and let an array of names and options
decide which ones run.

| You want to … | Use | See |
|---|---|---|
| Clean a value and then validate it | a pipeline of two steps | [Usage](#usage) |
| Choose the steps in configuration, per tenant or per import | the registry and the builder | [Specification format](#specification-format) |
| Declare the steps on the property they apply to | the `#[Process]` attribute, read by your code | [Specification format](#specification-format) |
| Stop at the first failure and know the step | the default behaviour | [Handling failures](#handling-failures) |
| Report every error of a form at once | the collect-all handler, one collection per field | [Handling failures](#handling-failures) |
| Measure each step | an observer | [Metrics](#metrics) |
| Call an unstable or limited API in a step | the retry, circuit breaker and rate limit decorators | [Resilience](#resilience) |

The library runs steps; it brings none of its own. Write them, or use the
processors of kariricode/sanitizer, kariricode/validator, kariricode/transformer,
kariricode/normalizer, kariricode/mapper and kariricode/serializer. For streams of
records with checkpoints, use kariricode/dataflow; for work in another process,
kariricode/queue.

## Features

- **Pipelines that do not change** — adding a step, another pipeline or an observer
  returns a new pipeline, so one instance can serve many requests when its steps
  keep no state ([ADR-001](docs/adr/ADR-001-immutable-pipeline.md)).
- **Pipelines inside pipelines** — a pipeline is itself a `Processor`: use it as a
  step of another one, register it under a name, or give it to any code that takes
  the port, such as kariricode/event-dispatcher's `ProcessorPipelineBridge`.
- **Named steps by context** — the registry keeps `trim` of `sanitizer` apart from
  `trim` of `import`, and lists what it holds
  ([ADR-002](docs/adr/ADR-002-context-based-registry.md)).
- **Pipelines from data** — a specification such as
  `['trim', 'length' => ['min' => 3]]` can come from code, configuration or an
  attribute. It can only name registered steps, a malformed entry stops the build,
  and a step with options runs on its own copy
  ([Specification format](#specification-format)).
- **Two ways to fail** — by default the first failure stops the pipeline with the
  name and the position of the step. Collect-all is opt-in: it records each error
  and goes on ([Handling failures](#handling-failures)).
- **Results of a run** — a collection holds errors, warnings and the order in which
  the steps ran, and can take in the results of another run.
- **Metrics per step** — an observer receives each step's position, name, duration
  and failure. Without one, the clock is not read ([Metrics](#metrics)).
- **Resilience** — retry, circuit breaker and rate limit wrap one step each. They
  need an implementation of the contract's ports: kariricode/circuit-breaker and
  kariricode/rate-limiter are two, and your own fits as well
  ([Resilience](#resilience)).
- **Decorators of your own** — implement `ProcessorDecorator`, and failures and
  metrics still carry the name of the step inside
  ([ADR-006](docs/adr/ADR-006-observability-model.md)).
- **Coded failures** — each exception carries its code and its data as typed
  properties, and its message never repeats the input ([Errors](#errors)).

## Requirements

PHP ^8.4 and [`kariricode/contract`](https://github.com/KaririCode-PHP/contract) ^2.11, which Composer installs.

## Installation

```bash
composer require kariricode/processor-pipeline
```

## Usage

Suppose a customer enters an email address with surrounding whitespace. Build a two-stage pipeline that first trims the input and then validates the cleaned address. After Composer installation, save the entire example as `pipeline.php` in the project root and run `php -d zend.assertions=1 -d assert.exception=1 pipeline.php`. It uses only Processor Pipeline and its Contract dependency: no external service or optional integration is needed.

```php
<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use KaririCode\Contract\Processor\Processor;
use KaririCode\ProcessorPipeline\ProcessorBuilder;
use KaririCode\ProcessorPipeline\ProcessorRegistry;

require_once 'vendor/autoload.php';

final class TrimProcessor implements Processor
{
    public function process(mixed $input): mixed
    {
        return is_string($input) ? trim($input) : $input;
    }
}

final class EmailValidator implements Processor
{
    public function process(mixed $input): mixed
    {
        if (!is_string($input) || filter_var($input, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email.');
        }

        return $input;
    }
}

$registry = new ProcessorRegistry();
$registry->register('sanitizer', 'trim', new TrimProcessor());
$registry->register('validator', 'email', new EmailValidator());

$builder = new ProcessorBuilder($registry);
$pipeline = $builder->buildPipeline('sanitizer', ['trim'])
    ->withPipeline($builder->buildPipeline('validator', ['email']));

$email = $pipeline->process('  ana@example.com  ');
assert($email === 'ana@example.com');
echo $email . PHP_EOL;
```

The expected output is `ana@example.com`. The following sections reuse the processors and `$builder` defined above. The pipeline is immutable; combining pipelines creates a new one, without changing either original.

## Specification format

| Entry | Meaning |
|---|---|
| `'trim'` | run the registered `trim` |
| `'trim' => true` or `'trim' => []` | the same |
| `'trim' => false` | skip it |
| `'length' => ['min' => 3]` | run a configured clone; the processor must implement `ConfigurableProcessor` |

Anything else (an integer option key, a string flag, options for a processor
that is not configurable) fails the build with
`InvalidProcessorConfigurationException`. The registered instance is never
modified.

`#[Process]` carries such a specification on a property. This package does not scan
your classes: read the attribute and give its `processors` to the builder.

```php
use KaririCode\ProcessorPipeline\Attribute\Process;

final class SignUp
{
    #[Process(processors: ['trim'])]
    public string $name = '  Ana ';
}

$property = new ReflectionProperty(SignUp::class, 'name');
$attribute = $property->getAttributes(Process::class)[0]->newInstance();
$pipeline = $builder->buildPipeline('sanitizer', $attribute->processors);

assert($pipeline->process((new SignUp())->name) === 'Ana');
```

## Handling failures

A failing stage stops the pipeline. The exception names the stage and keeps
the cause in `getPrevious()`:

```php
use KaririCode\ProcessorPipeline\Exception\PipelineExecutionException;

// $builder is the one from Usage: a sanitizer stage, then a validator stage
$pipeline = $builder->buildPipeline('sanitizer', ['trim'])
    ->withPipeline($builder->buildPipeline('validator', ['email']));

try {
    $pipeline->process('  not-an-email ');
    assert(false, 'Invalid input must be rejected.');
} catch (PipelineExecutionException $e) {
    assert($e->getCode() === PipelineExecutionException::STAGE_FAILED);
    assert($e->stageIndex === 1);
    assert($e->getPrevious()->getMessage() === 'Invalid email.');
    assert(!str_contains($e->getMessage(), 'not-an-email'));
}
```

To report every problem of a form at once, wrap the stages in
`ProcessorHandler` and opt into collect-all mode. A failing stage then passes
its input through, so discard or re-check the output when there are errors:

```php
use KaririCode\ProcessorPipeline\Core\Handler\ProcessorHandler;
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;
use KaririCode\ProcessorPipeline\Core\Result\ProcessingResultCollection;

$results = new ProcessingResultCollection();
$form = new Pipeline([
    new ProcessorHandler(new TrimProcessor(), $results, haltOnError: false),
    new ProcessorHandler(new EmailValidator(), $results, haltOnError: false),
]);

$form->process('not-an-email');

assert($results->hasErrors);
assert(array_keys($results->errors) === [EmailValidator::class]);
```

Without `haltOnError: false`, the handler records the failure and rethrows it.
Errors are grouped by the class of the step, not by field. For a form, run each
field with its own collection, as section 9.3 of the reference of
[`ProcessingResultCollection`](src/Core/Result/ProcessingResultCollection.php) shows.
The collection keeps the message of each exception as the step wrote it, so a step
that puts the value in its message puts it there too.

## Metrics

A `PipelineObserver` receives each stage's index, name and duration in
nanoseconds. Without an observer, the clock is never read.

```php
use KaririCode\ProcessorPipeline\Core\Observer\PipelineObserver;

final class StageTimer implements PipelineObserver
{
    /** @var list<string> */
    public array $lines = [];

    public function stageSucceeded(int $stageIndex, string $processorClass, int $durationNs): void
    {
        $this->lines[] = sprintf('%d %s %.3f ms', $stageIndex, $processorClass, $durationNs / 1e6);
    }

    public function stageFailed(int $stageIndex, string $processorClass, int $durationNs, Throwable $cause): void
    {
        $this->lines[] = sprintf('%d %s failed (%s)', $stageIndex, $processorClass, $cause::class);
    }
}

$pipeline = $builder->buildPipeline('sanitizer', ['trim'])
    ->withPipeline($builder->buildPipeline('validator', ['email']));

$timer = new StageTimer();
$pipeline->withObserver($timer)->process(' walmir@kariricode.org ');

assert(count($timer->lines) === 2);
```

## Resilience

Three decorators wrap a stage; each depends only on a `kariricode/contract`
port, so `kariricode/circuit-breaker`, `kariricode/rate-limiter` or any other
implementation fits. Stages keep the name of the wrapped processor.

```php
// illustrative — $breaker, $limiter and $policy implement the contract ports
use KaririCode\ProcessorPipeline\Integration\CircuitBreakerProcessor;
use KaririCode\ProcessorPipeline\Integration\RateLimitedProcessor;
use KaririCode\ProcessorPipeline\Integration\RetryingProcessor;

$stage = new RetryingProcessor(
    new CircuitBreakerProcessor(
        new RateLimitedProcessor(new GeocodeProcessor($api), $limiter, key: "geocode:{$tenantId}"),
        $breaker,
    ),
    $policy,
);
$pipeline = $pipeline->withProcessor($stage);
```

| Decorator | Port | On rejection |
|---|---|---|
| `RetryingProcessor` | `RetryPolicy` | rethrows the last error when the policy declines |
| `CircuitBreakerProcessor` | `ManualCircuitBreaker` | the breaker's `CallNotPermittedException`, with `retryAfterSeconds` |
| `RateLimitedProcessor` | `RateLimiter` | `RateLimitExceededException` (8530), with `retryAfterSeconds` |

Inside a pipeline, each of these reaches the caller as the `getPrevious()` of the
`PipelineExecutionException`. The number of attempts and the delays come from the
policy. The default retry wait blocks the process; on PHP-FPM keep attempts few and
delays capped, or pass your own `wait`.

In this order the breaker sees a rate-limit denial as a failed call. When several
tenants share one breaker, a tenant over its limit can open the circuit for all of
them: tell the breaker to ignore `RateLimitExceededException`
(`ignoredExceptions` in kariricode/circuit-breaker), or use one breaker per tenant.

## Limits

- Stages run one after the other in the calling process: there are no branches, no parallel stages and no resuming after a crash.
- `RetryingProcessor` sets no maximum of its own: a policy that always answers yes retries without end. A retried stage runs again from its start, so what it writes elsewhere must allow repetition ([ADR-008](docs/adr/ADR-008-resilience-decorators-over-contract-ports.md)).
- Collect-all mode catches every `\Throwable`, a programming error included, and passes the rejected value on: check the results before you use the output ([ADR-007](docs/adr/ADR-007-exception-model-and-fail-closed-defaults.md)).
- Registering a second processor under the same context and name replaces the first one without an error. The reference of [`ProcessorRegistry`](src/ProcessorRegistry.php), section 6.6, shows a guard for it.
- `withPipeline()` takes the stages of the other pipeline, not its observer.
- A stage cannot be interrupted: `stage.timeout` is not implemented at ARFA level 1 ([SPEC-001](docs/spec/SPEC-001-processor-pipeline.md), [ADR-008](docs/adr/ADR-008-resilience-decorators-over-contract-ports.md)).
- An observer that throws aborts the run: the pipeline does not swallow observer errors ([ADR-006](docs/adr/ADR-006-observability-model.md)).
- Consumers depend on the concrete `Pipeline`, `ProcessorBuilder` and `ProcessorRegistry`; the contract's interfaces of those names are not implemented ([ADR-004](docs/adr/ADR-004-contract-compatibility.md)).
- A specification array is checked at build time, at runtime; static analysis cannot validate it ([ADR-003](docs/adr/ADR-003-processor-specification-format.md)).
- An unconfigured entry uses the registered instance itself, so a stateful processor is shared between pipelines; a configured entry gets a clone ([ADR-005](docs/adr/ADR-005-configuration-isolation.md)).
- A stage failure is `Runtime` whatever its cause, since the pipeline cannot tell who can fix it; an edge that answers with the cause's family reads `getPrevious()` ([ADR-010](docs/adr/ADR-010-specification-4-8-1.md)).

## Architecture

| Path | Role |
|---|---|
| `src/ProcessorRegistry.php` | prototypes by context and name |
| `src/ProcessorBuilder.php` | specification → pipeline, fail closed |
| `src/Core/Pipeline/Pipeline.php` | immutable ordered stages |
| `src/Core/Handler/ProcessorHandler.php` | records a stage failure; collect-all is opt-in |
| `src/Core/Handler/ProcessorDecorator.php` | exposes the wrapped processor for naming |
| `src/Core/Handler/StageName.php` | stage identity through decorators (internal) |
| `src/Core/Observer/PipelineObserver.php` | per-stage metrics |
| `src/Core/Result/ProcessingResultCollection.php` | errors, warnings and trace of one execution |
| `src/Integration/*` | circuit breaker, rate limit and retry decorators |
| `src/Attribute/Process.php` | specification carried by an attribute |
| `src/Exception/*` | coded exceptions, one contract family each |

## Ecosystem

```text
kariricode/contract  (Processor, ConfigurableProcessor, resilience ports, exception families)
        ▲
        │ implements / consumes
kariricode/processor-pipeline ◀── sanitizer, validator, transformer, normalizer, mapper, serializer (provide processors)
        │ decorators over ports
        ▼
kariricode/circuit-breaker, kariricode/rate-limiter (implementations, optional)
```

## Errors

Every exception the package throws is a final class under `ProcessorPipelineException`; its family of `kariricode/contract` says
who can fix it (KaririCode Specification §8.4), its message starts with
`[PP_<code>]`, and what a handler needs is a typed property: no message
repeats a caller's value.

| Code | Exception | Family | Cause | Typed data |
|---|---|---|---|---|
| 8501 | `ProcessorNotFoundException` | `Configuration` (and `NotFound` until 5.0.0) | no processor under that name in the context | `$processorName`, `$contextName` |
| 8510 | `InvalidProcessorConfigurationException` | `Configuration` | specification entry outside the grammar | `$specificationKey`, `$valueType` |
| 8511 | `InvalidProcessorConfigurationException` | `Configuration` | option keyed by an integer | `$processorName`, `$optionKey` |
| 8512 | `InvalidProcessorConfigurationException` | `Configuration` | options for a processor that is not configurable | `$processorName` |
| 8520 | `PipelineExecutionException` | `Runtime` | a stage threw; the cause is `getPrevious()` | `$processorName`, `$stageIndex` |
| 8530 | `RateLimitExceededException` | `Runtime` (`CallNotPermittedException`) | the stage's rate limit was reached | `$processorName`, `$retryAfterSeconds` |

A missing processor is a fault of the application's setup, which only a
change of that setup fixes, so 4.1.0 adds `Configuration` to
`ProcessorNotFoundException`; `Category::of()` of `kariricode/exception` reads
it first. The `$context` array repeats the typed data until 5.0.0, which also
gives each failure a private constructor and the three rules of 8510–8512 a
class each ([ADR-010](docs/adr/ADR-010-specification-4-8-1.md)).

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map). The records of earlier versions
are in [docs/quality](docs/quality).

## Compatibility

The 16 public types tagged `@api` are covered: within a major version, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). The one type tagged `@internal` is an implementation detail: other packages must not depend on it, and it may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The package keeps no QA tool in `require-dev`. [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools pinned in `devkit.php` into `.kcode/` (git-ignored) and runs this repository's own configs (`'root_configs' => true`, ADR-009).

Install once the `kcode` release that [`ci.yml`](.github/workflows/ci.yml) pins by version and SHA-256 (PHP 8.4+).

From the repository root:

```bash
composer install          # kariricode/contract only
kcode init                # install the pinned toolchain into .kcode/
composer check            # cs-check, phpstan, psalm, complexity, test, test-conformance, security
composer infection        # mutation testing (MSI ≥ 80; needs pcov or Xdebug)
composer perf-cachegrind  # instruction lanes of process() and buildPipeline() (needs Valgrind)
composer sbom             # CycloneDX 1.5
```

Validation runs this package on the request path, so `composer perf-cachegrind`
keeps the speed of `Pipeline::process()` and `ProcessorBuilder::buildPipeline()`:
it counts the instructions of the lanes in [tools/quality](tools/quality), with
OPcache and with the JIT, and fails when one grows more than 1% over the
baseline committed in `tools/quality/devkit-instructions.json` (KaririCode
Specification 4.11.0 §13.4; [ADR-010](docs/adr/ADR-010-specification-4-8-1.md)).

## Documentation

- [SPEC-001](docs/spec/SPEC-001-processor-pipeline.md): types, algorithms, error model, migration from 1.x
- [ADR-001 … ADR-010](docs/adr/): design decisions
- [Documentation index](docs/README.md), with the quality records
- [SECURITY.md](SECURITY.md) and [CHANGELOG.md](CHANGELOG.md)

Class docblocks hold the detailed reference; their examples run in the test
suite.

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

```bash
git clone https://github.com/KaririCode-PHP/processor-pipeline.git
cd processor-pipeline
composer install
kcode init
composer check   # must pass before a pull request
```

Pull requests target `main`. Report vulnerabilities privately, as
[SECURITY.md](SECURITY.md) describes.

Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/processor-pipeline/issues).

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
