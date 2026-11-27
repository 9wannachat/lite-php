# AI-assisted development

[ภาษาไทย](th/ai-development.md)

Open [AGENTS.md](../AGENTS.md) from the repository root. It points to the shared rules and approval workflow. Use the [platform adapters](../.ai/adapters/README.md) to discover how your client loads instructions. If it has no native subagents, perform the relevant role passes sequentially.

The [role catalog](../.ai/agents/README.md) describes ownership for each stage. The [skill catalog](../skills/README.md) lists portable SKILL.md files. Load only the relevant entries. Use [context guidance](../.ai/instructions/context.md) when the task needs to resume in a later session.

Run the development-only checks with PHP 8.2+.

    php tests/ai/validate.php
    php tests/ai/regression.php

The validator checks required files, metadata, local links, adapter references, workflow order, and repeated rule lines. A read-only review checks meaning, including contradictory policy, overlapping role responsibilities, and whether actual client behavior matches the adapter. Keep secrets and external skill content subject to the [security rules](../.ai/instructions/security.md).
