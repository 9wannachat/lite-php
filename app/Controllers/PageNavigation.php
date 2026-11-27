<?php

declare(strict_types=1);

namespace App\Controllers;

use LitePHP\Router\Router;

final class PageNavigation
{
    public function __construct(private readonly Router $router)
    {
    }

    public function links(): array
    {
        $links = [['href' => $this->router->url('home'), 'label' => 'Home']];
        if (getenv('LITEPHP_EXAMPLE_NOTES') === '1') {
            $links[] = ['href' => $this->router->url('notes'), 'label' => 'Notes'];
        }
        if (getenv('LITEPHP_UI_GALLERY') === '1') {
            $links[] = ['href' => $this->router->url('ui.gallery'), 'label' => 'Component gallery'];
        }
        return $links;
    }
}
