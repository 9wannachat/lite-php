<?php

declare(strict_types=1);

namespace LitePHP\Security;

use InvalidArgumentException;

final class Passwords
{
    public static function hash(string $password): string
    {
        if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Password must have 1 to 72 bytes and contain no NUL bytes.');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verify(string $password, string $hash): bool
    {
        return $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0")
            && password_verify($password, $hash);
    }
}
