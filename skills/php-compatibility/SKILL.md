---
name: php-compatibility
description: Validate PHP 8.2 and documented extension behavior.
---

# php-compatibility

## When to use

New syntax, native APIs, and extension use.

## When not to use

Documentation-only changes without runnable examples.

## Required context

Supported PHP versions, changed files, and needed extensions.

## Workflow

Lint and test on PHP 8.2, then check extension-dependent code under representative configurations.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Actual versions and unavailable configurations are recorded.

## References

- [Task reference](../../docs/installation.md)
