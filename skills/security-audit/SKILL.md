---
name: security-audit
description: Audit changed LitePHP trust boundaries defensively.
---

# security-audit

## When to use

Changes to externally reachable or privileged behavior.

## When not to use

Offensive workflows or exploit development.

## Required context

Changed diff, trust boundaries, and approved defensive scope.

## Workflow

Review controls and configurations. Confirm safe behavior with inert test data and record concrete mitigations.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Findings cite affected code and residual risk.

## References

- [Task reference](../../.ai/instructions/security.md)
