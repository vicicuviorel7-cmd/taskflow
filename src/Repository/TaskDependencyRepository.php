<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use TaskFlow\Database\Database;
use TaskFlow\Entity\TaskDependency;

final class TaskDependencyRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $statement = $this->pdo->query(
            'SELECT * FROM task_dependencies
             ORDER BY task_id, depends_on_task_id'
        );

        return array_map(
            fn(array $row): TaskDependency =>
                TaskDependency::fromArray($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function count(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM task_dependencies'
        )->fetchColumn();
    }

    public function exists(
        int $taskId,
        int $dependsOnTaskId
    ): bool {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM task_dependencies
             WHERE task_id = :task_id
             AND depends_on_task_id = :dependency_id'
        );

        $statement->execute([
            'task_id' => $taskId,
            'dependency_id' => $dependsOnTaskId
        ]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function findByTask(int $taskId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM task_dependencies
             WHERE task_id = :id
             ORDER BY depends_on_task_id'
        );

        $statement->execute(['id' => $taskId]);

        return array_map(
            fn(array $row): TaskDependency =>
                TaskDependency::fromArray($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findDependents(int $taskId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM task_dependencies
             WHERE depends_on_task_id = :id
             ORDER BY task_id'
        );

        $statement->execute(['id' => $taskId]);

        return array_map(
            fn(array $row): TaskDependency =>
                TaskDependency::fromArray($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByProject(int $projectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT td.*
             FROM task_dependencies td
             INNER JOIN tasks t
                ON t.id = td.task_id
             WHERE t.project_id = :id
             ORDER BY td.task_id, td.depends_on_task_id'
        );

        $statement->execute(['id' => $projectId]);

        return array_map(
            fn(array $row): TaskDependency =>
                TaskDependency::fromArray($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    private function getProjectId(int $taskId): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT project_id FROM tasks
             WHERE id = :id'
        );

        $statement->execute(['id' => $taskId]);

        $value = $statement->fetchColumn();

        return $value === false
            ? null
            : (int) $value;
    }

    public function wouldCreateCycle(
        int $taskId,
        int $dependsOnTaskId
    ): bool {
        if ($taskId === $dependsOnTaskId) {
            return true;
        }

        $stack = [$dependsOnTaskId];
        $visited = [];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $taskId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            foreach ($this->findByTask($current) as $dependency) {
                $stack[] = $dependency->getDependsOnTaskId();
            }
        }

        return false;
    }

    public function create(TaskDependency $entity): bool
    {
        $taskId = $entity->getTaskId();
        $dependencyId = $entity->getDependsOnTaskId();

        if ($taskId <= 0 || $dependencyId <= 0) {
            return false;
        }

        if ($taskId === $dependencyId) {
            return false;
        }

        $projectId = $this->getProjectId($taskId);
        $dependencyProjectId =
            $this->getProjectId($dependencyId);

        if ($projectId === null ||
            $dependencyProjectId === null ||
            $projectId !== $dependencyProjectId) {
            return false;
        }

        if ($this->exists($taskId, $dependencyId)) {
            return false;
        }

        if ($this->wouldCreateCycle($taskId, $dependencyId)) {
            return false;
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO task_dependencies
                (task_id, depends_on_task_id)
             VALUES (:task_id, :dependency_id)'
        );

        return $statement->execute([
            'task_id' => $taskId,
            'dependency_id' => $dependencyId
        ]);
    }

    public function delete(
        int $taskId,
        int $dependsOnTaskId
    ): bool {
        $statement = $this->pdo->prepare(
            'DELETE FROM task_dependencies
             WHERE task_id = :task_id
             AND depends_on_task_id = :dependency_id'
        );

        $statement->execute([
            'task_id' => $taskId,
            'dependency_id' => $dependsOnTaskId
        ]);

        return $statement->rowCount() > 0;
    }

    public function countDependencies(int $taskId): int
    {
        return count($this->findByTask($taskId));
    }

    public function countDependents(int $taskId): int
    {
        return count($this->findDependents($taskId));
    }

    public function getDetails(): array
    {
        $statement = $this->pdo->query(
            'SELECT
                td.task_id,
                td.depends_on_task_id,
                t.title AS task,
                d.title AS depends_on,
                t.duration_days,
                p.name AS project
             FROM task_dependencies td
             INNER JOIN tasks t
                ON t.id = td.task_id
             INNER JOIN tasks d
                ON d.id = td.depends_on_task_id
             INNER JOIN projects p
                ON p.id = t.project_id
             ORDER BY td.task_id, td.depends_on_task_id'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGraph(int $projectId): array
    {
        $graph = [];

        foreach ($this->findByProject($projectId) as $dependency) {
            $graph[$dependency->getTaskId()][] =
                $dependency->getDependsOnTaskId();
        }

        return $graph;
    }
}