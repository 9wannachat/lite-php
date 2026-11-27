<?php

declare(strict_types=1);

namespace LitePHP\Security;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;

final class Host implements Middleware
{
    public function __construct(private readonly array $allowed)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $header = $request->header('Host') ?? '';
        if (!preg_match('/^(\[[a-f0-9:]+\]|[a-z0-9.-]+)(?::([0-9]{1,5}))?$/iD', $header, $parts)
            || (isset($parts[2]) && ((int) $parts[2] < 1 || (int) $parts[2] > 65535))
            || !in_array(strtolower($parts[1]), $this->allowed, true)) {
            return Response::html('Bad Request', 400);
        }
        return $next($request);
    }
}
