<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\Project;

final class ProjectRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'projects';
    }

    protected function hydrate(array $row): Project
    {
        return Project::fromArray($row);
    }

    private function parameters(Project $project): array
    {
        return [
            'team_id' => $project->getTeamId(),
            'owner_id' => $project->getOwnerId(),
            'name' => $project->getName(),
            'description' => $project->getDescription(),
            'status' => $project->getStatus(),
            'priority' => $project->getPriority(),
            'start_date' => $project->getStartDate(),
            'end_date' => $project->getEndDate()
        ];
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof Project) {
            throw new InvalidArgumentException(
                'Entitate Project invalida.'
            );
        }

        $this->execute(
            'INSERT INTO projects
            (team_id, owner_id, name, description,
             status, priority, start_date, end_date)
            VALUES
            (:team_id, :owner_id, :name, :description,
             :status, :priority, :start_date, :end_date)',
            $this->parameters($entity)
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof Project) {
            throw new InvalidArgumentException(
                'Entitate Project invalida.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $params = $this->parameters($entity);
        $params['id'] = $id;

        $this->execute(
            'UPDATE projects SET
                team_id = :team_id,
                owner_id = :owner_id,
                name = :name,
                description = :description,
                status = :status,
                priority = :priority,
                start_date = :start_date,
                end_date = :end_date
             WHERE id = :id',
            $params
        );

        return true;
    }

    private function fetchProjects(
        string $sql,
        array $params = []
    ): array {
        return array_map(
            fn(array $row): Project => $this->hydrate($row),
            $this->execute($sql, $params)
                ->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByName(string $name): ?Project
    {
        $row = $this->execute(
            'SELECT * FROM projects
             WHERE name = :name
             ORDER BY id LIMIT 1',
            ['name' => trim($name)]
        )->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function findByTeam(int $teamId): array
    {
        return $this->fetchProjects(
            'SELECT * FROM projects
             WHERE team_id = :id ORDER BY id',
            ['id' => $teamId]
        );
    }

    public function findByOwner(int $ownerId): array
    {
        return $this->fetchProjects(
            'SELECT * FROM projects
             WHERE owner_id = :id ORDER BY id',
            ['id' => $ownerId]
        );
    }

    public function findByStatus(string $status): array
    {
        return $this->fetchProjects(
            'SELECT * FROM projects
             WHERE status = :status ORDER BY id',
            ['status' => $status]
        );
    }

    public function findByPriority(string $priority): array
    {
        return $this->fetchProjects(
            'SELECT * FROM projects
             WHERE priority = :priority ORDER BY id',
            ['priority' => $priority]
        );
    }

    public function search(string $keyword): array
    {
        $value = '%' . trim($keyword) . '%';

        return $this->fetchProjects(
            'SELECT * FROM projects
             WHERE name LIKE :name
             OR description LIKE :description
             ORDER BY id',
            [
                'name' => $value,
                'description' => $value
            ]
        );
    }

    public function getMembers(int $projectId): array
    {
        return $this->execute(
            'SELECT u.id, u.name, u.email, u.is_active
             FROM users u
             INNER JOIN project_members pm
                ON pm.user_id = u.id
             WHERE pm.project_id = :id
             ORDER BY u.name',
            ['id' => $projectId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasMember(
        int $projectId,
        int $userId
    ): bool {
        return (int) $this->execute(
            'SELECT COUNT(*) FROM project_members
             WHERE project_id = :project_id
             AND user_id = :user_id',
            [
                'project_id' => $projectId,
                'user_id' => $userId
            ]
        )->fetchColumn() > 0;
    }

    public function addMember(
        int $projectId,
        int $userId
    ): bool {
        $users = new UserRepository($this->pdo);

        if (!$this->exists($projectId)
            || !$users->exists($userId)) {
            return false;
        }

        $this->execute(
            'INSERT INTO project_members
                (project_id, user_id)
             VALUES (:project_id, :user_id)
             ON DUPLICATE KEY UPDATE user_id = user_id',
            [
                'project_id' => $projectId,
                'user_id' => $userId
            ]
        );

        return true;
    }

    public function removeMember(
        int $projectId,
        int $userId
    ): bool {
        return $this->execute(
            'DELETE FROM project_members
             WHERE project_id = :project_id
             AND user_id = :user_id',
            [
                'project_id' => $projectId,
                'user_id' => $userId
            ]
        )->rowCount() > 0;
    }

    public function countTasks(int $projectId): int
    {
        return (int) $this->execute(
            'SELECT COUNT(*) FROM tasks
             WHERE project_id = :id',
            ['id' => $projectId]
        )->fetchColumn();
    }

    public function getProgress(int $projectId): float
    {
        $row = $this->execute(
            "SELECT COUNT(t.id) AS total,
             SUM(CASE WHEN s.name = 'done'
                 THEN 1 ELSE 0 END) AS completed
             FROM tasks t
             INNER JOIN task_statuses s
                ON s.id = t.status_id
             WHERE t.project_id = :id",
            ['id' => $projectId]
        )->fetch(PDO::FETCH_ASSOC);

        $total = (int) ($row['total'] ?? 0);
        $completed = (int) ($row['completed'] ?? 0);

        return $total > 0
            ? round($completed / $total * 100, 2)
            : 0.0;
    }

    public function getStatistics(): array
    {
        return $this->execute(
            "SELECT p.id, p.name, p.status,
             COUNT(DISTINCT t.id) AS total_tasks,
             COUNT(DISTINCT CASE
                 WHEN s.name = 'done' THEN t.id
             END) AS completed_tasks,
             COUNT(DISTINCT pm.user_id) AS total_members
             FROM projects p
             LEFT JOIN tasks t ON t.project_id = p.id
             LEFT JOIN task_statuses s ON s.id = t.status_id
             LEFT JOIN project_members pm
                ON pm.project_id = p.id
             GROUP BY p.id, p.name, p.status
             ORDER BY p.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->countTasks($id) > 0) {
            return false;
        }

        return parent::delete($id);
    }
}