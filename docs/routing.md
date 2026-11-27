# Routing and HTTP

[ภาษาไทย](th/routing.md)

Register routes in routes/web.php. The handler can be a callable or a controller class and method pair. Controllers resolved through the container can use constructor injection.

    use LitePHP\Http\Request;
    use LitePHP\Http\Response;
    use LitePHP\Router\Router;

    $router->group('/api', [], static function (Router $router): void {
        $router->add('GET', '/items/{id}/{slug?}', static function (Request $request): Response {
            return Response::json($request->params);
        }, 'item', constraints: ['id' => '[0-9]+']);
    });

    $url = $router->url('item', ['id' => 42]);

The router supports GET, POST, PUT, PATCH, DELETE, OPTIONS, and HEAD. Optional parameters are trailing and positional. Constraints are trusted PCRE fragments, and generated URLs validate and encode each segment. Declaration order determines the winning method and path match. An explicit HEAD route wins over the GET fallback. A known path handles OPTIONS automatically and returns an Allow header on a 405. Unknown paths return 404.

Request exposes query, parsed form input, raw uploaded file metadata, cookies, headers, the request URI, and matched parameters. Use json() for JSON bodies and handle JsonException for invalid input. Standard PHP form data comes from POST. Use the raw body or JSON for other methods. Pass trusted reverse-proxy addresses to clientIp() when the network topology requires it.

Use Response::html(), json(), redirect(), stream(), or download() to construct responses. The latter accepts server-selected file paths. Resolve any relative user-selected path with Security\Path first. withHeader() and withCookie() return new response objects. Cookie defaults include Secure, HttpOnly, and SameSite=Lax. Do not write directly to the output stream in controllers. For streaming, return a response with a writer callback.

Register global middleware with Application::middleware(). Pass route and group middleware as class names or instances of LitePHP\Middleware\Middleware. Middleware executes in global, outer group, inner group, then route order. Each middleware can return immediately or call the next handler. Exceptions propagate to the application's error boundary. Register cleanup callbacks with Application::onTerminate().
