<?php

declare(strict_types=1);

namespace LitePHP\Error;

use LitePHP\Http\Response;
use Throwable;

final class ErrorHandler
{
    public static function respond(Throwable $error, bool $debug = false): Response
    {
        error_log('LitePHP unhandled exception: ' . get_class($error));
        if (!$debug) {
            return Response::html('Internal Server Error', 500)->withHeader('Cache-Control', 'private, no-store');
        }

        return Response::html('<pre>' . htmlspecialchars((string) $error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>', 500)
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
