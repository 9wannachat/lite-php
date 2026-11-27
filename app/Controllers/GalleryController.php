<?php

declare(strict_types=1);

namespace App\Controllers;

use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Router\Router;
use LitePHP\Validation\Validator;
use LitePHP\View\View;

final class GalleryController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly PageNavigation $navigation,
        private readonly Router $router,
    )
    {
    }

    public function index(Request $request): Response
    {
        $input = $request->method === 'POST' ? ($request->input['name'] ?? '') : '';
        $errors = $request->method === 'POST'
            ? $this->validator->validate(['name' => $input], ['name' => ['required', 'string', 'max:80']])
            : [];
        $data = [
            'title' => 'Component gallery',
            'navigation' => $this->navigation->links(),
            'current' => $this->router->url('ui.gallery'),
            'page' => ($request->query['page'] ?? null) === '2' ? 2 : 1,
            'name' => is_string($input) ? $input : '',
            'error' => isset($errors['name']) ? 'Enter a name of 1–80 characters.' : null,
            'saved' => $request->method === 'POST' && $errors === [],
        ];
        $fragment = $request->method === 'POST' && $request->header('HX-Request') === 'true';
        return Response::html($this->view->render($fragment ? 'gallery-form' : 'gallery', $data),
            $errors === [] ? 200 : 422)
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('Vary', 'HX-Request');
    }
}
