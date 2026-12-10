<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;

echo "TASKFLOW - DEADLINE SCHEMA CHECK" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'Conexiunea PDO nu este disponibila.'
        );
    }

    $tables = $pdo->query(
        "SHOW TABLES"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['tasks', 'task_statuses', 'statuses'] as $table) {
        if (!in_array($table, $tables, true)) {
            echo '[INFO] Tabela inexistenta: ' .
                $table . PHP_EOL;
            continue;
        }

        echo PHP_EOL . 'TABELA: ' . $table . PHP_EOL;

        $stmt = $pdo->query(
            'SHOW COLUMNS FROM `' . $table . '`'
        );

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            echo ' - ' . $row['Field'] .
                ' (' . $row['Type'] . ')' . PHP_EOL;
        }

        $count = (int) $pdo->query(
            'SELECT COUNT(*) FROM `' . $table . '`'
        )->fetchColumn();

        echo 'Inregistrari: ' . $count . PHP_EOL;
    }

    echo PHP_EOL . 'SCHEMA VERIFICATA!' . PHP_EOL;

} catch (Throwable $error) {
    echo '[EROARE] ' . $error->getMessage() . PHP_EOL;
    exit(1);
}
