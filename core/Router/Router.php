<?php

declare(strict_types=1);

namespace LitePHP\Router;

use InvalidArgumentException;
use LitePHP\Http\BasePath;
use LitePHP\Http\Request;

final class Router
{
    private const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];
    private array $routes = [];
    private array $names = [];
    private string $prefix = '';
    private array $middleware = [];

    public function __construct(private readonly BasePath $base = new BasePath())
    {
    }

    public function add(string|array $methods, string $path, mixed $handler, ?string $name = null,
        array $middleware = [], array $constraints = []): Route
    {
        $methods = array_values(array_unique((array) $methods));
        if ($methods === [] || array_diff($methods, self::METHODS) || ($name !== null && isset($this->names[$name]))
            || !str_starts_with($path, '/')) {
            throw new InvalidArgumentException('Invalid route methods, path, or duplicate name.');
        }
        $route = new Route($methods, rtrim($this->prefix . $path, '/') ?: '/', $handler, $name,
            [...$this->middleware, ...$middleware], $constraints);
        $this->routes[] = $route;
        if ($name !== null) {
            $this->names[$name] = $route;
        }
        return $route;
    }

    public function group(string $prefix, array $middleware, callable $register): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->middleware;
        $this->prefix .= '/' . trim($prefix, '/');
        $this->prefix = rtrim($this->prefix, '/');
        $this->middleware = [...$this->middleware, ...$middleware];
        try {
            $register($this);
        } finally {
            $this->prefix = $previousPrefix;
            $this->middleware = $previousMiddleware;
        }
    }

    public function url(string $name, array $params = []): string
    {
        return $this->base->url(($this->names[$name] ?? throw new InvalidArgumentException("Unknown route $name."))->url($params));
    }

    public function routes(): array
    {
        return $this->routes;
    }

    public function match(Request $request): array
    {
        $path = explode('?', $request->uri, 2)[0];
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return [null, [], []];
        }
        $path = $this->base->strip($path);
        if ($path === null) {
            return [null, [], []];
        }
        $path = rtrim($path, '/') ?: '/';
        $allow = [];
        $head = null;
        foreach ($this->routes as $route) {
            $params = $route->match($path);
            if ($params === null) {
                continue;
            }
            if (in_array($request->method, $route->methods, true)) {
                return [$route, $params, []];
            }
            if (in_array('GET', $route->methods, true)) {
                $allow[] = 'HEAD';
                if ($request->method === 'HEAD') {
                    $head ??= [$route, $params, []];
                }
            }
            array_push($allow, ...$route->methods);
        }
        if ($allow !== []) {
            $allow[] = 'OPTIONS';
        }
        return $head ?? [null, [], array_values(array_unique($allow))];
    }
}
