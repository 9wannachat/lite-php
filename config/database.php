<?php

declare(strict_types=1);

$password = getenv('LITEPHP_DATABASE_PASSWORD');

return ['default' => [
    getenv('LITEPHP_DATABASE_DSN') ?: 'sqlite:' . dirname(__DIR__) . '/storage/app.sqlite',
    getenv('LITEPHP_DATABASE_USER') ?: null,
    $password === false ? null : $password,
]];
