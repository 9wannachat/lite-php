<?php

declare(strict_types=1);

namespace LitePHP\Database\Migration;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class Schema
{
    private readonly string $driver;

    public function __construct(private readonly PDO $pdo)
    {
        $this->driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!in_array($this->driver, ['sqlite', 'pgsql', 'mysql'], true)) {
            throw new RuntimeException("The migration schema builder does not support {$this->driver}.");
        }
    }

    /**
     * @return array{sql: string, additive: bool, conservative: bool}
     */
    public function compile(array $operation): array
    {
        $name = $operation['op'] ?? '';
        $table = $this->identifier($operation['table'] ?? null);
        $column = $operation['column'] ?? null;
        $fields = match ($name) {
            'create-table' => ['columns', 'primary'],
            'drop-table' => [],
            'add-column' => ['column'],
            'drop-column', 'drop-index' => ['name'],
            'create-index' => ['name', 'columns', 'unique'],
            default => throw new InvalidArgumentException('Unsupported migration operation.'),
        };
        $this->fields($operation, ['op', 'table', ...$fields]);
        $sql = match ($name) {
            'create-table' => $this->createTable($table, $operation),
            'drop-table' => "DROP TABLE $table",
            'add-column' => "ALTER TABLE $table ADD COLUMN " . $this->column($column, true),
            'drop-column' => "ALTER TABLE $table DROP COLUMN " . $this->identifier($operation['name'] ?? null),
            'create-index' => $this->createIndex($table, $operation),
            'drop-index' => $this->dropIndex($table, $operation),
        };
        $additive = in_array($name, ['create-table', 'add-column', 'create-index'], true);
        $conservative = match ($name) {
            'create-table' => true,
            'add-column' => ($column['nullable'] ?? true) === true && !array_key_exists('default', $column),
            'create-index' => ($operation['unique'] ?? false) === false,
            default => false,
        };

        return ['sql' => $sql, 'additive' => $additive, 'conservative' => $conservative];
    }

    public function identifier(mixed $name): string
    {
        if (!is_string($name) || !preg_match('/^[a-z][a-z0-9_]{0,62}$/D', $name)) {
            throw new InvalidArgumentException('Use lowercase SQL identifiers with 1 to 63 ASCII characters.');
        }
        if (str_starts_with($name, 'sqlite_') || str_starts_with($name, 'pg_') || str_starts_with($name, 'litephp_migration_')) {
            throw new InvalidArgumentException('The SQL identifier uses a reserved namespace.');
        }
        $quote = $this->driver === 'mysql' ? chr(96) : '"';
        return $quote . $name . $quote;
    }

    private function createTable(string $table, array $operation): string
    {
        $columns = $operation['columns'] ?? null;
        if (!is_array($columns) || !array_is_list($columns) || $columns === []) {
            throw new InvalidArgumentException('Create table requires an ordered column list.');
        }
        $definitions = [];
        foreach ($columns as $column) {
            $definition = $this->column($column, false);
            $name = $column['name'];
            if (isset($definitions[$name])) {
                throw new InvalidArgumentException('Duplicate table column.');
            }
            $definitions[$name] = $definition;
        }
        if (array_key_exists('primary', $operation)) {
            $primary = $this->identifierList($operation['primary']);
            foreach ($operation['primary'] as $name) {
                if (!isset($definitions[$name])) {
                    throw new InvalidArgumentException('Primary key contains an undefined column.');
                }
            }
            $definitions[] = 'PRIMARY KEY (' . $primary . ')';
        }
        $engine = $this->driver === 'mysql' ? ' ENGINE=InnoDB' : '';
        return "CREATE TABLE $table (" . implode(', ', $definitions) . ")$engine";
    }

    private function column(mixed $column, bool $adding): string
    {
        if (!is_array($column)) {
            throw new InvalidArgumentException('Migration column definition must be an object.');
        }
        $this->fields($column, ['name', 'type', 'length', 'nullable', 'default']);
        $name = $this->identifier($column['name'] ?? null);
        $length = $column['length'] ?? null;
        $nullable = $column['nullable'] ?? true;
        $type = $column['type'] ?? null;
        if ((array_key_exists('nullable', $column) && !is_bool($column['nullable']))
            || (array_key_exists('length', $column) && ($type !== 'string' || !is_int($length) || $length < 1 || $length > 255))) {
            throw new InvalidArgumentException('Unsupported column attributes.');
        }
        if ($adding && !$nullable && (!array_key_exists('default', $column) || $column['default'] === null)) {
            throw new InvalidArgumentException('A new non-nullable column requires a non-null default.');
        }
        $sqlType = match ($type) {
            'integer' => 'INTEGER',
            'bigint' => 'BIGINT',
            'string' => 'VARCHAR(' . ($length ?? 255) . ')',
            'text' => 'TEXT',
            'boolean' => $this->driver === 'pgsql' ? 'BOOLEAN' : 'INTEGER',
            'date' => 'DATE',
            default => throw new InvalidArgumentException('Unsupported portable column type.'),
        };
        $default = '';
        if (array_key_exists('default', $column)) {
            $value = $column['default'];
            if ($value === null && $nullable) {
                $default = ' DEFAULT NULL';
            } elseif (is_bool($value) && $type === 'boolean') {
                $default = $value ? ' DEFAULT TRUE' : ' DEFAULT FALSE';
            } elseif (is_int($value) && in_array($type, ['integer', 'bigint'], true)) {
                $default = ' DEFAULT ' . $value;
            } elseif (is_string($value) && $type === 'string' && strlen($value) <= ($length ?? 255)
                && preg_match('/^[\x20-\x7e]*$/D', $value)) {
                $literal = $this->pdo->quote($value);
                if ($literal === false) {
                    throw new RuntimeException('Could not quote the migration default.');
                }
                $default = ' DEFAULT ' . $literal;
            } else {
                throw new InvalidArgumentException('Unsupported default for column type.');
            }
        }
        return "$name $sqlType" . ($nullable ? '' : ' NOT NULL') . $default;
    }

    private function createIndex(string $table, array $operation): string
    {
        $name = $this->identifier($operation['name'] ?? null);
        $columns = $this->identifierList($operation['columns'] ?? null);
        if (array_key_exists('unique', $operation) && !is_bool($operation['unique'])) {
            throw new InvalidArgumentException('Index uniqueness must be boolean.');
        }
        $unique = ($operation['unique'] ?? false) ? ' UNIQUE' : '';
        return "CREATE$unique INDEX $name ON $table ($columns)";
    }

    private function dropIndex(string $table, array $operation): string
    {
        $name = $this->identifier($operation['name'] ?? null);
        return $this->driver === 'mysql' ? "DROP INDEX $name ON $table" : "DROP INDEX $name";
    }

    private function identifierList(mixed $items): string
    {
        if (!is_array($items) || !array_is_list($items) || $items === []) {
            throw new InvalidArgumentException('Expected an ordered list of SQL identifiers.');
        }
        $quoted = array_map($this->identifier(...), $items);
        if (count($quoted) !== count(array_unique($quoted))) {
            throw new InvalidArgumentException('Expected unique SQL identifiers.');
        }
        return implode(', ', $quoted);
    }

    private function fields(array $object, array $fields): void
    {
        if (array_diff(array_keys($object), $fields) !== []) {
            throw new InvalidArgumentException('Unexpected migration fields.');
        }
    }
}
