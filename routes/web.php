<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\GalleryController;
use App\Controllers\NoteController;
use LitePHP\Router\Router;
use LitePHP\Security\Csrf;

return static function (Router $router): void {
    $router->add('GET', '/', [HomeController::class, 'index'], 'home');
    if (getenv('LITEPHP_UI_GALLERY') === '1') {
        $router->add('GET', '/ui', [GalleryController::class, 'index'], 'ui.gallery');
        $router->add('POST', '/ui', [GalleryController::class, 'index'], 'ui.submit', [Csrf::class]);
    }
    if (getenv('LITEPHP_EXAMPLE_NOTES') === '1') {
        $router->group('/notes', [Csrf::class], static function (Router $router): void {
            $router->add('GET', '/', [NoteController::class, 'index'], 'notes');
            $router->add('POST', '/', [NoteController::class, 'create'], 'notes.create');
            $router->add('POST', '/{id}', [NoteController::class, 'update'], 'notes.update', constraints: ['id' => '[0-9]+']);
            $router->add('POST', '/{id}/delete', [NoteController::class, 'delete'], 'notes.delete', constraints: ['id' => '[0-9]+']);
        });
    }
};
