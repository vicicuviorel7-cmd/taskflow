<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;
use TaskFlow\Service\ProjectManagementService;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TeamRepository;
use TaskFlow\Repository\UserRepository;

$passed = 0;
$failed = 0;

function checkCrud(string $name, bool $ok): void
{
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "TASKFLOW - PROJECT CRUD TRANSACTION TESTS";
echo PHP_EOL;

$pdo = Database::getConnection();

$users = new UserRepository($pdo);
$projects = new ProjectRepository($pdo);
$teams = new TeamRepository($pdo);

$service = new ProjectManagementService();

$admin = $users->findByEmail(
    'viorel@example.test'
);

if (
    $admin === null
    || $admin->getId() === null
    || !$users->hasRole($admin->getId(), 'admin')
) {
    exit("[EROARE] Administratorul nu este configurat.\n");
}

$availableTeams = $teams->findAll();

if ($availableTeams === []) {
    exit("[EROARE] Nu exista echipe.\n");
}

$userId = (int) $admin->getId();
$teamId = (int) $availableTeams[0]->getId();

$originalCount = $projects->count();

$data = [
    'team_id' => $teamId,
    'owner_id' => $userId,
    'name' => 'Test CRUD ' . bin2hex(random_bytes(4)),
    'description' => 'Proiect temporar pentru testare',
    'status' => 'planned',
    'priority' => 'medium',
    'start_date' => '2026-12-01',
    'end_date' => '2026-12-30'
];

if ($pdo->inTransaction()) {
    exit("[EROARE] Exista deja o tranzactie activa.\n");
}

$pdo->beginTransaction();

try {
    checkCrud(
        'Tranzactie pornita',
        $pdo->inTransaction()
    );

    $id = $service->create(
        $userId,
        $data
    );

    checkCrud(
        'Creare proiect',
        $id > 0
    );

    checkCrud(
        'Proiect nou existent',
        $projects->exists($id)
    );

    checkCrud(
        'Numar proiecte crescut',
        $projects->count() === $originalCount + 1
    );

    $created = $projects->findById($id);

    checkCrud(
        'Citire proiect',
        $created !== null
    );

    checkCrud(
        'Nume proiect corect',
        $created !== null
        && $created->getName() === $data['name']
    );

    checkCrud(
        'Proprietar corect',
        $created !== null
        && $created->getOwnerId() === $userId
    );

    $data['name'] = 'Proiect CRUD Modificat';
    $data['description'] = 'Descriere actualizata';
    $data['status'] = 'in_progress';
    $data['priority'] = 'high';

    $updated = $service->update(
        $userId,
        $id,
        $data
    );

    checkCrud(
        'Actualizare proiect',
        $updated
    );

    $modified = $projects->findById($id);

    checkCrud(
        'Nume actualizat',
        $modified !== null
        && $modified->getName()
            === 'Proiect CRUD Modificat'
    );

    checkCrud(
        'Status actualizat',
        $modified !== null
        && $modified->getStatus() === 'in_progress'
    );

    checkCrud(
        'Prioritate actualizata',
        $modified !== null
        && $modified->getPriority() === 'high'
    );

    checkCrud(
        'Permisiune proprietar',
        $service->findForEdit($userId, $id) !== null
    );

    $deleted = $service->delete(
        $userId,
        $id
    );

    checkCrud(
        'Stergere proiect temporar',
        $deleted
    );

    checkCrud(
        'Proiectul nu mai exista',
        !$projects->exists($id)
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE] Test CRUD: ';
    echo $error->getMessage() . PHP_EOL;

} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

checkCrud(
    'Tranzactie inchisa',
    !$pdo->inTransaction()
);

checkCrud(
    'Datele initiale pastrate',
    $projects->count() === $originalCount
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
