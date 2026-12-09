<?php
declare(strict_types=1);

namespace TaskFlow\Validation;

use InvalidArgumentException;

final class TaskValidator
{
    private const PRIORITIES = [
        'low',
        'medium',
        'high'
    ];

    private static function positiveId(
        mixed $value,
        string $field
    ): int {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id <= 0) {
            throw new InvalidArgumentException(
                'ID invalid: ' . $field
            );
        }

        return $id;
    }

    private static function integer(
        mixed $value,
        int $min,
        int $max,
        string $field
    ): int {
        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if (
            $number === false
            || $number === null
            || $number < $min
            || $number > $max
        ) {
            throw new InvalidArgumentException(
                'Valoare invalida: ' . $field
            );
        }

        return $number;
    }

    public static function validate(array $input): array
    {
        $title = $input['title'] ?? '';
        $description = $input['description'] ?? '';
        $priority = $input['priority'] ?? 'medium';

        if (!is_string($title)) {
            throw new InvalidArgumentException(
                'Titlul sarcinii este invalid.'
            );
        }

        $title = trim($title);

        if (
            $title === ''
            || mb_strlen($title) > 150
        ) {
            throw new InvalidArgumentException(
                'Titlul trebuie sa aiba intre 1 si 150 caractere.'
            );
        }

        if (
            $description !== null
            && !is_string($description)
        ) {
            throw new InvalidArgumentException(
                'Descriere invalida.'
            );
        }

        $description = trim(
            (string) $description
        );

        if (mb_strlen($description) > 5000) {
            throw new InvalidArgumentException(
                'Descrierea este prea lunga.'
            );
        }

        if (
            !is_string($priority)
            || !in_array(
                $priority,
                self::PRIORITIES,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Prioritate invalida.'
            );
        }

        $assignedTo = $input['assigned_to'] ?? null;

        if ($assignedTo === '') {
            $assignedTo = null;
        }

        if ($assignedTo !== null) {
            $assignedTo = self::positiveId(
                $assignedTo,
                'assigned_to'
            );
        }

        $hours = $input['estimated_hours'] ?? 0;

        if (
            !is_int($hours)
            && !is_float($hours)
            && !is_string($hours)
        ) {
            throw new InvalidArgumentException(
                'Orele estimate sunt invalide.'
            );
        }

        $hours = filter_var(
            $hours,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $hours === false
            || !is_finite($hours)
            || $hours < 0
            || $hours > 10000
        ) {
            throw new InvalidArgumentException(
                'Orele estimate trebuie sa fie intre 0 si 10000.'
            );
        }

        return [
            'project_id' => self::positiveId(
                $input['project_id'] ?? null,
                'project_id'
            ),

            'assigned_to' => $assignedTo,

            'status_id' => self::positiveId(
                $input['status_id'] ?? null,
                'status_id'
            ),

            'title' => $title,

            'description' => $description === ''
                ? null
                : $description,

            'priority' => $priority,

            'estimated_hours' => (float) $hours,

            'duration_days' => self::integer(
                $input['duration_days'] ?? 1,
                1,
                365,
                'duration_days'
            ),

            'position' => self::integer(
                $input['position'] ?? 0,
                0,
                100000,
                'position'
            )
        ];
    }
}
