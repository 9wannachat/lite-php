<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use RuntimeException;

final class BuildProcess
{
    public static function run(array $command, string $directory, ?array $environment = null): void
    {
        if (!function_exists('proc_open')) {
            throw new RuntimeException('This developer command requires PHP proc_open.');
        }
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $directory, $environment);
        if (!is_resource($process) || proc_close($process) !== 0) {
            throw new RuntimeException('Quality or asset command failed: ' . implode(' ', array_slice($command, 0, 2)) . '.');
        }
    }
}
