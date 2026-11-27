<?php

declare(strict_types=1);

namespace LitePHP\Database;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

final class Database
{
    private array $connections = [];

    public function __construct(private readonly array $config, private readonly string $default = 'default')
    {
    }

    public function connection(?string $name = null): PDO
    {
        $name ??= $this->default;
        if (isset($this->connections[$name])) {
            return $this->connections[$name];
        }
        [$dsn, $user, $password] = ($this->config[$name] ?? throw new RuntimeException("Unknown connection $name.")) + [1 => null, 2 => null];
        $driver = strstr($dsn, ':', true);
        if (!class_exists(PDO::class) || !in_array($driver, PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException("PDO driver $driver is unavailable.");
        }
        $pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        if ($driver === 'mysql') {
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        }
        return $this->connections[$name] = $pdo;
    }

    public function query(string $sql, array $values = [], ?string $name = null): PDOStatement
    {
        $statement = $this->connection($name)->prepare($sql);
        foreach ($values as $key => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value) => PDO::PARAM_INT,
                is_string($value), is_float($value) => PDO::PARAM_STR,
                default => throw new \InvalidArgumentException('Unsupported SQL parameter type.'),
            };
            $statement->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    public function table(string $table, ?string $name = null): Query
    {
        return new Query($this, $table, $name);
    }

    public function transaction(callable $work, ?string $name = null): mixed
    {
        $pdo = $this->connection($name);
        if ($pdo->inTransaction()) {
            throw new RuntimeException('Nested transactions are unsupported.');
        }
        $pdo->beginTransaction();
        try {
            $result = $work($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }
}
