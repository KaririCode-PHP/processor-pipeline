# Changelog

All notable changes to this project are documented here. The format follows
Keep a Changelog; versions follow Semantic Versioning (Spec V4.3.3 §32).

## [4.0.0] - 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 3.x | 4.0 |
  |---|---|
  | `KaririCode\ProcessorPipeline\Handler\` | `KaririCode\ProcessorPipeline\Core\Handler\` |
  | `KaririCode\ProcessorPipeline\Observer\` | `KaririCode\ProcessorPipeline\Core\Observer\` |
  | `KaririCode\ProcessorPipeline\Pipeline\` | `KaririCode\ProcessorPipeline\Core\Pipeline\` |
  | `KaririCode\ProcessorPipeline\Result\` | `KaririCode\ProcessorPipeline\Core\Result\` |

- The tests mirror the new folders and `tests/` keeps only the three
  suites of §31 with the prelude of the examples and the fixtures and
  support they share (`Stubs` becomes `Support`).
- Every method call, static call and `new` with three or more arguments
  in `src/` names them (§30): 4 calls.
- The lock moves to kariricode/contract 2.16.0.
- **Breaking for implementations:** a class that implements an interface
  of the package keeps the parameter names the interface declares. The
  package calls `PipelineObserver::stageFailed()` and
  `PipelineObserver::stageSucceeded()` with named arguments (§30), and PHP
  binds a named argument by the name the implementation gives.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [3.1.1] - 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.
- The support and changelog links point at the KaririCode-PHP
  organisation.

## [3.1.0] - 2026-12-07

### Added

- `Pipeline` implements `KaririCode\Contract\Processor\Processor`: a whole
  pipeline can be a stage of another pipeline, keeping its own observer, be
  registered in a `ProcessorRegistry`, or go wherever the port is expected,
  such as kariricode/event-dispatcher's `ProcessorPipelineBridge`, without an
  adapter (ADR-004, Amendment). `process()` is unchanged.

## [3.0.0] - 2026-11-27

Brings the component to KaririCode Spec V4.3.3 and kariricode/contract 2.11.
Migration notes: SPEC-001 §8.1.

### Breaking

- `ProcessorHandler` fails closed by default (`haltOnError: true`): a failure
  is recorded and rethrown. Pass `haltOnError: false` to collect every error.
- `ProcessorBuilder` rejects every specification entry outside its grammar
  (code 8510) and integer option keys (8511) instead of skipping or passing
  them on, and configures a clone instead of the registered instance.
- Exceptions implement one kariricode/contract 2.11.0 family each and carry
  codes 8501–8530. Messages start with `[PP_<code>]` and no longer repeat
  caller-supplied values; `PipelineExecutionException` no longer copies the
  cause's message (read `getPrevious()`). `ProcessorPipelineException` is
  abstract and built only through named factories.
  `InvalidProcessorConfigurationException::forProcessor()` is replaced by
  `nonStringOptionKey()` and `notConfigurable()`;
  `ProcessorNotFoundException::forName()` is removed.
- `ProcessingResultCollection` keys errors and warnings by the fully qualified
  class of the innermost processor instead of its short name, so processors
  with the same short name in different namespaces no longer merge, and a
  decorated stage is recorded under the processor it wraps.
- `ProcessorRegistry` parameters `$processorName` are renamed `$name`, as in
  1.x and kariricode/contract; named arguments `processorName:` must change.
- Requires kariricode/contract ^2.11 (was ^2.8). The unused dependency on
  kariricode/exception is dropped.

### Added

- `PipelineObserver`, `Pipeline::withObserver()` and the constructor's
  `observer` argument: per-stage durations in nanoseconds. `Pipeline` is
  `Countable`.
- `ProcessorDecorator`: decorators expose the wrapped processor, so every
  channel names a stage after the processor that does the work.
  `ProcessorHandler` implements it and exposes `ERROR_KEY`.
- `ProcessorRegistry::find()`, the nullable lookup (Spec §8.1); the registry
  is `Countable`.
- `CircuitBreakerProcessor`, `RateLimitedProcessor` and `RetryingProcessor`
  over the contract's resilience ports, and `RateLimitExceededException`.
- The quality gates of Spec V4.3.3 §29.1 as Composer scripts: PHPStan max,
  Psalm, PER-CS 3.0, complexity budgets, a conformance suite, executable
  documentation examples, Infection, a secret scan, `composer audit` and a
  CycloneDX SBOM.
- ADR-004 to ADR-008, QD-V433-COMPLIANCE and SECURITY.md.

### Changed

- `ci.yml` and `release.yml` pin actions by commit SHA. `release.yml` takes
  the release notes from this file and attaches the SBOM.
- The toolchain comes from KaririCode Devkit, pinned in `devkit.php`, and
  runs the root configs (ADR-009), so the Spec V4.3.3 gates stay as they
  are: `require-dev` is gone, `composer.lock` holds kariricode/contract
  2.12.0 only, and `composer security` also audits the toolchain. CI installs
  kcode 1.2.1 by version and SHA-256.

### Fixed

- Builds no longer mutate registered processors.
- A failure inside a nested pipeline keeps both the outer and the inner stage
  in the exception chain; 2.0 rethrew the inner failure and lost the outer
  stage.
- Numeric processor and context names come back as strings from
  introspection.

### Removed

- The DevKit `code-quality.yml` workflow; its checks run in `ci.yml`.

## [2.0.0] - 2026-03-03

First ARFA 1.3 release; its documents call it V4.0.

### Breaking (from 1.x)

- Requires PHP ^8.4 and kariricode/contract ^2.8; kariricode/data-structure
  and kariricode/property-inspector are no longer required.
- `Pipeline` is immutable: `withProcessor()` and `withPipeline()` return new
  instances; `pipe()` is gone.
- `ProcessorBuilder` accepts the list form and rejects options for processors
  that are not configurable; `build()` is removed.
- `ProcessorRegistry::getContextProcessors(): Map` is replaced by
  `getByContext(): array`.
- `ProcessingResultCollection` has no processed data and no `toArray()`;
  `clear()` became `reset()`.

[4.0.0]: https://github.com/KaririCode-PHP/processor-pipeline/compare/v3.1.1...v4.0.0
[3.1.1]: https://github.com/KaririCode-PHP/processor-pipeline/compare/v3.1.0...v3.1.1
[3.1.0]: https://github.com/KaririCode-PHP/processor-pipeline/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/KaririCode-PHP/processor-pipeline/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/KaririCode-PHP/processor-pipeline/compare/v1.3.2...v2.0.0
