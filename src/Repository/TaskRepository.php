<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\Task;

final class TaskRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'tasks';
    }

    protected function hydrate(array $row): Task
    {
        return Task::fromArray($row);
    }

    private function parameters(Task $task): array
    {
        return [
            'project_id' => $task->getProjectId(),
            'assigned_to' => $task->getAssignedTo(),
            'status_id' => $task->getStatusId(),
            'title' => $task->getTitle(),
            'description' => $task->getDescription(),
            'priority' => $task->getPriority(),
            'estimated_hours' => $task->getEstimatedHours(),
            'duration_days' => $task->getDurationDays(),
            'position' => $task->getPosition()
        ];
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof Task) {
            throw new InvalidArgumentException(
                'Entitate Task invalida.'
            );
        }

        $this->execute(
            'INSERT INTO tasks
            (project_id, assigned_to, status_id,
             title, description, priority,
             estimated_hours, duration_days, position)
            VALUES
            (:project_id, :assigned_to, :status_id,
             :title, :description, :priority,
             :estimated_hours, :duration_days, :position)',
            $this->parameters($entity)
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof Task) {
            throw new InvalidArgumentException(
                'Entitate Task invalida.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $params = $this->parameters($entity);
        $params['id'] = $id;

        $this->execute(
            'UPDATE tasks SET
                project_id = :project_id,
                assigned_to = :assigned_to,
                status_id = :status_id,
                title = :title,
                description = :description,
                priority = :priority,
                estimated_hours = :estimated_hours,
                duration_days = :duration_days,
                position = :position
             WHERE id = :id',
            $params
        );

        return true;
    }

    private function fetchTasks(
        string $sql,
        array $params = []
    ): array {
        return array_map(
            fn(array $row): Task => $this->hydrate($row),
            $this->execute($sql, $params)
                ->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByProject(int $projectId): array
    {
        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE project_id = :id
             ORDER BY position, id',
            ['id' => $projectId]
        );
    }

    public function findByUser(int $userId): array
    {
        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE assigned_to = :id
             ORDER BY position, id',
            ['id' => $userId]
        );
    }

    public function findByStatus(int $statusId): array
    {
        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE status_id = :id
             ORDER BY position, id',
            ['id' => $statusId]
        );
    }

    public function findByPriority(string $priority): array
    {
        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE priority = :priority
             ORDER BY position, id',
            ['priority' => $priority]
        );
    }

    public function findUnassigned(): array
    {
        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE assigned_to IS NULL
             ORDER BY id'
        );
    }

    public function search(string $keyword): array
    {
        $value = '%' . trim($keyword) . '%';

        return $this->fetchTasks(
            'SELECT * FROM tasks
             WHERE title LIKE :title
             OR description LIKE :description
             ORDER BY id',
            [
                'title' => $value,
                'description' => $value
            ]
        );
    }

    public function changeStatus(
        int $taskId,
        int $statusId
    ): bool {
        if (!$this->exists($taskId) || $statusId <= 0) {
            return false;
        }

        $exists = (int) $this->execute(
            'SELECT COUNT(*) FROM task_statuses
             WHERE id = :id',
            ['id' => $statusId]
        )->fetchColumn();

        if ($exists === 0) {
            return false;
        }

        $this->execute(
            'UPDATE tasks SET status_id = :status_id
             WHERE id = :id',
            [
                'status_id' => $statusId,
                'id' => $taskId
            ]
        );

        return true;
    }

    public function assignUser(
        int $taskId,
        ?int $userId
    ): bool {
        if (!$this->exists($taskId)) {
            return false;
        }

        $users = new UserRepository($this->pdo);

        if ($userId !== null && !$users->exists($userId)) {
            return false;
        }

        $this->execute(
            'UPDATE tasks SET assigned_to = :user_id
             WHERE id = :id',
            [
                'user_id' => $userId,
                'id' => $taskId
            ]
        );

        return true;
    }

    public function updatePosition(
        int $taskId,
        int $position
    ): bool {
        if ($position < 0 || !$this->exists($taskId)) {
            return false;
        }

        $this->execute(
            'UPDATE tasks SET position = :position
             WHERE id = :id',
            [
                'position' => $position,
                'id' => $taskId
            ]
        );

        return true;
    }

    public function getKanban(?int $projectId = null): array
    {
        $sql = 'SELECT
                    s.id,
                    s.name,
                    s.label,
                    s.color,
                    COUNT(t.id) AS total_tasks
                FROM task_statuses s
                LEFT JOIN tasks t ON t.status_id = s.id';

        $params = [];

        if ($projectId !== null) {
            $sql .= ' AND t.project_id = :project_id';
            $params['project_id'] = $projectId;
        }

        $sql .= ' GROUP BY
                    s.id, s.name, s.label,
                    s.color, s.position
                  ORDER BY s.position';

        return $this->execute($sql, $params)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstimatedHours(
        ?int $projectId = null
    ): float {
        $sql = 'SELECT COALESCE(SUM(estimated_hours), 0)
                FROM tasks';

        $params = [];

        if ($projectId !== null) {
            $sql .= ' WHERE project_id = :id';
            $params['id'] = $projectId;
        }

        return (float) $this->execute(
            $sql,
            $params
        )->fetchColumn();
    }

    public function getWorkedMinutes(int $taskId): int
    {
        return (int) $this->execute(
            'SELECT COALESCE(SUM(minutes_worked), 0)
             FROM time_entries
             WHERE task_id = :id',
            ['id' => $taskId]
        )->fetchColumn();
    }

    public function getStatistics(): array
    {
        return $this->execute(
            'SELECT
                t.id,
                t.title,
                p.name AS project,
                u.name AS assigned_user,
                s.label AS status,
                t.priority,
                t.estimated_hours,
                COALESCE(SUM(te.minutes_worked), 0)
                    AS worked_minutes
             FROM tasks t
             INNER JOIN projects p ON p.id = t.project_id
             INNER JOIN task_statuses s ON s.id = t.status_id
             LEFT JOIN users u ON u.id = t.assigned_to
             LEFT JOIN time_entries te ON te.task_id = t.id
             GROUP BY t.id, t.title, p.name, u.name,
                      s.label, t.priority, t.estimated_hours
             ORDER BY t.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || !$this->exists($id)) {
            return false;
        }

        $dependencies = (int) $this->execute(
            'SELECT COUNT(*) FROM task_dependencies
             WHERE task_id = :task_id
             OR depends_on_task_id = :dependency_id',
            [
                'task_id' => $id,
                'dependency_id' => $id
            ]
        )->fetchColumn();

        $entries = (int) $this->execute(
            'SELECT COUNT(*) FROM time_entries
             WHERE task_id = :id',
            ['id' => $id]
        )->fetchColumn();

        if ($dependencies > 0 || $entries > 0) {
            return false;
        }

        return parent::delete($id);
    }
}