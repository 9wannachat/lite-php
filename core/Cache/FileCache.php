<?php

declare(strict_types=1);

namespace LitePHP\Cache;

use InvalidArgumentException;
use RuntimeException;

final class FileCache
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory)
            && !@mkdir($directory, 0700, true)
            && !is_dir($directory)) {
            throw new RuntimeException('Unable to create cache directory.');
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->access($key, static fn ($value, int $expiry) => $expiry > time() ? $value : $default);
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        $this->update($key, $ttl, static fn () => $value);
    }

    public function update(string $key, int $ttl, callable $change): mixed
    {
        if ($ttl < 1 || $ttl > PHP_INT_MAX - time()) {
            throw new InvalidArgumentException('Invalid cache TTL.');
        }
        return $this->access($key, function ($value, int $expiry, string $path) use ($ttl, $change) {
            $now = time();
            $value = $change($expiry > $now ? $value : null);
            $data = json_encode([$now + $ttl, $value], JSON_THROW_ON_ERROR);
            $temp = tempnam($this->directory, 'write-');
            if ($temp === false) {
                throw new RuntimeException('Unable to create cache temporary file.');
            }
            try {
                if (file_put_contents($temp, $data) !== strlen($data) || !rename($temp, $path)) {
                    throw new RuntimeException('Unable to write cache entry.');
                }
            } finally {
                if (is_file($temp) && !unlink($temp)) {
                    throw new RuntimeException('Unable to remove cache temporary file.');
                }
            }
            return $value;
        });
    }

    public function delete(string $key): void
    {
        $this->access($key, static function ($value, int $expiry, string $path): void {
            if (is_file($path) && !unlink($path)) {
                throw new RuntimeException('Unable to remove cache entry.');
            }
        });
    }

    private function access(string $key, callable $action): mixed
    {
        $hash = hash('sha256', $key);
        $path = $this->directory . '/' . $hash . '.json';
        $lock = fopen($this->directory . '/lock-' . substr($hash, 0, 2), 'c');
        if ($lock === false) {
            throw new RuntimeException('Unable to open cache lock.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Unable to acquire cache lock.');
            }
            $stored = is_file($path) ? file_get_contents($path) : '[]';
            if ($stored === false) {
                throw new RuntimeException('Unable to read cache entry.');
            }
            [$expiry, $value] = json_decode($stored, true, 512, JSON_THROW_ON_ERROR) + [0, null];
            return $action($value, $expiry, $path);
        } finally {
            fclose($lock);
        }
    }
}
