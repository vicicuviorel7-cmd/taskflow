<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea Role
 *
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 7
 * Compatibilitate: PHP 8.2+
 */

final class Role implements JsonSerializable
{
    public const ADMIN = 'admin';
    public const MANAGER = 'manager';
    public const MEMBER = 'member';

    public function __construct(
        private readonly ?int $id,
        private string $name,
        private ?string $description = null
    ) {
        $this->setName($name);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = strtolower(trim($name));

        if (!in_array($name, self::getAllowedRoles(), true)) {
            throw new InvalidArgumentException(
                'Rolul introdus nu este valid.'
            );
        }

        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description !== null
            ? trim($description)
            : null;
    }

    public static function getAllowedRoles(): array
    {
        return [
            self::ADMIN,
            self::MANAGER,
            self::MEMBER,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->name === self::ADMIN;
    }

    public function isManager(): bool
    {
        return $this->name === self::MANAGER;
    }

    public function isMember(): bool
    {
        return $this->name === self::MEMBER;
    }

    public function getLabel(): string
    {
        return match ($this->name) {
            self::ADMIN => 'Administrator',
            self::MANAGER => 'Manager',
            self::MEMBER => 'Membru',
        };
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id'])
                ? (int) $data['id']
                : null,

            name: (string) $data['name'],

            description: isset($data['description'])
                ? (string) $data['description']
                : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}