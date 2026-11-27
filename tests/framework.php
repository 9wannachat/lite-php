<?php

declare(strict_types=1);

use LitePHP\Application\Application;
use LitePHP\Auth\Auth;
use LitePHP\Cache\FileCache;
use LitePHP\Container\Container;
use LitePHP\Database\Database;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Logging\Logger;
use LitePHP\Middleware\Middleware;
use LitePHP\Router\Router;
use LitePHP\Security\Csrf;
use LitePHP\Security\Passwords;
use LitePHP\Security\Path;
use LitePHP\Security\RateLimit;
use LitePHP\Security\Upload;
use LitePHP\Session\Session;
use LitePHP\Validation\Validator;
use LitePHP\View\View;

$app = require dirname(__DIR__) . '/bootstrap.php';
$expect = static function (mixed $actual, mixed $expected): void {
    if ($actual !== $expected) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};
$throws = static function (string $type, callable $operation): void {
    try {
        $operation();
    } catch (Throwable $error) {
        if ($error instanceof $type) {
            return;
        }
        throw $error;
    }
    throw new RuntimeException("Expected $type.");
};
$withTemp = static function (callable $work): void {
    $directory = sys_get_temp_dir() . '/litephp-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) {
        throw new RuntimeException('Cannot create test directory.');
    }
    try {
        $work($directory);
    } finally {
        foreach (new FilesystemIterator($directory) as $entry) {
            unlink($entry->getPathname());
        }
        rmdir($directory);
    }
};

$test('Container injects dependencies and detects binding cycles', static function () use ($expect, $throws): void {
    $container = new Container();
    $container->singleton(Session::class, static fn () => new Session());
    $expect($container->get(Session::class), $container->resolve(Session::class));
    $expect($container->get(Auth::class) instanceof Auth, true);
    $container->bind('a', 'b');
    $container->bind('b', 'a');
    $throws(RuntimeException::class, fn () => $container->get('a'));
});

$test('Router matches methods, optional parameters and constrained groups', static function () use ($expect, $throws): void {
    $router = new Router();
    $router->group('/api', ['group'], static function (Router $router): void {
        $router->add(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], '/items/{id}/{slug?}', static fn () => new Response(), 'item',
            ['route'], ['id' => '[0-9]+']);
    });
    foreach (['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
        [$route, $params] = $router->match(new Request($method, '/api/items/7?foo=bar'));
        $expect($route?->middleware, ['group', 'route']);
        $expect($params, ['id' => '7']);
    }
    $expect($router->url('item', ['id' => 7, 'slug' => 'a b']), '/api/items/7/a%20b');
    $throws(InvalidArgumentException::class, fn () => $router->url('item', ['id' => 7, 'slug' => '..']));
    $expect($router->match(new Request('GET', '/api/items/xyz'))[0], null);
    $expect($router->match(new Request('GET', '/api/items/7/a%2Fb'))[0], null);
    $app = new Application(new Container(), $router);
    $expect($app->handle(new Request('OPTIONS', '/api/items/7'))->status, 204);
    $expect($app->handle(new Request('TRACE', '/api/items/7'))->status, 405);
    $expect($app->handle(new Request('GET', '/missing'))->status, 404);
});

$test('HTTP parses JSON, proxy chains and cookies and rejects bad headers', static function () use ($expect, $throws): void {
    $request = new Request('POST', '/', ['a' => 1], [], ['X-Forwarded-For' => '198.51.100.1, 10.0.0.2'],
        ['demo' => 'value'], [], '{"value":1}', '10.0.0.1');
    $expect($request->json(), ['value' => 1]);
    $expect($request->query, ['a' => 1]);
    $expect($request->cookies, ['demo' => 'value']);
    $expect($request->clientIp(), '10.0.0.1');
    $expect($request->clientIp(['10.0.0.1', '10.0.0.2']), '198.51.100.1');
    $throws(JsonException::class, static fn () => (new Request('POST', '/', body: '{'))->json());
    $throws(InvalidArgumentException::class, static fn () => new Response(headers: ['X-Test' => "a\r\nb"]));
    $response = Response::json(['ok' => true], 201)->withCookie('demo', '123');
    $expect($response->headers['Content-Type'], 'application/json');
    $expect($response->status, 201);
    $expect($response->cookies[0][2]['secure'], true);
});

