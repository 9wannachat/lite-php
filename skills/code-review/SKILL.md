---
name: code-review
description: Review a scoped diff for actionable defects.
---

# code-review

## When to use

Independent review after implementation.

## When not to use

Editing or implementing the proposed fix.

## Required context

Approved scope, diff, and verification evidence.

## Workflow

Inspect changed behavior with targeted surrounding context. Report defects with locations and skipped checks.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Findings identify concrete impact and affected code.

## References

- [Task reference](../../.ai/workflows/development.md)
