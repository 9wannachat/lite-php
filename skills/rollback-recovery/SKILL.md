---
name: rollback-recovery
description: Recover a failed LitePHP deployment without discarding persistent data.
---

# rollback-recovery

## When to use

Partial deployment, failed migration, or an explicit rollback.

## When not to use

Normal release builds.

## Required context

Known-good release, verified backup, DB ledger, and maintenance plan.

## Workflow

Keep maintenance active, inspect the failure, restore the required files or data with approval, then verify before retry.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Recovery retains sessions, uploads, and app data except where restoration explicitly requires otherwise.

## References

- [Task reference](../../docs/releases.md)
