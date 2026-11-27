<?php

declare(strict_types=1);

use LitePHP\Application\Application;
use LitePHP\Autoload\Loader;
use LitePHP\Container\Container;
use LitePHP\Router\Router;
use LitePHP\Database\Database;
use LitePHP\Security\Headers;
use LitePHP\Security\Host;
use LitePHP\Session\Session;
use LitePHP\View\View;

if (PHP_VERSION_ID < 80200) {
    throw new RuntimeException('LitePHP requires PHP 8.2 or newer.');
}

require_once __DIR__ . '/core/Autoload/Loader.php';
(new Loader(['LitePHP\\' => __DIR__ . '/core', 'App\\' => __DIR__ . '/app']))->register();

$container = new Container();
$router = new Router();
$container->instance(Container::class, $container);
$container->instance(Router::class, $router);
(require __DIR__ . '/routes/web.php')($router);

$config = require __DIR__ . '/config/app.php';
$app = new Application($container, $router, $config);
$app->middleware(Headers::class);
$app->middleware(new Host($config['hosts']));
$container->singleton(Session::class, static fn () => new Session($config['secure_cookies']));
$container->singleton(View::class, static fn (Container $container) =>
    new View(__DIR__ . '/resources/views', $container->get(Session::class)));
$container->singleton(Database::class, static fn () => new Database(require __DIR__ . '/config/database.php'));
return $app;
