---
name: asset-cache-busting
description: Verify logical asset paths and content-based cache invalidation.
---

# asset-cache-busting

## When to use

Build hashes, asset references, and asset retention.

## When not to use

Application-only changes with identical browser assets.

## Required context

Built manifest, CSS references, prior versions, and base path.

## Workflow

Build the candidate, check changed and unchanged URLs, then retain still-referenced previous files through cutover.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Changed asset bytes produce a new URL while unchanged assets preserve their URLs.

## References

- [Task reference](../../docs/releases.md)
