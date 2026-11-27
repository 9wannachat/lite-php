<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use RuntimeException;

final class BuildAssets
{
    public function __construct(private readonly string $root)
    {
    }

    public static function files(string $root): array
    {
        $sources = ['tools/frontend/build.mjs', 'tools/frontend/input.css', 'tools/frontend/package.json', 'tools/frontend/package-lock.json'];
        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/resources/views', \FilesystemIterator::SKIP_DOTS));
        foreach ($views as $file) {
            $path = substr($file->getPathname(), strlen($root) + 1);
            if ($file->isFile() && $file->getExtension() === 'php') {
                $sources[] = $path;
            }
        }

        sort($sources, SORT_STRING);
        $hashes = [];
        foreach ($sources as $source) {
            $file = $root . '/' . $source;
            if (realpath($file) !== $file || !is_file($file)) {
                throw new RuntimeException("Unsafe or missing frontend source: $source.");
            }
            $hashes[$source] = hash_file('sha256', $file);
        }

        return $hashes;
    }

    public function check(): array
    {
        $manifest = self::read($this->root . '/ASSETS.json');
        $sources = self::files($this->root);
        $recorded = $manifest['sources'] ?? [];
        if (!is_array($recorded)) {
            throw new RuntimeException('Invalid frontend source checksums in ASSETS.json.');
        }
        $changed = array_keys(array_diff_assoc($sources, $recorded) + array_diff_assoc($recorded, $sources));
        if ($changed !== []) {
            throw new RuntimeException('Stale frontend source: ' . implode(', ', $changed) . '. Run php lite assets:build.');
        }

        if (!is_array($manifest['files'] ?? null) || !is_array($manifest['versions'] ?? null)) {
            throw new RuntimeException('Invalid asset file or version inventory.');
        }
        foreach ($manifest['files'] as $relative => $hash) {
            $valid = preg_match('~^(?:public/assets/[a-z0-9-]+\.(?:css|js|svg|woff2)|licenses/assets/[a-z0-9-]+\.txt)$~D', $relative);
            if (!$valid || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
                throw new RuntimeException('Invalid asset inventory entry.');
            }
            $file = $this->root . '/' . $relative;
            if (realpath($file) !== $file || !is_file($file) || !hash_equals($hash, hash_file('sha256', $file))) {
                throw new RuntimeException("Invalid bundled asset $relative. Run php lite assets:build.");
            }
        }
        foreach (['app.css', 'app.js', 'alpine-csp.js', 'htmx.js', 'icons.svg', 'inter.woff2', 'noto-sans-thai.woff2'] as $name) {
            if (!isset($manifest['files']['public/assets/' . $name])) {
                throw new RuntimeException("Required frontend asset missing: $name.");
            }
        }
        foreach ($manifest['versions'] as $vendor => $version) {
            if (!is_array($version) || empty($version['version']) || empty($version['license'])
                || !is_string($version['notice'] ?? null) || !isset($manifest['files'][$version['notice']])) {
                throw new RuntimeException("Missing asset license notice for $vendor.");
            }
        }

        return $manifest;
    }

    public function build(): void
    {
        $tools = $this->root . '/tools/frontend';
        if (!is_file($tools . '/node_modules/@tailwindcss/cli/package.json')) {
            throw new RuntimeException('Frontend tools are missing. Review the lockfile and install locally with npm --prefix tools/frontend ci --ignore-scripts.');
        }
        foreach ([$tools . '/build.mjs', $this->root . '/ASSETS.json', $this->root . '/public/assets',
            $this->root . '/licenses/assets'] as $output) {
            $resolved = realpath($output);
            if (is_link($output) || ($resolved !== false && $resolved !== $output)) {
                throw new RuntimeException('Frontend build cannot follow symbolic links.');
            }
        }
        foreach ([$this->root . '/public/assets', $this->root . '/licenses/assets'] as $directory) {
            foreach (glob($directory . '/*', GLOB_NOSORT) ?: [] as $file) {
                if (is_link($file)) {
                    throw new RuntimeException('Frontend build cannot overwrite symbolic links.');
                }
            }
        }
        BuildProcess::run(['node', $tools . '/build.mjs'], $tools);
        $this->check();
    }

    public function watch(): void
    {
        $this->build();
        echo "Watching frontend sources. Press Ctrl-C to stop.\n";
        $previous = self::files($this->root);
        while (true) {
            sleep(1);
            $current = self::files($this->root);
            if ($current !== $previous) {
                $previous = $current;
                try {
                    $this->build();
                } catch (RuntimeException $error) {
                    fwrite(STDERR, $error->getMessage() . "\n");
                }
            }
        }
    }

    public static function read(string $path): array
    {
        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException("Missing or unsafe JSON file: $path.");
        }
        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException("Expected a JSON object: $path.");
        }

        return $data;
    }

    public static function encode(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }
}
