<?php

declare(strict_types=1);

if (PHP_VERSION_ID < 80200) {
    fwrite(STDERR, "LitePHP tests require PHP 8.2 or newer.\n");
    exit(1);
}

$failed = 0;
$results = [];
$test = static function (string $name, callable $check) use (&$failed, &$results): void {
    try {
        $check();
        $results[] = [STDOUT, "PASS $name\n"];
    } catch (Throwable $error) {
        $failed++;
        $results[] = [STDERR, "FAIL $name — {$error->getMessage()}\n"];
    }
};

require __DIR__ . '/architecture.php';
require __DIR__ . '/framework.php';
require __DIR__ . '/ui.php';
require __DIR__ . '/releases.php';
require __DIR__ . '/migrations.php';

foreach ($results as [$stream, $line]) {
    fwrite($stream, $line);
}

if ($failed > 0) {
    fwrite(STDERR, "$failed check(s) failed.\n");
    exit(1);
}

fwrite(STDOUT, "All checks passed.\n");
