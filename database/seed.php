<?php

declare(strict_types=1);

// ==========================================
// TASKFLOW - COMMIT 7
// Seeder - Date demonstrative
// Autor: Vicicu Viorel
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acces interzis.');
}

$pdo = null;

try {

    // 1. Conectarea la baza de date

    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=taskflow;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    echo "[OK] Conectare la baza de date" . PHP_EOL;

    // 2. Verificarea fisierului SQL

    $file = __DIR__ . '/seeds/demo_data.sql';

    if (!is_file($file)) {
        throw new RuntimeException(
            'Fisierul demo_data.sql nu exista.'
        );
    }

    $sql = file_get_contents($file);

    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException(
            'Fisierul SQL este gol sau inaccesibil.'
        );
    }

    echo "[OK] Fisierul SQL a fost identificat" . PHP_EOL;

    // 3. Pornirea tranzactiei

    $pdo->beginTransaction();

    // 4. Utilizatori demonstrativi

    $users = [
        [
            'name' => 'Vicicu Viorel',
            'email' => 'viorel@example.test'
        ],
        [
            'name' => 'Iurasco Carmen',
            'email' => 'carmen@example.test'
        ]
    ];

    // 5. Verificarea utilizatorilor existenti

    $check = $pdo->prepare(
        'SELECT id FROM users WHERE email = ?'
    );

    $insert = $pdo->prepare(
        'INSERT INTO users
        (name, email, password_hash, is_active)
        VALUES (?, ?, ?, 1)'
    );

    foreach ($users as $user) {

        $check->execute([$user['email']]);

        $existingUser = $check->fetchColumn();

        $check->closeCursor();

        if ($existingUser !== false) {

            echo "[SKIP] " . $user['name']
                . " exista deja." . PHP_EOL;

            continue;
        }

        // Generarea unei parole securizate

        $password = bin2hex(random_bytes(16));

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Introducerea utilizatorului

        $insert->execute([
            $user['name'],
            $user['email'],
            $passwordHash
        ]);

        echo "[OK] Utilizator pregatit: "
            . $user['name'] . PHP_EOL;
    }

    // 6. Executarea fisierului SQL

    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);

    $sql = preg_replace(
        '/^[ \t]*--[^\r\n]*/m',
        '',
        $sql
    );

    $statements = explode(';', $sql);

    $executed = 0;

    foreach ($statements as $statement) {

        $statement = trim($statement);

        if ($statement === '') {
            continue;
        }

        $pdo->exec($statement);

        $executed++;
    }

    // 7. Salvarea tranzactiei

    $pdo->commit();

    echo PHP_EOL;

    echo "[OK] Roluri si utilizatori" . PHP_EOL;
    echo "[OK] Echipe si membri" . PHP_EOL;
    echo "[OK] Proiecte" . PHP_EOL;
    echo "[OK] Stari Kanban" . PHP_EOL;
    echo "[OK] Sarcini" . PHP_EOL;
    echo "[OK] Dependente CPM" . PHP_EOL;
    echo "[OK] Pontaj" . PHP_EOL;
    echo "[OK] Comentarii" . PHP_EOL;

    // 8. Afisarea statisticilor

    $tables = [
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
        'comments'
    ];

    echo PHP_EOL;
    echo "==================================" . PHP_EOL;
    echo "       TASKFLOW - STATISTICI       " . PHP_EOL;
    echo "==================================" . PHP_EOL;

    foreach ($tables as $table) {

        $total = $pdo->query(
            "SELECT COUNT(*) FROM `$table`"
        )->fetchColumn();

        echo str_pad($table, 22)
            . ": " . $total . PHP_EOL;
    }

    echo "==================================" . PHP_EOL;

    echo "Instructiuni SQL executate: "
        . $executed . PHP_EOL;

    echo PHP_EOL;
    echo "Datele demonstrative au fost adaugate cu succes!"
        . PHP_EOL;

} catch (Throwable $e) {

    // Anularea tranzactiei in cazul unei erori

    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();

        echo "[INFO] Tranzactia a fost anulata."
            . PHP_EOL;
    }

    echo PHP_EOL;
    echo "[EROARE] " . $e->getMessage() . PHP_EOL;

    exit(1);
}
