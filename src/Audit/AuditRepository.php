<?php
declare(strict_types=1);

namespace TaskFlow\Audit;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use TaskFlow\Database\Database;

final class AuditRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    public function record(array $input): int
    {
        $event = AuditEventValidator::validate($input);

        // Normalizam toate datele la fusul UTC.
        $date = new DateTimeImmutable(
            $event['occurred_at']
        );

        $event['occurred_at'] = $date
            ->setTimezone(new DateTimeZone('UTC'))
            ->format(DATE_ATOM);

        $sql = '
            INSERT INTO audit_events (
                action,
                outcome,
                actor_id,
                entity_id,
                occurred_at
            ) VALUES (
                :action,
                :outcome,
                :actor_id,
                :entity_id,
                :occurred_at
            )
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':action',
            $event['action'],
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':outcome',
            $event['outcome'],
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':actor_id',
            $event['actor_id'],
            $event['actor_id'] === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_INT
        );

        $statement->bindValue(
            ':entity_id',
            $event['entity_id'],
            $event['entity_id'] === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_INT
        );

        $statement->bindValue(
            ':occurred_at',
            $event['occurred_at'],
            PDO::PARAM_STR
        );

        $statement->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function recent(
        int $limit = 100,
        ?string $action = null,
        ?int $actorId = null,
        ?string $outcome = null
    ): array {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException(
                'Limita trebuie sa fie intre 1 si 500.'
            );
        }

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
                'ID utilizator invalid.'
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

        $sql = '
            SELECT
                id,
                action,
                outcome,
                actor_id,
                entity_id,
                occurred_at
            FROM audit_events
            WHERE 1 = 1
        ';

        $parameters = [];

        if ($action !== null) {
            $sql .= ' AND action = :action';
            $parameters[':action'] = $action;
        }

        if ($actorId !== null) {
            $sql .= ' AND actor_id = :actor_id';
            $parameters[':actor_id'] = $actorId;
        }

        if ($outcome !== null) {
            $sql .= ' AND outcome = :outcome';
            $parameters[':outcome'] = $outcome;
        }

        $sql .= '
            ORDER BY occurred_at DESC, id DESC
            LIMIT :limit
        ';

        $statement = $this->pdo->prepare($sql);

        foreach ($parameters as $name => $value) {
            $statement->bindValue(
                $name,
                $value,
                is_int($value)
                    ? PDO::PARAM_INT
                    : PDO::PARAM_STR
            );
        }

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->execute();

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $row): array => [
                'id' => (int) $row['id'],
                'action' => (string) $row['action'],
                'outcome' => (string) $row['outcome'],
                'actor_id' => $row['actor_id'] === null
                    ? null
                    : (int) $row['actor_id'],
                'entity_id' => $row['entity_id'] === null
                    ? null
                    : (int) $row['entity_id'],
                'occurred_at' => (string) $row['occurred_at']
            ],
            $rows
        );
    }

    public function count(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM audit_events'
        )->fetchColumn();
    }
}
