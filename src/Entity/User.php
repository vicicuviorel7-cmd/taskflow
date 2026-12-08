<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea User
 *
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 6
 * Compatibilitate: PHP 8.2+
 */

final class User implements JsonSerializable
{
    public function __construct(
        private readonly ?int $id,
        private string $name,
        private string $email,
        private string $passwordHash,
        private bool $isActive = true,
        private readonly ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
        $this->setName($name);
        $this->setEmail($email);

        if ($passwordHash === '') {
            throw new InvalidArgumentException(
                'Hashul parolei nu poate fi gol.'
            );
        }
    }

    // Identificatorul utilizatorului

    public function getId(): ?int
    {
        return $this->id;
    }

    // Numele utilizatorului

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Numele nu poate fi gol.'
            );
        }

        $this->name = $name;
    }

    // Adresa de email

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Adresa de email este invalida.'
            );
        }

        $this->email = $email;
    }

    // Gestionarea parolei

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function setPassword(string $password): void
    {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Parola trebuie sa contina minimum 8 caractere.'
            );
        }

        $this->passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify(
            $password,
            $this->passwordHash
        );
    }

    // Starea contului

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    public function getStatus(): string
    {
        return $this->isActive
            ? 'Activ'
            : 'Inactiv';
    }

    // Datele de creare si actualizare

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    // Maparea unui rand SQL intr-un obiect User

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id'])
                ? (int) $data['id']
                : null,

            name: (string) $data['name'],

            email: (string) $data['email'],

            passwordHash: (string) $data['password_hash'],

            isActive: (bool) ($data['is_active'] ?? true),

            createdAt: $data['created_at'] ?? null,

            updatedAt: $data['updated_at'] ?? null
        );
    }

    // Conversia obiectului intr-un tablou sigur

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    // Conversia obiectului in format JSON

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}