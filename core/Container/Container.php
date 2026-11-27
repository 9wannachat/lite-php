<?php

declare(strict_types=1);

namespace LitePHP\Container;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

final class Container
{
    private array $bindings = [];
    private array $instances = [];
    private array $resolving = [];

    public function bind(string $id, string|Closure $target): void
    {
        unset($this->instances[$id]);
        $this->bindings[$id] = [$target, false];
    }

    public function singleton(string $id, string|Closure $target): void
    {
        unset($this->instances[$id]);
        $this->bindings[$id] = [$target, true];
    }

    public function instance(string $id, object $value): void
    {
        unset($this->bindings[$id]);
        $this->instances[$id] = $value;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->bindings[$id])
            || (class_exists($id) && (new ReflectionClass($id))->isInstantiable());
    }

    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }
        if (isset($this->resolving[$id])) {
            throw new RuntimeException("Circular dependency while resolving $id.");
        }
        [$target, $shared] = $this->bindings[$id] ?? [$id, false];
        $this->resolving[$id] = true;

        try {
            $object = $target instanceof Closure ? $target($this)
                : ($target === $id ? $this->construct($id) : $this->get($target));
            if (!is_object($object)) {
                throw new RuntimeException("Binding $id must return an object.");
            }
            if ($shared) {
                $this->instances[$id] = $object;
            }
            return $object;
        } finally {
            unset($this->resolving[$id]);
        }
    }

    public function resolve(string $id): object
    {
        return $this->get($id);
    }

    private function construct(string $class): object
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("Cannot instantiate $class.");
        }
        $arguments = [];
        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if ($parameter->isVariadic()) {
                continue;
            }
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())) {
                $arguments[] = $this->get($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new RuntimeException("Cannot resolve {$parameter->getName()} for $class.");
            }
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
