<?php

declare(strict_types=1);

namespace App\Controllers;

use LitePHP\Http\Request;
use LitePHP\Http\Response;

final class HomeController
{
    public function index(Request $request): Response
    {
        $notes = getenv('LITEPHP_EXAMPLE_NOTES') === '1' ? '<p><a href="/notes">Open notes example</a></p>' : '';
        return Response::html('<!doctype html><html lang="en"><meta charset="utf-8"><title>LitePHP</title><h1>LitePHP</h1><p>Lightweight. Dependency-free. Deployment-ready.</p>' . $notes . '</html>');
    }
}
