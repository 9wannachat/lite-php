<?php

declare(strict_types=1);

use LitePHP\Assets\Assets;
use LitePHP\Http\BasePath;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Release\CachePolicy;
use LitePHP\Release\Manifest;
use LitePHP\Release\UpgradeManager;
use LitePHP\Router\Router;

$test('Mounted routes generate and match only application-local paths', static function () use ($expect, $throws): void {
    $base = BasePath::detect(['LITEPHP_BASE_PATH' => '/apps/hrm/']);
    $expect($base->prefix, '/apps/hrm');
    $expect($base->cookiePath(), '/apps/hrm');
    $expect($base->cookieName() === (new BasePath('/apps/crm'))->cookieName(), false);
    $expect((new BasePath())->cookieName(), null);
    $throws(InvalidArgumentException::class, static fn () => new BasePath('/app/../other'));
    $throws(InvalidArgumentException::class, static fn () => $base->url('//example.test'));
    $router = new Router($base);
    $router->add('GET', '/notes/{id}', static fn () => new Response(), 'notes.show');
    $expect($router->url('notes.show', ['id' => 2]), '/apps/hrm/notes/2');
    $expect($router->match(new Request('GET', '/apps/hrm/notes/2?q=x'))[1], ['id' => '2']);
    $expect($router->match(new Request('GET', '/apps/hrm-other/notes/2'))[0], null);
});

$test('HTTP response cache policy distinguishes public HTML from session content', static function () use ($expect): void {
    $cookie = 'DemoLitePHP';
    $policy = new CachePolicy($cookie);
    $next = static fn () => Response::html('Demo');
    // The cache policy does not rely on session cookies alone for request privacy.
    $expect($policy->process(new Request('GET', '/', cookies: [$cookie => 'synthetic']), $next)->headers['Cache-Control'], 'private, no-store');
    $expect($policy->process(new Request('GET', '/', headers: ['Authorization' => 'Bearer synthetic']), $next)->headers['Cache-Control'], 'private, no-store');
    $expect($policy->process(new Request('POST', '/'), $next)->headers['Cache-Control'], 'private, no-store');
    $expect($policy->process(new Request('GET', '/'), static fn () => Response::html('Demo')->withCookie('notice', 'seen'))->headers['Cache-Control'], 'private, no-store');
});

$test('Release manifests validate file digests and distinguish interrupted installs', static function () use ($expect, $throws): void {
    $root = sys_get_temp_dir() . '/litephp-release-check-' . bin2hex(random_bytes(8));
    mkdir($root . '/public/assets', 0700, true);
    mkdir($root . '/persistent', 0700);
    $paths = ['bootstrap.php', 'public/index.php', 'ASSETS.json'];
    try {
        file_put_contents($root . '/bootstrap.php', 'fixture');
        file_put_contents($root . '/public/index.php', 'fixture');
        file_put_contents($root . '/ASSETS.json', '{"files":{}}');
        file_put_contents($root . '/persistent/app-data.txt', 'preserved');
        $files = [];
        foreach ($paths as $path) {
            $files[$path] = hash_file('sha256', "$root/$path");
        }
        $config = [
            'storage' => $root . '/persistent', 'framework_version' => '1.2.0', 'maintenance' => false,
            'mode' => 'manual', 'direct_id' => null, 'connection' => null, 'retry' => '',
        ];
        $noDatabase = static fn () => throw new RuntimeException('No database should be required by this release.');
        $next = static fn () => Response::html('ready');
        $request = new Request('GET', '/');
        $release = [
            'schema' => 1, 'id' => str_repeat('a', 32), 'framework_version' => '1.2.0', 'application_version' => '1.0.0',
            'profile' => 'standard', 'built_at' => '2026-11-28T00:00:00+00:00', 'files' => $files,
        ];
        file_put_contents("$root/RELEASE.json", json_encode($release, JSON_THROW_ON_ERROR));

        $manager = new UpgradeManager($root, $config, $noDatabase);
        $expect($manager->process($request, $next)->status, 200);
        $state = "$root/persistent/.litephp/installed.json";
        $installed = json_decode(file_get_contents($state), true, flags: JSON_THROW_ON_ERROR);
        $expect($installed['id'], str_repeat('a', 32));
        $expect($installed['cache_namespace'], $manager->cacheNamespace());

        $release['id'] = str_repeat('b', 32);
        $release['application_version'] = '1.0.1';
        $release['files']['bootstrap.php'] = hash('sha256', 'copied later');
        file_put_contents("$root/RELEASE.json", json_encode($release, JSON_THROW_ON_ERROR));
        $expect($manager->process($request, $next)->status, 503);
        $expect(json_decode(file_get_contents($state), true)['id'], str_repeat('a', 32));
        file_put_contents("$root/bootstrap.php", 'copied later');
        $expect($manager->process($request, $next)->status, 503);
        $lock = fopen("$root/persistent/.litephp/upgrade.lock", 'c');
        flock($lock, LOCK_EX);
        $config['retry'] = 'operator-verified-retry';
        $retry = new UpgradeManager($root, $config, $noDatabase);
        try {
            $expect($retry->process($request, $next)->status, 503);
        } finally {
            fclose($lock);
        }
        $expect($retry->process($request, $next)->status, 200);
        $expect(json_decode(file_get_contents($state), true)['id'], str_repeat('b', 32));
        $expect(file_get_contents("$root/persistent/app-data.txt"), 'preserved');
        unlink("$root/RELEASE.json");
        $expect($retry->process($request, $next)->status, 503);
        $throws(RuntimeException::class, static fn () => Manifest::verifyFiles($root, ['../private' => str_repeat('a', 64)]));
    } finally {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($root);
    }
});

