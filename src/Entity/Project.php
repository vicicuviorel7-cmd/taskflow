<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea Project
 *
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 9
 * Compatibilitate: PHP 8.2+
 */

final class Project implements JsonSerializable
{
    public const STATUS_PLANNED = 'planned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ON_HOLD = 'on_hold';
    public const STATUS_CANCELLED = 'cancelled';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public function __construct(
        private readonly ?int $id,
        private int $teamId,
        private int $ownerId,
        private string $name,
        private ?string $description = null,
        private string $status = self::STATUS_PLANNED,
        private string $priority = self::PRIORITY_MEDIUM,
        private ?string $startDate = null,
        private ?string $endDate = null,
        private readonly ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
        $this->setTeamId($teamId);
        $this->setOwnerId($ownerId);
        $this->setName($name);
        $this->setDescription($description);
        $this->setStatus($status);
        $this->setPriority($priority);
        $this->setDates($startDate, $endDate);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamId(): int
    {
        return $this->teamId;
    }

    public function setTeamId(int $teamId): void
    {
        if ($teamId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul echipei este invalid.'
            );
        }

        $this->teamId = $teamId;
    }

    public function getOwnerId(): int
    {
        return $this->ownerId;
    }

    public function setOwnerId(int $ownerId): void
    {
        if ($ownerId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul proprietarului este invalid.'
            );
        }

        $this->ownerId = $ownerId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Denumirea proiectului nu poate fi goala.'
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

    public static function getAllowedStatuses(): array
    {
        return [
            self::STATUS_PLANNED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_ON_HOLD,
            self::STATUS_CANCELLED,
        ];
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array(
            $status,
            self::getAllowedStatuses(),
            true
        )) {
            throw new InvalidArgumentException(
                'Starea proiectului este invalida.'
            );
        }

        $this->status = $status;
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PLANNED => 'Planificat',
            self::STATUS_IN_PROGRESS => 'In desfasurare',
            self::STATUS_COMPLETED => 'Finalizat',
            self::STATUS_ON_HOLD => 'Suspendat',
            self::STATUS_CANCELLED => 'Anulat',
        };
    }

    public static function getAllowedPriorities(): array
    {
        return [
            self::PRIORITY_LOW,
            self::PRIORITY_MEDIUM,
            self::PRIORITY_HIGH,
            self::PRIORITY_URGENT,
        ];
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): void
    {
        if (!in_array(
            $priority,
            self::getAllowedPriorities(),
            true
        )) {
            throw new InvalidArgumentException(
                'Prioritatea proiectului este invalida.'
            );
        }

        $this->priority = $priority;
    }

    public function getPriorityLabel(): string
    {
        return match ($this->priority) {
            self::PRIORITY_LOW => 'Scazuta',
            self::PRIORITY_MEDIUM => 'Medie',
            self::PRIORITY_HIGH => 'Ridicata',
            self::PRIORITY_URGENT => 'Urgenta',
        };
    }

    public function isPlanned(): bool
    {
        return $this->status === self::STATUS_PLANNED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function start(): void
    {
        $this->setStatus(self::STATUS_IN_PROGRESS);
    }

    public function complete(): void
    {
        $this->setStatus(self::STATUS_COMPLETED);
    }

    public function getStartDate(): ?string
    {
        return $this->startDate;
    }

    public function getEndDate(): ?string
    {
        return $this->endDate;
    }

    private static function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }

    public function setDates(
        ?string $startDate,
        ?string $endDate
    ): void {
        if (
            $startDate !== null
            && !self::isValidDate($startDate)
        ) {
            throw new InvalidArgumentException(
                'Data de inceput este invalida.'
            );
        }

        if (
            $endDate !== null
            && !self::isValidDate($endDate)
        ) {
            throw new InvalidArgumentException(
                'Data de finalizare este invalida.'
            );
        }

        if (
            $startDate !== null
            && $endDate !== null
            && $endDate < $startDate
        ) {
            throw new InvalidArgumentException(
                'Data finala nu poate preceda data initiala.'
            );
        }

        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function getDurationDays(): ?int
    {
        if (
            $this->startDate === null
            || $this->endDate === null
        ) {
            return null;
        }

        $start = new DateTimeImmutable($this->startDate);
        $end = new DateTimeImmutable($this->endDate);

        return (int) $start->diff($end)->days;
    }

    public function isOverdue(?string $today = null): bool
    {
        $today ??= date('Y-m-d');

        if (!self::isValidDate($today)) {
            throw new InvalidArgumentException(
                'Data de referinta este invalida.'
            );
        }

        return $this->endDate !== null
            && $this->endDate < $today
            && !$this->isCompleted()
            && $this->status !== self::STATUS_CANCELLED;
    }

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

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id'])
                ? (int) $data['id']
                : null,

            teamId: (int) $data['team_id'],

            ownerId: (int) $data['owner_id'],

            name: (string) $data['name'],

            description: isset($data['description'])
                ? (string) $data['description']
                : null,

            status: (string) $data['status'],

            priority: (string) $data['priority'],

            startDate: $data['start_date'] ?? null,

            endDate: $data['end_date'] ?? null,

            createdAt: $data['created_at'] ?? null,

            updatedAt: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'team_id' => $this->teamId,
            'owner_id' => $this->ownerId,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}