<?php

declare(strict_types=1);

namespace LitePHP\Database\Migration;

use InvalidArgumentException;

final class MigrationCommand
{
    public static function run(array $arguments, Migrator $migrator, array $approvedChecksums = []): int
    {
        $command = array_shift($arguments);
        $plan = null;
        $positionals = [];
        $provided = [];
        foreach ($arguments as $argument) {
            if (preg_match('/^--approve=([0-9]{8,20}_[a-z][a-z0-9_]{0,99}):([a-f0-9]{64})$/D', $argument, $match)) {
                if (isset($provided[$match[1]])) {
                    throw new InvalidArgumentException('Duplicate migration approval.');
                }
                $provided[$match[1]] = $match[2];
            } elseif (str_starts_with($argument, '--recovery-plan=') && $plan === null) {
                $plan = trim(substr($argument, 16));
                if ($plan === '') {
                    throw new InvalidArgumentException('A recovery plan reference is required.');
                }
            } elseif (!str_starts_with($argument, '-')) {
                $positionals[] = $argument;
            } else {
                throw new InvalidArgumentException('Invalid migration argument.');
            }
        }
        if (($command === 'migrate:resolve' ? count($positionals) !== 2 : $positionals !== [])
            || ($command === 'migrate:status' && $arguments !== [])) {
            throw new InvalidArgumentException('Invalid migration command arguments.');
        }
        $approvedChecksums = $provided + $approvedChecksums;
        $result = match ($command) {
            'migrate:status' => $migrator->status(),
            'migrate' => $migrator->migrate('manual', $approvedChecksums, $plan),
            'migrate:rollback' => $migrator->rollback($approvedChecksums, $plan),
            'migrate:resolve' => self::resolve($migrator, $positionals, $approvedChecksums, $plan),
            default => throw new InvalidArgumentException('Unknown migration command.'),
        };
        fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . "\n");
        return 0;
    }

    private static function resolve(Migrator $migrator, array $positionals, array $approved, ?string $plan): array
    {
        [$id, $state] = $positionals;
        $migrator->resolveFailure($id, $state, $approved[$id] ?? '', $plan ?? '');
        return ['id' => $id, 'state' => $state];
    }
}
