<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use TaskFlow\Validation\DeadlineValidator;

final class DeadlineAnalyzer
{
    private DateTimeImmutable $today;
    private int $warningDays;

    public function __construct(
        ?DateTimeImmutable $today = null,
        int $warningDays = 3
    ) {
        if ($warningDays < 1 || $warningDays > 30) {
            throw new InvalidArgumentException(
                'Intervalul de avertizare trebuie sa fie 1-30 zile.'
            );
        }

        $this->today = ($today
            ?? new DateTimeImmutable('today'))
            ->setTime(0, 0);

        $this->warningDays = $warningDays;
    }

    public function analyze(array $input): array
    {
        $task = DeadlineValidator::validate($input);

        $status = 'no_deadline';
        $daysRemaining = null;

        if ($task['due_date'] !== null) {
            $dueDate = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $task['due_date'],
                $this->today->getTimezone()
            );

            if ($dueDate === false) {
                throw new InvalidArgumentException(
                    'Data termenului este invalida.'
                );
            }

            $daysRemaining = (int) $this->today
                ->diff($dueDate)
                ->format('%r%a');
        }

        if ($task['is_completed']) {
            $status = 'completed';
        } elseif ($daysRemaining !== null) {
            if ($daysRemaining < 0) {
                $status = 'overdue';
            } elseif ($daysRemaining === 0) {
                $status = 'today';
            } elseif ($daysRemaining <= $this->warningDays) {
                $status = 'soon';
            } else {
                $status = 'upcoming';
            }
        }

        return array_merge($task, [
            'status' => $status,
            'days_remaining' => $daysRemaining
        ]);
    }

    public function analyzeAll(array $tasks): array
    {
        $items = [];

        foreach ($tasks as $task) {
            if (!is_array($task)) {
                throw new InvalidArgumentException(
                    'Sarcina trebuie sa fie un array.'
                );
            }

            $items[] = $this->analyze($task);
        }

        $statusRanks = [
            'overdue' => 0,
            'today' => 1,
            'soon' => 2,
            'upcoming' => 3,
            'no_deadline' => 4,
            'completed' => 5
        ];

        $priorityRanks = [
            'urgent' => 0,
            'high' => 1,
            'medium' => 2,
            'low' => 3
        ];

        usort(
            $items,
            static function (
                array $a,
                array $b
            ) use (
                $statusRanks,
                $priorityRanks
            ): int {
                $byStatus =
                    $statusRanks[$a['status']]
                    <=>
                    $statusRanks[$b['status']];

                if ($byStatus !== 0) {
                    return $byStatus;
                }

                $byDate = ($a['due_date'] ?? '9999-12-31')
                    <=>
                    ($b['due_date'] ?? '9999-12-31');

                if ($byDate !== 0) {
                    return $byDate;
                }

                $byPriority =
                    $priorityRanks[$a['priority']]
                    <=>
                    $priorityRanks[$b['priority']];

                return $byPriority !== 0
                    ? $byPriority
                    : ($a['id'] <=> $b['id']);
            }
        );

        return $items;
    }

    public function summarize(array $tasks): array
    {
        $items = $this->analyzeAll($tasks);

        $summary = [
            'total' => count($items),
            'overdue' => 0,
            'today' => 0,
            'soon' => 0,
            'upcoming' => 0,
            'no_deadline' => 0,
            'completed' => 0
        ];

        foreach ($items as $item) {
            $summary[$item['status']]++;
        }

        return $summary;
    }

    public function alerts(array $tasks): array
    {
        return array_values(array_filter(
            $this->analyzeAll($tasks),
            static fn(array $item): bool =>
                in_array(
                    $item['status'],
                    ['overdue', 'today', 'soon'],
                    true
                )
        ));
    }
}
