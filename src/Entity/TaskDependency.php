<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea TaskDependency
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 12
 * PHP 8.5
 */

final class TaskDependency implements JsonSerializable
{
    public function __construct(
        private int $taskId,
        private int $dependsOnTaskId
    ) {
        $this->setDependency(
            $taskId,
            $dependsOnTaskId
        );
    }

    public function getTaskId(): int
    {
        return $this->taskId;
    }

    public function getDependsOnTaskId(): int
    {
        return $this->dependsOnTaskId;
    }

    public function setTaskId(int $taskId): void
    {
        $this->setDependency(
            $taskId,
            $this->dependsOnTaskId
        );
    }

    public function setDependsOnTaskId(int $taskId): void
    {
        $this->setDependency(
            $this->taskId,
            $taskId
        );
    }

    public function setDependency(
        int $taskId,
        int $dependsOnTaskId
    ): void {
        if ($taskId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul sarcinii este invalid.'
            );
        }

        if ($dependsOnTaskId <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul dependentei este invalid.'
            );
        }

        if ($taskId === $dependsOnTaskId) {
            throw new InvalidArgumentException(
                'O sarcina nu poate depinde de ea insasi.'
            );
        }

        $this->taskId = $taskId;
        $this->dependsOnTaskId = $dependsOnTaskId;
    }

    public function involvesTask(int $taskId): bool
    {
        return $this->taskId === $taskId
            || $this->dependsOnTaskId === $taskId;
    }

    public function isDependencyOf(int $taskId): bool
    {
        return $this->taskId === $taskId;
    }

    public function dependsOn(int $taskId): bool
    {
        return $this->dependsOnTaskId === $taskId;
    }

    public function equals(self $dependency): bool
    {
        return $this->taskId === $dependency->getTaskId()
            && $this->dependsOnTaskId
                === $dependency->getDependsOnTaskId();
    }

    public function isReverseOf(self $dependency): bool
    {
        return $this->taskId
                === $dependency->getDependsOnTaskId()
            && $this->dependsOnTaskId
                === $dependency->getTaskId();
    }

    public function getKey(): string
    {
        return $this->taskId
            . ':'
            . $this->dependsOnTaskId;
    }

    public function getDescription(): string
    {
        return 'Sarcina '
            . $this->taskId
            . ' depinde de sarcina '
            . $this->dependsOnTaskId;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            taskId: (int) $data['task_id'],
            dependsOnTaskId: (int) $data['depends_on_task_id']
        );
    }

    public function toArray(): array
    {
        return [
            'task_id' => $this->taskId,
            'depends_on_task_id' => $this->dependsOnTaskId
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}