---
name: deployment-packaging
description: Package only approved runtime files into a clean LitePHP release.
---

# deployment-packaging

## When to use

Build profile, ZIP output, and include rules.

## When not to use

Direct deployments without packaging changes.

## Required context

Runtime allowlist, assets manifest, and safe output path.

## Workflow

Check existing assets and use dry-run before packaging. Inspect and verify the final directory or optional ZIP.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Development files and private state are absent from the package.

## References

- [Task reference](../../docs/releases.md)
