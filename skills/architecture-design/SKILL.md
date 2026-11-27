---
name: architecture-design
description: Evaluate module boundaries and dependency direction.
---

# architecture-design

## When to use

Changes spanning modules or introducing contracts.

## When not to use

Local implementation edits with stable boundaries.

## Required context

Current module graph, callers, and changed dependencies.

## Workflow

Compare concrete options against existing boundaries. Identify ownership, migration, and failure handling before proposing changes.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Proposed module dependencies are acyclic and compatibility impact is explicit.

## References

- [Task reference](../../docs/architecture.md)
