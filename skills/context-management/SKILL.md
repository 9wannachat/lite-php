---
name: context-management
description: Maintain scoped context for work that must resume later.
---

# context-management

## When to use

Tasks needing persistent work across sessions.

## When not to use

Short work that can finish in the current session.

## Required context

Approved scope, evidence paths, decisions, and unresolved checks.

## Workflow

Capture only continuation-critical facts and update after scope changes. Keep sensitive data out of context.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- A later session can resume without rediscovering the full task.

## References

- [Task reference](../../.ai/instructions/context.md)
