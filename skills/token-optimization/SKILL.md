---
name: token-optimization
description: Limit context to evidence needed for the current decision.
---

# token-optimization

## When to use

Broad searches, large diffs, and multi-step work.

## When not to use

Reducing essential security, approval, or test evidence.

## Required context

Current task, affected paths, and loaded references.

## Workflow

Search first, narrow reads, reuse references, and remove redundant handoff text.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Necessary evidence is preserved and unrelated context stays unloaded.

## References

- [Task reference](../../.ai/instructions/context.md)
