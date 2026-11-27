<?php

declare(strict_types=1);

namespace LitePHP\Security;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;

final class Headers implements Middleware
{
    public function process(Request $request, callable $next): Response
    {
        return self::apply($next($request));
    }

    public static function apply(Response $response): Response
    {
        return $response->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Content-Security-Policy', "default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    }
}
