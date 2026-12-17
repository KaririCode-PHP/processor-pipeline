# QD-V460-COMPLIANCE: kariricode/processor-pipeline

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
measured runs: the CI run of `main` at `ccfbbac5483ba319aa4ea5033b3f33cd7b9b85ce`
(2026-12-16), [run 49959100588](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/49959100588), on PHP 8.4.28 with KaririCode Devkit
1.8.0 (`kcode.phar`, SHA-256
`ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`) and the
tools locked in `devkit.lock`. The component version is 4.0.0, released
from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 45 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 60 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 17 file(s) in 18 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Unit tests | `composer test` | every suite passes; failOn* set | 303 tests, 1012 assertions | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 94%, mutation code coverage 100%, 9 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 103 examples: 98 passed, 0 failed, 5 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the `perf:audit` baseline is empty.

## Reproduction

CI repeats every row above on each push to `main` ([run 49959100588](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/49959100588)).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
| Dependency review in CI needs the repository's dependency graph | author |
