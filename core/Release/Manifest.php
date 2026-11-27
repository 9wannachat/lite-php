<?php

declare(strict_types=1);

namespace LitePHP\Release;

use RuntimeException;

final class Manifest
{
    public static function read(string $root): ?array
    {
        $path = $root . '/RELEASE.json';
        if (!file_exists($path) && !is_link($path)) {
            return null;
        }
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('Release manifest must be a regular file.');
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Cannot read release manifest.');
        }
        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data) || ($data['schema'] ?? null) !== 1
            || !is_string($data['id'] ?? null) || !preg_match('/^[a-f0-9]{16,64}$/D', $data['id'])
            || !self::validVersion($data['framework_version'] ?? null) || !self::validVersion($data['application_version'] ?? null)
            || !in_array($data['profile'] ?? null, ['portable', 'standard'], true)
            || !is_string($data['built_at'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|\+00:00)$/D', $data['built_at'])
            || !is_array($data['files'] ?? null) || !isset($data['files']['bootstrap.php'], $data['files']['public/index.php'], $data['files']['ASSETS.json'])) {
            throw new RuntimeException('Invalid release manifest schema.');
        }

        return ['data' => $data, 'digest' => hash('sha256', $content)];
    }

    public static function validVersion(mixed $version): bool
    {
        return is_string($version) && preg_match(
            '/^(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)(?:-(?:0|[1-9]\d*|\d*[A-Za-z-][0-9A-Za-z-]*)(?:\.(?:0|[1-9]\d*|\d*[A-Za-z-][0-9A-Za-z-]*))*)?(?:\+[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?$/D',
            $version,
        ) === 1;
    }

    public static function compareVersions(string $left, string $right): int
    {
        $parse = static fn (string $version): array => explode('-', explode('+', $version, 2)[0], 2);
        $compareNumber = static fn (string $a, string $b): int => (strlen($a) <=> strlen($b)) ?: strcmp($a, $b);
        [$leftNumber, $leftPre] = $parse($left) + [1 => null];
        [$rightNumber, $rightPre] = $parse($right) + [1 => null];
        $rightParts = explode('.', $rightNumber);
        foreach (explode('.', $leftNumber) as $index => $part) {
            $difference = $compareNumber($part, $rightParts[$index]);
            if ($difference !== 0) {
                return $difference <=> 0;
            }
        }
        if ($leftPre === null || $rightPre === null) {
            return ($leftPre === null) <=> ($rightPre === null);
        }
        $leftParts = explode('.', $leftPre);
        $rightParts = explode('.', $rightPre);
        foreach ($leftParts as $index => $part) {
            if (!isset($rightParts[$index])) {
                return 1;
            }
            $other = $rightParts[$index];
            $number = preg_match('/^[0-9]+$/D', $part) === 1;
            $otherNumber = preg_match('/^[0-9]+$/D', $other) === 1;
            $difference = $number && $otherNumber ? $compareNumber($part, $other)
                : (($otherNumber <=> $number) ?: strcmp($part, $other));
            if ($difference !== 0) {
                return $difference <=> 0;
            }
        }
        return count($leftParts) <=> count($rightParts);
    }

    public static function verifyFiles(string $root, array $files): void
    {
        $base = realpath($root);
        if ($base === false) {
            throw new RuntimeException('Cannot resolve release directory.');
        }
        foreach ($files as $name => $expected) {
            if (!is_string($name) || !preg_match('~^(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+$~D', $name)
                || array_intersect(explode('/', $name), ['.', '..'])
                || !is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D', $expected)) {
                throw new RuntimeException('Invalid manifest checksum entry.');
            }
            $path = $base . DIRECTORY_SEPARATOR . $name;
            $actual = realpath($path) === $path && is_file($path) ? hash_file('sha256', $path) : false;
            if ($actual === false || !hash_equals($expected, $actual)) {
                throw new RuntimeException("Release file missing or modified: $name.");
            }
        }
    }
}
