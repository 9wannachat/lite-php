<?php

declare(strict_types=1);

namespace LitePHP\Autoload;

final class Loader
{
    public function __construct(private array $prefixes, private array $classMap = [])
    {
        uksort($this->prefixes, static fn ($a, $b) => strlen($b) <=> strlen($a));
    }

    public function register(): void
    {
        spl_autoload_register($this->load(...));
    }

    public function load(string $class): void
    {
        if (isset($this->classMap[$class])) {
            require $this->classMap[$class];
            return;
        }

        foreach ($this->prefixes as $prefix => $directory) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }
            $parts = explode('\\', substr($class, strlen($prefix)));
            $parts[array_key_last($parts)] .= '.php';
            foreach ($parts as $index => $part) {
                $name = $index === array_key_last($parts) ? substr($part, 0, -4) : $part;
                if (!preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z_0-9\x80-\xff]*$/D', $name)
                    || !is_dir($directory) || !in_array($part, scandir($directory) ?: [], true)) {
                    continue 2;
                }
                $directory .= DIRECTORY_SEPARATOR . $part;
                if (is_link($directory)) {
                    continue 2;
                }
            }
            if (is_file($directory)) {
                require $directory;
                return;
            }
        }
    }
}
