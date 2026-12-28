# QD-V4103-COMPLIANCE: kariricode/processor-pipeline

**Status: INCOMPLETE — not admitted.** Release candidate 4.1.2, review on
2026-12-27. Measured revision: `697f85367c6980e7e82fd149ff5affd16e21d5ce`
([PR #29](https://github.com/KaririCode-PHP/processor-pipeline/pull/29),
[CI 52111000439](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/52111000439)).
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
| Coverage | `kcode test --coverage` and `kcode run phpunit --coverage-text --path-coverage` | §19.5 line and branch floors | 100.00% lines (187/187); 96.50% branches (138/143), full 304-test Xdebug 3.4.5 run on PHP 8.4.28 | PASS (measured predecessor) |
| Mutation | configured Infection command | MSI and covered MSI ≥ 80% | reported covered MSI 94%, 100% mutation code coverage; generated / directly killed / escaped / timeouts / errors: 161 / 151 / 9 / 1 / 0 | PASS (review anomalies separately) |
| Specification | `kcode spec:check` | zero failures/incomplete | 7 passed, 1 version warning | PASS |
| Examples | `kcode docs:examples:run` | no failed examples | 101 passed, 5 illustrative skipped | PASS (local documentation candidate) |
| Secret scan and fail-closed | `kcode secret:scan`, `kcode test --group=fail-closed` | zero findings; all security rejection tests pass | CI passed; 7 / 35 tests / assertions | PASS |
| Ordinary dependency audits | configured `composer security` | no advisory | CI passed on both locks | PASS |
| SBOM | `kcode sbom` | zero unresolved requirements | 112 component(s) (1 runtime, 0 development, 111 toolchain), 207 dependency edge(s), 0 unresolved requirement(s) | PASS |
| G6 combined security | `kcode security:scan` | all selected providers complete, zero blocking findings | six complete, zero findings; hosted independent verification passed | PASS (measured predecessor) |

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

The maintainer approved all six providers and the medium blocking policy.
Independent [owner-controlled hosted run 52112081411](https://github.com/KaririCode-PHP/devkit/actions/runs/52112081411)
bound the clean consumer revision `697f85367c6980e7e82fd149ff5affd16e21d5ce`
(tree `680f32282ccb52f26fcf02755f7da56db1190433`, archive SHA-256
`2f86ade50d8fbb972edc322405cc2fa78ca4f2854067e5eaddb7ec8bab629ffe`) to owner-control revision
`436c8ef5a44913debd2dbfc268f13c21a4e4b2e1` and manifest SHA-256
`3b5c9e91b0d5ef0c40b803949a73168b44d3c1e60be56438fe5249f59c214ba7`.
The approved relocated configuration's raw SHA-256 is
`b703af954518c72d69eab9cf33c8060a2964c374592fc427b7d09c12248dc71d`;
the raw policy SHA-256 is
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`.
The downloaded GitHub artifact SHA-256 is
`591556c8c929999006d80e9a08f9dc97fc6785c330a19c50e0d9a34b48009074`; normalized security evidence SHA-256:
`9f20cf4d5b5f006b1b513196958432ec005fa3930f83f9b3974ccc02f104774b`.

The artifact ZIP digest matches GitHub metadata; all embedded manifest hashes,
consumer source archive and both committed locks plus the provisioned toolchain
lock were independently recomputed. Composer 2.11.4 runtime and toolchain
audits, Gitleaks 8.30.1, OpenGrep 2.2.0 source and configuration, and Psalm
6.19.1 taint each completed with zero findings. Secret scan, secret self-test,
fail-closed (7 / 35 tests / assertions), scan and verification exits were all
zero, and the recomputed decision was `passed: true` with no reasons. No
fallback or scope suppression occurred. This supersedes the earlier local
network-blocked scan for this exact predecessor; the documentation follow-up
requires fresh revision-bound evidence.

## Documentation review

The documentation follow-up adds explicit, source-specific C1–C5 reference
information for 16 public API types: role, preconditions, thread safety, observable
effects, usage and relevant decision records. Existing cookbook material is
retained. New examples exercise real constructors, lookups, refusal
diagnostics and adapters; application-dependent fragments remain labelled.
No runtime statement changed. The independent reviewer must still determine
whether all domain-semantic member documentation satisfies §17.1.

## Default wait mutation follow-up

The onboarding successor's runtime was unchanged; its exact hosted run
[52146328761](https://github.com/KaririCode-PHP/processor-pipeline/actions/runs/52146328761)
reproduced 151 direct kills, nine escapes and one timeout. A test-only
follow-up now exercises the default retry wait at 1, 999 and 1000 ms. The
test intercepts the sleep boundary in a separate PHP process, without a
wall-clock timing assertion or any change to production code.

Local DevKit 1.14.0 on PHP 8.4.29, with the committed runtime and toolchain
locks, passed style, PHPStan, serial Psalm and all 308 tests / 1017
assertions. Infection generated 161 mutants: 157 direct kills, three
equivalent escapes, one timeout, no errors; covered MSI 98.14%, mutation
coverage 100%. The unchanged thresholds remain 80%. All six previously
escaped arithmetic mutations of the default wait conversion are now
directly killed.

The remaining equivalent mutants change the unused zero sentinel to
minus or plus one when no observer is attached, or call
`time_nanosleep(0, 0)` instead of returning immediately. The timeout is
the `ReturnRemoval` mutation of
`RetryingProcessor::process()` (the return of the inner processor,
mutation ID `ef5373da34a2d230158a1bc9ac4d4ec8` in this run): removing
that return makes the unconditional retry loop unable to terminate on
success. This is a timeout, not a direct test kill.

The follow-up does not transfer a predecessor's G6 receipt or claim
admission of the new revision. Fresh hosted CI and exact revision-bound
security evidence remain required.

## Remaining review

ADR-010 schedules four public exception constructors and the separation of codes 8510, 8511 and 8512 for 5.0.0. The existing exact inventory is unchanged. G5 full disposition and independent G3 remain open.

The CI result does not establish independent review of all C1–C5
documentation criteria (G2) or no P0 across the whole package (G3).
The reported mutation timeouts/errors remain visible, not counted as direct
kills in this record. Record and resolve their disposition, complete any
remaining coverage evidence and rerun the full owner-governed G6 for the
new documentation-bound revision. No release or signed
tag should proceed until the applicable gates are satisfied.
