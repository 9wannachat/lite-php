<?php

declare(strict_types=1);

use LitePHP\Auth\Auth;
use LitePHP\Auth\RequireAuth;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Security\Csrf;
use LitePHP\Security\Passwords;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($path) || !preg_match('~(?:^|/)__deployment/(login|private)$~D', $path)) {
    return;
}
$directory = dirname($_SERVER['SCRIPT_FILENAME']);
$root = basename($directory) === 'public' ? dirname($directory) : $directory;
$app = require $root . '/bootstrap.php';
$auth = $app->container->get(Auth::class);
$app->router->add('POST', '/__deployment/login', static function (Request $request) use ($auth): Response {
    $password = $request->input['password'] ?? null;
    $accepted = is_string($password)
        && $auth->login('deployment-fixture', $password, Passwords::hash('local test passphrase'));

    return Response::html($accepted ? 'Authenticated' : 'Unauthorized', $accepted ? 200 : 401);
}, middleware: [Csrf::class]);
$app->router->add('GET', '/__deployment/private', static fn (): Response => Response::html('Private test page'),
    middleware: [RequireAuth::class]);
$app->run(Request::capture());
exit;
