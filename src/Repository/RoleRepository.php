<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\Role;

final class RoleRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'roles';
    }

    protected function hydrate(array $row): Role
    {
        return Role::fromArray($row);
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof Role) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie Role.'
            );
        }

        $this->execute(
            'INSERT INTO roles (name, description)
             VALUES (:name, :description)',
            [
                'name' => $entity->getName(),
                'description' => $entity->getDescription()
            ]
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof Role) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie Role.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE roles
             SET name = :name,
                 description = :description
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $entity->getName(),
                'description' => $entity->getDescription()
            ]
        );

        return true;
    }

    public function findByName(string $name): ?Role
    {
        $statement = $this->execute(
            'SELECT * FROM roles
             WHERE name = :name
             LIMIT 1',
            [
                'name' => strtolower(trim($name))
            ]
        );

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function nameExists(string $name): bool
    {
        return $this->findByName($name) !== null;
    }

    public function findAdmin(): ?Role
    {
        return $this->findByName('admin');
    }

    public function findManager(): ?Role
    {
        return $this->findByName('manager');
    }

    public function findMember(): ?Role
    {
        return $this->findByName('member');
    }

    public function findByUser(int $userId): array
    {
        $statement = $this->execute(
            'SELECT r.*
             FROM roles r
             INNER JOIN user_roles ur
                 ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.name ASC',
            [
                'user_id' => $userId
            ]
        );

        return array_map(
            fn(array $row): Role => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function countUsers(int $roleId): int
    {
        $statement = $this->execute(
            'SELECT COUNT(DISTINCT user_id)
             FROM user_roles
             WHERE role_id = :role_id',
            [
                'role_id' => $roleId
            ]
        );

        return (int) $statement->fetchColumn();
    }

    public function getUsers(int $roleId): array
    {
        $statement = $this->execute(
            'SELECT u.id, u.name, u.email, u.is_active
             FROM users u
             INNER JOIN user_roles ur
                 ON ur.user_id = u.id
             WHERE ur.role_id = :role_id
             ORDER BY u.name ASC',
            [
                'role_id' => $roleId
            ]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatistics(): array
    {
        $statement = $this->execute(
            'SELECT
                r.id,
                r.name,
                r.description,
                COUNT(DISTINCT ur.user_id) AS total_users
             FROM roles r
             LEFT JOIN user_roles ur
                 ON ur.role_id = r.id
             GROUP BY r.id, r.name, r.description
             ORDER BY r.id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        // Rolurile de sistem sunt protejate.
        return false;
    }
}