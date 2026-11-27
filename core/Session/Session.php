<?php

declare(strict_types=1);

namespace LitePHP\Session;

use RuntimeException;

final class Session
{
    public function __construct(
        private readonly bool $secure = true,
        private readonly int $idleSeconds = 1800,
        private readonly ?string $cookieName = null,
        private readonly string $cookiePath = '/',
        private readonly ?string $savePath = null,
    )
    {
        if ($idleSeconds < 1) {
            throw new \InvalidArgumentException('Session timeout must be positive.');
        }
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $options = [
            'name' => $this->cookieName ?? session_name(),
            'use_strict_mode' => 1, 'use_only_cookies' => 1, 'use_trans_sid' => 0,
            'cookie_httponly' => true, 'cookie_secure' => $this->secure,
            'cookie_path' => $this->cookiePath, 'cookie_samesite' => 'Lax',
        ];
        if ($this->savePath !== null) {
            if ((!is_dir($this->savePath) && !@mkdir($this->savePath, 0700, true) && !is_dir($this->savePath))
                || !is_writable($this->savePath)) {
                throw new RuntimeException('Application session storage is unavailable.');
            }
            $options['save_path'] = $this->savePath;
        }
        if (!session_start($options)) {
            throw new RuntimeException('Unable to start the session.');
        }
        $now = time();
        if (isset($_SESSION['_lite_seen']) && $now - $_SESSION['_lite_seen'] >= $this->idleSeconds) {
            $_SESSION = [];
            $this->regenerate();
        }
        $_SESSION['_lite_seen'] = $now;
    }

    public function regenerate(): void
    {
        $this->start();
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Unable to regenerate the session.');
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $_SESSION['_lite_values'][$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION['_lite_values'][$key] = $value;
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION['_lite_values'][$key]);
    }

    public function flash(string $key, string $value): void
    {
        $this->start();
        $_SESSION['_lite_flash'][$key] = $value;
    }

    public function pullFlash(string $key): ?string
    {
        $this->start();
        $value = $_SESSION['_lite_flash'][$key] ?? null;
        unset($_SESSION['_lite_flash'][$key]);
        return $value;
    }

    public function clear(): void
    {
        $this->start();
        $_SESSION = [];
        $this->regenerate();
    }

    public function close(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !session_write_close()) {
            throw new RuntimeException('Unable to save the session.');
        }
    }
}
