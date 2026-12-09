<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use InvalidArgumentException;
use TaskFlow\Entity\TimeEntry;

final class TimeEntryRepository extends AbstractRepository
{
    protected function getTableName(): string
    {
        return 'time_entries';
    }

    protected function hydrate(array $row): TimeEntry
    {
        return TimeEntry::fromArray($row);
    }

    private function parameters(TimeEntry $entry): array
    {
        return [
            'task_id' => $entry->getTaskId(),
            'user_id' => $entry->getUserId(),
            'work_date' => $entry->getWorkDate(),
            'minutes_worked' => $entry->getMinutesWorked(),
            'description' => $entry->getDescription()
        ];
    }

    public function create(object $entity): int
    {
        if (!$entity instanceof TimeEntry) {
            throw new InvalidArgumentException(
                'Entitate TimeEntry invalida.'
            );
        }

        $this->execute(
            'INSERT INTO time_entries
            (task_id, user_id, work_date,
             minutes_worked, description)
            VALUES
            (:task_id, :user_id, :work_date,
             :minutes_worked, :description)',
            $this->parameters($entity)
        );

        return $this->lastInsertId();
    }

    public function update(object $entity): bool
    {
        if (!$entity instanceof TimeEntry) {
            throw new InvalidArgumentException(
                'Entitate TimeEntry invalida.'
            );
        }

        $id = $entity->getId();

        if ($id === null || !$this->exists($id)) {
            return false;
        }

        $params = $this->parameters($entity);
        $params['id'] = $id;

        $this->execute(
            'UPDATE time_entries SET
                task_id = :task_id,
                user_id = :user_id,
                work_date = :work_date,
                minutes_worked = :minutes_worked,
                description = :description
             WHERE id = :id',
            $params
        );

        return true;
    }

    private function fetchEntries(
        string $sql,
        array $params = []
    ): array {
        return array_map(
            fn(array $row): TimeEntry => $this->hydrate($row),
            $this->execute($sql, $params)
                ->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findByUser(int $userId): array
    {
        return $this->fetchEntries(
            'SELECT * FROM time_entries
             WHERE user_id = :id
             ORDER BY work_date DESC, id DESC',
            ['id' => $userId]
        );
    }

    public function findByTask(int $taskId): array
    {
        return $this->fetchEntries(
            'SELECT * FROM time_entries
             WHERE task_id = :id
             ORDER BY work_date DESC, id DESC',
            ['id' => $taskId]
        );
    }

    public function findByProject(int $projectId): array
    {
        return $this->fetchEntries(
            'SELECT te.*
             FROM time_entries te
             INNER JOIN tasks t ON t.id = te.task_id
             WHERE t.project_id = :id
             ORDER BY te.work_date DESC, te.id DESC',
            ['id' => $projectId]
        );
    }

    private function validateDate(string $date): void
    {
        $value = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if ($value === false ||
            $value->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(
                'Data invalida.'
            );
        }
    }

    public function findByDateRange(
        string $startDate,
        string $endDate
    ): array {
        $this->validateDate($startDate);
        $this->validateDate($endDate);

        if ($startDate > $endDate) {
            throw new InvalidArgumentException(
                'Interval de date invalid.'
            );
        }

        return $this->fetchEntries(
            'SELECT * FROM time_entries
             WHERE work_date BETWEEN :start_date
                                 AND :end_date
             ORDER BY work_date ASC, id ASC',
            [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        );
    }

    public function getTotalMinutes(): int
    {
        return (int) $this->execute(
            'SELECT COALESCE(SUM(minutes_worked), 0)
             FROM time_entries'
        )->fetchColumn();
    }

    public function getTotalHours(): float
    {
        return $this->getTotalMinutes() / 60;
    }

    public function getMinutesByUser(int $userId): int
    {
        return (int) $this->execute(
            'SELECT COALESCE(SUM(minutes_worked), 0)
             FROM time_entries
             WHERE user_id = :id',
            ['id' => $userId]
        )->fetchColumn();
    }

    public function getMinutesByTask(int $taskId): int
    {
        return (int) $this->execute(
            'SELECT COALESCE(SUM(minutes_worked), 0)
             FROM time_entries
             WHERE task_id = :id',
            ['id' => $taskId]
        )->fetchColumn();
    }

    public function getMinutesByProject(int $projectId): int
    {
        return (int) $this->execute(
            'SELECT COALESCE(SUM(te.minutes_worked), 0)
             FROM time_entries te
             INNER JOIN tasks t ON t.id = te.task_id
             WHERE t.project_id = :id',
            ['id' => $projectId]
        )->fetchColumn();
    }

    public function getUserStatistics(): array
    {
        return $this->execute(
            'SELECT
                u.id,
                u.name,
                COUNT(te.id) AS total_entries,
                COALESCE(SUM(te.minutes_worked), 0)
                    AS total_minutes,
                ROUND(
                    COALESCE(SUM(te.minutes_worked), 0) / 60,
                    2
                ) AS total_hours
             FROM users u
             LEFT JOIN time_entries te
                ON te.user_id = u.id
             GROUP BY u.id, u.name
             ORDER BY total_minutes DESC, u.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDailyStatistics(): array
    {
        return $this->execute(
            'SELECT
                work_date,
                COUNT(*) AS total_entries,
                SUM(minutes_worked) AS total_minutes,
                ROUND(SUM(minutes_worked) / 60, 2)
                    AS total_hours
             FROM time_entries
             GROUP BY work_date
             ORDER BY work_date'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetails(): array
    {
        return $this->execute(
            'SELECT
                te.id,
                u.name AS user_name,
                t.title AS task_title,
                p.name AS project_name,
                te.work_date,
                te.minutes_worked,
                te.description
             FROM time_entries te
             INNER JOIN users u ON u.id = te.user_id
             INNER JOIN tasks t ON t.id = te.task_id
             INNER JOIN projects p ON p.id = t.project_id
             ORDER BY te.work_date DESC, te.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}