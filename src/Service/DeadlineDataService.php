<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use PDO;
use RuntimeException;
use TaskFlow\Database\Database;

final class DeadlineDataService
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

    private function tables(): array
    {
        return $this->pdo->query(
            'SHOW TABLES'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    private function columns(string $table): array
    {
        if (!in_array(
            $table,
            ['tasks', 'task_statuses', 'statuses'],
            true
        )) {
            throw new RuntimeException(
                'Tabela nepermisa.'
            );
        }

        $stmt = $this->pdo->query(
            'SHOW COLUMNS FROM `' . $table . '`'
        );

        return array_column(
            $stmt->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );
    }

    private function statusTable(): string
    {
        $tables = $this->tables();

        foreach (['task_statuses', 'statuses'] as $table) {
            if (in_array($table, $tables, true)) {
                return $table;
            }
        }

        throw new RuntimeException(
            'Nu exista tabela statusurilor sarcinilor.'
        );
    }

    private function statusMapping(): array
    {
        $table = $this->statusTable();
        $columns = $this->columns($table);

        if (!in_array('id', $columns, true)) {
            throw new RuntimeException(
                'Tabela de statusuri nu contine coloana id.'
            );
        }

        $labelColumn = null;

        foreach (['name', 'label', 'code', 'slug'] as $field) {
            if (in_array($field, $columns, true)) {
                $labelColumn = $field;
                break;
            }
        }

        $completedColumn = null;

        foreach ([
            'is_completed',
            'is_done',
            'is_final',
            'is_closed'
        ] as $field) {
            if (in_array($field, $columns, true)) {
                $completedColumn = $field;
                break;
            }
        }

        if ($labelColumn === null && $completedColumn === null) {
            throw new RuntimeException(
                'Nu pot identifica statusurile finalizate. ' .
                'Verifica schema tabelei de statusuri.'
            );
        }

        $select = ['`id`'];

        if ($labelColumn !== null) {
            $select[] = '`' . $labelColumn . '` AS label';
        }

        if ($completedColumn !== null) {
            $select[] = '`' . $completedColumn .
                '` AS completed_flag';
        }

        $sql = 'SELECT ' . implode(', ', $select) .
            ' FROM `' . $table . '`';

        $rows = $this->pdo->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);

        $mapping = [];

        foreach ($rows as $row) {
            $label = strtolower(trim(
                (string) ($row['label'] ?? '')
            ));

            $label = strtr($label, [
                '?' => 'a',
                '?' => 'a',
                '?' => 'i',
                '?' => 's',
                '?' => 's',
                '?' => 't',
                '?' => 't'
            ]);

            $label = str_replace(
                ['_', '-'],
                ' ',
                $label
            );

            $completedNames = [
                'done',
                'completed',
                'complete',
                'finished',
                'closed',
                'finalizat',
                'finalizata',
                'terminat',
                'terminata',
                'incheiat',
                'incheiata'
            ];

            $isCompleted = $completedColumn !== null
                ? (int) $row['completed_flag'] === 1
                : in_array($label, $completedNames, true);

            $mapping[(int) $row['id']] = [
                'label' => (string) ($row['label'] ?? ''),
                'completed' => $isCompleted
            ];
        }

        return $mapping;
    }

    public function checkSchema(): bool
    {
        $columns = $this->columns('tasks');

        foreach ([
            'id',
            'project_id',
            'status_id',
            'title',
            'priority',
            'due_date'
        ] as $required) {
            if (!in_array($required, $columns, true)) {
                throw new RuntimeException(
                    'Lipseste coloana tasks.' . $required
                );
            }
        }

        $this->statusMapping();

        return true;
    }

    public function fetchTasks(
        ?int $projectId = null
    ): array {
        if ($projectId !== null && $projectId <= 0) {
            throw new RuntimeException(
                'ID proiect invalid.'
            );
        }

        $statuses = $this->statusMapping();

        $sql = '
            SELECT
                id,
                project_id,
                status_id,
                title,
                priority,
                due_date
            FROM tasks
        ';

        if ($projectId !== null) {
            $sql .= ' WHERE project_id = :project_id';
        }

        $sql .= ' ORDER BY id ASC LIMIT 10001';

        $stmt = $this->pdo->prepare($sql);

        if ($projectId !== null) {
            $stmt->bindValue(
                ':project_id',
                $projectId,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 10000) {
            throw new RuntimeException(
                'Prea multe sarcini. Selecteaza un proiect.'
            );
        }

        $tasks = [];

        foreach ($rows as $row) {
            $statusId = (int) $row['status_id'];

            if (!isset($statuses[$statusId])) {
                throw new RuntimeException(
                    'Status necunoscut pentru sarcina #' .
                    (int) $row['id']
                );
            }

            $tasks[] = [
                'id' => (int) $row['id'],
                'project_id' => (int) $row['project_id'],
                'title' => (string) $row['title'],
                'priority' => (string) $row['priority'],
                'due_date' => $row['due_date'] === null
                    ? null
                    : (string) $row['due_date'],
                'is_completed' =>
                    $statuses[$statusId]['completed']
            ];
        }

        return $tasks;
    }

    public function report(
        ?int $projectId = null,
        int $warningDays = 3
    ): array {
        $analyzer = new DeadlineAnalyzer(
            null,
            $warningDays
        );

        $tasks = $this->fetchTasks($projectId);

        return [
            'tasks' => $analyzer->analyzeAll($tasks),
            'alerts' => $analyzer->alerts($tasks),
            'summary' => $analyzer->summarize($tasks)
        ];
    }
}
