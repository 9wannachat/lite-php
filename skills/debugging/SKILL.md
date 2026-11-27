---
name: debugging
description: Isolate a defect through observations and a minimal repro.
---

# debugging

## When to use

Unexpected application behavior.

## When not to use

Planned features without a defect.

## Required context

Failure signal, environment, and affected entry point.

## Workflow

Reproduce benign failure, narrow the responsible layer, and verify competing explanations before proposing a fix.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- The root cause is supported by reproducible evidence.

## References

- [Task reference](../../docs/architecture.md)
