---
name: frontend-security
description: Review the browser trust boundary in LitePHP.
---

# frontend-security

## When to use

Changes involving UI props, HTML fragments, CSP, and request handling.

## When not to use

Offensive testing or changes with no browser surface.

## Required context

Renderer schemas, scripts, CSP, and mutation routes.

## Workflow

Trace values to their rendering context. Verify same-origin HTMX, CSRF, and inert text rendering.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- User text remains text and rejected mutations leave state untouched.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
- [Related skill](../php-security/SKILL.md)
