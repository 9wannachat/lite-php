<?php

declare(strict_types=1);

namespace LitePHP\Database;

use InvalidArgumentException;
use PDO;

final class Query
{
    private array $filters = [];
    private array $ordering = [];

    public function __construct(private readonly Database $database, private readonly string $table, private readonly ?string $connection = null)
    {
    }

    public function where(string $column, mixed $value, string $operator = '='): self
    {
        if (!in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE'], true)
            || ($value === null && !in_array($operator, ['=', '!=', '<>'], true))) {
            throw new InvalidArgumentException('Invalid comparison.');
        }
        $query = clone $this;
        $query->filters[] = [$this->identifier($column), $operator, $value];
        return $query;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException('Invalid sort direction.');
        }
        $query = clone $this;
        $query->ordering[] = $this->identifier($column) . ' ' . $direction;
        return $query;
    }

    public function get(?int $limit = null, int $offset = 0): array
    {
        if (($limit !== null && $limit < 1) || $offset < 0 || ($offset !== 0 && $limit === null)) {
            throw new InvalidArgumentException('Invalid query limits.');
        }
        [$where, $values] = $this->conditions();
        $order = $this->ordering ? ' ORDER BY ' . implode(', ', $this->ordering) : '';
        $range = $limit === null ? '' : " LIMIT $limit OFFSET $offset";
        return $this->database->query('SELECT * FROM ' . $this->identifier($this->table) . $where . $order . $range, $values, $this->connection)->fetchAll();
    }

    public function first(): ?array
    {
        return $this->get(1)[0] ?? null;
    }

    public function paginate(int $page, int $size): array
    {
        if ($page < 1 || $size < 1 || $page - 1 > intdiv(PHP_INT_MAX, $size)) {
            throw new InvalidArgumentException('Invalid pagination.');
        }
        [$where, $values] = $this->conditions();
        $total = $this->database->query('SELECT COUNT(*) FROM ' . $this->identifier($this->table) . $where, $values, $this->connection)->fetchColumn();
        return ['items' => $this->get($size, ($page - 1) * $size), 'total' => (int) $total, 'page' => $page, 'size' => $size];
    }

    public function insert(array $data): int
    {
        $columns = $this->columns($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        return $this->database->query(
            'INSERT INTO ' . $this->identifier($this->table) . ' (' . implode(', ', $columns) . ") VALUES ($placeholders)",
            array_values($data), $this->connection,
        )->rowCount();
    }

    public function update(array $data): int
    {
        [$where, $values] = $this->writeConditions();
        $assignments = implode(' = ?, ', $this->columns($data)) . ' = ?';
        return $this->database->query('UPDATE ' . $this->identifier($this->table) . " SET $assignments" . $where,
            [...array_values($data), ...$values], $this->connection)->rowCount();
    }

    public function delete(): int
    {
        [$where, $values] = $this->writeConditions();
        return $this->database->query('DELETE FROM ' . $this->identifier($this->table) . $where, $values, $this->connection)->rowCount();
    }

    private function identifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name)) {
            throw new InvalidArgumentException('Invalid SQL identifier.');
        }
        $quote = $this->database->connection($this->connection)->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? chr(96) : '"';
        return $quote . $name . $quote;
    }

    private function columns(array $data): array
    {
        if ($data === []) {
            throw new InvalidArgumentException('Missing column values.');
        }
        return array_map($this->identifier(...), array_keys($data));
    }

    private function conditions(): array
    {
        $parts = [];
        $values = [];
        foreach ($this->filters as [$column, $operator, $value]) {
            if ($value === null) {
                $parts[] = $column . ($operator === '=' ? ' IS NULL' : ' IS NOT NULL');
            } else {
                $parts[] = "$column $operator ?";
                $values[] = $value;
            }
        }
        return [$parts ? ' WHERE ' . implode(' AND ', $parts) : '', $values];
    }

    private function writeConditions(): array
    {
        if ($this->filters === []) {
            throw new InvalidArgumentException('An update or delete requires a filter.');
        }
        return $this->conditions();
    }
}
