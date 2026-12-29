# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

Supported version: the latest 4.x release.

## Reporting a vulnerability

Report vulnerabilities privately to [security@kariricode.org](mailto:security@kariricode.org). Do not open a
public issue. Maintainers aim to acknowledge reports and document fixes when published.

## Threat model

kariricode/processor-pipeline runs processors chosen by a specification. It
does no I/O of its own; its exposure comes from the specifications it accepts,
the failures it reports and the waits it performs.

| Entry point | Threat | Control |
|---|---|---|
| Specifications built from external input (JSON, admin UI, tenant settings) | invoking code the operator did not intend | the registry is an allowlist; the builder rejects every malformed entry (ADR-003, ProcessorRegistry §16) |
| A processor that rejects input | later stages running on the rejected value | `ProcessorHandler` fails closed by default; collect-all mode is explicit (ADR-007) |
| Exception messages | user input or secrets reaching logs and responses | messages hold codes, stage indexes and class names only; caller values stay in `$context` (ADR-007). stage names omit the anonymous class path suffix. Use named classes to distinguish anonymous stages with the same prefix |
| Messages in a result collection | personal data reaching logs | documented practice: log identities, keys and counts, not messages (ProcessingResultCollection §21) |
| Retries with blocking waits | exhausting PHP-FPM workers | the policy bounds attempts; delays should stay capped (RetryingProcessor) |
| Rate-limit keys (IP addresses, tenant ids) | disclosure through errors | never copied into messages or context (RateLimitExceededException) |
| Serialized result collections | object injection on `unserialize()` | only between trusted processes, with `allowed_classes` (ProcessingResultCollection §21) |
| Dependencies and CI | supply-chain compromise | one runtime dependency (kariricode/contract, interfaces only); CI actions pinned by commit SHA; `composer audit` in `composer check`, and an SBOM from `composer sbom`, which CI runs (Spec V4.11.0 §32) |

## Verification level

The package declares OWASP ASVS 5.0 level 2 in `composer.json`
(`extra.kariricode.asvs`). The fail-closed behaviours above are tested in the
`fail-closed` group, run by `composer security`.

## Supply chain

- The one runtime dependency is `kariricode/contract` (shared interfaces).
- `composer.lock` and `devkit.lock` are committed. `composer security` audits the
  runtime and the toolchain, scans the tree for secrets and runs the fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build artifact.
- CI checks the SHA-256 of KaririCode DevKit before it runs and pins every action by its
  full commit SHA.
- Each release is a signed tag (Specification 4.11.0 §32.2).

## ASVS 5.0 requirement map

ASVS verifies applications, so each row names what the package does toward
a requirement and what stays with the application. Requirement texts:
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0).

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.3.2 no dynamic code from input | 1 | a specification can only name processors registered in the `ProcessorRegistry`, never a class or code | register only processors that are safe to run on any input | `ProcessorRegistryTest`, `ProcessorBuilderTest` |
| V2.2.1 positive input validation | 1 | the builder accepts only its grammar and rejects every other entry (8510, 8511) | validate the data the processors receive | `ProcessorBuilderTest` |
| V1.5.2 safe deserialization | 2 | — | unserialize a `ProcessingResultCollection` only from a trusted process, with `allowed_classes` | — |
| V2.4.1 anti-automation | 2 | `RateLimitedProcessor` applies any contract `RateLimiter` to a stage | choose keys and limits | `ResilienceDecoratorsTest` |
| V15.1.2 SBOM | 2 | one runtime dependency (kariricode/contract, interfaces only); `composer sbom` writes CycloneDX; the lock is committed | keep the application's own inventory | CI, `composer sbom` |
| V15.1.3, V15.2.2 resource-demanding functions | 2 | retry waits are documented as blocking; `RetryingProcessor` stops when its policy declines | cap delays and attempts, above all on PHP-FPM | `ResilienceDecoratorsTest` |
| V16.2.5 sensitive data in logs | 2 | exception messages hold codes, stage indexes and class names; caller values and rate-limit keys stay out | log identities, keys and counts from result collections, not messages | `ExceptionTest`, `ExceptionFamiliesTest` |
| V16.5.1 generic error messages | 2 | `PipelineExecutionException` does not copy the cause's message; the cause stays in `getPrevious()` | answer clients without exception messages | `ExceptionTest` |
| V16.5.2 degrade when a resource fails | 2 | `CircuitBreakerProcessor` and `RetryingProcessor` over the contract ports | configure the breaker and the policy | `ResilienceDecoratorsTest` |
| V16.5.3 fail closed | 2 | the pipeline stops at the first failing stage; `ProcessorHandler` rethrows unless `haltOnError: false` is passed | opt into collect-all mode only where later stages are safe on rejected values | group `fail-closed` (the handler), `PipelineTest` (the pipeline) |

## Risk-based remediation targets

For official supported releases, the maintainer applies these verified
severity-based targets (ASVS 5.0 V15.1.1). The targets are calendar days
from confirmed severity:

| Priority | Triage and remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; remediation within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

Specification §24.6 remains binding, including acknowledgement, confidential
handling, impact assessment, regression testing and coordinated disclosure.
Where another approved policy imposes a stricter deadline, that deadline
applies. A maintainer-approved exception must document the mitigating
controls, reason, responsible owner and an expiry date; an expired exception
requires renewed assessment. The target is a risk-based remediation
objective, not a guarantee or a waiver of a failing security gate.
