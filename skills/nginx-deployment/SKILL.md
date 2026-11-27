---
name: nginx-deployment
description: Validate Nginx routing and FastCGI mapping.
---

# nginx-deployment

## When to use

Nginx or its Docker web image changes.

## When not to use

Apache-only rewrite changes.

## Required context

Nginx config, document root, and PHP-FPM upstream.

## Workflow

Validate Nginx config and verify the expected front controller and private-path responses.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Only the expected public PHP entry point is served.

## References

- [Task reference](../../nginx.conf.example)
