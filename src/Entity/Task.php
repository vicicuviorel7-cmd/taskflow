<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

final class Task implements JsonSerializable
{
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public function __construct(
        private readonly ?int $id,
        private int $projectId,
        private ?int $assignedTo,
        private int $statusId,
        private string $title,
        private ?string $description = null,
        private string $priority = self::PRIORITY_MEDIUM,
        private float $estimatedHours = 0.0,
        private int $durationDays = 1,
        private int $position = 0,
        private readonly ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
        $this->setProjectId($projectId);
        $this->setAssignedTo($assignedTo);
        $this->setStatusId($statusId);
        $this->setTitle($title);
        $this->setDescription($description);
        $this->setPriority($priority);
        $this->setEstimatedHours($estimatedHours);
        $this->setDurationDays($durationDays);
        $this->setPosition($position);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProjectId(): int
    {
        return $this->projectId;
    }

    public function setProjectId(int $projectId): void
    {
        if ($projectId <= 0) {
            throw new InvalidArgumentException(
                'Proiect invalid.'
            );
        }

        $this->projectId = $projectId;
    }

    public function getAssignedTo(): ?int
    {
        return $this->assignedTo;
    }

    public function setAssignedTo(?int $assignedTo): void
    {
        if ($assignedTo !== null && $assignedTo <= 0) {
            throw new InvalidArgumentException(
                'Responsabil invalid.'
            );
        }

        $this->assignedTo = $assignedTo;
    }

    public function assignTo(int $userId): void
    {
        $this->setAssignedTo($userId);
    }

    public function unassign(): void
    {
        $this->assignedTo = null;
    }

    public function isAssigned(): bool
    {
        return $this->assignedTo !== null;
    }

    public function isAssignedTo(int $userId): bool
    {
        return $this->assignedTo === $userId;
    }

    public function getStatusId(): int
    {
        return $this->statusId;
    }

    public function setStatusId(int $statusId): void
    {
        if ($statusId <= 0) {
            throw new InvalidArgumentException(
                'Status invalid.'
            );
        }

        $this->statusId = $statusId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $title = trim($title);

        if ($title === '') {
            throw new InvalidArgumentException(
                'Titlul nu poate fi gol.'
            );
        }

        $this->title = $title;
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

    public static function getAllowedPriorities(): array
    {
        return [
            self::PRIORITY_LOW,
            self::PRIORITY_MEDIUM,
            self::PRIORITY_HIGH,
            self::PRIORITY_URGENT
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
                'Prioritate invalida.'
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
            self::PRIORITY_URGENT => 'Urgenta'
        };
    }

    public function isHighPriority(): bool
    {
        return in_array(
            $this->priority,
            [
                self::PRIORITY_HIGH,
                self::PRIORITY_URGENT
            ],
            true
        );
    }

    public function getEstimatedHours(): float
    {
        return $this->estimatedHours;
    }

    public function setEstimatedHours(float $hours): void
    {
        if (!is_finite($hours) || $hours < 0) {
            throw new InvalidArgumentException(
                'Numar de ore invalid.'
            );
        }

        $this->estimatedHours = $hours;
    }

    public function getEstimatedMinutes(): int
    {
        return (int) round($this->estimatedHours * 60);
    }

    public function getDurationDays(): int
    {
        return $this->durationDays;
    }

    public function setDurationDays(int $days): void
    {
        if ($days <= 0) {
            throw new InvalidArgumentException(
                'Durata trebuie sa fie pozitiva.'
            );
        }

        $this->durationDays = $days;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        if ($position < 0) {
            throw new InvalidArgumentException(
                'Pozitie invalida.'
            );
        }

        $this->position = $position;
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

            projectId: (int) $data['project_id'],

            assignedTo: isset($data['assigned_to'])
                ? (int) $data['assigned_to']
                : null,

            statusId: (int) $data['status_id'],

            title: (string) $data['title'],

            description: $data['description'] ?? null,

            priority: (string) $data['priority'],

            estimatedHours: (float) $data['estimated_hours'],

            durationDays: (int) $data['duration_days'],

            position: (int) $data['position'],

            createdAt: $data['created_at'] ?? null,

            updatedAt: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->projectId,
            'assigned_to' => $this->assignedTo,
            'status_id' => $this->statusId,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'estimated_hours' => $this->estimatedHours,
            'duration_days' => $this->durationDays,
            'position' => $this->position,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}