$test('Asset URLs respect mounts and content hashes without cache invalidation of unchanged files', static function () use ($expect, $throws): void {
    $root = sys_get_temp_dir() . '/litephp-asset-check-' . bin2hex(random_bytes(8));
    mkdir($root . '/public/assets', 0700, true);
    $files = ['app.js', 'app.css', 'app.a82f19.js'];
    try {
        foreach ($files as $file) {
            file_put_contents("$root/public/assets/$file", $file);
        }
        $base = new BasePath('/crm');
        $direct = new Assets($root, $base);
        $javascript = $direct->url('app.js');
        $stylesheet = $direct->url('app.css');
        file_put_contents("$root/public/assets/app.js", 'changed content');
        $expect($direct->url('app.js') === $javascript, false);
        $expect($direct->url('app.css'), $stylesheet);
        file_put_contents("$root/ASSETS.json", '{"assets":{"app.js":"app.a82f19.js"}}');
        $compiled = new Assets($root, $base);
        $expect($compiled->url('app.js'), '/crm/assets/app.a82f19.js');
        $throws(InvalidArgumentException::class, static fn () => $compiled->url('../app.js'));
    } finally {
        foreach ($files as $file) {
            unlink("$root/public/assets/$file");
        }
        unlink("$root/ASSETS.json");
        rmdir("$root/public/assets");
        rmdir("$root/public");
        rmdir($root);
    }
});

$test('Release precedence follows SemVer rules independently of build metadata', static function () use ($expect): void {
    $expect(Manifest::validVersion('2.0.0-rc.01'), false);
    $expect(Manifest::validVersion('2.0.0-rc.1+repeat'), true);
    $expect(Manifest::compareVersions('2.0.0+more', '2.0.0+less'), 0);
    $expect(Manifest::compareVersions('2.0.0-rc.2', '2.0.0-rc.10'), -1);
    $expect(Manifest::compareVersions('2.0.0-rc.1', '2.0.0'), -1);
    $expect(Manifest::compareVersions('99999999999999999999999.0.0', '3.0.0'), 1);
});

$test('Automatic upgrade blocks failed SQLite migrations and preserves the installed marker', static function () use ($expect): void {
    $root = sys_get_temp_dir() . '/litephp-upgrade-' . bin2hex(random_bytes(8));
    mkdir($root . '/database/migrations', 0700, true);
    mkdir($root . '/storage', 0700);
    try {
        $database = new LitePHP\Database\Database(['default' => ['sqlite:' . $root . '/storage/app.sqlite']]);
        $pdo = $database->connection();
        $pdo->exec('CREATE TABLE persistent_content (id INTEGER)');
        $pdo->exec('INSERT INTO persistent_content VALUES (7)');
        $config = [
            'storage' => $root . '/storage', 'framework_version' => '1.2.0', 'application_version' => '1.0.0',
            'maintenance' => false, 'mode' => 'safe-auto', 'direct_id' => 'original', 'connection' => null,
            'retry' => '', 'approved' => [], 'recovery_plan' => null,
        ];
        $request = new Request('GET', '/');
        $next = static fn () => Response::html('ready');
        $manager = static fn (array $settings) => new UpgradeManager($root, $settings, static fn () => $database);
        $expect($manager($config)->process($request, $next)->status, 200);
        $state = $root . '/storage/.litephp/installed.json';
        $installed = file_get_contents($state);

        $id = '20261128000000_new_table';
        $path = "$root/database/migrations/$id.json";
        $operation = ['op' => 'create-table', 'table' => 'upgrade_fixture', 'columns' => [
            ['name' => 'id', 'type' => 'integer'],
        ]];
        file_put_contents($path, json_encode(['safety' => 'safe', 'up' => [$operation, $operation], 'down' => []]));
        $config['direct_id'] = 'next-release';
        $config['approved'][$id] = hash_file('sha256', $path);
        $expect($manager($config)->process($request, $next)->status, 503);
        $expect(file_get_contents($state), $installed);
        $expect((int) $pdo->query('SELECT id FROM persistent_content')->fetchColumn(), 7);
        $expect((int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE name='upgrade_fixture'")->fetchColumn(), 0);

        file_put_contents($path, json_encode(['safety' => 'safe', 'up' => [$operation], 'down' => []]));
        $config['approved'][$id] = hash_file('sha256', $path);
        $config['retry'] = 'review-complete';
        $expect($manager($config)->process($request, $next)->status, 200);
        $expect(json_decode(file_get_contents($state), true)['id'], 'next-release');
        $expect((int) $pdo->query('SELECT id FROM persistent_content')->fetchColumn(), 7);
    } finally {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($root);
    }
});
