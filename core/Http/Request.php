<?php

declare(strict_types=1);

namespace LitePHP\Http;

final class Request
{
    public readonly array $headers;

    public function __construct(
        public readonly string $method,
        public readonly string $uri,
        public readonly array $query = [],
        public readonly array $input = [],
        array $headers = [],
        public readonly array $cookies = [],
        public readonly array $files = [],
        public readonly string $body = '',
        public readonly string $remoteAddress = '',
        public readonly array $params = [],
    ) {
        $this->headers = array_change_key_case($headers, CASE_LOWER);
    }

    public static function capture(): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_') || in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = str_replace('_', '-', preg_replace('/^HTTP_/', '', $key));
                $headers[$name] = $value;
            }
        }
        $body = file_get_contents('php://input');
        if ($body === false) {
            throw new \RuntimeException('Unable to read the request body.');
        }
        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/',
            $_GET, $_POST, $headers, $_COOKIE, $_FILES, $body, $_SERVER['REMOTE_ADDR'] ?? '');
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function json(): mixed
    {
        return json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
    }

    public function withParams(array $params): self
    {
        return new self($this->method, $this->uri, $this->query, $this->input, $this->headers,
            $this->cookies, $this->files, $this->body, $this->remoteAddress, $params);
    }

    public function clientIp(array $trustedProxies = []): string
    {
        $ip = $this->remoteAddress;
        foreach (array_reverse(explode(',', $this->header('X-Forwarded-For') ?? '')) as $candidate) {
            $candidate = trim($candidate);
            if (!in_array($ip, $trustedProxies, true) || !filter_var($candidate, FILTER_VALIDATE_IP)) {
                break;
            }
            $ip = $candidate;
        }
        return $ip;
    }
}