$test('Middleware runs outside-in and can short-circuit dispatch', static function () use ($expect): void {
    $trace = new ArrayObject();
    $make = static fn (string $name, bool $stop = false) => new class ($trace, $name, $stop) implements Middleware {
        public function __construct(private ArrayObject $trace, private string $name, private bool $stop)
        {
        }

        public function process(Request $request, callable $next): Response
        {
            $this->trace[] = $this->name . ':in';
            $result = $this->stop ? new Response('', 403) : $next($request);
            $this->trace[] = $this->name . ':out';
            return $result;
        }
    };
    $router = new Router();
    $router->add('GET', '/', function () use ($trace) {
        $trace[] = 'handler';
        return new Response();
    }, middleware: [$make('route', true)]);
    $app = new Application(new Container(), $router);
    $app->middleware($make('global'));
    $expect($app->handle(new Request('GET', '/'))->status, 403);
    $expect($trace->getArrayCopy(), ['global:in', 'route:in', 'route:out', 'global:out']);
});

$test('Default application validates Host and suppresses production exceptions', static function () use ($app, $expect): void {
    $expect($app->handle(new Request('GET', '/', headers: ['Host' => 'example.invalid']))->status, 400);
    $expect($app->handle(new Request('GET', '/', headers: ['Host' => 'localhost:8080']))->status, 200);
    $router = new Router();
    $router->add('GET', '/broken', static fn () => throw new RuntimeException('test secret'));
    $response = (new Application(new Container(), $router))->handle(new Request('GET', '/broken'));
    $expect($response->status, 500);
    $expect($response->body, 'Internal Server Error');
    $expect($response->headers['X-Content-Type-Options'], 'nosniff');
});

$test('Missing PDO driver fails with an actionable message', static function () use ($throws): void {
    $throws(RuntimeException::class, static fn () => (new Database(['default' => ['missing:']]))->connection());
});

$databaseTargets = ['SQLite' => ['sqlite::memory:']];
foreach (['MySQL' => 'MYSQL', 'MariaDB' => 'MARIADB', 'PostgreSQL' => 'PGSQL'] as $label => $suffix) {
    $dsn = getenv('LITEPHP_TEST_' . $suffix . '_DSN');
    if ($dsn !== false) {
        $databaseTargets[$label] = [$dsn, getenv('LITEPHP_TEST_' . $suffix . '_USER') ?: null,
            getenv('LITEPHP_TEST_' . $suffix . '_PASSWORD') ?: null];
    }
}
foreach ($databaseTargets as $label => $settings) {
    $test("$label PDO prepared CRUD, validation, pagination and rollback", static function () use ($settings, $expect, $throws): void {
        $db = new Database(['default' => $settings, 'second' => $settings]);
        $expect($db->connection() === $db->connection('second'), false);
        $db->query('CREATE TEMPORARY TABLE litephp_test_rows (id INTEGER PRIMARY KEY, name VARCHAR(255) NOT NULL)');
        $rows = $db->table('litephp_test_rows');
        $value = "O'Reilly";
        $expect($rows->insert(['id' => 1, 'name' => $value]), 1);
        $expect($rows->where('name', $value)->first()['name'], $value);
        $throws(InvalidArgumentException::class, fn () => $rows->where('invalid column', 1));
        $throws(InvalidArgumentException::class, fn () => $rows->delete());
        $throws(LogicException::class, fn () => $db->transaction(function () use ($rows): void {
            $rows->insert(['id' => 2, 'name' => 'rolled back']);
            throw new LogicException('rollback');
        }));
        $expect($rows->orderBy('id')->paginate(1, 10)['total'], 1);
        $expect($rows->where('id', 1)->update(['name' => 'updated']), 1);
        $validator = new Validator($db);
        $expect($validator->validate(['name' => 'updated'], ['name' => ['exists:litephp_test_rows,name']]), []);
        $expect($validator->validate(['name' => 'updated'], ['name' => ['unique:litephp_test_rows,name']])['name'][0]['rule'], 'unique');
        $expect($rows->where('id', 1)->delete(), 1);
        $expect($rows->first(), null);
    });
}

