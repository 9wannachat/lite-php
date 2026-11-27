# Development workflow

1. **Analyze.** Inspect entry points, docs, affected code and consumers, tests, likely root cause, compatibility, security, and performance. Read only during this phase.
2. **Propose.** State the problem, root cause, approach, architectural impact, file list, API changes, security, compatibility, tests, and acceptance criteria.
3. **User confirmation.** Stop before editing. Proceed only on explicit approval for this proposal. If scope changes materially, repeat analysis and proposal and obtain fresh approval. Questions and suggestions count as discussion.
4. **Skill selection.** Open only the relevant entries from the [skill catalog](../../skills/README.md).
5. **Agent assignment.** The orchestrator chooses roles from the [role catalog](../agents/README.md), coordinates file ownership, and records handoffs. Parallelize independent tasks only. Use sequential role passes wherever native subagents or independent parallel work are unavailable.
6. **Implement.** Make focused changes within approved scope using the [engineering rules](../instructions/engineering.md).
7. **Test.** Run PHP syntax validation, php tests/run.php, and targeted integration, regression, security, and deployment checks. For AI infrastructure changes also run php tests/ai/validate.php and php tests/ai/regression.php.
8. **Security review.** Use the [security rules](../instructions/security.md). Inspect affected trust boundaries and record evidence or why a check is inapplicable.
9. **Code review.** Review the diff read-only against acceptance criteria. Use an independent reviewer when possible and a distinct review pass otherwise.
10. **Document.** Update affected examples and public documentation, then verify links and examples.
11. **Report.** Give results and affected files, key decisions, limitations, and risks. Disclose unavailable tests and review modes. Tie completion to acceptance evidence.

| Task area | Typical roles |
|---|---|
| Router | Backend, architecture review, test |
| Database | Backend, security, test focusing on integration, code review |
| Authentication | Backend, security, test, code review |
| Apache or Nginx | Deployment, security, E2E |
| Frontend example | Frontend/UX, E2E, code review |
| Release | Architecture review, security, test, documentation |
