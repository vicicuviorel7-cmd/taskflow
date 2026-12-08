<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea Team
 *
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 8
 * Compatibilitate: PHP 8.2+
 */

final class Team implements JsonSerializable
{
    public function __construct(
        private readonly ?int $id,
        private string $name,
        private ?string $description,
        private int $createdBy,
        private readonly ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
        $this->setName($name);
        $this->setDescription($description);
        $this->setCreatedBy($createdBy);
    }

    // Identificatorul echipei

    public function getId(): ?int
    {
        return $this->id;
    }

    // Denumirea echipei

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Denumirea echipei nu poate fi goala.'
            );
        }

        $this->name = $name;
    }

    // Descrierea echipei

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

    // Creatorul echipei

    public function getCreatedBy(): int
    {
        return $this->createdBy;
    }

    public function setCreatedBy(int $createdBy): void
    {
        if ($createdBy <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul creatorului este invalid.'
            );
        }

        $this->createdBy = $createdBy;
    }

    public function isCreatedBy(int $userId): bool
    {
        return $this->createdBy === $userId;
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

    // Verificarea descrierii

    public function hasDescription(): bool
    {
        return $this->description !== null
            && $this->description !== '';
    }

    // Maparea unui rand SQL intr-un obiect Team

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id'])
                ? (int) $data['id']
                : null,

            name: (string) $data['name'],

            description: isset($data['description'])
                ? (string) $data['description']
                : null,

            createdBy: (int) $data['created_by'],

            createdAt: $data['created_at'] ?? null,

            updatedAt: $data['updated_at'] ?? null
        );
    }

    // Conversia obiectului intr-un tablou

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    // Conversia obiectului in JSON

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}