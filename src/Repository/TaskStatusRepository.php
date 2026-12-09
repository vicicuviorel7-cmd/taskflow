<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\TaskStatus;

final class TaskStatusRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'task_statuses';
    }

    protected function hydrate(array $row): TaskStatus
    {
        return TaskStatus::fromArray($row);
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof TaskStatus) {
            throw new InvalidArgumentException(
                'Entitate TaskStatus invalida.'
            );
        }

        $this->execute(
            'INSERT INTO task_statuses
                (name, label, color, position)
             VALUES
                (:name, :label, :color, :position)',
            [
                'name' => $entity->getName(),
                'label' => $entity->getLabel(),
                'color' => $entity->getColor(),
                'position' => $entity->getPosition()
            ]
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof TaskStatus) {
            throw new InvalidArgumentException(
                'Entitate TaskStatus invalida.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE task_statuses SET
                name = :name,
                label = :label,
                color = :color,
                position = :position
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $entity->getName(),
                'label' => $entity->getLabel(),
                'color' => $entity->getColor(),
                'position' => $entity->getPosition()
            ]
        );

        return true;
    }

    public function findByName(string $name): ?TaskStatus
    {
        $row = $this->execute(
            'SELECT * FROM task_statuses
             WHERE name = :name
             LIMIT 1',
            ['name' => strtolower(trim($name))]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function findOrdered(): array
    {
        return array_map(
            fn(array $row): TaskStatus => $this->hydrate($row),
            $this->execute(
                'SELECT * FROM task_statuses
                 ORDER BY position ASC, id ASC'
            )->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findTodo(): ?TaskStatus
    {
        return $this->findByName('todo');
    }

    public function findInProgress(): ?TaskStatus
    {
        return $this->findByName('in_progress');
    }

    public function findReview(): ?TaskStatus
    {
        return $this->findByName('review');
    }

    public function findDone(): ?TaskStatus
    {
        return $this->findByName('done');
    }

    public function countTasks(int $statusId): int
    {
        return (int) $this->execute(
            'SELECT COUNT(*) FROM tasks
             WHERE status_id = :id',
            ['id' => $statusId]
        )->fetchColumn();
    }

    public function getTasks(int $statusId): array
    {
        return $this->execute(
            'SELECT id, title, priority, position
             FROM tasks
             WHERE status_id = :id
             ORDER BY position ASC, id ASC',
            ['id' => $statusId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatistics(): array
    {
        return $this->execute(
            'SELECT
                s.id,
                s.name,
                s.label,
                s.color,
                s.position,
                COUNT(t.id) AS total_tasks
             FROM task_statuses s
             LEFT JOIN tasks t
                ON t.status_id = s.id
             GROUP BY
                s.id, s.name, s.label,
                s.color, s.position
             ORDER BY s.position ASC, s.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updatePosition(
        int $id,
        int $position
    ): bool {
        if ($position < 0 || !$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE task_statuses
             SET position = :position
             WHERE id = :id',
            [
                'position' => $position,
                'id' => $id
            ]
        );

        return true;
    }

    public function delete(int $id): bool
    {
        // Starile de sistem sunt protejate.
        return false;
    }
}