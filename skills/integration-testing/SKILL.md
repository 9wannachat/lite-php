---
name: integration-testing
description: Verify real interactions between LitePHP components and services.
---

# integration-testing

## When to use

PDO, middleware composition, or cross-module behavior.

## When not to use

Pure isolated computations or browser journeys.

## Required context

Connection settings for a disposable target and expected integration boundaries.

## Workflow

Use isolated test data, run the real integration, and preserve outcomes per driver or service.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Temporary state is cleaned up and unavailable targets are reported.

## References

- [Task reference](../../docs/database.md)
