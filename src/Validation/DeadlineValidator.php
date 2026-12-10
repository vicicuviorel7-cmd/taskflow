<?php
declare(strict_types=1);

namespace TaskFlow\Validation;

use DateTimeImmutable;
use InvalidArgumentException;

final class DeadlineValidator
{
    private const PRIORITIES = [
        'low',
        'medium',
        'high',
        'urgent'
    ];

    private static function positiveId(
        mixed $value,
        string $field
    ): int {
        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException(
                'Identificator invalid: ' . $field
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException(
                'Identificator invalid: ' . $field
            );
        }

        return $id;
    }

    private static function dueDate(
        mixed $value
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Termenul limita este invalid.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        if (
            $date === false
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException(
                'Data trebuie sa aiba formatul YYYY-MM-DD.'
            );
        }

        return $value;
    }

    public static function validate(array $input): array
    {
        $title = $input['title'] ?? null;

        if (
            !is_string($title)
            || trim($title) === ''
            || mb_strlen(trim($title)) > 150
        ) {
            throw new InvalidArgumentException(
                'Titlul trebuie sa aiba intre 1 si 150 caractere.'
            );
        }

        $priority = $input['priority'] ?? 'medium';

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

        $completed = $input['is_completed'] ?? false;

        if (!is_bool($completed)) {
            throw new InvalidArgumentException(
                'Starea de finalizare trebuie sa fie booleana.'
            );
        }

        return [
            'id' => self::positiveId(
                $input['id'] ?? null,
                'id'
            ),
            'project_id' => self::positiveId(
                $input['project_id'] ?? null,
                'project_id'
            ),
            'title' => trim($title),
            'priority' => $priority,
            'due_date' => self::dueDate(
                $input['due_date'] ?? null
            ),
            'is_completed' => $completed
        ];
    }
}
