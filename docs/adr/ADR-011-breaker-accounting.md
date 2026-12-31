# ADR-011 — Count failures at the breaker boundary

**Status:** Proposed clarification of ADR-008
**Date:** 2026-12-29

## Context

Retry wraps the circuit breaker, which wraps the rate limiter.

## Decision

Count each failed attempt visible to the breaker, including a denial by the
inner rate limiter. Keep the existing order and contract ports.

## Consequences

Repeated denials can open the circuit even if the processor never runs.
Breaker failures therefore do not measure downstream processor failures alone.
