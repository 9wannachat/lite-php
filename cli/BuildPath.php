<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class BuildPath
{
    public static function output(string $root, string $value, bool $mustBeNew = true): string
    {
        $base = str_starts_with($value, '/') ? '' : getcwd() . '/';
        $path = $base . $value;
        if ($value === '' || $path === '/' || preg_match('~[\x00-\x1f\x7f\\\\]~', $path)
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)|//~', $path)) {
            throw new RuntimeException('Use a normalized output path without traversal or symbolic links.');
        }
        $path = rtrim($path, '/');
        if ($path === $root || str_starts_with($root, $path . '/') || $path === "$root/dist"
            || (str_starts_with($path, $root . '/') && !str_starts_with($path, "$root/dist/"))) {
            throw new RuntimeException('Build output inside the project must be below dist/. Never build over source or storage.');
        }
        $prefix = '';
        foreach (explode('/', substr($path, 1)) as $part) {
            $prefix .= '/' . $part;
            if (is_link($prefix) || ($prefix !== $path && file_exists($prefix) && !is_dir($prefix))) {
                throw new RuntimeException("Unsafe output path component: $prefix.");
            }
        }
        if ($mustBeNew && file_exists($path)) {
            throw new RuntimeException("Output already exists: $path. Choose a new path to preserve its contents.");
        }

        return $path;
    }

    public static function directory(string $path): void
    {
        if (is_link($path) || (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path))) {
            throw new RuntimeException("Cannot create output directory: $path.");
        }
    }

    public static function write(string $file, string $contents): void
    {
        self::directory(dirname($file));
        if (file_put_contents($file, $contents) !== strlen($contents)) {
            throw new RuntimeException("Cannot write generated file: $file.");
        }
    }

    public static function removeTree(string $path): void
    {
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($entries as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }
        rmdir($path);
    }
}
