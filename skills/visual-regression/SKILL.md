---
name: visual-regression
description: Compare LitePHP gallery screenshots with reviewed baselines.
---

# visual-regression

## When to use

CSS, token, component, and responsive changes.

## When not to use

Backend-only changes.

## Required context

Pinned browser, platform baseline, theme, viewport, and expected changes.

## Workflow

Run the visual suite. Review differences before updating approved baselines.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- Both themes match reviewed baselines for all supported viewport tiers.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
- [Related skill](../e2e-testing/SKILL.md)
