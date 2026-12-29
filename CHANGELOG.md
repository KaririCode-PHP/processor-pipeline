# Changelog

All notable changes to this project are documented here. The format follows
Keep a Changelog; versions follow Semantic Versioning (Spec V4.3.3 §32).

## [Unreleased]

### Fixed

- Remove anonymous stage paths and document breaker accounting.

### Documentation

- SECURITY.md has a section on the supply chain: the runtime dependencies, the locks and
  what CI and a release check.

## [4.1.2] - 2026-12-28

### Security

- Record the maintainer-approved risk-based vulnerability remediation targets (ASVS 5.0 V15.1.1).

### Changed

- Adopt DevKit 1.15.0 and its first-party E-099
  cognitive complexity checks, preserving the class 50 and function 15 ceilings.
  Remove the abandoned engineering dependency.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README now opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101).
- The reference of `#[Process]` says that nothing in this package reads the
  attribute: your code reads it and gives its processors to the builder.
- The reference of each public type states its preconditions, thread-safety and
  side effects.
- No runtime changes.

## [4.1.1] - 2026-12-20

### Changed

- SECURITY.md: private vulnerability reports go to security@kariricode.org,
  and a "Policy boundaries" section states what the policy covers.
  Documentation only; no runtime changes.

## [4.1.0] - 2026-12-17

The package declares KaririCode Specification 4.8.1. Its failures keep their
data typed and take the family of who can fix them, its analyser overrides
name the limitation they work around, and two instruction lanes keep the
speed of the request path ([ADR-010](docs/adr/ADR-010-specification-4-8-1.md)).

### Added

- Typed data on every failure: `ProcessorNotFoundException::$processorName`
  and `$contextName`; `InvalidProcessorConfigurationException::$specificationKey`,
  `$valueType`, `$processorName` and `$optionKey`;
  `PipelineExecutionException::$processorName` and `$stageIndex`;
  `RateLimitExceededException::$processorName`.
- Instruction lanes `pipeline-process` and `pipeline-build`, counted with
  OPcache with and without the JIT, their baseline in
  `tools/quality/devkit-instructions.json` and `composer perf-cachegrind`
  (§13.4, E-078). On the same lanes 4.1.0 counts the instructions of 4.0.0.
- `tests/Conformance/ExceptionShapeTest.php` (§8.4 and the names of §18,
  with what 5.0.0 completes listed) and `TestNamesTest.php` (§19.8);
  ADR-010; QD-V480.

### Changed

- `ProcessorNotFoundException` implements `Configuration`: the application's
  code or specification names the processor, and only a change of that setup
  fixes it (Specification 4.8.1 §8.4, E-076). It keeps `NotFound` until 5.0.0;
  `Category::of()` reads `Configuration` first, so an edge answers it as a
  fault of the server.
- `RateLimitExceededException::$retryAfterSeconds` is a stored property set
  by `forStage()`, no longer a hook over `$context`; its value is the same.
- Each `@psalm-suppress MixedAssignment` names the limitation it works
  around (E-077); the suppression on `$retryAfterSeconds` is gone.
- The 177 tests carry `#[Test]` and are named by behaviour, without the
  `test` prefix (§19.8).
- `extra.kariricode.spec` is 4.8.1; the README carries the Spec badge; CI
  and the release workflow install the kcode 1.9.0 PHAR pinned by its
  SHA-256.

### Deprecated

- `ProcessorPipelineException::$context`, removed in 5.0.0: read the typed
  properties.
- The constructor of `ProcessorPipelineException`, replaced in 5.0.0 by a
  private constructor in each final exception that fixes its code; 5.0.0
  also gives each rule of 8510–8512 a class of its own. **Upgrade note:**
  build failures through their named constructors, and catch
  `Configuration` where you caught `NotFound` for a missing processor.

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
