<?php
declare(strict_types=1);

namespace TaskFlow\Audit;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class AuditEventValidator
{
    public const ACTIONS = [
        'auth.login',
        'auth.logout',
        'project.create',
        'project.update',
        'project.delete',
        'task.create',
        'task.update',
        'task.delete',
        'time.create',
        'time.update',
        'time.delete',
        'dependency.add',
        'dependency.remove',
        'report.export'
    ];

    public const OUTCOMES = [
        'success',
        'failure'
    ];

    private static function optionalId(
        mixed $value,
        string $field
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException(
                'ID invalid: ' . $field
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException(
                'ID invalid: ' . $field
            );
        }

        return $id;
    }

    public static function validate(array $input): array
    {
        $action = $input['action'] ?? null;

        if (
            !is_string($action)
            || !in_array($action, self::ACTIONS, true)
        ) {
            throw new InvalidArgumentException(
                'Actiune audit invalida.'
            );
        }

        $outcome = $input['outcome'] ?? 'success';

        if (
            !is_string($outcome)
            || !in_array($outcome, self::OUTCOMES, true)
        ) {
            throw new InvalidArgumentException(
                'Rezultat audit invalid.'
            );
        }

        $actorId = self::optionalId(
            $input['actor_id'] ?? null,
            'actor_id'
        );

        $entityId = self::optionalId(
            $input['entity_id'] ?? null,
            'entity_id'
        );

        $occurredAt = $input['occurred_at'] ?? null;

        if (!is_string($occurredAt)) {
            throw new InvalidArgumentException(
                'Data evenimentului lipseste.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:sP',
            $occurredAt
        );

        if (
            $date === false
            || $date->format(DateTimeInterface::ATOM)
                !== $occurredAt
        ) {
            throw new InvalidArgumentException(
                'Data audit invalida. Foloseste ISO 8601.'
            );
        }

        // Nu copiem alte campuri din input:
        // parolele si tokenurile sunt ignorate.
        return [
            'action' => $action,
            'outcome' => $outcome,
            'actor_id' => $actorId,
            'entity_id' => $entityId,
            'occurred_at' => $occurredAt
        ];
    }
}
