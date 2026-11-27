<?php

declare(strict_types=1);

namespace LitePHP\Auth;

use LitePHP\Security\Passwords;
use LitePHP\Session\Session;

final class Auth
{
    public function __construct(private readonly Session $session)
    {
    }

    public function login(string|int $id, string $password, string $passwordHash): bool
    {
        if (!Passwords::verify($password, $passwordHash)) {
            return false;
        }
        $this->session->clear();
        $this->session->set('_auth_id', $id);
        return true;
    }

    public function id(): string|int|null
    {
        return $this->session->get('_auth_id');
    }

    public function logout(): void
    {
        $this->session->clear();
    }
}
