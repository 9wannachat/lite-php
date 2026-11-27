<?php

declare(strict_types=1);

namespace LitePHP\Release;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;

final class CachePolicy implements Middleware
{
    public function __construct(private readonly string $sessionCookie)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $response = $next($request);
        $headers = array_change_key_case($response->headers, CASE_LOWER);
        $sessionActive = function_exists('session_id') && session_id() !== '';
        if (!in_array($request->method, ['GET', 'HEAD'], true) || $response->status >= 400
            || isset($request->cookies[$this->sessionCookie]) || $request->header('Authorization') !== null
            || $response->cookies !== [] || isset($headers['set-cookie']) || $sessionActive) {
            return $response->withHeader('Cache-Control', 'private, no-store');
        }
        if (str_starts_with($headers['content-type'] ?? '', 'text/html')
            && (!isset($headers['cache-control']) || str_contains(strtolower($headers['cache-control']), 'public'))) {
            $vary = array_values(array_filter(array_map('trim', explode(',', $headers['vary'] ?? ''))));
            foreach (['Cookie', 'Authorization'] as $field) {
                if (!in_array('*', $vary, true) && !in_array(strtolower($field), array_map('strtolower', $vary), true)) {
                    $vary[] = $field;
                }
            }
            return $response->withHeader('Cache-Control', $headers['cache-control'] ?? 'public, no-cache')
                ->withHeader('Vary', implode(', ', $vary));
        }
        return $response;
    }
}
