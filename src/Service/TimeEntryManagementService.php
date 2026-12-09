<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use PDO;
use RuntimeException;
use TaskFlow\Database\Database;
use TaskFlow\Validation\TimeEntryValidator;

final class TimeEntryManagementService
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

    private function columns(): array
    {
        $statement = $this->pdo->query(
            'SHOW COLUMNS FROM `time_entries`'
        );

        $result = [];

        foreach (
            $statement->fetchAll(PDO::FETCH_ASSOC)
            as $column
        ) {
            $result[$column['Field']] = $column;
        }

        return $result;
    }

    private function choose(
        array $columns,
        array $possible
    ): string {
        foreach ($possible as $name) {
            if (isset($columns[$name])) {
                return $name;
            }
        }

        throw new RuntimeException(
            'Coloana necesara lipseste: ' .
            implode(' / ', $possible)
        );
    }

    private function columnMapping(): array
    {
        $columns = $this->columns();

        return [
            'task_id' => $this->choose(
                $columns,
                ['task_id']
            ),
            'user_id' => $this->choose(
                $columns,
                ['user_id']
            ),
            'work_date' => $this->choose(
                $columns,
                ['work_date', 'entry_date', 'date']
            ),
            'minutes' => $this->choose(
                $columns,
                ['minutes_worked', 'minutes', 'duration_minutes']
            ),
            'description' => $this->choose(
                $columns,
                ['description', 'notes']
            )
        ];
    }

    private function idColumn(): string
    {
        return $this->choose(
            $this->columns(),
            ['id', 'time_entry_id']
        );
    }

    public function listTasks(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, title
             FROM tasks
             ORDER BY id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countEntries(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM time_entries'
        )->fetchColumn();
    }

    public function listEntries(int $limit = 100): array
    {
        if ($limit < 1 || $limit > 500) {
            throw new RuntimeException(
                'Limita trebuie sa fie intre 1 si 500.'
            );
        }

        $mapping = $this->columnMapping();
        $id = $this->idColumn();

        $select = [
            '`' . $id . '` AS id'
        ];

        foreach ($mapping as $alias => $column) {
            $select[] = '`' . $column . '` AS `' . $alias . '`';
        }

        $sql = 'SELECT ' . implode(', ', $select) .
            ' FROM `time_entries`' .
            ' ORDER BY `' . $id . '` DESC' .
            ' LIMIT :limit';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->execute();

        $entries = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($entries as &$entry) {
            $entry['id'] = (int) $entry['id'];
            $entry['task_id'] = (int) $entry['task_id'];
            $entry['user_id'] = (int) $entry['user_id'];
            $entry['minutes'] = (int) $entry['minutes'];
        }

        unset($entry);

        return $entries;
    }

    public function create(
        int $currentUserId,
        array $input
    ): int {
        if ($currentUserId <= 0) {
            throw new RuntimeException(
                'Utilizator neautentificat.'
            );
        }

        // Utilizatorul nu poate schimba
        // ID-ul prin formular.
        $input['user_id'] = $currentUserId;

        $data = TimeEntryValidator::validate($input);

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM tasks WHERE id = :id'
        );

        $statement->execute([
            ':id' => $data['task_id']
        ]);

        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Sarcina selectata nu exista.'
            );
        }

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM users WHERE id = :id'
        );

        $statement->execute([
            ':id' => $currentUserId
        ]);

        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Utilizatorul nu exista.'
            );
        }

        $mapping = $this->columnMapping();

        $fields = [];
        $placeholders = [];
        $parameters = [];

        foreach ($mapping as $field => $column) {
            $fields[] = '`' . $column . '`';
            $placeholders[] = ':' . $field;
            $parameters[':' . $field] = $data[$field];
        }

        $sql = 'INSERT INTO `time_entries` (' .
            implode(', ', $fields) .
            ') VALUES (' .
            implode(', ', $placeholders) .
            ')';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return (int) $this->pdo->lastInsertId();
    }
}
