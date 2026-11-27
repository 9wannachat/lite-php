---
name: ui-components
description: Reuse or extend the validated PHP component API.
---

# ui-components

## When to use

Component props, markup, and safe composition.

## When not to use

A visual change achievable with an existing component and tokens.

## Required context

Component schema, template, callers, and accessible state.

## Workflow

Reuse the closest renderer. Propose distinct APIs or props only for a proven gap and test validation plus escaping.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- The renderer exposes no arbitrary HTML or event attributes.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
- [Related skill](../frontend-ux/SKILL.md)
