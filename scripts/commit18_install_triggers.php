<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;

try {
    $pdo = Database::getConnection();

    $definitions = [
        ['projects', 'INSERT', 'project.create', 'NEW.id'],
        ['projects', 'UPDATE', 'project.update', 'NEW.id'],
        ['projects', 'DELETE', 'project.delete', 'OLD.id'],
        ['tasks', 'INSERT', 'task.create', 'NEW.id'],
        ['tasks', 'UPDATE', 'task.update', 'NEW.id'],
        ['tasks', 'DELETE', 'task.delete', 'OLD.id'],
        ['time_entries', 'INSERT', 'time.create', 'NEW.id'],
        ['time_entries', 'UPDATE', 'time.update', 'NEW.id'],
        ['time_entries', 'DELETE', 'time.delete', 'OLD.id']
    ];

    foreach (['projects', 'tasks', 'time_entries', 'audit_events'] as $table) {
        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
        );
        $check->execute([$table]);

        if ((int) $check->fetchColumn() === 0) {
            throw new RuntimeException("Lipseste tabela: $table");
        }
    }

    $installed = 0;

    foreach ($definitions as [$table, $operation, $action, $entity]) {
        $name = "tf_audit_" . $table . "_" . strtolower($operation);

        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?"
        );
        $check->execute([$name]);

        if ((int) $check->fetchColumn() > 0) {
            echo "[EXISTA] $name" . PHP_EOL;
            continue;
        }

        $sql = "
            CREATE TRIGGER `$name`
            AFTER $operation ON `$table`
            FOR EACH ROW
            INSERT INTO audit_events
                (action, outcome, actor_id, entity_id, occurred_at)
            VALUES
                ('$action', 'success', NULL, $entity,
                 DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-%dT%H:%i:%s+00:00'))
        ";

        $pdo->exec($sql);
        $installed++;

        echo "[INSTALAT] $name" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "Triggere instalate acum: $installed" . PHP_EOL;
    echo "INSTALARE FINALIZATA!" . PHP_EOL;

} catch (Throwable $e) {
    echo "[EROARE] " . $e->getMessage() . PHP_EOL;
    exit(1);
}
