<?php

declare(strict_types=1);

// TaskFlow - Commit 7
// Sistem automat de migrari

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acces interzis.');
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    echo "[OK] Conectare la MySQL" . PHP_EOL;

    $pdo->exec("
        CREATE DATABASE IF NOT EXISTS taskflow
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci
    ");

    $pdo->exec("USE taskflow");

    echo "[OK] Baza de date taskflow" . PHP_EOL;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    echo "[OK] Tabelul migrations" . PHP_EOL;

    $files = glob(__DIR__ . '/migrations/*.sql');

    if (!$files) {
        throw new RuntimeException(
            'Nu exista fisiere de migrare.'
        );
    }

    sort($files);

    $expectedTables = [
        'users',
        'roles',
        'user_roles',
        'teams',
        'team_members',
        'projects',
        'project_members',
        'task_statuses',
        'tasks',
        'task_dependencies',
        'time_entries',
        'comments',
        'attachments',
        'api_tokens',
        'activity_logs'
    ];

    foreach ($files as $file) {

        $name = basename($file);

        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM migrations
             WHERE migration = ?'
        );

        $check->execute([$name]);

        if ((int) $check->fetchColumn() > 0) {
            echo "[SKIP] $name" . PHP_EOL;
            continue;
        }

        $sql = file_get_contents($file);

        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException(
                "Fisier SQL gol: $name"
            );
        }

        // Prevenirea instructiunilor distructive.
        if (preg_match(
            '/\b(DROP\s+(DATABASE|TABLE)|TRUNCATE\s+TABLE|DELETE\s+FROM)\b/i',
            $sql
        )) {
            throw new RuntimeException(
                "Instructiuni distructive detectate: $name"
            );
        }

        $baseline = false;

        // Recunoasterea bazei create la commitul 6.
        if ($name === '001_initial_schema.sql') {

            $tables = $pdo->query("
                SELECT TABLE_NAME
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = 'taskflow'
                AND TABLE_TYPE = 'BASE TABLE'
            ")->fetchAll(PDO::FETCH_COLUMN);

            $existing = array_intersect(
                $expectedTables,
                $tables
            );

            if (count($existing) === count($expectedTables)) {

                $baseline = true;

                echo "[INFO] Cele 15 tabele exista deja."
                    . PHP_EOL;

            } elseif (count($existing) > 0) {

                throw new RuntimeException(
                    'Schema incompleta. Verifica tabelele existente.'
                );
            }
        }

        if (!$baseline) {

            foreach (explode(';', $sql) as $statement) {

                $statement = trim($statement);

                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }
        }

        $insert = $pdo->prepare(
            'INSERT INTO migrations (migration)
             VALUES (?)'
        );

        $insert->execute([$name]);

        echo "[OK] $name" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "==================================" . PHP_EOL;
    echo " Migrari finalizate cu succes!" . PHP_EOL;
    echo "==================================" . PHP_EOL;

} catch (Throwable $e) {

    echo PHP_EOL;
    echo "[EROARE] " . $e->getMessage() . PHP_EOL;

    exit(1);
}
