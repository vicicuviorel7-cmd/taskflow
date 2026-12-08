<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea TimeEntry
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 13
 * Compatibilitate: PHP 8.5
 */

final class TimeEntry implements JsonSerializable
{
    public function __construct(
        private readonly ?int $id,
        private int $taskId,
        private int $userId,
        private string $workDate,
        private int $minutesWorked,
        private ?string $description = null,
        private readonly ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
        $this->setTaskId($taskId);
        $this->setUserId($userId);
        $this->setWorkDate($workDate);
        $this->setMinutesWorked($minutesWorked);
        $this->setDescription($description);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaskId(): int
    {
        return $this->taskId;
    }

    public function setTaskId(int $taskId): void
    {
        if ($taskId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul sarcinii este invalid.'
            );
        }

        $this->taskId = $taskId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul utilizatorului este invalid.'
            );
        }

        $this->userId = $userId;
    }

    public function getWorkDate(): string
    {
        return $this->workDate;
    }

    public function setWorkDate(string $workDate): void
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $workDate
        );

        if (
            $date === false
            || $date->format('Y-m-d') !== $workDate
        ) {
            throw new InvalidArgumentException(
                'Data pontajului este invalida.'
            );
        }

        $this->workDate = $workDate;
    }

    public function getMinutesWorked(): int
    {
        return $this->minutesWorked;
    }

    public function setMinutesWorked(int $minutes): void
    {
        if ($minutes <= 0 || $minutes > 1440) {
            throw new InvalidArgumentException(
                'Timpul lucrat trebuie sa fie intre 1 si 1440 minute.'
            );
        }

        $this->minutesWorked = $minutes;
    }

    public function getHoursWorked(): float
    {
        return $this->minutesWorked / 60;
    }

    public function getFormattedDuration(): string
    {
        $hours = intdiv($this->minutesWorked, 60);
        $minutes = $this->minutesWorked % 60;

        return sprintf(
            '%d h %02d min',
            $hours,
            $minutes
        );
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

    public function hasDescription(): bool
    {
        return $this->description !== null
            && $this->description !== '';
    }

    public function belongsToUser(int $userId): bool
    {
        return $this->userId === $userId;
    }

    public function belongsToTask(int $taskId): bool
    {
        return $this->taskId === $taskId;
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

            taskId: (int) $data['task_id'],

            userId: (int) $data['user_id'],

            workDate: (string) $data['work_date'],

            minutesWorked: (int) $data['minutes_worked'],

            description: isset($data['description'])
                ? (string) $data['description']
                : null,

            createdAt: $data['created_at'] ?? null,

            updatedAt: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'task_id' => $this->taskId,
            'user_id' => $this->userId,
            'work_date' => $this->workDate,
            'minutes_worked' => $this->minutesWorked,
            'description' => $this->description,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}