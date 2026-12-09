<?php
declare(strict_types=1);

namespace TaskFlow\Validation;

use DateTimeImmutable;
use InvalidArgumentException;

final class ProjectValidator
{
    private const STATUSES = [
        'planned',
        'in_progress',
        'completed'
    ];

    private const PRIORITIES = [
        'low',
        'medium',
        'high'
    ];

    private static function date(
        mixed $value
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Data trebuie sa fie text.'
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
                'Formatul datei trebuie sa fie YYYY-MM-DD.'
            );
        }

        return $value;
    }

    private static function positiveId(
        mixed $value,
        string $field
    ): int {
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

    public static function validate(
        array $input
    ): array {
        $name = $input['name'] ?? '';
        $description = $input['description'] ?? '';
        $status = $input['status'] ?? 'planned';
        $priority = $input['priority'] ?? 'medium';

        if (!is_string($name)) {
            throw new InvalidArgumentException(
                'Numele proiectului este invalid.'
            );
        }

        $name = trim($name);

        if (
            $name === ''
            || mb_strlen($name) > 150
        ) {
            throw new InvalidArgumentException(
                'Numele trebuie sa aiba intre 1 si 150 caractere.'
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
            !is_string($status)
            || !in_array($status, self::STATUSES, true)
        ) {
            throw new InvalidArgumentException(
                'Status invalid.'
            );
        }

        if (
            !is_string($priority)
            || !in_array($priority, self::PRIORITIES, true)
        ) {
            throw new InvalidArgumentException(
                'Prioritate invalida.'
            );
        }

        $start = self::date(
            $input['start_date'] ?? null
        );

        $end = self::date(
            $input['end_date'] ?? null
        );

        if (
            $start !== null
            && $end !== null
            && $end < $start
        ) {
            throw new InvalidArgumentException(
                'Data de final nu poate preceda data de inceput.'
            );
        }

        return [
            'team_id' => self::positiveId(
                $input['team_id'] ?? null,
                'team_id'
            ),
            'owner_id' => self::positiveId(
                $input['owner_id'] ?? null,
                'owner_id'
            ),
            'name' => $name,
            'description' => $description === ''
                ? null
                : $description,
            'status' => $status,
            'priority' => $priority,
            'start_date' => $start,
            'end_date' => $end
        ];
    }
}
