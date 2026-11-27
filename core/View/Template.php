<?php

declare(strict_types=1);

namespace LitePHP\View;

use LitePHP\Assets\Assets;
use LitePHP\Http\BasePath;
use LitePHP\Router\Router;
use LitePHP\Security\Csrf;
use LitePHP\Session\Session;
use LogicException;

final class Template
{
    private ?string $layout = null;
    private ?string $active = null;
    private array $sections = [];

    public function __construct(
        private readonly View $view,
        private readonly ?Session $session,
        private readonly BasePath $base = new BasePath(),
        private readonly ?Assets $assets = null,
        private readonly ?Router $router = null,
    )
    {
    }

    public function url(string $path): string
    {
        return $this->base->url($path);
    }

    public function route(string $name, array $parameters = []): string
    {
        return ($this->router ?? throw new LogicException('This view has no router.'))->url($name, $parameters);
    }

    public function asset(string $name): string
    {
        return ($this->assets ?? new Assets(dirname(__DIR__, 2), $this->base))->url($name);
    }

    public function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function ui(string $name, array $props = []): string
    {
        $props = Components::validate($name, $props);
        $template = $name === 'drawer' ? 'modal' : $name;
        return $this->view->include('components/' . $template, ['props' => $props, 'component' => $name], $this);
    }

    public function layout(string $name): void
    {
        $this->layout = $name;
    }

    public function partial(string $name, array $data = []): string
    {
        return $this->view->render($name, $data);
    }

    public function section(string $name): void
    {
        if ($this->active !== null) {
            throw new LogicException('Template sections cannot be nested.');
        }
        $this->active = $name;
        ob_start();
    }

    public function end(): void
    {
        if ($this->active === null) {
            throw new LogicException('No section is open.');
        }
        $this->sections[$this->active] = ob_get_clean();
        $this->active = null;
    }

    public function yield(string $name): string
    {
        return $this->sections[$name] ?? '';
    }

    public function flash(string $name): string
    {
        return $this->escape($this->session?->pullFlash($name));
    }

    public function csrfField(): string
    {
        $session = $this->session ?? throw new LogicException('The template requires a session.');
        return '<input type="hidden" name="_token" value="' . $this->escape((new Csrf($session))->token()) . '">';
    }

    public function finish(string $content, array $data): string
    {
        $this->sections['content'] ??= $content;
        return $this->layout === null ? $content : $this->view->include($this->layout, $data, $this);
    }
}
