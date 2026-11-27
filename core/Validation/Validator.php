<?php

declare(strict_types=1);

namespace LitePHP\Validation;

use Closure;
use DateTimeImmutable;
use InvalidArgumentException;
use LitePHP\Database\Database;

final class Validator
{
    public function __construct(private readonly ?Database $database = null, private readonly array $messages = [])
    {
    }

    public function validate(array $data, array $fields): array
    {
        $errors = [];
        foreach ($fields as $field => $rules) {
            $value = $data[$field] ?? null;
            foreach ($rules as $rule) {
                if ($rule instanceof Closure) {
                    $name = 'custom';
                    $valid = $rule($value, $data);
                } else {
                    [$name, $argument] = explode(':', $rule, 2) + [1 => ''];
                    if ($name !== 'required' && (!array_key_exists($field, $data)
                        || ($value === null && in_array('nullable', $rules, true)))) {
                        continue;
                    }
                    $valid = $this->check($name, $argument, $value, $data, $field, $rules);
                }
                if (!$valid) {
                    $errors[$field][] = ['rule' => $name, 'message' => $this->messages[$field . '.' . $name]
                        ?? $this->messages[$name] ?? "$field failed $name validation."];
                }
            }
        }
        return $errors;
    }

    private function check(string $rule, string $argument, mixed $value, array $data, string $field, array $rules): bool
    {
        $args = explode(',', $argument);
        $size = is_numeric($value) && (in_array('numeric', $rules, true) || in_array('integer', $rules, true))
            ? (float) $value : (is_string($value) ? (function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value))
            : (is_array($value) ? count($value) : (is_numeric($value) ? (float) $value : null)));
        return match ($rule) {
            'required' => $value !== null && $value !== [] && (!is_string($value) || trim($value) !== ''),
            'nullable' => true,
            'string' => is_string($value),
            'integer' => (is_string($value) || is_int($value)) && filter_var($value, FILTER_VALIDATE_INT) !== false,
            'numeric' => is_numeric($value) && is_finite((float) $value),
            'boolean' => in_array($value, [true, false, 0, 1, '0', '1'], true),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true),
            'min' => $size !== null && $size >= (float) $argument,
            'max' => $size !== null && $size <= (float) $argument,
            'between' => count($args) === 2 && $size !== null && $size >= (float) $args[0] && $size <= (float) $args[1],
            'in', 'not_in' => (is_string($value) || is_int($value))
                && (in_array((string) $value, $args, true) === ($rule === 'in')),
            'regex' => is_string($value) && preg_match($argument, $value) === 1,
            'confirmed' => array_key_exists($field . '_confirmation', $data) && $value === $data[$field . '_confirmation'],
            'date' => $this->date($value, $argument ?: 'Y-m-d'),
            'exists', 'unique' => $this->databaseRule($rule, $args, $value),
            default => throw new InvalidArgumentException("Unknown validation rule $rule."),
        };
    }

    private function date(mixed $value, string $format): bool
    {
        if (!is_string($value) || str_contains($value, "\0")) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
        return $date !== false && $date->format($format) === $value;
    }

    private function databaseRule(string $rule, array $args, mixed $value): bool
    {
        if ($this->database === null || count($args) !== 2) {
            throw new InvalidArgumentException("$rule requires a database, table, and column.");
        }
        return is_scalar($value) && (($this->database->table($args[0])->where($args[1], $value)->first() !== null) === ($rule === 'exists'));
    }
}
