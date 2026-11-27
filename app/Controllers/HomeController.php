<?php

declare(strict_types=1);

namespace App\Controllers;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Router\Router;
use LitePHP\View\View;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly PageNavigation $navigation,
        private readonly Router $router,
    )
    {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('home', [
            'title' => 'Home',
            'navigation' => $this->navigation->links(),
            'current' => $this->router->url('home'),
        ]));
    }
}
