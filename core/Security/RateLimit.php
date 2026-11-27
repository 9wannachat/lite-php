<?php

declare(strict_types=1);

namespace LitePHP\Security;

use LitePHP\Cache\FileCache;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;

final class RateLimit implements Middleware
{
    public function __construct(
        private readonly FileCache $cache,
        private readonly string $scope,
        private readonly int $limit,
        private readonly int $seconds,
        private readonly array $trustedProxies = [],
    ) {
        if ($limit < 1 || $seconds < 1) {
            throw new \InvalidArgumentException('Rate limit and window must be positive.');
        }
    }

    public function process(Request $request, callable $next): Response
    {
        $now = time();
        $start = $now - $now % $this->seconds;
        $remaining = $this->seconds - ($now - $start);
        $key = 'rate:' . $this->scope . ':' . $request->clientIp($this->trustedProxies);
        $state = $this->cache->update($key, $remaining, function ($previous) use ($start): array {
            $count = ($previous['window'] ?? null) === $start ? $previous['count'] : 0;
            return ['window' => $start, 'count' => min($count, $this->limit) + 1];
        });
        return $state['count'] > $this->limit
            ? new Response('', 429, ['Retry-After' => (string) $remaining])
            : $next($request);
    }
}
