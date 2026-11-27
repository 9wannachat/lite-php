<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 2);
$output = $argv[1] ?? $root . '/dist/litephp-1.1.0.zip';

try {
    if (!class_exists(ZipArchive::class) || count($argv) > 2 || !str_ends_with($output, '.zip')) {
        throw new RuntimeException('Usage: php tools/release/build.php [output.zip] (requires PHP Zip).');
    }
    $directory = dirname($output);
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create the output directory.');
    }
    if (file_exists($output) || is_link($output)) {
        throw new RuntimeException('The output ZIP already exists. Choose a new path.');
    }

    $manifest = json_decode(file_get_contents($root . '/ASSETS.json'), true, flags: JSON_THROW_ON_ERROR);
    $files = [
        'bootstrap.php', 'nginx.conf.example', 'README.md', 'README.th.md', 'CHANGELOG.md', 'CHANGELOG.th.md',
        'ASSETS.json', 'public/index.php', 'public/.htaccess', 'resources/notes.sql', 'storage/.gitkeep',
    ];
    foreach ($manifest['files'] as $file => $sha256) {
        if (!preg_match('~^(?:public/assets/[a-z0-9-]+\.(?:css|js|svg|woff2)|licenses/assets/[a-z0-9-]+\.txt)$~D', $file)
            || !is_file("$root/$file") || !hash_equals($sha256, hash_file('sha256', "$root/$file"))) {
            throw new RuntimeException("Asset integrity check failed for $file.");
        }
        $files[] = $file;
    }
    foreach (['app', 'config', 'core', 'routes', 'resources/views'] as $prefix) {
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$prefix", FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $entry) {
            $relative = substr($entry->getPathname(), strlen($root) + 1);
            if (!preg_match('~^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\.php$~D', $relative)) {
                continue;
            }
            $files[] = $relative;
        }
    }
    sort($files, SORT_STRING);
    $sourceFiles = array_combine($files, $files);
    $sourceFiles['README.md'] = 'tools/release/README.md';
    $sourceFiles['README.th.md'] = 'tools/release/README.th.md';

    $temporary = tempnam($directory, '.litephp-release-');
    if ($temporary === false) {
        throw new RuntimeException('Cannot create a temporary ZIP.');
    }
    try {
        $zip = new ZipArchive();
        if ($zip->open($temporary, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot open the temporary ZIP.');
        }
        foreach ($sourceFiles as $file => $source) {
            $path = "$root/$source";
            if (realpath($path) !== $path || !is_file($path) || !$zip->addFile($path, $file)
                || !$zip->setMtimeName($file, 946684800)) {
                throw new RuntimeException("Cannot package $file.");
            }
        }
        if (!$zip->close() || !link($temporary, $output)) {
            throw new RuntimeException('Could not publish the generated ZIP.');
        }
    } finally {
        unlink($temporary);
    }

    echo $output, "\nSHA-256 ", hash_file('sha256', $output), "\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
