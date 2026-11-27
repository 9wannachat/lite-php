<?php

declare(strict_types=1);

namespace App\Repositories;

use LitePHP\Database\Database;

final class NoteRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    public function all(): array
    {
        return $this->database->table('notes')->orderBy('id', 'DESC')->get();
    }

    public function create(string $title): void
    {
        $this->database->table('notes')->insert(['title' => $title]);
    }

    public function update(int $id, string $title): void
    {
        $this->database->table('notes')->where('id', $id)->update(['title' => $title]);
    }

    public function delete(int $id): void
    {
        $this->database->table('notes')->where('id', $id)->delete();
    }
}
