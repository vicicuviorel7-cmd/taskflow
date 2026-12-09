<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\User;

final class UserRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'users';
    }

    protected function hydrate(array $row): User
    {
        return User::fromArray($row);
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof User) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie User.'
            );
        }

        $this->execute(
            'INSERT INTO users
            (name, email, password_hash, is_active)
            VALUES
            (:name, :email, :password_hash, :is_active)',
            [
                'name' => $entity->getName(),
                'email' => $entity->getEmail(),
                'password_hash' => $entity->getPasswordHash(),
                'is_active' => $entity->isActive() ? 1 : 0
            ]
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof User) {
            throw new InvalidArgumentException(
                'Entitatea trebuie sa fie User.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE users SET
                name = :name,
                email = :email,
                password_hash = :password_hash,
                is_active = :is_active
            WHERE id = :id',
            [
                'id' => $id,
                'name' => $entity->getName(),
                'email' => $entity->getEmail(),
                'password_hash' => $entity->getPasswordHash(),
                'is_active' => $entity->isActive() ? 1 : 0
            ]
        );

        return true;
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->execute(
            'SELECT * FROM users
             WHERE email = :email
             LIMIT 1',
            ['email' => trim($email)]
        );

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function findActive(): array
    {
        $statement = $this->execute(
            'SELECT * FROM users
             WHERE is_active = 1
             ORDER BY name ASC'
        );

        return array_map(
            fn(array $row): User => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function search(string $keyword): array
    {
        $keyword = '%' . trim($keyword) . '%';

        $statement = $this->execute(
            'SELECT * FROM users
             WHERE name LIKE :name
             OR email LIKE :email
             ORDER BY name ASC',
            [
                'name' => $keyword,
                'email' => $keyword
            ]
        );

        return array_map(
            fn(array $row): User => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function activate(int $id): bool
    {
        return $this->setActive($id, true);
    }

    public function deactivate(int $id): bool
    {
        return $this->setActive($id, false);
    }

    private function setActive(int $id, bool $active): bool
    {
        if (!$this->exists($id)) {
            return false;
        }

        $this->execute(
            'UPDATE users
             SET is_active = :active
             WHERE id = :id',
            [
                'active' => $active ? 1 : 0,
                'id' => $id
            ]
        );

        return true;
    }

    public function getRoles(int $userId): array
    {
        $statement = $this->execute(
            'SELECT r.id, r.name, r.description
             FROM roles r
             INNER JOIN user_roles ur
                ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.name ASC',
            ['user_id' => $userId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasRole(
        int $userId,
        string $roleName
    ): bool {
        $statement = $this->execute(
            'SELECT COUNT(*)
             FROM user_roles ur
             INNER JOIN roles r
                ON r.id = ur.role_id
             WHERE ur.user_id = :user_id
             AND r.name = :role_name',
            [
                'user_id' => $userId,
                'role_name' => $roleName
            ]
        );

        return (int) $statement->fetchColumn() > 0;
    }

    public function assignRole(
        int $userId,
        int $roleId
    ): bool {
        if ($userId <= 0 || $roleId <= 0) {
            return false;
        }

        $statement = $this->execute(
            'INSERT INTO user_roles (user_id, role_id)
             VALUES (:user_id, :role_id)
             ON DUPLICATE KEY UPDATE role_id = role_id',
            [
                'user_id' => $userId,
                'role_id' => $roleId
            ]
        );

        return true;
    }

    public function removeRole(
        int $userId,
        int $roleId
    ): bool {
        $statement = $this->execute(
            'DELETE FROM user_roles
             WHERE user_id = :user_id
             AND role_id = :role_id',
            [
                'user_id' => $userId,
                'role_id' => $roleId
            ]
        );

        return $statement->rowCount() > 0;
    }
}