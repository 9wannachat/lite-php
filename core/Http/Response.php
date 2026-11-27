<?php

declare(strict_types=1);

namespace LitePHP\Http;

use Closure;
use InvalidArgumentException;

final class Response
{
    public function __construct(
        public readonly string|Closure $body = '',
        public readonly int $status = 200,
        public readonly array $headers = [],
        public readonly array $cookies = [],
    ) {
        if ($status < 100 || $status > 599) {
            throw new InvalidArgumentException('Invalid HTTP status.');
        }
        foreach ($headers as $name => $value) {
            if (!preg_match("/^[!#$%&'*+.^_\x60|~0-9A-Za-z-]+$/D", (string) $name)
                || !is_string($value) || preg_match('/[\x00-\x08\x0a-\x1f\x7f]/', $value)) {
                throw new InvalidArgumentException('Invalid HTTP header.');
            }
        }
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_THROW_ON_ERROR), $status, ['Content-Type' => 'application/json']);
    }

    public static function redirect(string $location, int $status = 303): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public static function stream(Closure $writer, array $headers = []): self
    {
        return new self($writer, 200, $headers);
    }

    public static function download(string $path, string $filename): self
    {
        if (!is_file($path) || !is_readable($path) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]*$/D', $filename)) {
            throw new InvalidArgumentException('Invalid download.');
        }
        return self::stream(static function () use ($path): void {
            if (readfile($path) === false) {
                throw new \RuntimeException('Unable to read download.');
            }
        }, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="' . $filename . '"']);
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = array_filter($this->headers, static fn ($key) => strcasecmp($key, $name) !== 0, ARRAY_FILTER_USE_KEY);
        return new self($this->body, $this->status, [...$headers, $name => $value], $this->cookies);
    }

    public function withCookie(string $name, string $value, array $options = []): self
    {
        return new self($this->body, $this->status, $this->headers,
            [...$this->cookies, [$name, $value, $options + ['path' => '/', 'httponly' => true, 'secure' => true, 'samesite' => 'Lax']]]);
    }

    public function send(bool $head = false): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        foreach ($this->cookies as [$name, $value, $options]) {
            if (!setcookie($name, $value, $options)) {
                throw new \RuntimeException('Unable to send cookie.');
            }
        }
        if ($head || $this->status < 200 || in_array($this->status, [204, 205, 304], true)) {
            return;
        }
        if ($this->body instanceof Closure) {
            ($this->body)();
        } else {
            echo $this->body;
        }
    }
}
