<?php

declare(strict_types=1);

namespace LitePHP\Middleware;

use LitePHP\Http\Request;
use LitePHP\Http\Response;

interface Middleware
{
    public function process(Request $request, callable $next): Response;
}
