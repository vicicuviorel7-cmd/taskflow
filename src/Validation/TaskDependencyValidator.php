<?php
declare(strict_types=1);

namespace TaskFlow\Validation;

use InvalidArgumentException;

final class TaskDependencyValidator
{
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

        if (
            $id === false
            || $id === null
            || $id <= 0
        ) {
            throw new InvalidArgumentException(
                'Identificator invalid: ' . $field
            );
        }

        return $id;
    }

    public static function validate(array $input): array
    {
        $taskId = self::positiveId(
            $input['task_id'] ?? null,
            'task_id'
        );

        $dependsOn = self::positiveId(
            $input['depends_on_task_id'] ?? null,
            'depends_on_task_id'
        );

        if ($taskId === $dependsOn) {
            throw new InvalidArgumentException(
                'O sarcina nu poate depinde de ea insasi.'
            );
        }

        return [
            'task_id' => $taskId,
            'depends_on_task_id' => $dependsOn
        ];
    }
}
