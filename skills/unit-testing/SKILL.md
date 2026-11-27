---
name: unit-testing
description: Exercise isolated PHP behavior with the native runner.
---

# unit-testing

## When to use

Deterministic functions and small framework components.

## When not to use

Behavior requiring a real server or database engine.

## Required context

Public behavior, boundaries, and existing native checks.

## Workflow

Add a focused named check with explicit assertions and cleanup where needed.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Tests run without order dependencies.

## References

- [Task reference](../../tests/run.php)
