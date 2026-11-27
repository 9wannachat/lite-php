<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class ReleaseFiles
{
    private const BASE = [
        'bootstrap.php' => 'bootstrap.php',
        'lite' => 'lite',
        'cli/Console.php' => 'cli/Console.php',
        'ASSETS.json' => 'ASSETS.json',
        'README.md' => 'tools/release/README.md',
        'README.th.md' => 'tools/release/README.th.md',
        'CHANGELOG.md' => 'CHANGELOG.md',
        'CHANGELOG.th.md' => 'CHANGELOG.th.md',
        'public/index.php' => 'public/index.php',
        'public/.htaccess' => 'public/.htaccess',
        'resources/notes.sql' => 'resources/notes.sql',
        'storage/.gitkeep' => 'storage/.gitkeep',
        'nginx.conf.example' => 'nginx.conf.example',
        'nginx-root.conf.example' => 'deployment/portable/nginx-root.conf.example',
    ];

    private const REQUIRED = [
        'bootstrap.php', 'lite', 'cli/Console.php', 'ASSETS.json', 'public/index.php', 'public/.htaccess',
        'storage/.gitkeep', 'routes/web.php', 'config/app.php', 'config/database.php', 'config/release.php',
        'core/Application/Application.php', 'resources/views/home.php', 'resources/views/layouts/app.php',
        'nginx.conf.example',
    ];

    public function __construct(private readonly string $root)
    {
    }

    public function plan(string $profile, array $assets): array
    {
        $files = self::BASE;
        $required = [...self::REQUIRED, ...array_keys($assets['files'])];
        unset($files['nginx-root.conf.example']);
        if ($profile === 'portable') {
            $files['index.php'] = 'deployment/portable/index.php';
            $files['public/.htaccess'] = 'deployment/portable/public.htaccess';
            $files['.htaccess'] = 'deployment/portable/.htaccess';
            $files['nginx.conf.example'] = 'deployment/portable/nginx.conf.example';
            $files['nginx-root.conf.example'] = 'deployment/portable/nginx-root.conf.example';
            $required[] = 'index.php';
            $required[] = '.htaccess';
        }
        foreach (array_keys($assets['files']) as $file) {
            $files[$file] = $file;
        }

        foreach (['app', 'config', 'core', 'routes', 'resources/views', 'database/migrations'] as $prefix) {
            $directory = "$this->root/$prefix";
            if ($prefix === 'database/migrations' && !is_dir($directory)) {
                continue;
            }
            if (realpath($directory) !== $directory || !is_dir($directory)) {
                throw new RuntimeException("Unsafe or missing source directory: $prefix.");
            }
            $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
            foreach ($entries as $entry) {
                $file = substr($entry->getPathname(), strlen($this->root) + 1);
                if (!self::safe($file) || $file === 'config/build.php') {
                    continue;
                }
                if ($entry->isLink()) {
                    throw new RuntimeException("The release cannot include symbolic links: $file.");
                }
                if (!$entry->isFile()) {
                    continue;
                }
                $files[$file] = $file;
                if ($prefix === 'database/migrations') {
                    $required[] = $file;
                }
            }
        }

        $ignore = $this->ignorePatterns();
        $retained = [];
        foreach ($files as $target => $source) {
            foreach ($ignore as $pattern) {
                if (fnmatch($pattern, $target)) {
                    continue 2;
                }
            }
            $path = "$this->root/$source";
            if (realpath($path) !== $path || !is_file($path) || !is_readable($path)) {
                throw new RuntimeException("Unsafe or missing runtime file: $source.");
            }
            $retained[$target] = $source;
        }
        $missing = array_diff($required, array_keys($retained));
        if ($missing !== []) {
            throw new RuntimeException('Required runtime files omitted: ' . implode(', ', $missing) . '.');
        }
        ksort($retained, SORT_STRING);

        return $retained;
    }

    private function ignorePatterns(): array
    {
        $file = $this->root . '/.liteignore';
        if (is_link($file)) {
            throw new RuntimeException('.liteignore cannot be a symbolic link.');
        }
        if (!file_exists($file)) {
            return [];
        }
        $lines = file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('Cannot read .liteignore.');
        }
        $patterns = [];
        foreach ($lines as $line) {
            $pattern = trim($line);
            if ($pattern === '' || $pattern[0] === '#') {
                continue;
            }
            if (str_starts_with($pattern, '/') || str_contains($pattern, '..') || str_contains($pattern, '\\')
                || str_contains($pattern, "\0") || str_starts_with($pattern, '!')) {
                throw new RuntimeException('Invalid .liteignore pattern. Use repository-relative exclusion globs.');
            }
            $patterns[] = str_ends_with($pattern, '/') ? $pattern . '*' : $pattern;
        }

        return $patterns;
    }

    public static function safe(string $path): bool
    {
        if (array_key_exists($path, self::BASE) || $path === 'index.php' || $path === '.htaccess') {
            return true;
        }
        if (preg_match('~(?:^|/)(?:tests?|fixtures?|node_modules|tools|dist|secrets?|credentials?|uploads?)(?:/|[._-]|$)~i', $path)) {
            return false;
        }
        return preg_match('~^(?:(?:app|config|core|routes|resources/views)/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.php'
            . '|database/migrations/[a-zA-Z0-9_-]+\.json'
            . '|public/assets/[a-z0-9-]+(?:\.[a-f0-9]{16})?\.(?:css|js|svg|woff2)'
            . '|licenses/assets/[a-z0-9-]+\.txt)$~D', $path) === 1;
    }

    public static function checkContents(string $path, string $contents): void
    {
        if (str_ends_with($path, '.woff2')) {
            return;
        }
        if (preg_match('~-----BEGIN (?:[A-Z0-9]+ )*PRIVATE KEY-----|(?:ghp|github_pat|xoxb|xoxp)[_-][a-zA-Z0-9_-]{16,}|AKIA[A-Z0-9]{16}~', $contents)
            || preg_match('~(?:["\x27](?:[A-Z0-9]+_)*(?:password|passwd|secret|api[_-]?key|access[_-]?token)["\x27]|\$(?:password|passwd|secret|apiKey|accessToken))\h*(?:=>|=|:)\h*["\x27][^"\x27\r\n]{1,}["\x27]~i', $contents)) {
            throw new RuntimeException("Possible hard-coded credential in $path. Move credentials to environment configuration before building.");
        }
    }
}
