<?php

declare(strict_types=1);

ini_set('display_errors', '0');

try {
    $app = require dirname(__DIR__) . '/bootstrap.php';
    $app->run(\LitePHP\Http\Request::capture());
} catch (Throwable $error) {
    error_log('LitePHP request dispatch failed: ' . get_class($error));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            echo 'Internal Server Error';
        }
    }
}
