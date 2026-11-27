---
name: php-security
description: Review PHP-specific security controls and defaults.
---

# php-security

## When to use

Filesystem, sessions, uploads, templates, or PDO changes.

## When not to use

General dependency inventory or design-only work.

## Required context

Affected PHP code, PHP configuration, and extension requirements.

## Workflow

Check native API usage and extension failure modes. Verify conservative behavior with inert inputs.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Unsafe inputs fail predictably and sensitive data stays private.

## References

- [Task reference](../../docs/security.md)
