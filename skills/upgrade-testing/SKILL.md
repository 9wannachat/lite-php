---
name: upgrade-testing
description: Verify release transitions and failure recovery with test deployments.
---

# upgrade-testing

## When to use

Release marker detection, migrations, or upgrade lock changes.

## When not to use

Unrelated runtime-only features.

## Required context

Two releases, isolated storage, database fixture, and expected marker.

## Workflow

Exercise successful, concurrent, incomplete, and failed upgrades. Inspect the installed marker and persistent data.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Only a fully verified release is recorded as installed.

## References

- [Task reference](../../docs/releases.md)
