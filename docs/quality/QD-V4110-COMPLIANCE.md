# QD-V4110-COMPLIANCE: kariricode/processor-pipeline

Quality record of version 4.1.2 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`280b97a36`](https://github.com/KaririCode-PHP/processor-pipeline/commit/280b97a36f61f27963e6e6f89d511325d9a91c00),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 48 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 60 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 17 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | pipeline-process: 5,182,090 opcache (-3.57%), 3,598,433 jit (-1.96%); pipeline-build: 3,239,885 opcache (-4.70%), 2,015,399 jit (-2.77%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 308 tests, 1,017 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (187 of 187), domain 100.00% (57 of 57); branches: 96.50% (138 of 143), domain 100.00% (53 of 53) | pass |
| Mutation | `composer infection` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 98%, 161 mutants, 3 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 27 tests, 286 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 16 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 102 run, 5 illustrative | pass |

## Reproduction

[CI run 52353878992](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/52353878992) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`280b97a36f61f27963e6e6f89d511325d9a91c00`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review compared the README with the code and with runs that used the real circuit breaker. This review read every later change, the 4.1.2 changelog section, SECURITY.md and the README sections on purpose, features, limits and conformance; the new paragraph about rate-limit denials names an option that kariricode/circuit-breaker has. One link to an old quality record was listed for correction. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier manual review found no critical defect: the builder refused every malformed or unknown entry tried, and the default handler stops the run. With comments removed, src/ is identical to 4.1.1, and the 16 fail-closed tests pass. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 agree in composer.json, README, specification and SECURITY.md. The earlier review checked five ASVS rows against code and tests; its corrections are in place, and the fail-closed group now also covers unregistered names, malformed entries and the stop of the pipeline. |

The decision covers the commits after that revision as well: they add 2 corrections of documents that the reviewer proposed and this record,
and change nothing else.

The review covers the pipeline, the builder and the resilience decorators, not the processors that an application registers. The name of an anonymous class carries its file path into exception messages, so named classes are advised. The full test suites and the static analysis were not repeated by the reviewer.
