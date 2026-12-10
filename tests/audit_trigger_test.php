<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Audit\AuditInstallationStatus;
use TaskFlow\Database\Database;

$passed = 0;
$failed = 0;
$pdo = null;

function auditTriggerCheck(
    string $name,
    bool $condition
): void {
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[OK] $name" . PHP_EOL;
    } else {
        $failed++;
        echo "[EROARE] $name" . PHP_EOL;
    }
}

echo "TASKFLOW - AUDIT TRIGGER TEST" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $status = AuditInstallationStatus::inspect($pdo);

    auditTriggerCheck(
        'Noua triggere instalate',
        $status['active'] === true
    );

    foreach (['tasks', 'audit_events'] as $table) {
        $statement = $pdo->prepare(
            'SELECT ENGINE
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );

        $statement->execute(['table_name' => $table]);

        if (strcasecmp(
            (string) $statement->fetchColumn(),
            'InnoDB'
        ) !== 0) {
            throw new RuntimeException(
                "Tabela $table trebuie sa fie InnoDB."
            );
        }
    }

    $taskId = $pdo->query(
        'SELECT id FROM tasks ORDER BY id LIMIT 1'
    )->fetchColumn();

    if ($taskId === false) {
        throw new RuntimeException(
            'Nu exista sarcini pentru test.'
        );
    }

    $before = (int) $pdo->query(
        'SELECT COUNT(*) FROM audit_events'
    )->fetchColumn();

    $pdo->beginTransaction();

    try {
        auditTriggerCheck(
            'Tranzactie activa',
            $pdo->inTransaction()
        );

        $update = $pdo->prepare(
            'UPDATE tasks SET title = title WHERE id = :id'
        );

        $update->execute([
            'id' => (int) $taskId
        ]);

        auditTriggerCheck(
            'UPDATE executat',
            true
        );

        $statement = $pdo->prepare(
            "SELECT action, outcome, actor_id, entity_id
             FROM audit_events
             WHERE action = 'task.update'
               AND entity_id = :task_id
             ORDER BY id DESC
             LIMIT 1"
        );

        $statement->execute([
            'task_id' => (int) $taskId
        ]);

        $event = $statement->fetch(PDO::FETCH_ASSOC);

        auditTriggerCheck(
            'Triggerul a creat eveniment',
            is_array($event)
        );

        auditTriggerCheck(
            'Actiunea task.update este corecta',
            is_array($event)
                && $event['action'] === 'task.update'
        );

        auditTriggerCheck(
            'Rezultat success',
            is_array($event)
                && $event['outcome'] === 'success'
        );

        auditTriggerCheck(
            'Identificator sarcina corect',
            is_array($event)
                && (int) $event['entity_id'] === (int) $taskId
        );

        auditTriggerCheck(
            'Actor SQL necunoscut este NULL',
            is_array($event)
                && $event['actor_id'] === null
        );

        $during = (int) $pdo->query(
            'SELECT COUNT(*) FROM audit_events'
        )->fetchColumn();

        auditTriggerCheck(
            'Numarul evenimentelor a crescut',
            $during === $before + 1
        );

    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            echo "[INFO] ROLLBACK executat." . PHP_EOL;
        }
    }

    auditTriggerCheck(
        'Tranzactie inchisa',
        !$pdo->inTransaction()
    );

    $after = (int) $pdo->query(
        'SELECT COUNT(*) FROM audit_events'
    )->fetchColumn();

    auditTriggerCheck(
        'Datele initiale pastrate',
        $after === $before
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE] ' .
        $error->getMessage() .
        PHP_EOL;

} finally {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
