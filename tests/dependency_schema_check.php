<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;

echo "TASKFLOW - DEPENDENCY SCHEMA CHECK" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Conexiunea PDO lipseste.');
    }

    foreach (['task_dependencies', 'tasks'] as $table) {
        echo PHP_EOL . 'TABELA: ' . $table . PHP_EOL;

        $statement = $pdo->query(
            'SHOW COLUMNS FROM `' . $table . '`'
        );

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $column) {
            echo ' - ' . $column['Field'];
            echo ' (' . $column['Type'] . ')' . PHP_EOL;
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
