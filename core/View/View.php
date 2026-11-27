<?php

declare(strict_types=1);

namespace LitePHP\View;

use InvalidArgumentException;
use LitePHP\Assets\Assets;
use LitePHP\Http\BasePath;
use LitePHP\Router\Router;
use LitePHP\Security\Path;
use LitePHP\Session\Session;
use Throwable;

final class View
{
    public function __construct(
        private readonly string $directory,
        private readonly ?Session $session = null,
        private readonly BasePath $base = new BasePath(),
        private readonly ?Assets $assets = null,
        private readonly ?Router $router = null,
    )
    {
    }

    public function render(string $name, array $data = []): string
    {
        $template = new Template($this, $this->session, $this->base, $this->assets, $this->router);
        $content = $this->include($name, $data, $template);
        return $template->finish($content, $data);
    }

    public function include(string $name, array $data, Template $template): string
    {
        if (!preg_match('~^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$~D', $name)) {
            throw new InvalidArgumentException('Invalid template name.');
        }
        $file = Path::existingFile($this->directory, $name . '.php');
        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $__data, Template $view): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data, $template);
            if (ob_get_level() !== $level + 1) {
                throw new \RuntimeException('Unclosed template section.');
            }
            return ob_get_clean();
        } catch (Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $error;
        }
    }
}
