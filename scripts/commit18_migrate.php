<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;

echo "TASKFLOW - COMMIT 18 AUDIT MIGRATION" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'Conexiunea PDO nu este disponibila.'
        );
    }

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException(
            'Migrarea necesita MySQL sau MariaDB.'
        );
    }

    $sql = '
        CREATE TABLE IF NOT EXISTS audit_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            action VARCHAR(64) NOT NULL,
            outcome VARCHAR(16) NOT NULL,
            actor_id BIGINT UNSIGNED NULL,
            entity_id BIGINT UNSIGNED NULL,
            occurred_at VARCHAR(25) NOT NULL,

            PRIMARY KEY (id),

            INDEX idx_audit_date (occurred_at),
            INDEX idx_audit_actor (actor_id),
            INDEX idx_audit_action (action),
            INDEX idx_audit_outcome (outcome)
        )
        ENGINE=InnoDB
        DEFAULT CHARSET=utf8mb4
        COLLATE=utf8mb4_unicode_ci
    ';

    $pdo->exec($sql);

    $statement = $pdo->query(
        'SHOW COLUMNS FROM audit_events'
    );

    $columns = array_column(
        $statement->fetchAll(PDO::FETCH_ASSOC),
        'Field'
    );

    $required = [
        'id',
        'action',
        'outcome',
        'actor_id',
        'entity_id',
        'occurred_at'
    ];

    foreach ($required as $column) {
        if (!in_array($column, $columns, true)) {
            throw new RuntimeException(
                'Lipseste coloana audit_events.' . $column
            );
        }
    }

    $statement = $pdo->query(
        "SHOW TABLE STATUS LIKE 'audit_events'"
    );

    $table = $statement->fetch(PDO::FETCH_ASSOC);

    if (
        !is_array($table)
        || strcasecmp(
            (string) ($table['Engine'] ?? ''),
            'InnoDB'
        ) !== 0
    ) {
        throw new RuntimeException(
            'Tabela audit_events trebuie sa fie InnoDB.'
        );
    }

    $count = (int) $pdo->query(
        'SELECT COUNT(*) FROM audit_events'
    )->fetchColumn();

    echo "[OK] Tabela audit_events exista." . PHP_EOL;
    echo "[OK] Coloanele au fost verificate." . PHP_EOL;
    echo "[OK] Motor InnoDB." . PHP_EOL;
    echo "Evenimente existente: $count" . PHP_EOL;
    echo "MIGRARE FINALIZATA!" . PHP_EOL;

} catch (Throwable $error) {
    echo '[EROARE] ' . $error->getMessage() . PHP_EOL;
    exit(1);
}
