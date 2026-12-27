# QD-V4103-COMPLIANCE: kariricode/processor-pipeline

**Status: INCOMPLETE — not admitted.** Release candidate 4.1.2, review on
2026-12-27. Measured revision: `940287df5d63aa6d38b6b275a629aacf7e16270d`
([PR #29](https://github.com/KaririCode-PHP/processor-pipeline/pull/29),
[CI 52110141093](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/52110141093)).
The candidate's release metadata is prepared; no release is asserted by this
record. All applicable gates must be verified again for the revision published
under a signed tag.

**Standards:** current normative Specification 4.10.3; existing package
declaration 4.8.1, ARFA 1.3 level 1, ASVS 5.0 level 2. The signed
DevKit 1.14.0 PHAR has SHA-256
`02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`.
It bundles Specification 4.10.1. The later E-100 exception transport is
exclusive to the Parser; 4.10.3 changes no normative rule. No claim of new
conformance level is made.

## Gate record (§29.1)

| Check | Command | Budget | Measured result | Status |
|---|---|---|---|---|
| Style | `composer cs-check` | zero fixes | CI passed | PASS |
| PHPStan | `composer phpstan` | level max, zero errors | CI passed | PASS |
| Psalm | `composer psalm` | errorLevel 1, zero errors | CI passed; local serial analysis also passed | PASS |
| Complexity | `composer complexity` | §13 | 60 methods; 0 accepted breaches | PASS |
| Algorithmic cost | `kcode perf:audit` | no unaccepted findings | zero findings | PASS |
| Instruction gate | `kcode perf:cachegrind --json` | 1% per lane | exact lanes below | PASS |
| Unit and conformance tests | `kcode test` and configured suites | all pass | 304 / 1,005 tests / assertions | PASS |
| Coverage | `kcode test --coverage` and `kcode run phpunit --coverage-text --path-coverage` | §19.5 line and branch floors | 100.00% lines (187/187); 96.50% branches (138/143), Xdebug 3.4.5; runtime/test bytes unchanged since the measured revision 28399b4 | INCOMPLETE (recheck final revision) |
| Mutation | configured Infection command | MSI and covered MSI ≥ 80% | reported covered MSI 94%, 100% mutation code coverage; generated / directly killed / escaped / timeouts / errors: 161 / 151 / 9 / 1 / 0 | PASS (review anomalies separately) |
| Specification | `kcode spec:check` | zero failures/incomplete | 7 passed, 1 version warning | PASS |
| Examples | `kcode docs:examples:run` | no failed examples | 98 passed, 5 illustrative skipped | PASS |
| Secret scan and fail-closed | `kcode secret:scan`, `kcode test --group=fail-closed` | zero findings; all security rejection tests pass | CI passed; 7 / 35 tests / assertions | PASS |
| Ordinary dependency audits | configured `composer security` | no advisory | CI passed on both locks | PASS |
| SBOM | `kcode sbom` | zero unresolved requirements | 112 component(s) (1 runtime, 0 development, 111 toolchain), 207 dependency edge(s), 0 unresolved requirement(s) | PASS |
| G6 combined security | `kcode security:scan` | all selected providers complete, zero blocking findings | 4 of 6 complete; 2 isolated Composer reports unavailable | INCOMPLETE |

## Formal performance

Valgrind 3.24.0; PHP 8.4.28; baseline uses the same PHP version.
Uninstrumented steady-pass methodology and the tolerance of 1% remain unchanged.
No benchmark or baseline was updated in this review.

| Lane | Committed baseline | Measured instructions | Change | GC runs |
|---|---:|---:|---:|---|
| pipeline-process/opcache | 5,374,099 | 5,374,099 | +0.0000% | 0/0 |
| pipeline-process/jit | 3,670,440 | 3,670,440 | +0.0000% | 0/0 |
| pipeline-build/opcache | 3,399,492 | 3,399,492 | +0.0000% | 0/0 |
| pipeline-build/jit | 2,072,805 | 2,072,805 | +0.0000% | 0/0 |

## Owner-governed G6 (§24)

The maintainer approved the six-provider configuration and the medium blocking
policy under §24.3. Raw owner-configuration digest:
`3b44d1998528bec703bd675b424f8a381d21af92a55f6b84850d300dc727b630`; raw policy digest:
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`. The scan binds the clean candidate revision and source archive
digest `57bd0bee4370126d7af9c821b84ad1643632a73d7f7f1a70967d7df92a136883`. Normalized evidence SHA-256:
`685f9d825342577260951cb958fc2e2eabb71be639183ae62be02a527360e5fb`.

Gitleaks 8.30.1, OpenGrep 2.2.0 source and configuration checks, and Psalm
6.19.1 taint analysis each completed with zero findings. Psalm ran with
single-CPU affinity to avoid a platform IPC-socket restriction, with the
same pinned provider and configuration. No finding or scope was suppressed.

Both isolated Composer 2.11.4 audits returned no admissible report; a
separate exact-environment diagnostic reproduced cURL error 6, failure
to resolve the official Packagist host. The ordinary CI audits are recorded
separately and cannot replace the mandatory owner-governed reports. The
overall G6 verdict is INCOMPLETE; zero completed-provider findings does not
establish security admission.

## Remaining review

ADR-010 schedules four public exception constructors and the separation of codes 8510, 8511 and 8512 for 5.0.0. The existing exact inventory is unchanged. G5 full disposition and independent G3 remain open.

The CI result does not establish independent review of all C1–C5
documentation criteria (G2) or no P0 across the whole package (G3).
The reported mutation timeouts/errors remain visible, not counted as direct
kills in this record. Record and resolve their disposition, complete any
missing coverage evidence, and rerun the full owner-governed G6 on an
authorized runner that can reach the advisory source. No release or signed
tag should proceed until the applicable gates are satisfied.
