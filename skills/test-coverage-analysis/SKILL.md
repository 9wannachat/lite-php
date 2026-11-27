---
name: test-coverage-analysis
description: Map observable behavior to the native test suite.
---

# test-coverage-analysis

## When to use

Reviewing coverage gaps in a component or release.

## When not to use

Claiming numeric coverage without measurement.

## Required context

Public contracts, tests, and changed paths.

## Workflow

Trace normal, boundary, and error behaviors to named tests. Prioritize missing checks by impact.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Gaps and any measured results are distinguishable.

## References

- [Task reference](../../tests/framework.php)
