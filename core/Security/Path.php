<?php

declare(strict_types=1);

namespace LitePHP\Security;

use InvalidArgumentException;

final class Path
{
    public static function existingFile(string $root, string $path): string
    {
        if ($path === '' || !preg_match('~^[A-Za-z0-9._-]+(?:/[A-Za-z0-9._-]+)*$~D', $path)
            || array_intersect(explode('/', $path), ['.', '..'])) {
            throw new InvalidArgumentException('Invalid relative file path.');
        }
        $base = realpath($root);
        $target = $base === false ? false : realpath($base . DIRECTORY_SEPARATOR . $path);
        if ($target === false || !str_starts_with($target, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
            || !is_file($target)) {
            throw new InvalidArgumentException('File is outside the allowed directory or unavailable.');
        }
        return $target;
    }
}
