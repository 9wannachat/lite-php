---
name: e2e-testing
description: Check externally visible behavior across a complete deployment.
---

# e2e-testing

## When to use

HTTP journeys and deployment changes.

## When not to use

Tests needing only a local class or function.

## Required context

Running disposable stack, expected statuses, and user-visible outcomes.

## Workflow

Exercise supported user flows and expected failures through public endpoints. Tear down resources created for the test.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Evidence identifies the stack and observed outcomes.

## References

- [Task reference](../../docs/deployment.md)
