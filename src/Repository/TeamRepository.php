<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\Team;

final class TeamRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'teams';
    }

    protected function hydrate(array $row): Team
    {
        return Team::fromArray($row);
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof Team) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie Team.'
            );
        }

        $this->execute(
            'INSERT INTO teams
                (name, description, created_by)
             VALUES
                (:name, :description, :created_by)',
            [
                'name' => $entity->getName(),
                'description' => $entity->getDescription(),
                'created_by' => $entity->getCreatedBy()
            ]
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof Team) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie Team.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE teams SET
                name = :name,
                description = :description,
                created_by = :created_by
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $entity->getName(),
                'description' => $entity->getDescription(),
                'created_by' => $entity->getCreatedBy()
            ]
        );

        return true;
    }

    public function findByName(string $name): ?Team
    {
        $statement = $this->execute(
            'SELECT * FROM teams
             WHERE name = :name
             ORDER BY id ASC
             LIMIT 1',
            ['name' => trim($name)]
        );

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function search(string $keyword): array
    {
        $keyword = '%' . trim($keyword) . '%';

        $statement = $this->execute(
            'SELECT * FROM teams
             WHERE name LIKE :name
             OR description LIKE :description
             ORDER BY name ASC, id ASC',
            [
                'name' => $keyword,
                'description' => $keyword
            ]
        );

        return array_map(
            fn(array $row): Team => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByCreator(int $userId): array
    {
        $statement = $this->execute(
            'SELECT * FROM teams
             WHERE created_by = :user_id
             ORDER BY id ASC',
            ['user_id' => $userId]
        );

        return array_map(
            fn(array $row): Team => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByMember(int $userId): array
    {
        $statement = $this->execute(
            'SELECT DISTINCT t.*
             FROM teams t
             INNER JOIN team_members tm
                 ON tm.team_id = t.id
             WHERE tm.user_id = :user_id
             ORDER BY t.id ASC',
            ['user_id' => $userId]
        );

        return array_map(
            fn(array $row): Team => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function getMembers(int $teamId): array
    {
        $statement = $this->execute(
            'SELECT
                u.id,
                u.name,
                u.email,
                u.is_active
             FROM users u
             INNER JOIN team_members tm
                 ON tm.user_id = u.id
             WHERE tm.team_id = :team_id
             ORDER BY u.name ASC',
            ['team_id' => $teamId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countMembers(int $teamId): int
    {
        $statement = $this->execute(
            'SELECT COUNT(DISTINCT user_id)
             FROM team_members
             WHERE team_id = :team_id',
            ['team_id' => $teamId]
        );

        return (int) $statement->fetchColumn();
    }

    public function hasMember(
        int $teamId,
        int $userId
    ): bool {
        $statement = $this->execute(
            'SELECT COUNT(*)
             FROM team_members
             WHERE team_id = :team_id
             AND user_id = :user_id',
            [
                'team_id' => $teamId,
                'user_id' => $userId
            ]
        );

        return (int) $statement->fetchColumn() > 0;
    }

    public function addMember(
        int $teamId,
        int $userId
    ): bool {
        if ($teamId <= 0 || $userId <= 0) {
            return false;
        }

        if (!$this->exists($teamId)) {
            return false;
        }

        $userRepository = new UserRepository($this->pdo);

        if (!$userRepository->exists($userId)) {
            return false;
        }

        $this->execute(
            'INSERT INTO team_members (team_id, user_id)
             VALUES (:team_id, :user_id)
             ON DUPLICATE KEY UPDATE user_id = user_id',
            [
                'team_id' => $teamId,
                'user_id' => $userId
            ]
        );

        return true;
    }

    public function removeMember(
        int $teamId,
        int $userId
    ): bool {
        $statement = $this->execute(
            'DELETE FROM team_members
             WHERE team_id = :team_id
             AND user_id = :user_id',
            [
                'team_id' => $teamId,
                'user_id' => $userId
            ]
        );

        return $statement->rowCount() > 0;
    }

    public function countProjects(int $teamId): int
    {
        $statement = $this->execute(
            'SELECT COUNT(*)
             FROM projects
             WHERE team_id = :team_id',
            ['team_id' => $teamId]
        );

        return (int) $statement->fetchColumn();
    }

    public function getProjects(int $teamId): array
    {
        $statement = $this->execute(
            'SELECT
                id,
                name,
                status,
                priority,
                start_date,
                end_date
             FROM projects
             WHERE team_id = :team_id
             ORDER BY id ASC',
            ['team_id' => $teamId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatistics(): array
    {
        $statement = $this->execute(
            'SELECT
                t.id,
                t.name,
                u.name AS creator,
                COUNT(DISTINCT tm.user_id) AS total_members,
                COUNT(DISTINCT p.id) AS total_projects
             FROM teams t
             INNER JOIN users u
                 ON u.id = t.created_by
             LEFT JOIN team_members tm
                 ON tm.team_id = t.id
             LEFT JOIN projects p
                 ON p.team_id = t.id
             GROUP BY t.id, t.name, u.name
             ORDER BY t.id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->countProjects($id) > 0) {
            return false;
        }

        return parent::delete($id);
    }
}
