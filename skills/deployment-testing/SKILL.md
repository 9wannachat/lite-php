---
name: deployment-testing
description: Run smoke checks for Docker and copy-based installs.
---

# deployment-testing

## When to use

Release and deployment changes.

## When not to use

Code-only changes with no deployment impact.

## Required context

Target variant, configuration, and disposable stack.

## Workflow

Check app startup, route responses, private-file isolation, and storage permissions. Remove temporary services when finished.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Each tested variant has reproducible acceptance evidence.

## References

- [Task reference](../../docs/deployment.md)
