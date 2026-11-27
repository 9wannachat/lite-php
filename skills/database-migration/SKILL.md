---
name: database-migration
description: Plan and validate declarative schema changes across LitePHP databases.
---

# database-migration

## When to use

Schema additions and database upgrades.

## When not to use

Changes to ordinary queries without schema changes.

## Required context

Migration ID, engine capability, current migration ledger, and disposable database.

## Workflow

Create a new declaration, preserve applied checksums, and run the driver-specific up and down checks.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Applied checksums are intact and batch history is recorded.

## References

- [Task reference](../../docs/migrations.md)
