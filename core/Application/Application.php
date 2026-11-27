<?php

declare(strict_types=1);

namespace LitePHP\Application;

use LitePHP\Container\Container;
use LitePHP\Error\ErrorHandler;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;
use LitePHP\Router\Router;
use LitePHP\Security\Headers;
use Throwable;

final class Application
{
    private array $middleware = [];
    private array $terminators = [];

    public function __construct(public readonly Container $container, public readonly Router $router, private readonly array $config = [])
    {
    }

    public function middleware(Middleware|string $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function onTerminate(callable $callback): void
    {
        $this->terminators[] = $callback;
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->pipeline($this->middleware, $this->dispatch(...))($request);
        } catch (Throwable $error) {
            return Headers::apply(ErrorHandler::respond($error, $this->config['debug'] ?? false));
        }
    }

    public function run(Request $request): void
    {
        $response = $this->handle($request);
        try {
            $response->send($request->method === 'HEAD');
        } finally {
            foreach ($this->terminators as $terminate) {
                try {
                    $terminate($request, $response);
                } catch (Throwable $error) {
                    error_log('LitePHP termination hook failed: ' . get_class($error));
                }
            }
        }
    }

    private function dispatch(Request $request): Response
    {
        [$route, $params, $allow] = $this->router->match($request);
        if ($route === null) {
            if ($allow === []) {
                return Response::html('Not Found', 404);
            }
            return new Response('', $request->method === 'OPTIONS' ? 204 : 405, ['Allow' => implode(', ', $allow)]);
        }

        $handler = $route->handler;
        return $this->pipeline($route->middleware, function (Request $request) use ($handler): Response {
            if (is_array($handler) && is_string($handler[0])) {
                $handler[0] = $this->container->get($handler[0]);
            }
            return $handler($request);
        })($request->withParams($params));
    }

    private function pipeline(array $entries, callable $next): callable
    {
        foreach (array_reverse($entries) as $entry) {
            $next = function (Request $request) use ($entry, $next): Response {
                $middleware = is_string($entry) ? $this->container->get($entry) : $entry;
                return $middleware->process($request, $next);
            };
        }
        return $next;
    }
}
