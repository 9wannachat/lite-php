---
name: api-contract-design
description: Define a compatible PHP or HTTP public contract.
---

# api-contract-design

## When to use

New public entry points or behavioral changes.

## When not to use

Internal refactors that preserve observable behavior.

## Required context

Caller expectations, input ranges, and error semantics.

## Workflow

Trace callers and define inputs, returns, and errors. Review migration needs and add contract examples.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Normal, boundary, and error behavior are covered.

## References

- [Task reference](../../docs/routing.md)
