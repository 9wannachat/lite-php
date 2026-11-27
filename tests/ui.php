<?php

declare(strict_types=1);

use LitePHP\Http\Request;
use LitePHP\View\Template;
use LitePHP\View\View;

$test('UI components validate props and escape user-supplied text and attributes', static function () use ($expect, $throws): void {
    $view = new Template(new View(dirname(__DIR__) . '/resources/views'), null);
    $body = $view->ui('button', ['label' => '<img onerror="example">', 'variant' => 'primary']);
    $expect(str_contains($body, '&lt;img onerror=&quot;example&quot;&gt;'), true);
    $expect(str_contains($body, '<img'), false);
    $input = $view->ui('input', ['id' => 'account', 'label' => 'Account', 'value' => '"><b>', 'error' => 'Required']);
    $expect(str_contains($input, 'value="&quot;&gt;&lt;b&gt;"'), true);
    $expect(str_contains($input, 'aria-describedby="account-error"'), true);
    $table = $view->ui('table', ['label' => 'Accounts', 'columns' => ['Name'], 'rows' => [['<b>']]]);
    $expect(str_contains($table, '<td>&lt;b&gt;</td>'), true);

    foreach (['//example.test', '/%2fexample.test', 'javascript:demo', '/\\example.test'] as $url) {
        $throws(InvalidArgumentException::class, fn () => $view->ui('button', ['label' => 'Open', 'href' => $url]));
    }
    $throws(InvalidArgumentException::class, static fn () => $view->ui('../home', []));
    $throws(InvalidArgumentException::class, static fn () => $view->ui('button', ['label' => 'Save', 'html' => '<b>']));
    $throws(InvalidArgumentException::class, static fn () => $view->ui('button', ['label' => 'Save', 'variant' => 'custom']));
    $throws(InvalidArgumentException::class, static fn () => $view->ui('drawer', ['id' => '" invalid', 'title' => 'Title', 'message' => 'Message']));
    $throws(InvalidArgumentException::class, static fn () => $view->ui('table',
        ['label' => 'Accounts', 'columns' => ['Name'], 'rows' => [['Name', 'Extra']]]));
});

$test('Gallery is disabled by default and the home page bundles same-origin assets', static function () use ($expect): void {
    $previous = getenv('LITEPHP_UI_GALLERY');
    putenv('LITEPHP_UI_GALLERY=0');
    try {
        $app = require dirname(__DIR__) . '/bootstrap.php';
        $headers = ['Host' => 'localhost'];
        $expect($app->handle(new Request('GET', '/ui', headers: $headers))->status, 404);
        $expect($app->handle(new Request('POST', '/ui', headers: $headers))->status, 404);
        $home = $app->handle(new Request('GET', '/', headers: $headers));
        $expect($home->status, 200);
        $expect(str_contains($home->body, 'href="/assets/app.css?v='), true);
        $expect(str_contains($home->body, 'href="/ui"'), false);
        $expect(str_contains($home->headers['Content-Security-Policy'], "'unsafe-eval'"), false);
    } finally {
        putenv($previous === false ? 'LITEPHP_UI_GALLERY' : 'LITEPHP_UI_GALLERY=' . $previous);
    }
});
