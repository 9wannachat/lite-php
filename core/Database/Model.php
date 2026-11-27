<?php

declare(strict_types=1);

namespace LitePHP\Database;

abstract class Model
{
    protected const TABLE = '';
    protected const KEY = 'id';

    public function __construct(protected readonly Database $database)
    {
    }

    public function find(string|int $id): ?array
    {
        return $this->query()->where(static::KEY, $id)->first();
    }

    public function query(): Query
    {
        return $this->database->table(static::TABLE);
    }
}
