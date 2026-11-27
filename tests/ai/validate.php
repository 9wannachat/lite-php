<?php

declare(strict_types=1);

function validateAiConfiguration(string $root): array
{
    $roles = ['orchestrator', 'php-backend', 'architecture-review', 'test', 'e2e', 'security',
        'code-review', 'frontend-ux', 'devops', 'performance', 'documentation'];
    $skills = ['php-framework-development', 'architecture-design', 'api-contract-design', 'code-review', 'debugging',
        'unit-testing', 'integration-testing', 'e2e-testing', 'regression-testing', 'test-coverage-analysis',
        'security-audit', 'owasp-web-security', 'php-security', 'dependency-audit',
        'apache-deployment', 'nginx-deployment', 'deployment-testing', 'performance-profiling', 'php-compatibility',
        'token-optimization', 'context-management', 'skill-authoring', 'agent-orchestration', 'documentation', 'frontend-ux',
        'frontend-development', 'tailwind-css', 'ui-components', 'design-system', 'responsive-design', 'accessibility',
        'frontend-security', 'visual-regression', 'browser-e2e', 'ux-review',
        'release-management', 'deployment-packaging', 'database-migration', 'migration-safety', 'asset-cache-busting',
        'http-cache-management', 'upgrade-testing', 'rollback-recovery'];
    $adapters = ['codex', 'claude-code', 'cursor', 'github-copilot', 'manual'];
    $rules = ['.ai/instructions/engineering.md', '.ai/instructions/security.md',
        '.ai/instructions/context.md', '.ai/workflows/development.md'];
    $required = ['AGENTS.md', 'CLAUDE.md', '.github/copilot-instructions.md', 'README.md', 'README.th.md',
        'docs/ai-development.md', 'docs/th/ai-development.md', '.ai/adapters/README.md', '.ai/agents/README.md',
        'skills/README.md', ...$rules];
    foreach ($roles as $role) {
        $required[] = ".ai/agents/$role.md";
    }
    foreach ($skills as $skill) {
        $required[] = "skills/$skill/SKILL.md";
    }
    foreach ($adapters as $adapter) {
        $required[] = ".ai/adapters/$adapter.md";
    }

    $errors = [];
    if (!is_dir($root) || realpath($root) === false) {
        return ['Invalid repository directory.'];
    }
    $root = realpath($root);
    foreach (glob($root . '/docs/*.md') ?: [] as $path) {
        $required[] = 'docs/' . basename($path);
    }
    foreach (glob($root . '/docs/th/*.md') ?: [] as $path) {
        $required[] = 'docs/th/' . basename($path);
    }

    $documents = [];
    foreach (array_unique($required) as $file) {
        $path = realpath($root . '/' . $file);
        if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            $errors[] = "$file: required file missing or outside repository";
            continue;
        }
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            $errors[] = "$file: expected nonempty content";
            continue;
        }
        $documents[$file] = str_replace("\r\n", "\n", $content);
    }

    foreach ($documents as $file => $content) {
        preg_match_all('~\]\(([^()\s]+)\)~', $content, $links);
        foreach ($links[1] as $link) {
            if (preg_match('~^(?:https?://|mailto:|#)~i', $link) === 1) {
                continue;
            }
            $local = rawurldecode(explode('#', $link, 2)[0]);
            $destination = $local === '' || str_contains($local, "\0") ? false
                : realpath($root . '/' . dirname($file) . '/' . $local);
            if ($destination === false || !str_starts_with($destination, $root . DIRECTORY_SEPARATOR) || !is_file($destination)) {
                $errors[] = "$file: broken local link $link";
            }
        }
    }

    $check = static function (string $file, string $part) use (&$errors, $documents): void {
        if (isset($documents[$file]) && !str_contains($documents[$file], $part)) {
            $errors[] = "$file: missing expected content $part";
        }
    };
    foreach ($roles as $role) {
        $check('.ai/agents/README.md', "]($role.md)");
        foreach (['Scope', 'Responsibilities', 'Constraints'] as $section) {
            $check(".ai/agents/$role.md", "\n## $section\n\n");
        }
    }
    foreach ($skills as $skill) {
        $file = "skills/$skill/SKILL.md";
        $check('skills/README.md', "]($skill/SKILL.md)");
        if (isset($documents[$file]) && preg_match('/\A---\nname: ' . preg_quote($skill, '/')
            . '\ndescription: [^ \t\n][^\n]+\n---\n/', $documents[$file]) !== 1) {
            $errors[] = "$file: invalid skill metadata";
        }
        foreach (['When to use', 'When not to use', 'Required context', 'Workflow', 'Constraints',
            'Quality checklist', 'References'] as $section) {
            $check($file, "\n## $section\n\n");
        }
        if (isset($documents[$file]) && preg_match('/\n## References\n\n- \[[^\]\n]+\]\([^\s)]+\)/', $documents[$file]) !== 1) {
            $errors[] = "$file: missing linked skill reference";
        }
    }

    foreach ($adapters as $adapter) {
        $check('.ai/adapters/README.md', "]($adapter.md)");
        $check(".ai/adapters/$adapter.md", '](../../AGENTS.md)');
    }
    if (isset($documents['CLAUDE.md']) && trim($documents['CLAUDE.md']) !== '@AGENTS.md') {
        $errors[] = 'CLAUDE.md: expected only the canonical instructions import';
    }
    $check('.github/copilot-instructions.md', '](../AGENTS.md)');
    foreach ($rules as $rule) {
        $check('AGENTS.md', '](' . $rule . ')');
    }

    $approval = '.ai/workflows/development.md';
    $previous = -1;
    foreach (['Analyze', 'Propose', 'User confirmation', 'Skill selection', 'Agent assignment', 'Implement', 'Test',
        'Security review', 'Code review', 'Document', 'Report'] as $step) {
        if (!isset($documents[$approval])) {
            break;
        }
        $position = strpos($documents[$approval], "**$step.**");
        if ($position === false || $position <= $previous) {
            $errors[] = "$approval: missing or out-of-order workflow step $step";
            continue;
        }
        $previous = $position;
    }
    $check($approval, 'Proceed only on explicit approval for this proposal.');

    $seen = [];
    foreach ($rules as $file) {
        foreach (explode("\n", $documents[$file] ?? '') as $line) {
            if (!preg_match('/^(?:- |\d+\. )(.+)$/', $line, $match)) {
                continue;
            }
            $rule = strtolower(preg_replace('/\s+/', ' ', trim($match[1])));
            if (isset($seen[$rule])) {
                $errors[] = "$file: duplicate rule also in {$seen[$rule]}";
            }
            $seen[$rule] = $file;
        }
    }
    return $errors;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }
    $errors = validateAiConfiguration($argv[1] ?? dirname(__DIR__, 2));
    if ($errors !== []) {
        fwrite(STDERR, implode("\n", $errors) . "\n");
        exit(1);
    }
    fwrite(STDOUT, "AI configuration passed structural validation.\n");
}
