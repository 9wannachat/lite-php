<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\NoteRepository;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Router\Router;
use LitePHP\Validation\Validator;
use LitePHP\View\View;

final class NoteController
{
    public function __construct(
        private readonly NoteRepository $notes,
        private readonly View $view,
        private readonly Validator $validator,
        private readonly PageNavigation $navigation,
        private readonly Router $router,
    )
    {
    }

    public function index(Request $request): Response
    {
        return $this->page();
    }

    public function create(Request $request): Response
    {
        $errors = $this->errors($request);
        if ($errors !== []) {
            return $this->page($errors);
        }
        $this->notes->create(trim($request->input['title']));
        return Response::redirect($this->router->url('notes'));
    }

    public function update(Request $request): Response
    {
        $id = filter_var($request->params['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::html('Not Found', 404);
        }
        $errors = $this->errors($request);
        if ($errors !== []) {
            return $this->page($errors);
        }
        $this->notes->update($id, trim($request->input['title']));
        return Response::redirect($this->router->url('notes'));
    }

    public function delete(Request $request): Response
    {
        $id = filter_var($request->params['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::html('Not Found', 404);
        }
        $this->notes->delete($id);
        return Response::redirect($this->router->url('notes'));
    }

    private function errors(Request $request): array
    {
        return $this->validator->validate($request->input, ['title' => ['required', 'string', 'max:120']]);
    }

    private function page(array $errors = []): Response
    {
        return Response::html($this->view->render('notes', [
            'notes' => $this->notes->all(),
            'errors' => $errors,
            'title' => 'Notes',
            'navigation' => $this->navigation->links(),
            'current' => $this->router->url('notes'),
        ]),
            $errors === [] ? 200 : 422);
    }
}
