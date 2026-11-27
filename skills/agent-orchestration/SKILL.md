---
name: agent-orchestration
description: Coordinate ownership and reviews across logical roles.
---

# agent-orchestration

## When to use

Work requiring independent implementation and review passes.

## When not to use

Simple tasks where delegation adds no value.

## Required context

Approved scope, file ownership, capabilities, and acceptance criteria.

## Workflow

Assign only needed roles. Parallelize independent work and use sequential passes otherwise. Reconcile evidence centrally.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Overlapping write scopes are resolved and review coverage is recorded.

## References

- [Task reference](../../.ai/agents/README.md)
