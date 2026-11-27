<?php

declare(strict_types=1);

namespace LitePHP\Security;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;
use LitePHP\Session\Session;

final class Csrf implements Middleware
{
    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('_csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('_csrf', $token);
        }
        return $token;
    }

    public function process(Request $request, callable $next): Response
    {
        if (!in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            $token = $request->header('X-CSRF-Token') ?? $request->input['_token'] ?? null;
            if (!is_string($token) || !hash_equals($this->token(), $token)) {
                return Response::html('Forbidden', 403);
            }
        }
        return $next($request);
    }
}
