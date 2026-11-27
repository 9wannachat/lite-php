<?php

declare(strict_types=1);

namespace LitePHP\Http;

use InvalidArgumentException;

final class BasePath
{
    public readonly string $prefix;

    public function __construct(string $prefix = '')
    {
        if ($prefix !== '' && !preg_match('~^(?:/[A-Za-z0-9_-][A-Za-z0-9_.-]*)+/?$|^/$~D', $prefix)) {
            throw new InvalidArgumentException('Invalid application base path.');
        }
        $this->prefix = rtrim($prefix, '/');
    }

    public static function detect(array $server, string|false $environment = false): self
    {
        foreach ([$server['LITEPHP_BASE_PATH'] ?? false, $server['REDIRECT_LITEPHP_BASE_PATH'] ?? false, $environment] as $override) {
            if (is_string($override)) {
                return new self($override);
            }
        }

        $script = $server['SCRIPT_NAME'] ?? '';
        $script = is_string($script) ? $script : '';
        if (PHP_SAPI === 'cli-server' || !str_ends_with($script, '/index.php')) {
            return new self();
        }
        $location = substr($script, 0, -strlen('/index.php'));
        if (str_ends_with($location, '/public') && isset($server['LITEPHP_PORTABLE_ENTRY'])) {
            $location = substr($location, 0, -strlen('/public'));
        }
        return new self($location);
    }

    public function url(string $path): string
    {
        $decoded = rawurldecode($path);
        if (!str_starts_with($path, '/') || str_starts_with($decoded, '//')
            || str_contains($decoded, '\\') || preg_match('/[\x00-\x1f\x7f]/', $decoded)) {
            throw new InvalidArgumentException('Expected an application-local absolute path.');
        }
        return $this->prefix . $path;
    }

    public function strip(string $path): ?string
    {
        if ($this->prefix === '') {
            return $path;
        }
        if ($path === $this->prefix) {
            return '/';
        }
        return str_starts_with($path, $this->prefix . '/') ? substr($path, strlen($this->prefix)) : null;
    }

    public function cookiePath(): string
    {
        return $this->prefix ?: '/';
    }

    public function cookieName(?string $applicationId = null): ?string
    {
        if ($this->prefix === '' && $applicationId === null) {
            return null;
        }

        return 'LitePHP' . substr(hash('sha256', $this->prefix . ':' . ($applicationId ?? '')), 0, 24);
    }
}
