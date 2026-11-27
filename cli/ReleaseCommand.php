<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use InvalidArgumentException;

final class ReleaseCommand
{
    private const COMMANDS = ['build', 'assets:build', 'assets:check', 'assets:watch', 'release:verify'];

    public static function matches(string $command): bool
    {
        return in_array($command, self::COMMANDS, true);
    }

    public static function run(string $root, array $arguments): int
    {
        $command = array_shift($arguments);
        $assets = new BuildAssets($root);
        if ($command === 'build') {
            (new ReleaseBuilder($root, $assets))->build(self::options($arguments));
            return 0;
        }
        if ($command === 'release:verify') {
            if (count($arguments) > 1 || (isset($arguments[0]) && str_starts_with($arguments[0], '--'))) {
                throw new InvalidArgumentException('Usage: php lite release:verify [directory-or-zip].');
            }
            $history = (new ReleaseBuilder($root, $assets))->history();
            $last = $history === [] ? [] : $history[array_key_last($history)];
            $path = $arguments[0] ?? $last['directory'] ?? $last['zip'] ?? "$root/dist/litephp";
            $release = ReleaseVerifier::verify($path);
            echo 'Verified release ', $release['id'], ' · ', $release['application_version'], "\n";
            return 0;
        }
        if ($arguments !== []) {
            throw new InvalidArgumentException('This command accepts no arguments.');
        }
        match ($command) {
            'assets:build' => $assets->build(),
            'assets:check' => $assets->check(),
            'assets:watch' => $assets->watch(),
            default => throw new InvalidArgumentException('Unknown build command.'),
        };
        echo "Bundled assets verified.\n";
        return 0;
    }

    private static function options(array $arguments): array
    {
        $options = [];
        $flags = ['zip', 'assets', 'dry-run'];
        $values = ['profile', 'output', 'version', 'bump'];
        foreach ($arguments as $argument) {
            if (!preg_match('/^--([a-z-]+)(?:=(.+))?$/D', $argument, $parts)) {
                throw new InvalidArgumentException("Invalid build argument: $argument.");
            }
            $name = $parts[1];
            if (isset($options[$name]) || (!in_array($name, isset($parts[2]) ? $values : $flags, true))) {
                throw new InvalidArgumentException("Unknown, repeated, or malformed build option: --$name.");
            }
            $options[$name] = $parts[2] ?? true;
        }

        return $options;
    }
}
