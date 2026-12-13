<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;
use TaskFlow\Audit\AuditInstallationStatus;

$passed = 0;
$failed = 0;

function dbCheck20(string $name, bool $ok): void
{
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "TASKFLOW - COMMIT 20 DATABASE CHECK" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    dbCheck20(
        'Conexiune PDO',
        $pdo instanceof PDO
    );

    dbCheck20(
        'Driver MySQL',
        $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
            === 'mysql'
    );

    $database = (string) $pdo->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    dbCheck20(
        'Baza de date selectata',
        $database !== ''
    );

    $tables = $pdo->query(
        'SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()'
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ([
        'users',
        'projects',
        'tasks',
        'time_entries',
        'task_dependencies',
        'audit_events'
    ] as $table) {
        dbCheck20(
            'Tabela ' . $table,
            in_array($table, $tables, true)
        );
    }

    $status = AuditInstallationStatus::inspect($pdo);

    dbCheck20(
        'Cele 9 triggere MySQL detectate',
        $status['active'] === true
        && $status['installed'] === 9
    );

    $columns = $pdo->query(
        "SELECT COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'audit_events'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $requiredColumns = [
        'id',
        'action',
        'outcome',
        'actor_id',
        'entity_id',
        'occurred_at'
    ];

    dbCheck20(
        'Schema audit_events completa',
        count(array_diff(
            $requiredColumns,
            $columns
        )) === 0
    );

    echo PHP_EOL;
    echo "Baza de date: $database" . PHP_EOL;

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE CONEXIUNE] ' .
        $error->getMessage() . PHP_EOL;
}

echo PHP_EOL;
echo "Verificari reusite: $passed" . PHP_EOL;
echo "Verificari esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
