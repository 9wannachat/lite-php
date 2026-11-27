---
name: browser-e2e
description: Exercise LitePHP UI through browser-visible workflows.
---

# browser-e2e

## When to use

Form submission, keyboard behavior, HTMX, and SSR fallback.

## When not to use

Isolated PHP functions.

## Required context

Disposable server, browser, and expected results.

## Workflow

Run the browser suite. Check real network statuses, user feedback, and console output.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- Interactions pass with local assets and the intended browser security controls.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
- [Related skill](../e2e-testing/SKILL.md)
