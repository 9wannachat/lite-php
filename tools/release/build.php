<?php

declare(strict_types=1);

use LitePHP\Cli\BuildAssets;
use LitePHP\Cli\ReleaseBuilder;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 2);
try {
    $config = require $root . '/config/release.php';
    $output = $argv[1] ?? $root . '/dist/litephp-' . $config['framework_version'] . '.zip';
    if (count($argv) > 2 || !str_ends_with($output, '.zip')) {
        throw new RuntimeException('Usage: php tools/release/build.php [output.zip].');
    }
    spl_autoload_register(static function (string $class) use ($root): void {
        $prefix = 'LitePHP\\Cli\\';
        if (str_starts_with($class, $prefix)) {
            $name = substr($class, strlen($prefix));
            if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $name)) {
                require_once $root . '/cli/' . $name . '.php';
            }
        }
    });
    (new ReleaseBuilder($root, new BuildAssets($root)))->build(['profile' => 'standard'], $output);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
