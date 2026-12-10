<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use TaskFlow\Validation\ReportFilterValidator;

final class ReportAggregator
{
    private static function validateRow(
        mixed $row
    ): array {
        if (!is_array($row)) {
            throw new InvalidArgumentException(
                'Inregistrare invalida.'
            );
        }

        foreach (
            ['project_id', 'task_id', 'user_id']
            as $field
        ) {
            if (
                !isset($row[$field])
                || !is_int($row[$field])
                || $row[$field] <= 0
            ) {
                throw new InvalidArgumentException(
                    'ID invalid: ' . $field
                );
            }
        }

        $minutes = $row['minutes'] ?? null;

        if (!is_int($minutes) || $minutes < 0) {
            throw new InvalidArgumentException(
                'Minute invalide.'
            );
        }

        $date = $row['work_date'] ?? null;

        if (!is_string($date)) {
            throw new InvalidArgumentException(
                'Data pontajului lipseste.'
            );
        }

        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Data pontajului este invalida.'
            );
        }

        $description = $row['description'] ?? '';

        if (
            $description !== null
            && !is_string($description)
        ) {
            throw new InvalidArgumentException(
                'Descriere invalida.'
            );
        }

        return [
            'project_id' => $row['project_id'],
            'task_id' => $row['task_id'],
            'user_id' => $row['user_id'],
            'work_date' => $date,
            'minutes' => $minutes,
            'description' => (string) $description
        ];
    }

    public function filter(
        array $rows,
        array $inputFilters = []
    ): array {
        $filters = ReportFilterValidator::validate(
            $inputFilters
        );

        $result = [];

        foreach ($rows as $row) {
            $row = self::validateRow($row);

            if (
                $filters['project_id'] !== null
                && $row['project_id']
                    !== $filters['project_id']
            ) {
                continue;
            }

            if (
                $filters['user_id'] !== null
                && $row['user_id']
                    !== $filters['user_id']
            ) {
                continue;
            }

            if (
                $filters['date_from'] !== null
                && $row['work_date']
                    < $filters['date_from']
            ) {
                continue;
            }

            if (
                $filters['date_to'] !== null
                && $row['work_date']
                    > $filters['date_to']
            ) {
                continue;
            }

            $result[] = $row;
        }

        return $result;
    }

    public function summarize(array $rows): array
    {
        $byProject = [];
        $byUser = [];
        $byTask = [];
        $byDate = [];
        $total = 0;
        $count = 0;

        foreach ($rows as $row) {
            $row = self::validateRow($row);

            $minutes = $row['minutes'];

            if ($total > PHP_INT_MAX - $minutes) {
                throw new InvalidArgumentException(
                    'Totalul minutelor este prea mare.'
                );
            }

            $total += $minutes;
            $count++;

            foreach ([
                ['project_id', &$byProject],
                ['user_id', &$byUser],
                ['task_id', &$byTask],
                ['work_date', &$byDate]
            ] as $group) {
                $key = (string) $row[$group[0]];
                $target = &$group[1];

                $target[$key] = ($target[$key] ?? 0)
                    + $minutes;

                unset($target);
            }
        }

        ksort($byProject, SORT_NUMERIC);
        ksort($byUser, SORT_NUMERIC);
        ksort($byTask, SORT_NUMERIC);
        ksort($byDate, SORT_STRING);

        return [
            'entry_count' => $count,
            'total_minutes' => $total,
            'total_hours' => round($total / 60, 2),
            'average_minutes' => $count === 0
                ? 0.0
                : round($total / $count, 2),
            'project_count' => count($byProject),
            'user_count' => count($byUser),
            'by_project' => $byProject,
            'by_user' => $byUser,
            'by_task' => $byTask,
            'by_date' => $byDate
        ];
    }

    public function build(
        array $rows,
        array $filters = []
    ): array {
        $selected = $this->filter($rows, $filters);

        return [
            'filters' => ReportFilterValidator::validate(
                $filters
            ),
            'summary' => $this->summarize($selected),
            'entries' => $selected
        ];
    }
}
