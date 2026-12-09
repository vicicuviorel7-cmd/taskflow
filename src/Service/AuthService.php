<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use TaskFlow\Entity\User;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\Session;

final class AuthService
{
    private UserRepository $users;

    public function __construct(
        ?UserRepository $users = null
    ) {
        $this->users = $users ?? new UserRepository();
    }

    public function login(
        string $email,
        string $password
    ): bool {
        $email = trim($email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($password === '' || strlen($password) > 4096) {
            return false;
        }

        $user = $this->users->findByEmail($email);

        if (!$user instanceof User) {
            return false;
        }

        if (!$user->isActive()) {
            return false;
        }

        if (!$user->verifyPassword($password)) {
            return false;
        }

        $id = $user->getId();

        if ($id === null || $id <= 0) {
            return false;
        }

        Session::regenerate();
        Session::remove('csrf_token');

        Session::set('user_id', $id);
        Session::set('login_time', time());
        Session::set('last_activity', time());

        return true;
    }

    public function user(): ?User
    {
        $id = Session::get('user_id');

        if (!is_int($id) || $id <= 0) {
            return null;
        }

        $lastActivity = (int) Session::get(
            'last_activity',
            0
        );

        if (time() - $lastActivity > 1800) {
            $this->logout();

            return null;
        }

        $user = $this->users->findById($id);

        if (!$user instanceof User || !$user->isActive()) {
            $this->logout();

            return null;
        }

        Session::set('last_activity', time());

        return $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        return $this->user()?->getId();
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function roles(): array
    {
        $id = $this->id();

        if ($id === null) {
            return [];
        }

        return $this->users->getRoles($id);
    }

    public function hasRole(string $role): bool
    {
        $id = $this->id();

        if ($id === null) {
            return false;
        }

        return $this->users->hasRole(
            $id,
            strtolower(trim($role))
        );
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isManager(): bool
    {
        return $this->hasRole('manager');
    }

    public function isMember(): bool
    {
        return $this->hasRole('member');
    }

    public function logout(): void
    {
        Session::destroy();
    }
}
