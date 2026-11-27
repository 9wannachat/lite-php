<?php

declare(strict_types=1);

namespace LitePHP\Logging;

use InvalidArgumentException;
use RuntimeException;

final class Logger
{
    public function __construct(private readonly string $directory)
    {
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if (!in_array($level, ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'], true)) {
            throw new InvalidArgumentException('Invalid log level.');
        }
        $time = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $line = json_encode(['time' => $time->format(DATE_ATOM), 'level' => $level,
            'message' => $message, 'context' => $this->redact($context)], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
        if (file_put_contents($this->directory . '/' . $time->format('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
            throw new RuntimeException('Unable to write application log.');
        }
    }

    private function redact(array $context, int $depth = 0): array
    {
        $result = [];
        foreach ($context as $key => $value) {
            $result[$key] = match (true) {
                preg_match('/password|passwd|secret|token|authorization|cookie|api.?key/i', (string) $key) === 1 => '[redacted]',
                is_array($value) && $depth < 8 => $this->redact($value, $depth + 1),
                is_scalar($value), $value === null => $value,
                default => '[omitted]',
            };
        }
        return $result;
    }
}
