---
name: tailwind-css
description: Maintain the bundled Tailwind and daisyUI styles.
---

# tailwind-css

## When to use

Utility coverage, custom themes, and asset rebuilds.

## When not to use

Changes to PHP behavior without visual impact.

## Required context

Existing class sources, input stylesheet, lockfile, and manifest.

## Workflow

Use built-in tokens, add static utility sources when needed, and run the asset build.

## Constraints

Reuse approved components and design tokens. Follow the [development workflow](../../.ai/workflows/development.md) for additions.

## Quality checklist

- The precompiled CSS and manifest match the approved sources.

## References

- [LitePHP frontend guide](../../docs/frontend.md)
