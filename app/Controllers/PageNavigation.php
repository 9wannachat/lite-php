<?php

declare(strict_types=1);

namespace App\Controllers;

final class PageNavigation
{
    public static function links(): array
    {
        $links = [['href' => '/', 'label' => 'Home']];
        if (getenv('LITEPHP_EXAMPLE_NOTES') === '1') {
            $links[] = ['href' => '/notes', 'label' => 'Notes'];
        }
        if (getenv('LITEPHP_UI_GALLERY') === '1') {
            $links[] = ['href' => '/ui', 'label' => 'Component gallery'];
        }
        return $links;
    }
}
