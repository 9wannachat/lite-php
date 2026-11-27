<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$test('Required project directories exist', static function () use ($root): void {
    $directories = ['core', 'app', 'config', 'routes', 'resources', 'storage', 'public', 'cli', 'tests', 'docs'];

    foreach ($directories as $directory) {
        if (!is_dir("$root/$directory")) {
            throw new RuntimeException("Missing directory $directory.");
        }
    }
});

$test('Public directory contains only intended entry files', static function () use ($root): void {
    $public = "$root/public";
    if (!is_dir($public) || is_link($public)) {
        throw new RuntimeException('Expected a real public directory.');
    }

    $entries = scandir($public);
    if ($entries !== ['.', '..', '.htaccess', 'index.php']) {
        throw new RuntimeException('Unexpected files under public/.');
    }
    foreach (['index.php', '.htaccess'] as $entry) {
        if (!is_file("$public/$entry") || is_link("$public/$entry")) {
            throw new RuntimeException("Expected a regular public/$entry file.");
        }
    }
});
