<?php

declare(strict_types=1);

namespace LitePHP\Assets;

use InvalidArgumentException;
use LitePHP\Http\BasePath;
use RuntimeException;

final class Assets
{
    private ?array $files = null;

    public function __construct(private readonly string $root, private readonly BasePath $base)
    {
    }

    public function url(string $name): string
    {
        if (!self::validName($name, false)) {
            throw new InvalidArgumentException('Invalid logical asset name.');
        }
        $assets = $this->manifest();
        if ($assets !== [] && !array_key_exists($name, $assets)) {
            throw new RuntimeException("Asset is missing from the release manifest: $name.");
        }
        $filename = $assets[$name] ?? $name;
        $path = $this->root . '/public/assets/' . $filename;
        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException("Bundled asset is unavailable: $name.");
        }
        if (isset($assets[$name])) {
            return $this->base->url('/assets/' . $filename);
        }

        $checksum = hash_file('sha256', $path);
        if ($checksum === false) {
            throw new RuntimeException("Cannot calculate asset version for $name.");
        }
        return $this->base->url('/assets/' . $name . '?v=' . substr($checksum, 0, 16));
    }

    public static function validName(string $name, bool $hashed): bool
    {
        $version = $hashed ? '\.[a-f0-9]{6,64}' : '';
        return preg_match('~^[a-z0-9-]+' . $version . '\.(?:css|js|svg|woff2)$~D', $name) === 1;
    }

    private function manifest(): array
    {
        if ($this->files !== null) {
            return $this->files;
        }
        $path = $this->root . '/ASSETS.json';
        if (!is_file($path)) {
            return $this->files = [];
        }
        $content = file_get_contents($path);
        $data = $content === false ? null : json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data) || (isset($data['assets']) && !is_array($data['assets']))) {
            throw new RuntimeException('Invalid asset manifest.');
        }
        $entries = $data['assets'] ?? [];
        foreach ($entries as $name => $file) {
            if (!is_string($name) || !is_string($file) || !self::validName($name, false)
                || !self::validName($file, true) || pathinfo($name, PATHINFO_EXTENSION) !== pathinfo($file, PATHINFO_EXTENSION)) {
                throw new RuntimeException('Invalid asset manifest entry.');
            }
        }
        return $this->files = $entries;
    }
}
