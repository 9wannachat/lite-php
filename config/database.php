<?php

declare(strict_types=1);

$password = getenv('LITEPHP_DATABASE_PASSWORD');
$storage = getenv('LITEPHP_STORAGE_PATH') ?: dirname(__DIR__) . '/storage';

return ['default' => [
    getenv('LITEPHP_DATABASE_DSN') ?: 'sqlite:' . $storage . '/app.sqlite',
    getenv('LITEPHP_DATABASE_USER') ?: null,
    $password === false ? null : $password,
]];
