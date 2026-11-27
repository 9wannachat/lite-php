---
name: apache-deployment
description: Validate Apache routing and public directory isolation.
---

# apache-deployment

## When to use

Apache virtual hosts or rewrite changes.

## When not to use

Nginx-only configuration.

## Required context

Document root, PHP handler, rewrite modules, and disposable host.

## Workflow

Validate Apache config, exercise route rewriting, then check public and private paths with safe requests.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Public route and bootstrap-isolation results are recorded.

## References

- [Task reference](../../docs/deployment.md)
