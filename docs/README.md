# ProcessorPipeline — Documentation Index

The index of the specification, the decisions and the quality records behind the package.

## Specification

- [SPEC-001: Technical Specification](spec/SPEC-001-processor-pipeline.md) — types, algorithms, ARFA compliance matrix, measured quality gates, migration

## Architecture Decision Records

| ADR | Decision | Status |
|-----|----------|--------|
| [ADR-001](adr/ADR-001-immutable-pipeline.md) | Pipelines are immutable (`withProcessor()`) | Accepted |
| [ADR-002](adr/ADR-002-context-based-registry.md) | Two-level registry (context → name) | Accepted — amended 2026-09-29 |
| [ADR-003](adr/ADR-003-processor-specification-format.md) | Specification format; fail-closed parsing | Accepted — amended 2026-09-29 |
| [ADR-004](adr/ADR-004-contract-compatibility.md) | Compatibility with kariricode/contract; which interfaces are (not) implemented | Accepted |
| [ADR-005](adr/ADR-005-configuration-isolation.md) | Configured entries use a clone of the registered prototype | Accepted |
| [ADR-006](adr/ADR-006-observability-model.md) | Observer metrics, decorator attribution, failure chaining | Accepted |
| [ADR-007](adr/ADR-007-exception-model-and-fail-closed-defaults.md) | Contract exception families, codes 8500–8599, messages without caller values, fail-closed handler | Accepted |
| [ADR-008](adr/ADR-008-resilience-decorators-over-contract-ports.md) | Circuit breaker, rate limit and retry as decorators over kariricode/contract ports | Accepted |
| [ADR-009](adr/ADR-009-toolchain-through-kcode.md) | Toolchain through KaririCode Devkit with the root configs | Accepted |
| [ADR-010](adr/ADR-010-specification-4-8-1.md) | Specification 4.8.1: the family of who fixes a failure, typed data, explained overrides, instruction lanes for the request path | Accepted |

The package overview and usage guide is the root [README](../README.md).

## Quality

- [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) — gate results of 4.1.2 against Specification 4.11.0
- [QD-V4103-COMPLIANCE](quality/QD-V4103-COMPLIANCE.md) — gates and measured values of 4.1.2
- [DevKit 1.14.0 baseline](quality/DEVKIT-1140-BASELINE.md) — the instruction counts measured when the toolchain changed
- [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) — gates and measured values of 4.1.0 (Specification 4.8.1)
- [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) — gates and measured values of 4.0.0 (Specification 4.6.0)
- [QD-V433-COMPLIANCE](quality/QD-V433-COMPLIANCE.md) — gates and measured values of 3.x (Specification 4.3.3)
- [SECURITY.md](../SECURITY.md) — threat model and reporting
- [CHANGELOG.md](../CHANGELOG.md)
