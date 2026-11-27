<?php

declare(strict_types=1);

namespace LitePHP\View;

use InvalidArgumentException;

final class Components
{
    private const SCHEMAS = [
        'button' => ['label' => 'text', 'variant' => 'variant?', 'type' => 'buttonType?', 'href' => 'path?', 'target' => 'id?', 'disabled' => 'bool?'],
        'input' => ['id' => 'id', 'label' => 'text', 'value' => 'text?', 'type' => 'inputType?', 'error' => 'text?', 'required' => 'bool?', 'name' => 'id?', 'maxLength' => 'positive?'],
        'select' => ['id' => 'id', 'label' => 'text', 'options' => 'options', 'value' => 'text?', 'error' => 'text?', 'required' => 'bool?'],
        'checkbox' => ['id' => 'id', 'label' => 'text', 'checked' => 'bool?'],
        'navigation' => ['label' => 'text', 'links' => 'links', 'current' => 'path?'],
        'sidebar' => ['label' => 'text', 'links' => 'links', 'current' => 'path?'],
        'table' => ['label' => 'text', 'columns' => 'texts', 'rows' => 'rows'],
        'pagination' => ['previous' => 'path?', 'next' => 'path?', 'page' => 'positive', 'pages' => 'positive'],
        'modal' => ['id' => 'id', 'title' => 'text', 'message' => 'text'],
        'drawer' => ['id' => 'id', 'title' => 'text', 'message' => 'text'],
        'dropdown' => ['label' => 'text', 'links' => 'links'],
        'toast' => ['message' => 'text', 'variant' => 'variant?'],
        'alert' => ['message' => 'text', 'variant' => 'variant?'],
        'badge' => ['label' => 'text', 'variant' => 'variant?'],
        'loading' => ['message' => 'text'],
        'empty' => ['title' => 'text', 'message' => 'text'],
        'error' => ['title' => 'text', 'message' => 'text'],
        'icon' => ['name' => 'icon'],
    ];

    public static function validate(string $name, array $props): array
    {
        $schema = self::SCHEMAS[$name] ?? throw new InvalidArgumentException("Unknown UI component $name.");
        if (array_diff_key($props, $schema) !== []) {
            throw new InvalidArgumentException("Unexpected properties for $name.");
        }
        foreach ($schema as $key => $type) {
            $optional = str_ends_with($type, '?');
            $value = $props[$key] ?? null;
            if (($value === null && !$optional) || ($value !== null && !self::valid(rtrim($type, '?'), $value))) {
                throw new InvalidArgumentException("Invalid property $name.$key.");
            }
        }
        if ($name === 'table') {
            foreach ($props['rows'] as $row) {
                if (count($row) !== count($props['columns'])) {
                    throw new InvalidArgumentException('Table rows must match the column count.');
                }
            }
        }
        if ($name === 'pagination' && $props['page'] > $props['pages']) {
            throw new InvalidArgumentException('Current page exceeds the page count.');
        }
        if ($name === 'button' && isset($props['href'])
            && (isset($props['target']) || ($props['disabled'] ?? false) || isset($props['type']))) {
            throw new InvalidArgumentException('A button link cannot also have button-only properties.');
        }
        return $props + array_fill_keys(array_keys($schema), null);
    }

    private static function valid(string $type, mixed $value): bool
    {
        return match ($type) {
            'text' => is_string($value),
            'bool' => is_bool($value),
            'positive' => is_int($value) && $value > 0,
            'id' => is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $value) === 1,
            'path' => self::path($value),
            'variant' => in_array($value, ['primary', 'neutral', 'info', 'success', 'warning', 'error'], true),
            'buttonType' => in_array($value, ['button', 'submit', 'reset'], true),
            'inputType' => in_array($value, ['text', 'email', 'password', 'search', 'number'], true),
            'icon' => in_array($value, ['panel-left', 'sun-moon', 'chevron-down', 'circle-help', 'x', 'plus'], true),
            'texts', 'rows', 'options', 'links' => is_array($value) && self::collection($type, $value),
            default => false,
        };
    }

    private static function path(mixed $value): bool
    {
        if (!is_string($value) || !str_starts_with($value, '/')) {
            return false;
        }
        foreach ([$value, rawurldecode($value)] as $url) {
            if (str_starts_with($url, '//') || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7f]/', $url)) {
                return false;
            }
        }
        return true;
    }

    private static function collection(string $type, array $value): bool
    {
        if (!array_is_list($value)) {
            return false;
        }
        foreach ($value as $item) {
            $valid = match ($type) {
                'texts' => is_string($item),
                'rows' => self::valid('texts', $item),
                'options', 'links' => is_array($item) && count($item) === 2
                    && is_string($item['label'] ?? null)
                    && ($type === 'options' ? is_string($item['value'] ?? null) : self::path($item['href'] ?? null)),
            };
            if (!$valid) {
                return false;
            }
        }
        return $type !== 'texts' || $value !== [];
    }
}
