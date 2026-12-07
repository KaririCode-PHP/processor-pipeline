# QD-V433-COMPLIANCE: kariricode/processor-pipeline 3.1.0

- **Status: PASS**
- **Date:** 2026-12-07
- **Component:** kariricode/processor-pipeline 3.1.0; kariricode/contract 2.12.0 from Packagist
- **Standards:** KaririCode Spec V4.3.3 §29.1 (gates) and §32 (supply chain); ARFA 1.3 level 1; OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every gate of §29.1 passes locally and in the project's CI, as for the other
components of the ecosystem: PASS when every gate is green; the open items of
§5 are listed and do not block it. 3.0.0 was released on 2026-11-27 with this
report still PENDING on a missing lock and CI, both resolved since. 3.1.0
makes `Pipeline` implement the contract's `Processor` (ADR-004, Amendment).

## 1. Gates (Spec V4.3.3 §29.1)

All numbers come from one local run on 2026-12-07 (§2); CI runs the same
commands on every push to main.

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass | 165 unit, 12 integration, 99 documentation (docblock examples run with assertions enabled) | pass |
| Conformance | `composer test-conformance` | all pass | 17 tests, 261 assertions | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, no baseline | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline | 0 errors; 5 inline suppressions, each with its reason | pass |
| Coding standard | `composer cs-check` | PER-CS 3.0 | no file to fix | pass |
| Complexity | `composer complexity` | cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 | 60 methods within budget; empty baseline | pass |
| Mutation | `composer infection` | MSI ≥ 80, covered MSI ≥ 80 | 161 mutants: 151 killed, 1 timed out, 9 escaped (§4); MSI 94.4 %; mutation code coverage 100 % | pass |
| Security | `composer security` | no secret, no advisory, fail-closed suite green | secret scan: 0 findings, self-test ok; `composer audit --locked` of the runtime and of the toolchain: no advisories; group `fail-closed`: 7 tests, 35 assertions | pass |

Coverage with PCOV, suites `unit` and `integration`: classes 100 % (15/15), methods 100 % (56/56), lines 100 % (170/170).

`composer sbom` writes a CycloneDX 1.5 document with 1 runtime component (`kariricode/contract`).

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.28 CLI, PCOV |
| Tools | the versions `devkit.php` pins, through KaririCode Devkit 1.3.1: PHPUnit 11.5.56, PHPStan 2.3.7, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.5 |
| `kariricode/contract` | 2.12.0 from Packagist, in the committed `composer.lock` |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3 |

ARFA 1.3 level 1 covers P1, P4 and P5. P2 and P3 belong to level 2 and are not
claimed.

## 3. Complexity Baseline

Empty: no method exceeds a budget.

## 4. Escaped Mutants

| Location | Mutation | Why it stays |
|---|---|---|
| `RetryingProcessor.php:98` | `>` becomes `>=` | `time_nanosleep(0, 0)` returns at once, the same as skipping the call |
| `RetryingProcessor.php:99` (6) | `1000` or `1_000_000` changed by one | alters only how delays of 999 ms or more split into seconds and nanoseconds; observing it needs tests that sleep for seconds |
| `Pipeline.php:787` (2) | `0` becomes `-1` or `1` when no observer is attached | the value is never read without an observer |

One mutant timed out (counted as killed by Infection).

## 5. Open Items

None blocks PASS. Resolved since 3.0.0: the committed `composer.lock` resolves
`kariricode/contract` from Packagist, CI runs green on GitHub, and block
8500–8599 is recorded as released in kariricode/exception's CODE-BLOCKS.md.

| # | Item | Closes when |
|---|---|---|
| 1 | No signed release tag (§32) | releases are signed (`git tag -s`) |
| 2 | Spec §18 "getters without hooks": method accessors duplicate property hooks (`ProcessingResultCollection`, `ProcessorRegistry::getContextNames()`) and `Pipeline::getProcessors()` | next change set |
| 3 | Spec §18 "arrays as domain return types": error entries are array shapes | next change set |
| 4 | Spec §17 (Ousterhout corrective): parts of the large class docblocks restate code; side-effect notes (C3) are incomplete in Pipeline, ProcessorRegistry, ProcessorBuilder and ProcessingResultCollection | next change set |
| 5 | `ProcessorDecorator` belongs in kariricode/contract: Observability's processor decorators cannot implement it without depending on this package | contract ADR |

## 6. Accepted Deviations

| Rule | Where | Why |
|---|---|---|
| Named arguments at three or more parameters | `Pipeline::process()` calls `PipelineObserver::stageSucceeded()` (3) and `stageFailed()` (4) positionally | PHP binds named arguments to the parameter names of the implementing method; an observer that renames a parameter would fail at run time |
