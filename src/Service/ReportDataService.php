<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use PDO;
use RuntimeException;
use TaskFlow\Database\Database;
use TaskFlow\Validation\ReportFilterValidator;

final class ReportDataService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    private function requireColumns(
        string $table,
        array $required
    ): void {
        if (!in_array(
            $table,
            ['time_entries', 'tasks', 'projects', 'users'],
            true
        )) {
            throw new RuntimeException(
                'Tabela nepermisa.'
            );
        }

        $statement = $this->pdo->query(
            'SHOW COLUMNS FROM `' . $table . '`'
        );

        $columns = array_column(
            $statement->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );

        foreach ($required as $column) {
            if (!in_array($column, $columns, true)) {
                throw new RuntimeException(
                    'Lipseste coloana ' .
                    $table . '.' . $column
                );
            }
        }
    }

    public function checkSchema(): bool
    {
        $this->requireColumns(
            'time_entries',
            [
                'task_id',
                'user_id',
                'work_date',
                'minutes_worked',
                'description'
            ]
        );

        $this->requireColumns(
            'tasks',
            ['id', 'project_id', 'title']
        );

        $this->requireColumns(
            'projects',
            ['id', 'name']
        );

        $this->requireColumns(
            'users',
            ['id', 'name']
        );

        return true;
    }

    public function projects(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, name
             FROM projects
             ORDER BY name ASC, id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function users(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, name
             FROM users
             ORDER BY name ASC, id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetch(
        array $inputFilters = []
    ): array {
        $filters = ReportFilterValidator::validate(
            $inputFilters
        );

        $sql = '
            SELECT
                t.project_id,
                te.task_id,
                te.user_id,
                te.work_date,
                te.minutes_worked AS minutes,
                te.description
            FROM time_entries te
            INNER JOIN tasks t
                ON t.id = te.task_id
            WHERE 1 = 1
        ';

        $params = [];

        if ($filters['project_id'] !== null) {
            $sql .= ' AND t.project_id = :project_id';
            $params[':project_id'] = $filters['project_id'];
        }

        if ($filters['user_id'] !== null) {
            $sql .= ' AND te.user_id = :user_id';
            $params[':user_id'] = $filters['user_id'];
        }

        if ($filters['date_from'] !== null) {
            $sql .= ' AND te.work_date >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }

        if ($filters['date_to'] !== null) {
            $sql .= ' AND te.work_date <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }

        $sql .= '
            ORDER BY te.work_date DESC,
                     te.task_id ASC,
                     te.user_id ASC
            LIMIT 10001
        ';

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue(
                $key,
                $value,
                is_int($value)
                    ? PDO::PARAM_INT
                    : PDO::PARAM_STR
            );
        }

        $statement->execute();

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 10000) {
            throw new RuntimeException(
                'Raportul depaseste 10000 de inregistrari. ' .
                'Restrange perioada sau filtrele.'
            );
        }

        return array_map(
            static function (array $row): array {
                return [
                    'project_id' => (int) $row['project_id'],
                    'task_id' => (int) $row['task_id'],
                    'user_id' => (int) $row['user_id'],
                    'work_date' => (string) $row['work_date'],
                    'minutes' => (int) $row['minutes'],
                    'description' => (string) (
                        $row['description'] ?? ''
                    )
                ];
            },
            $rows
        );
    }

    public function report(
        array $filters = []
    ): array {
        $aggregator = new ReportAggregator();

        return $aggregator->build(
            $this->fetch($filters),
            $filters
        );
    }
}
