---
name: performance-profiling
description: Compare framework performance under controlled conditions.
---

# performance-profiling

## When to use

Suspected regressions in latency, memory, or throughput.

## When not to use

Speculative optimization without a reproducible workload.

## Required context

Baseline commit, sample workload, and PHP settings.

## Workflow

Run comparable samples, isolate major costs, and repeat the experiment after the proposed change.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Results report workload, settings, and observed variance.

## References

- [Task reference](../../docs/architecture.md)
