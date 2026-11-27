---
name: migration-safety
description: Review migration operations for automatic or operator-controlled execution.
---

# migration-safety

## When to use

Reviewing schema safety, approval hashes, and recovery plans.

## When not to use

Application code without schema changes.

## Required context

Migration declaration, lock behavior, driver, and recovery evidence.

## Workflow

Classify the declared operations, compare pinned hashes, and keep destructive work in the approved manual path.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Automatic execution rejects destructive or unapproved operations.

## References

- [Task reference](../../docs/migrations.md)