$test('Validation reports localized errors and supports custom rules', static function () use ($expect): void {
    $validator = new Validator(messages: ['name.required' => 'Name is missing.']);
    $errors = $validator->validate(['date' => '2025-02-29', 'count' => '9', 'other' => 0], [
        'name' => ['required', 'string'],
        'date' => ['date'],
        'count' => ['integer', 'between:1,8'],
        'other' => [static fn ($value) => $value === 1],
        'optional' => ['nullable', 'string'],
    ]);
    $expect($errors['name'][0]['message'], 'Name is missing.');
    $expect(array_keys($errors), ['name', 'date', 'count', 'other']);
});

$test('Views escape untrusted text and reject out-of-root files', static function () use ($withTemp, $expect, $throws): void {
    $withTemp(static function (string $dir) use ($expect, $throws): void {
        file_put_contents("$dir/page.php", '<?php $view->layout("layout"); $view->section("title"); ?>Demo<?php $view->end(); ?><?= $view->escape($text) ?>');
        file_put_contents("$dir/layout.php", '<?= $view->yield("title") ?> <?= $view->yield("content") ?>');
        symlink(__FILE__, "$dir/external.php");
        $view = new View($dir);
        $expect($view->render('page', ['text' => '<b>']), 'Demo &lt;b&gt;');
        $throws(InvalidArgumentException::class, fn () => $view->render('../test'));
        $throws(InvalidArgumentException::class, fn () => Path::existingFile($dir, 'external.php'));
    });
});

$test('CSRF verifies tokens, auth rotates the session, and uploads require HTTP provenance', static function () use ($withTemp, $expect, $throws): void {
    $withTemp(static function (string $dir) use ($expect, $throws): void {
        session_save_path($dir);
        $session = new Session(false);
        $csrf = new Csrf($session);
        $next = static fn () => new Response();
        $expect($csrf->process(new Request('POST', '/'), $next)->status, 403);
        $token = $csrf->token();
        $expect($csrf->process(new Request('POST', '/', input: ['_token' => $token]), $next)->status, 200);
        $auth = new Auth($session);
        $before = session_id();
        $hash = Passwords::hash('passphrase');
        $expect($auth->login(7, 'incorrect', $hash), false);
        $expect($auth->login(7, 'passphrase', $hash), true);
        $expect(session_id() !== $before, true);
        $expect($auth->id(), 7);
        $expect($csrf->process(new Request('POST', '/', input: ['_token' => $token]), $next)->status, 403);
        $session->flash('status', 'ok');
        $expect($session->pullFlash('status'), 'ok');
        $expect($session->pullFlash('status'), null);
        $auth->logout();
        $expect($auth->id(), null);
        $session->close();
        $throws(InvalidArgumentException::class, fn () => Upload::validate(['tmp_name' => __FILE__, 'error' => UPLOAD_ERR_OK], 999999, ['text/plain']));
    });
});

$test('File cache, rate limiter and daily logger preserve expected results', static function () use ($withTemp, $expect): void {
    $withTemp(static function (string $dir) use ($expect): void {
        $cache = new FileCache($dir);
        $cache->set('entry', ['one'], 3);
        $expect($cache->get('entry'), ['one']);
        $cache->delete('entry');
        $expect($cache->get('entry', 'missing'), 'missing');
        $limit = new RateLimit($cache, 'test', 1, 3600);
        $request = new Request('GET', '/', remoteAddress: '127.0.0.1');
        $next = static fn () => new Response();
        $expect($limit->process($request, $next)->status, 200);
        $expect($limit->process($request, $next)->status, 429);
        (new Logger($dir))->log('INFO', 'test', ['nested' => ['password' => 'sensitive']]);
        $log = file_get_contents(glob("$dir/*.log")[0]);
        $expect(str_contains($log, 'sensitive'), false);
        $expect(str_contains($log, '[redacted]'), true);
    });
});
