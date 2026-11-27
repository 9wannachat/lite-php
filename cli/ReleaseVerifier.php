<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class ReleaseVerifier
{
    public static function verify(string $path, bool $strict = false): array
    {
        if (is_link($path)) {
            throw new RuntimeException('Release verification does not accept symbolic links.');
        }
        if (is_dir($path)) {
            return self::directory(realpath($path), $strict);
        }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP verification requires the PHP Zip extension. Verify an extracted directory instead.');
        }
        if (!is_file($path)) {
            throw new RuntimeException('Release output does not exist.');
        }

        return self::zip($path);
    }

    public static function verifyManifest(array $manifest): array
    {
        foreach (['framework_version', 'application_version'] as $key) {
            if (!is_string($manifest[$key] ?? null) || !BuildVersion::valid($manifest[$key])) {
                throw new RuntimeException("Invalid release $key.");
            }
        }
        if (($manifest['schema'] ?? null) !== 1 || !is_string($manifest['id'] ?? null)
            || !preg_match('/^[a-f0-9]{32}$/D', $manifest['id'])
            || !is_string($manifest['built_at'] ?? null) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D', $manifest['built_at'])
            || !in_array($manifest['profile'] ?? null, ['portable', 'standard'], true)
            || !is_array($manifest['files'] ?? null) || $manifest['files'] === [] || count($manifest['files']) > 20000) {
            throw new RuntimeException('Malformed release manifest.');
        }
        foreach ($manifest['files'] as $file => $digest) {
            if (!is_string($file) || !ReleaseFiles::safe($file) || !is_string($digest) || !preg_match('/^[a-f0-9]{64}$/D', $digest)) {
                throw new RuntimeException('Invalid or unsafe release inventory entry.');
            }
        }
        foreach (['ASSETS.json', 'bootstrap.php', 'public/index.php', 'public/.htaccess', 'config/release.php', 'storage/.gitkeep'] as $required) {
            if (!isset($manifest['files'][$required])) {
                throw new RuntimeException("Critical release file missing: $required.");
            }
        }
        if ($manifest['profile'] === 'portable' && (!isset($manifest['files']['.htaccess'], $manifest['files']['index.php']))) {
            throw new RuntimeException('Missing portable front controller or protection policy.');
        }
        return $manifest;
    }

    private static function validateAssets(array $assets, array $files): void
    {
        if (!is_array($assets['assets'] ?? null) || !is_array($assets['files'] ?? null) || $assets['assets'] === []) {
            throw new RuntimeException('Malformed release asset manifest.');
        }
        foreach ($assets['assets'] as $logical => $name) {
            if (!is_string($logical) || !preg_match('/^[a-z0-9-]+\.(?:css|js|svg|woff2)$/D', $logical)
                || !is_string($name) || !preg_match('/^[a-z0-9-]+\.([a-f0-9]{16})\.(?:css|js|svg|woff2)$/D', $name, $match)) {
                throw new RuntimeException('Invalid asset mapping.');
            }
            $path = 'public/assets/' . $name;
            if (!isset($files[$path], $assets['files'][$path]) || $assets['files'][$path] !== $files[$path]
                || !str_starts_with($files[$path], $match[1])) {
                throw new RuntimeException('Broken versioned asset mapping.');
            }
        }
        foreach ($assets['files'] as $file => $digest) {
            if (!isset($files[$file]) || $files[$file] !== $digest) {
                throw new RuntimeException('Asset inventory checksum differs from the release inventory.');
            }
        }
    }

    private static function directory(string $root, bool $strict): array
    {
        $manifest = self::verifyManifest(BuildAssets::read($root . '/RELEASE.json'));
        $files = $manifest['files'];
        foreach ($files as $relative => $hash) {
            $file = "$root/$relative";
            if (realpath($file) !== $file || !is_file($file) || !hash_equals($hash, hash_file('sha256', $file))) {
                throw new RuntimeException("Release checksum mismatch or missing file: $relative.");
            }
        }
        self::validateAssets(BuildAssets::read($root . '/ASSETS.json'), $files);
        $filter = new \RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static function (\SplFileInfo $entry) use ($root, $strict): bool {
                if ($strict) {
                    return true;
                }
                $relative = substr($entry->getPathname(), strlen($root) + 1);
                return !($relative === 'storage' || preg_match('/^\.env(?:\.|$)/', $relative));
            },
        );
        foreach (new RecursiveIteratorIterator($filter) as $entry) {
            $relative = substr($entry->getPathname(), strlen($root) + 1);
            if (!isset($files[$relative]) && $relative !== 'RELEASE.json') {
                throw new RuntimeException("Unexpected file in release: $relative.");
            }
        }

        return $manifest;
    }

    private static function zip(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Cannot open release ZIP.');
        }
        try {
            $manifestBytes = $zip->getFromName('RELEASE.json', 4_000_000);
            if ($manifestBytes === false) {
                throw new RuntimeException('Release manifest missing from ZIP.');
            }
            $manifest = self::verifyManifest(json_decode($manifestBytes, true, flags: JSON_THROW_ON_ERROR));
            $files = $manifest['files'];
            if ($zip->numFiles !== count($files) + 1) {
                throw new RuntimeException('Unexpected entry count in ZIP.');
            }
            $seen = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $file = $zip->getNameIndex($index);
                if ($file === false || isset($seen[$file]) || (!isset($files[$file]) && $file !== 'RELEASE.json')) {
                    throw new RuntimeException('Unexpected or duplicate entry in ZIP.');
                }
                $seen[$file] = true;
                if ($file === 'RELEASE.json') {
                    continue;
                }
                $system = $attributes = 0;
                if ($zip->getExternalAttributesIndex($index, $system, $attributes) && $system === ZipArchive::OPSYS_UNIX
                    && (($attributes >> 16) & 0170000) === 0120000) {
                    throw new RuntimeException("ZIP cannot contain symbolic links: $file.");
                }
                $stream = $zip->getStream($file);
                if (!is_resource($stream)) {
                    throw new RuntimeException("Cannot read ZIP entry: $file.");
                }
                $context = hash_init('sha256');
                hash_update_stream($context, $stream);
                fclose($stream);
                if (!hash_equals($files[$file], hash_final($context))) {
                    throw new RuntimeException("ZIP checksum mismatch: $file.");
                }
            }
            $assetBytes = $zip->getFromName('ASSETS.json', 4_000_000);
            if ($assetBytes === false) {
                throw new RuntimeException('Asset manifest missing from ZIP.');
            }
            self::validateAssets(json_decode($assetBytes, true, flags: JSON_THROW_ON_ERROR), $files);
            return $manifest;
        } finally {
            $zip->close();
        }
    }
}
