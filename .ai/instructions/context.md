# Context and token usage

Start with AGENTS.md and the current task. Search for entry points, consumers, and tests before reading large files. Load a relevant role and skill by name, then open individual references as needed. Review diffs with targeted surrounding code and reuse existing architecture references.

Avoid duplicate summaries, repeated agent calls, and parallel work with overlapping ownership. Keep reports short while preserving all approval conditions, security findings, test outcomes, and limitations.

Use .ai/context/ only for tasks that need persistent context. Store the task, approved scope, evidence paths, decisions, and outstanding checks in a task-specific file. Treat that file as working data and apply the [security rules](security.md).
