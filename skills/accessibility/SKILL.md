---
name: accessibility
description: Verify accessibility for LitePHP UI interactions.
---

# accessibility

## When to use

New controls, overlays, form feedback, and navigation.

## When not to use

Changes with no rendered behavior.

## Required context

Semantic markup, state transitions, and labels.

## Workflow

Verify keyboard order, visible focus, names, contrast, and dialog focus return. Use automated checks with manual interaction.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- Inputs are labeled, errors are associated, and overlays return focus.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
- [Related skill](../frontend-ux/SKILL.md)
