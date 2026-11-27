<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use RuntimeException;

final class BuildVersion
{
    public static function valid(string $version): bool
    {
        return preg_match('/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)'
            . '(?:-(?:0|[1-9][0-9]*|[0-9]*[A-Za-z-][0-9A-Za-z-]*)(?:\.(?:0|[1-9][0-9]*|[0-9]*[A-Za-z-][0-9A-Za-z-]*))*)?'
            . '(?:\+[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?$/D', $version) === 1;
    }

    public static function bump(string $version, string $level): string
    {
        if (!self::valid($version) || !in_array($level, ['major', 'minor', 'patch'], true)) {
            throw new RuntimeException('--bump expects major, minor, or patch and a valid base version.');
        }
        preg_match('/^(\d+)\.(\d+)\.(\d+)/D', $version, $parts);
        $number = match ($level) {
            'major' => $parts[1],
            'minor' => $parts[2],
            'patch' => $parts[3],
        };
        $next = self::increment($number);
        return match ($level) {
            'major' => "$next.0.0",
            'minor' => "$parts[1].$next.0",
            'patch' => "$parts[1].$parts[2].$next",
        };
    }

    private static function increment(string $number): string
    {
        $digits = str_split($number);
        for ($index = count($digits) - 1; $index >= 0; $index--) {
            if ($digits[$index] !== '9') {
                $digits[$index] = (string) ((int) $digits[$index] + 1);
                return implode('', $digits);
            }
            $digits[$index] = '0';
        }

        return '1' . implode('', $digits);
    }
}
