<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Database\Database;

final class FilterRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    private function filter(
        string $table,
        array $filters,
        array $allowedFilters,
        array $searchColumns,
        string $sort,
        array $allowedSort,
        string $direction,
        int $page,
        int $perPage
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

        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'id';
        }

        $direction = strtoupper($direction) === 'DESC'
            ? 'DESC'
            : 'ASC';

        $conditions = [];
        $params = [];

        foreach ($allowedFilters as $column) {
            if (
                isset($filters[$column]) &&
                $filters[$column] !== ''
            ) {
                $conditions[] = "`$column` = :$column";
                $params[$column] = $filters[$column];
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $searchConditions = [];

            foreach ($searchColumns as $index => $column) {
                $key = 'search_' . $index;

                $searchConditions[] = "`$column` LIKE :$key";
                $params[$key] = '%' . $search . '%';
            }

            if ($searchConditions !== []) {
                $conditions[] = '(' .
                    implode(' OR ', $searchConditions) . ')';
            }
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        $countStatement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `$table`" . $where
        );

        $countStatement->execute($params);

        $total = (int) $countStatement->fetchColumn();
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM `$table`"
            . $where
            . " ORDER BY `$sort` $direction, `id` ASC"
            . ' LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $type = is_int($value)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;

            $statement->bindValue(':' . $key, $value, $type);
        }

        $statement->bindValue(
            ':limit',
            $perPage,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $statement->execute();

        return [
            'data' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int) ceil($total / $perPage)
        ];
    }

    public function projects(
        array $filters = [],
        string $sort = 'id',
        string $direction = 'ASC',
        int $page = 1,
        int $perPage = 10
    ): array {
        return $this->filter(
            'projects',
            $filters,
            ['status', 'priority', 'team_id', 'owner_id'],
            ['name', 'description'],
            $sort,
            [
                'id', 'name', 'status',
                'priority', 'start_date', 'end_date'
            ],
            $direction,
            $page,
            $perPage
        );
    }

    public function tasks(
        array $filters = [],
        string $sort = 'id',
        string $direction = 'ASC',
        int $page = 1,
        int $perPage = 10
    ): array {
        return $this->filter(
            'tasks',
            $filters,
            [
                'project_id', 'assigned_to',
                'status_id', 'priority'
            ],
            ['title', 'description'],
            $sort,
            [
                'id', 'title', 'priority',
                'estimated_hours', 'duration_days', 'position'
            ],
            $direction,
            $page,
            $perPage
        );
    }

    public function timeEntries(
        array $filters = [],
        string $sort = 'work_date',
        string $direction = 'DESC',
        int $page = 1,
        int $perPage = 10
    ): array {
        return $this->filter(
            'time_entries',
            $filters,
            ['task_id', 'user_id', 'work_date'],
            ['description'],
            $sort,
            ['id', 'work_date', 'minutes_worked'],
            $direction,
            $page,
            $perPage
        );
    }
}
