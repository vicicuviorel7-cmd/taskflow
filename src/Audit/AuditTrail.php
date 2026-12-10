<?php
declare(strict_types=1);

namespace TaskFlow\Audit;

use InvalidArgumentException;

final class AuditTrail
{
    private array $events = [];

    public function __construct(array $events = [])
    {
        foreach ($events as $event) {
            if (!is_array($event)) {
                throw new InvalidArgumentException(
                    'Evenimentul trebuie sa fie un array.'
                );
            }

            $this->add($event);
        }
    }

    public function add(array $input): array
    {
        $event = AuditEventValidator::validate(
            $input
        );

        $this->events[] = $event;

        return $event;
    }

    public function all(): array
    {
        $events = $this->events;

        usort(
            $events,
            static fn(array $a, array $b): int =>
                strcmp(
                    $b['occurred_at'],
                    $a['occurred_at']
                )
        );

        return $events;
    }

    public function filter(
        ?string $action = null,
        ?int $actorId = null,
        ?string $outcome = null
    ): array {
        if (
            $action !== null
            && !in_array(
                $action,
                AuditEventValidator::ACTIONS,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Filtru actiune invalid.'
            );
        }

        if ($actorId !== null && $actorId <= 0) {
            throw new InvalidArgumentException(
                'Filtru utilizator invalid.'
            );
        }

        if (
            $outcome !== null
            && !in_array(
                $outcome,
                AuditEventValidator::OUTCOMES,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Filtru rezultat invalid.'
            );
        }

        return array_values(array_filter(
            $this->all(),
            static function (array $event) use (
                $action,
                $actorId,
                $outcome
            ): bool {
                return (
                    $action === null
                    || $event['action'] === $action
                ) && (
                    $actorId === null
                    || $event['actor_id'] === $actorId
                ) && (
                    $outcome === null
                    || $event['outcome'] === $outcome
                );
            }
        ));
    }

    public function count(): int
    {
        return count($this->events);
    }

    public function summary(): array
    {
        $byAction = [];
        $success = 0;
        $failure = 0;
        $actors = [];

        foreach ($this->events as $event) {
            $action = $event['action'];

            $byAction[$action] =
                ($byAction[$action] ?? 0) + 1;

            if ($event['outcome'] === 'success') {
                $success++;
            } else {
                $failure++;
            }

            if ($event['actor_id'] !== null) {
                $actors[$event['actor_id']] = true;
            }
        }

        ksort($byAction, SORT_STRING);

        return [
            'total' => $this->count(),
            'success' => $success,
            'failure' => $failure,
            'unique_actors' => count($actors),
            'by_action' => $byAction
        ];
    }

    public function latest(int $limit = 20): array
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException(
                'Limita trebuie sa fie 1-500.'
            );
        }

        return array_slice(
            $this->all(),
            0,
            $limit
        );
    }
}
