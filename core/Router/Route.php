<?php

declare(strict_types=1);

namespace LitePHP\Router;

use InvalidArgumentException;

final class Route
{
    private array $segments;

    public function __construct(
        public readonly array $methods,
        public readonly string $path,
        public readonly mixed $handler,
        public readonly ?string $name,
        public readonly array $middleware,
        private readonly array $constraints,
    ) {
        $this->segments = $path === '/' ? [] : explode('/', substr($path, 1));
        $seen = [];
        $optional = false;
        foreach ($this->segments as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)(\?)?\}$/D', $segment, $parts)) {
                if (isset($seen[$parts[1]]) || ($optional && !isset($parts[2]))) {
                    throw new InvalidArgumentException('Invalid route parameter order or duplicate parameter.');
                }
                $seen[$parts[1]] = true;
                $optional = isset($parts[2]);
                $this->accepts($parts[1], '');
            } elseif ($optional || !preg_match('/^[A-Za-z0-9._~-]+$/D', $segment) || in_array($segment, ['.', '..'], true)) {
                throw new InvalidArgumentException("Invalid route segment $segment.");
            }
        }
    }

    public function match(string $path): ?array
    {
        $values = $path === '/' ? [] : explode('/', substr($path, 1));
        if (count($values) > count($this->segments)) {
            return null;
        }
        $params = [];
        foreach ($this->segments as $index => $segment) {
            $value = isset($values[$index]) ? rawurldecode($values[$index]) : null;
            if (preg_match('/^\{(\w+)(\?)?\}$/D', $segment, $parts)) {
                if ($value === null && isset($parts[2])) {
                    continue;
                }
                if ($value === null || !$this->accepts($parts[1], $value)) {
                    return null;
                }
                $params[$parts[1]] = $value;
            } elseif ($value !== $segment) {
                return null;
            }
        }
        return $params;
    }

    public function url(array $params): string
    {
        $segments = [];
        foreach ($this->segments as $index => $segment) {
            if (!preg_match('/^\{(\w+)(\?)?\}$/D', $segment, $parts)) {
                $segments[] = $segment;
                continue;
            }
            $value = $params[$parts[1]] ?? null;
            if ($value === null && isset($parts[2])) {
                foreach (array_slice($this->segments, $index + 1) as $later) {
                    if (str_ends_with($later, '?}') && isset($params[substr($later, 1, -2)])) {
                        throw new InvalidArgumentException('Optional route parameters cannot be skipped.');
                    }
                }
                break;
            }
            if ((!is_string($value) && !is_int($value)) || !$this->accepts($parts[1], (string) $value)) {
                throw new InvalidArgumentException("Invalid route parameter {$parts[1]}.");
            }
            $segments[] = rawurlencode((string) $value);
        }
        return '/' . implode('/', $segments);
    }

    private function accepts(string $name, string $value): bool
    {
        $pattern = '~\A(?:' . ($this->constraints[$name] ?? '[^/]+') . ')\z~D';
        $matched = @preg_match($pattern, $value);
        if ($matched === false) {
            throw new InvalidArgumentException("Invalid route constraint for $name.");
        }
        return $matched === 1 && $value !== '' && !str_contains($value, '/')
            && !str_contains($value, '\\') && !preg_match('/[\x00-\x1f\x7f]/', $value)
            && !in_array($value, ['.', '..'], true);
    }
}
