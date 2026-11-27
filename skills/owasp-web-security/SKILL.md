---
name: owasp-web-security
description: Review web changes for common access and data-handling failures.
---

# owasp-web-security

## When to use

HTTP-facing browser, session, and data flows.

## When not to use

Offensive or out-of-scope testing.

## Required context

Affected endpoints, data flow, and intended access policy.

## Workflow

Inspect access decisions, input handling, response encoding, and logging. Verify expected grants and denials with safe tests.

## Constraints

Follow the approved scope and the [security rules](../../.ai/instructions/security.md).

## Quality checklist

- Every finding links to a control and a proposed correction.

## References

- [Task reference](../../docs/security.md)
