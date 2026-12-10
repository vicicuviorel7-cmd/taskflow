<?php
declare(strict_types=1);

namespace TaskFlow\Validation;

use DateTimeImmutable;
use InvalidArgumentException;

final class ReportFilterValidator
{
    private static function date(
        mixed $value,
        string $field
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Data invalida: ' . $field
            );
        }

        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException(
                'Data trebuie sa fie YYYY-MM-DD: ' . $field
            );
        }

        return $value;
    }

    private static function id(
        mixed $value,
        string $field
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_int($value)
            && !is_string($value)
        ) {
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

    public static function validate(
        array $input
    ): array {
        $from = self::date(
            $input['date_from'] ?? null,
            'date_from'
        );

        $to = self::date(
            $input['date_to'] ?? null,
            'date_to'
        );

        if (
            $from !== null
            && $to !== null
            && $from > $to
        ) {
            throw new InvalidArgumentException(
                'Data de inceput depaseste data de sfarsit.'
            );
        }

        return [
            'date_from' => $from,
            'date_to' => $to,
            'project_id' => self::id(
                $input['project_id'] ?? null,
                'project_id'
            ),
            'user_id' => self::id(
                $input['user_id'] ?? null,
                'user_id'
            )
        ];
    }
}
