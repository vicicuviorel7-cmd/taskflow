<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use PDOStatement;
use InvalidArgumentException;
use TaskFlow\Database\Database;

abstract class AbstractRepository implements RepositoryInterface
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    abstract protected function getTableName(): string;

    abstract protected function hydrate(array $row): object;

    protected function execute(
        string $sql,
        array $params = []
    ): PDOStatement {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default => PDO::PARAM_STR
            };

            $parameter = is_int($key)
                ? $key + 1
                : ':' . ltrim($key, ':');

            $statement->bindValue(
                $parameter,
                $value,
                $type
            );
        }

        $statement->execute();

        return $statement;
    }

    public function findById(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $table = $this->getTableName();

        $statement = $this->execute(
            "SELECT * FROM `$table` WHERE id = :id",
            ['id' => $id]
        );

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : $this->hydrate($row);
    }

    public function findAll(): array
    {
        $table = $this->getTableName();

        $statement = $this->execute(
            "SELECT * FROM `$table` ORDER BY id ASC"
        );

        return array_map(
            fn(array $row): object => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function exists(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $table = $this->getTableName();

        $statement = $this->execute(
            "SELECT COUNT(*) FROM `$table` WHERE id = :id",
            ['id' => $id]
        );

        return (int) $statement->fetchColumn() > 0;
    }

    public function count(): int
    {
        $table = $this->getTableName();

        $statement = $this->execute(
            "SELECT COUNT(*) FROM `$table`"
        );

        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $table = $this->getTableName();

        $statement = $this->execute(
            "DELETE FROM `$table` WHERE id = :id",
            ['id' => $id]
        );

        return $statement->rowCount() > 0;
    }

    public function paginate(
        int $page = 1,
        int $perPage = 10
    ): array {
        if ($page < 1 || $perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException(
                'Parametri de paginare invalizi.'
            );
        }

        if ($page - 1 > intdiv(PHP_INT_MAX, $perPage)) {
            throw new InvalidArgumentException(
                'Numarul paginii este prea mare.'
            );
        }

        $table = $this->getTableName();
        $offset = ($page - 1) * $perPage;

        $statement = $this->execute(
            "SELECT * FROM `$table`
             ORDER BY id ASC
             LIMIT :limit OFFSET :offset",
            [
                'limit' => $perPage,
                'offset' => $offset
            ]
        );

        return array_map(
            fn(array $row): object => $this->hydrate($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    protected function lastInsertId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    abstract public function create(object $entity): int;

    abstract public function update(object $entity): bool;
}