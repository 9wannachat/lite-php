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
    if ($entries !== ['.', '..', '.htaccess', 'assets', 'index.php']) {
        throw new RuntimeException('Unexpected files under public/.');
    }
    foreach (['index.php', '.htaccess'] as $entry) {
        if (!is_file("$public/$entry") || is_link("$public/$entry")) {
            throw new RuntimeException("Expected a regular public/$entry file.");
        }
    }
});

$test('Public assets and license notices match the release manifest', static function () use ($root): void {
    $manifest = json_decode(file_get_contents("$root/ASSETS.json"), true, flags: JSON_THROW_ON_ERROR);
    foreach ($manifest['versions'] as $vendor => $metadata) {
        if (empty($metadata['version']) || empty($metadata['license'])
            || !isset($manifest['files'][$metadata['notice']])) {
            throw new RuntimeException("Incomplete asset metadata for $vendor.");
        }
    }
    $expected = ['.', '..'];
    foreach ($manifest['files'] as $path => $hash) {
        if (!preg_match('~^(?:public/assets/[a-z0-9-]+\.(?:css|js|svg|woff2)|licenses/assets/[a-z0-9-]+\.txt)$~D', $path)
            || realpath("$root/$path") !== "$root/$path" || !is_file("$root/$path")
            || !hash_equals($hash, hash_file('sha256', "$root/$path"))) {
            throw new RuntimeException("Asset checksum or path mismatch: $path.");
        }
        if (str_starts_with($path, 'public/assets/')) {
            $expected[] = basename($path);
        }
    }
    sort($expected);
    if (is_link("$root/public/assets") || scandir("$root/public/assets") !== $expected) {
        throw new RuntimeException('Unexpected files under public/assets.');
    }
});
