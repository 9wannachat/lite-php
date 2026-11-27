<?php

declare(strict_types=1);

namespace LitePHP\Auth;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;

final class RequireAuth implements Middleware
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        return $this->auth->id() === null ? Response::html('Unauthorized', 401) : $next($request);
    }
}
