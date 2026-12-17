# ADR-010: Specification 4.8.1 — failures, overrides and the request path

- **Status:** Accepted
- **Date:** 2026-12-17
- **Component:** kariricode/processor-pipeline 4.1.0

## Context

Specification 4.7.0 states the shape of a failure class (§8.4, E-073,
E-074) and the family it takes (E-075, E-076), counts an inline override of
an analyser as a suppression (E-077), and 4.8.0 asks a component on the
request path for instruction lanes (§13.4, E-078) and names tests by
behaviour (§19.8). 4.0.0 met them in part:

- **Data in an array.** Every failure kept its names in `$context`, an
  array a handler had to index by string keys.
- **A family.** `ProcessorNotFoundException` was `NotFound`, a fault of the
  request's caller that an edge answers with a 404 and its message. The name
  comes from the application's code or from a specification it loads, so only
  a change of that setup fixes the failure: `Configuration`.
- **Shape.** The base `ProcessorPipelineException` declares a final,
  protected constructor that takes the code and the text, so no final class
  can declare the private constructor of §8.4, and
  `InvalidProcessorConfigurationException` carries three codes.
- **Overrides.** Four `@psalm-suppress MixedAssignment` tags, three without
  a reason, and one `PropertyNotSetInConstructor` on a virtual property.
- **Speed.** Validation runs a pipeline for every value of every request, so
  `Pipeline::process()` and `ProcessorBuilder::buildPipeline()` are on the
  request path, and no lane kept their speed.

Within 4.x the promise of §32.3 covers the base constructor, the constants,
the families a caller catches and `$context`.

## Decision

- **Typed data.** Each failure sets typed properties in its named
  constructor: `$processorName`, `$contextName`, `$specificationKey`,
  `$valueType`, `$optionKey`, `$stageIndex` and `$retryAfterSeconds`, which
  is now a stored property instead of a hook over `$context`. `$context`
  repeats them, deprecated, until 5.0.0 removes it.
- **Families.** `ProcessorNotFoundException` implements `Configuration` and
  keeps `NotFound` until 5.0.0; `Category::of()` of kariricode/exception reads
  `Configuration` first. `PipelineExecutionException` stays `Runtime`: the
  pipeline cannot tell who can fix the cause, which `getPrevious()` holds.
  `RateLimitExceededException` stays a `CallNotPermittedException`.
- **Shape until 5.0.0.** The base constructor is deprecated. 5.0.0 removes it,
  gives each final class a private constructor that fixes its code and each
  rule of 8510–8512 a class of its own. `tests/Conformance/ExceptionShapeTest.php`
  lists these deviations exactly, so a new one fails.
- **Overrides.** Each `MixedAssignment` suppression names the limitation it
  works around: the Processor contract is `mixed → mixed`, and PHP cannot
  declare the type of a local variable or of an array element. Rewriting the
  option loop of the builder with `array_combine()` removed one tag and cost
  2.2% more instructions in the `pipeline-build` lane with OPcache and 3.1%
  with the JIT, so the loop stays (§13.5).
- **Lanes.** `devkit.php` declares two benchmarks, counted with OPcache with
  and without the JIT: `pipeline-process` runs 1,000 values through a
  pipeline of five stages, and `pipeline-build` builds 200 pipelines from a
  specification of five entries, one configured. Each reads what it builds
  (E-094) and turns the cycle collector off, which otherwise runs when its
  root buffer fills, at sizes unrelated to the pipeline.

## Measurement

Counted by Cachegrind on PHP 8.4.28, one steady pass, the same lanes on the
code of 4.0.0 and of 4.1.0:

| Lane | 4.0.0 | 4.1.0 |
|---|---|---|
| `pipeline-process/opcache` | 5,357,096 | 5,357,096 |
| `pipeline-process/jit` | 3,650,440 | 3,650,440 |
| `pipeline-build/opcache` | 3,363,692 | 3,363,692 |
| `pipeline-build/jit` | 2,070,807 | 2,070,807 |

`kcode perf:cachegrind --update-baseline` (Devkit 1.9.0) wrote the baseline,
and the next run counted the same instructions in every lane.

## Consequences

- A handler reads typed properties; code that reads `$context` keeps working
  until 5.0.0.
- An edge answers a missing processor as a fault of the server, with a
  generic message, instead of a 404 that showed its text.
- CI does not install Valgrind: `composer perf-cachegrind` runs where it is
  installed, and the quality record states where it ran.
