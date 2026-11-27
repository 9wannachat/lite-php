---
name: php-framework-development
description: Implement a change across LitePHP runtime entry points.
---

# php-framework-development

## When to use

Runtime features and fixes.

## When not to use

Deployment-only or prose-only changes.

## Required context

Affected entry point, consumers, and existing tests.

## Workflow

Trace the public entry point through core and app. Reuse the existing abstraction, then verify older inputs and failure paths.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- The change is exercised through its normal entry point.

## References

- [Task reference](../../docs/architecture.md)
