---
name: regression-testing
description: Create a stable check that exposes a known behavioral defect.
---

# regression-testing

## When to use

Bug fixes with reproducible behavior.

## When not to use

New features without a prior failure.

## Required context

Original failure, expected result, and normal entry point.

## Workflow

Write the narrowest check that fails for the reported behavior. Verify that it passes with the fix.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- The check would detect the original defect again.

## References

- [Task reference](../../tests/run.php)
