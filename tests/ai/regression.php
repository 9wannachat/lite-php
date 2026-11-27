<?php

declare(strict_types=1);

require __DIR__ . '/validate.php';

$root = sys_get_temp_dir() . '/litephp-ai-' . bin2hex(random_bytes(8));
if (!mkdir($root, 0700)) {
    throw new RuntimeException('Could not create isolated fixture.');
}

try {
    $fixtures = [
        'CLAUDE.md' => '@wrong.md',
        'AGENTS.md' => '[Broken](missing.md)',
        '.ai/instructions/engineering.md' => '- Keep changes focused.',
        '.ai/instructions/security.md' => '- Keep changes focused.',
        'skills/debugging/SKILL.md' => "---\nname: invalid\n---\n",
    ];
    foreach ($fixtures as $file => $content) {
        $directory = dirname("$root/$file");
        if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
            throw new RuntimeException('Could not create fixture directory.');
        }
        if (file_put_contents("$root/$file", $content) === false) {
            throw new RuntimeException('Could not write fixture.');
        }
    }

    $output = implode("\n", validateAiConfiguration($root));
    foreach (['CLAUDE.md: expected only the canonical instructions import', 'AGENTS.md: broken local link missing.md',
        '.ai/instructions/security.md: duplicate rule', 'skills/debugging/SKILL.md: invalid skill metadata',
        'skills/unit-testing/SKILL.md: required file missing', '.ai/agents/test.md: required file missing'] as $expected) {
        if (!str_contains($output, $expected)) {
            throw new RuntimeException("Expected fixture diagnostic: $expected");
        }
    }

    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/validate.php') . ' '
        . escapeshellarg($root) . ' 2>&1';
    exec($command, $lines, $code);
    if ($code !== 1 || !in_array('AGENTS.md: broken local link missing.md', $lines, true)) {
        throw new RuntimeException('Invalid configuration must report diagnostics and exit 1.');
    }
    fwrite(STDOUT, "AI validation regression checks passed.\n");
} finally {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }
    rmdir($root);
}
