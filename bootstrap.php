<?php

declare(strict_types=1);

use LitePHP\Application\Application;
use LitePHP\Assets\Assets;
use LitePHP\Http\BasePath;
use LitePHP\Release\UpgradeManager;
use LitePHP\Release\CachePolicy;
use LitePHP\Autoload\Loader;
use LitePHP\Container\Container;
use LitePHP\Router\Router;
use LitePHP\Database\Database;
use LitePHP\Database\Migration\Migrator;
use LitePHP\Security\Headers;
use LitePHP\Security\Host;
use LitePHP\Session\Session;
use LitePHP\View\View;

if (PHP_VERSION_ID < 80200) {
    throw new RuntimeException('LitePHP requires PHP 8.2 or newer.');
}

require_once __DIR__ . '/core/Autoload/Loader.php';
(new Loader(['LitePHP\\' => __DIR__ . '/core', 'App\\' => __DIR__ . '/app']))->register();

$release = require __DIR__ . '/config/release.php';
$base = BasePath::detect($_SERVER, getenv('LITEPHP_BASE_PATH'));
$assets = new Assets(__DIR__, $base);
$container = new Container();
$router = new Router($base);
$container->instance(Container::class, $container);
$container->instance(Router::class, $router);
$container->instance(BasePath::class, $base);
$container->instance(Assets::class, $assets);
(require __DIR__ . '/routes/web.php')($router);

$config = require __DIR__ . '/config/app.php';
$app = new Application($container, $router, $config);
$app->middleware(Headers::class);
$app->middleware(new Host($config['hosts']));
$sessionName = $base->cookieName($release['application_id']);
$release['migration_scope'] = $release['application_id'] ?? ($sessionName === null ? 'litephp' : 'litephp_' . substr(hash('sha256', $base->prefix), 0, 12));
$app->middleware(new CachePolicy($sessionName ?? (function_exists('session_name') ? session_name() : 'PHPSESSID')));
$upgrade = new UpgradeManager(__DIR__, $release, static fn () => $container->get(Database::class));
$container->instance(UpgradeManager::class, $upgrade);
$app->middleware($upgrade);
$container->singleton(Session::class, static fn () => new Session(
    $config['secure_cookies'],
    cookieName: $sessionName,
    cookiePath: $base->cookiePath(),
    savePath: $sessionName === null ? null : $release['storage'] . '/sessions/' . $sessionName,
));
$container->singleton(View::class, static fn (Container $container) =>
    new View(__DIR__ . '/resources/views', $container->get(Session::class), $base, $assets, $router));
$container->singleton(Database::class, static fn () => new Database(require __DIR__ . '/config/database.php'));
$container->singleton(Migrator::class, static fn (Container $container) => new Migrator(
    $container->get(Database::class)->connection($release['connection']),
    __DIR__ . '/database/migrations',
    $release['migration_scope'],
));
return $app;
