<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
    if (preg_match('~^/assets/[a-z0-9-]+(?:\\.[a-f0-9]{6,64})?\\.(?:css|js|svg|woff2)$~D', $path)
        && is_file(__DIR__ . $path)) {
        return false;
    }
}

ini_set('display_errors', '0');

try {
    $app = require dirname(__DIR__) . '/bootstrap.php';
    $app->run(\LitePHP\Http\Request::capture());
} catch (Throwable $error) {
    error_log('LitePHP request dispatch failed: ' . get_class($error));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: private, no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            echo 'Internal Server Error';
        }
    }
}
