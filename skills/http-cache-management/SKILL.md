---
name: http-cache-management
description: Set release-aware HTTP caching and review privacy boundaries.
---

# http-cache-management

## When to use

Cache headers, CDN or service worker integration, and HTML revalidation.

## When not to use

Pure backend operations without HTTP output.

## Required context

Response sensitivity, authentication signals, and immutable asset mapping.

## Workflow

Compare anonymous, session, and authenticated responses. Verify immutable caching applies only to hashed static files.

## Constraints

Follow the [security rules](../../.ai/instructions/security.md) and the approved deployment scope.

## Quality checklist

- Private responses are no-store and public HTML revalidates.

## References

- [Task reference](../../docs/releases.md)
