<?php

declare(strict_types=1);

use TaskFlow\Database\Database;

require_once dirname(__DIR__) . '/vendor/autoload.php';

/**
 * TaskFlow - Testarea conexiunii PDO
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 5
 * Compatibilitate: PHP 8.2+
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acest test se executa doar din terminal.');
}

$passed = 0;
$failed = 0;

function check(
    bool $condition,
    string $message
): void {
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[OK] $message" . PHP_EOL;
    } else {
        $failed++;
        echo "[EROARE] $message" . PHP_EOL;
    }
}

echo str_repeat('=', 60) . PHP_EOL;
echo "       TASKFLOW - TESTAREA CONEXIUNII PDO" . PHP_EOL;
echo "       Autor: Vicicu Viorel" . PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;

try {
    // TEST 1 - Conexiunea PDO

    $pdo = Database::getConnection();

    check(
        $pdo instanceof PDO,
        'Conexiunea PDO a fost realizata.'
    );

    // TEST 2 - Verificarea conexiunii

    check(
        Database::isConnected(),
        'Serverul MySQL raspunde.'
    );

    // TEST 3 - Reutilizarea conexiunii

    check(
        $pdo === Database::getConnection(),
        'Conexiunea PDO este reutilizata.'
    );

    // TEST 4 - Baza de date selectata

    $databaseName = $pdo
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    check(
        $databaseName === 'taskflow',
        'Baza de date selectata: ' . $databaseName
    );

    // TEST 5 - Driverul PDO

    check(
        $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql',
        'Driverul PDO MySQL este activ.'
    );

    // TEST 6 - Modul de gestionare a erorilor

    check(
        $pdo->getAttribute(PDO::ATTR_ERRMODE)
            === PDO::ERRMODE_EXCEPTION,
        'Gestionarea exceptiilor PDO este activa.'
    );

    // TEST 7 - Interogari pregatite native

    check(
        !(bool) $pdo->getAttribute(
            PDO::ATTR_EMULATE_PREPARES
        ),
        'Interogarile pregatite native sunt active.'
    );

    // TEST 8 - Verificarea tabelelor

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
        'activity_logs',
        'migrations',
    ];

    $tables = $pdo->query(
        "SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_TYPE = 'BASE TABLE'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $missingTables = array_diff(
        $expectedTables,
        $tables
    );

    check(
        count($tables) === 16
            && empty($missingTables),
        'Toate cele 16 tabele sunt disponibile.'
    );

    if (!empty($missingTables)) {
        echo 'Tabele lipsa: '
            . implode(', ', $missingTables)
            . PHP_EOL;
    }

    // TEST 9 - Verificarea datelor demonstrative

    echo PHP_EOL;
    echo "STATISTICA BAZEI DE DATE" . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;

    $expectedCounts = [
        'users' => 2,
        'roles' => 3,
        'user_roles' => 2,
        'teams' => 2,
        'team_members' => 3,
        'projects' => 3,
        'project_members' => 4,
        'task_statuses' => 4,
        'tasks' => 6,
        'task_dependencies' => 4,
        'time_entries' => 4,
        'comments' => 2,
        'attachments' => 0,
        'api_tokens' => 0,
        'activity_logs' => 0,
        'migrations' => 1,
    ];

    $totalRecords = 0;
    $countsCorrect = true;

    foreach ($expectedCounts as $table => $expected) {
        $count = (int) $pdo
            ->query("SELECT COUNT(*) FROM `$table`")
            ->fetchColumn();

        $totalRecords += $count;

        $correct = $count === $expected;

        if (!$correct) {
            $countsCorrect = false;
        }

        printf(
            "%-22s : %3d / %d %s\n",
            $table,
            $count,
            $expected,
            $correct ? '[OK]' : '[DIFERIT]'
        );
    }

    echo str_repeat('-', 60) . PHP_EOL;
    echo "Total inregistrari: $totalRecords" . PHP_EOL;

    check(
        $countsCorrect && $totalRecords === 40,
        'Datele demonstrative corespund.'
    );

    // TEST 10 - Interogare parametrizata

    echo PHP_EOL;
    echo "TESTAREA UTILIZATORILOR" . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;

    $statement = $pdo->prepare(
        'SELECT id, name, email
         FROM users
         WHERE email = :email'
    );

    $statement->execute([
        'email' => 'viorel@example.test',
    ]);

    $user = $statement->fetch();

    check(
        $user !== false
            && $user['name'] === 'Vicicu Viorel',
        'Interogarea parametrizata functioneaza.'
    );

    if ($user !== false) {
        echo 'ID: ' . $user['id'] . PHP_EOL;
        echo 'Nume: ' . $user['name'] . PHP_EOL;
        echo 'Email: ' . $user['email'] . PHP_EOL;
    }

    // TEST 11 - Citirea proiectelor

    echo PHP_EOL;
    echo "PROIECTELE TASKFLOW" . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;

    $projects = $pdo->query(
        'SELECT id, name, status, priority
         FROM projects
         ORDER BY id'
    )->fetchAll();

    foreach ($projects as $project) {
        echo $project['id'] . '. '
            . $project['name']
            . ' | ' . $project['status']
            . ' | ' . $project['priority']
            . PHP_EOL;
    }

    check(
        count($projects) === 3,
        'Cele 3 proiecte au fost citite.'
    );

    // TEST 12 - Verificarea pontajului

    echo PHP_EOL;
    echo "VERIFICAREA PONTAJULUI" . PHP_EOL;
    echo str_repeat('-', 60) . PHP_EOL;

    $minutes = (int) $pdo->query(
        'SELECT COALESCE(SUM(minutes_worked), 0)
         FROM time_entries'
    )->fetchColumn();

    $hours = $minutes / 60;

    echo "Total minute: $minutes" . PHP_EOL;
    echo "Total ore: $hours" . PHP_EOL;

    check(
        $minutes === 600,
        'Pontajul total este de 10 ore.'
    );

    // TEST 13 - Verificarea tranzactiilor

    $pdo->beginTransaction();

    check(
        $pdo->inTransaction(),
        'Tranzactia PDO a fost pornita.'
    );

    $pdo->rollBack();

    // TEST 14 - Verificarea rollback

    check(
        !$pdo->inTransaction(),
        'Rollback executat cu succes.'
    );

    // TEST 15 - Reconectarea

    Database::disconnect();
    $pdo = null;

    check(
        Database::isConnected(),
        'Reconectarea functioneaza.'
    );

} catch (Throwable $exception) {
    $failed++;

    if (
        isset($pdo)
        && $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    echo PHP_EOL;
    echo '[EROARE] '
        . $exception->getMessage()
        . PHP_EOL;

} finally {
    Database::disconnect();
    $pdo = null;
}

// Rezultatul final

echo PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;
echo "           REZULTATUL FINAL" . PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;

echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

if ($failed === 0 && $passed === 15) {
    echo "STATUS: TOATE TESTELE AU TRECUT!" . PHP_EOL;
    echo "Conexiunea TaskFlow functioneaza corect." . PHP_EOL;
    exit(0);
}

echo "STATUS: VERIFICATI ERORILE!" . PHP_EOL;
exit(1);