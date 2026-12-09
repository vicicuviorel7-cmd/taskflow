<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;
use TaskFlow\Database\TransactionManager;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Repository\RoleRepository;
use TaskFlow\Repository\TeamRepository;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\TaskDependencyRepository;
use TaskFlow\Repository\TimeEntryRepository;
use TaskFlow\Repository\StatisticsRepository;
use TaskFlow\Repository\FilterRepository;
use TaskFlow\Entity\User;
use TaskFlow\Entity\Team;
use TaskFlow\Entity\Project;
use TaskFlow\Entity\Task;
use TaskFlow\Entity\TimeEntry;
use TaskFlow\Entity\TaskDependency;

$passed = 0;
$failed = 0;

function check(string $name, bool $result): void
{
    global $passed, $failed;

    echo ($result ? '[OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

$pdo = Database::getConnection();

$users = new UserRepository($pdo);
$roles = new RoleRepository($pdo);
$teams = new TeamRepository($pdo);
$projects = new ProjectRepository($pdo);
$tasks = new TaskRepository($pdo);
$statuses = new TaskStatusRepository($pdo);
$dependencies = new TaskDependencyRepository($pdo);
$entries = new TimeEntryRepository($pdo);
$statistics = new StatisticsRepository($pdo);
$filters = new FilterRepository($pdo);
$transaction = new TransactionManager($pdo);

echo "========================================" . PHP_EOL;
echo " TASKFLOW - REPOSITORY TESTS" . PHP_EOL;
echo "========================================" . PHP_EOL;

echo PHP_EOL . "1. TESTE DE CITIRE" . PHP_EOL;

check('Utilizatori', $users->count() === 2);
check('Roluri', $roles->count() === 3);
check('Echipe', $teams->count() === 2);
check('Proiecte', $projects->count() === 3);
check('Sarcini', $tasks->count() === 6);
check('Stari', $statuses->count() === 4);
check('Dependente', $dependencies->count() === 4);
check('Pontaje', $entries->count() === 4);

check(
    'Total minute lucrate',
    $entries->getTotalMinutes() === 600
);

check(
    'Total ore estimate',
    $tasks->getEstimatedHours() === 48.0
);

check(
    'Statistici dashboard',
    $statistics->getDashboardStatistics()['total_tasks'] === 6
);

echo PHP_EOL . "2. FILTRARE SI PAGINARE" . PHP_EOL;

$result = $filters->projects(['status' => 'completed']);

check(
    'Filtrare proiecte finalizate',
    $result['total'] === 1
);

$result = $filters->tasks(['priority' => 'high']);

check(
    'Filtrare prioritate mare',
    $result['total'] === 3
);

$result = $filters->tasks([], 'id', 'ASC', 1, 2);

check('Paginare date', count($result['data']) === 2);
check('Paginare total', $result['total'] === 6);
check('Paginare numar pagini', $result['total_pages'] === 3);

$result = $filters->projects(['search' => 'TaskFlow']);

check('Cautare proiect', $result['total'] === 1);

$result = $filters->tasks([], 'id', 'DESC');

check(
    'Sortare descendenta',
    (int) $result['data'][0]['id'] >
    (int) $result['data'][1]['id']
);

$result = $filters->timeEntries();

check('Filtrare pontaje', $result['total'] === 4);

echo PHP_EOL . "3. TESTE CRUD" . PHP_EOL;

$initialCounts = [
    $users->count(),
    $teams->count(),
    $projects->count(),
    $tasks->count(),
    $dependencies->count(),
    $entries->count()
];

$transaction->begin();

try {
    check('Tranzactie activa', $transaction->isActive());

    $email = 'test-' . bin2hex(random_bytes(6))
        . '@example.test';

    $user = new User(
        null,
        'Utilizator Test',
        $email,
        password_hash('TestPassword123!', PASSWORD_DEFAULT)
    );

    $userId = $users->create($user);

    check('Creare utilizator', $userId > 0);

    $savedUser = $users->findById($userId);

    check('Citire utilizator', $savedUser instanceof User);

    $savedUser->setName('Utilizator Modificat');

    check('Actualizare utilizator', $users->update($savedUser));

    check(
        'Verificare actualizare',
        $users->findById($userId)->getName()
            === 'Utilizator Modificat'
    );

    $member = $roles->findMember();

    check(
        'Atribuire rol',
        $users->assignRole($userId, $member->getId())
    );

    check(
        'Verificare rol',
        $users->hasRole($userId, 'member')
    );

    $team = new Team(
        null,
        'Echipa Test ' . $userId,
        'Echipa temporara',
        $userId
    );

    $teamId = $teams->create($team);

    check('Creare echipa', $teamId > 0);

    check(
        'Adaugare membru echipa',
        $teams->addMember($teamId, $userId)
    );

    check(
        'Verificare membru echipa',
        $teams->hasMember($teamId, $userId)
    );

    $project = new Project(
        null,
        $teamId,
        $userId,
        'Proiect Test ' . $userId,
        'Proiect temporar',
        'planned',
        'medium'
    );

    $projectId = $projects->create($project);

    check('Creare proiect', $projectId > 0);

    check(
        'Adaugare membru proiect',
        $projects->addMember($projectId, $userId)
    );

    $todo = $statuses->findTodo();

    $task = new Task(
        null,
        $projectId,
        $userId,
        $todo->getId(),
        'Sarcina Test',
        'Sarcina temporara',
        'medium',
        2.0,
        1,
        1
    );

    $taskId = $tasks->create($task);

    check('Creare sarcina', $taskId > 0);

    $task2 = new Task(
        null,
        $projectId,
        $userId,
        $todo->getId(),
        'Sarcina Test 2',
        'Sarcina dependenta',
        'medium',
        1.0,
        1,
        2
    );

    $taskId2 = $tasks->create($task2);

    check('Creare a doua sarcina', $taskId2 > 0);

    check(
        'Creare dependenta',
        $dependencies->create(
            new TaskDependency($taskId2, $taskId)
        )
    );

    check(
        'Blocare dependenta circulara',
        !$dependencies->create(
            new TaskDependency($taskId, $taskId2)
        )
    );

    $entry = new TimeEntry(
        null,
        $taskId,
        $userId,
        date('Y-m-d'),
        60,
        'Pontaj temporar'
    );

    $entryId = $entries->create($entry);

    check('Creare pontaj', $entryId > 0);

    check(
        'Verificare pontaj',
        $entries->getMinutesByTask($taskId) === 60
    );

    $savedEntry = $entries->findById($entryId);

    $savedEntry->setMinutesWorked(90);

    check(
        'Actualizare pontaj',
        $entries->update($savedEntry)
    );

    check(
        'Verificare minute actualizate',
        $entries->getMinutesByTask($taskId) === 90
    );

    $done = $statuses->findDone();

    check(
        'Schimbare status sarcina',
        $tasks->changeStatus($taskId, $done->getId())
    );

    check(
        'Progres proiect temporar',
        $projects->getProgress($projectId) === 50.0
    );

    check(
        'Protectie proiect cu sarcini',
        !$projects->delete($projectId)
    );

    check(
        'Protectie echipa cu proiecte',
        !$teams->delete($teamId)
    );

    check(
        'Protectie sarcina cu pontaj',
        !$tasks->delete($taskId)
    );

    check(
        'Stergere pontaj',
        $entries->delete($entryId)
    );

    check(
        'Stergere dependenta',
        $dependencies->delete($taskId2, $taskId)
    );

    check(
        'Stergere sarcina 2',
        $tasks->delete($taskId2)
    );

    check(
        'Stergere sarcina 1',
        $tasks->delete($taskId)
    );

    check(
        'Eliminare membru proiect',
        $projects->removeMember($projectId, $userId)
    );

    check(
        'Stergere proiect',
        $projects->delete($projectId)
    );

    check(
        'Eliminare membru echipa',
        $teams->removeMember($teamId, $userId)
    );

    check(
        'Stergere echipa',
        $teams->delete($teamId)
    );

    check(
        'Eliminare rol',
        $users->removeRole($userId, $member->getId())
    );

    check(
        'Stergere utilizator',
        $users->delete($userId)
    );

} catch (Throwable $exception) {
    check('Executare CRUD', false);

    echo 'Detalii: ' . $exception->getMessage() . PHP_EOL;
} finally {
    $transaction->rollback();
}

echo PHP_EOL . "4. TESTE ROLLBACK" . PHP_EOL;

check(
    'Tranzactie inchisa',
    !$transaction->isActive()
);

check(
    'Utilizatori pastrati',
    $users->count() === $initialCounts[0]
);

check(
    'Echipe pastrate',
    $teams->count() === $initialCounts[1]
);

check(
    'Proiecte pastrate',
    $projects->count() === $initialCounts[2]
);

check(
    'Sarcini pastrate',
    $tasks->count() === $initialCounts[3]
);

check(
    'Dependente pastrate',
    $dependencies->count() === $initialCounts[4]
);

check(
    'Pontaje pastrate',
    $entries->count() === $initialCounts[5]
);

try {
    $transaction->run(function (PDO $connection) use ($users) {
        $users->create(
            new User(
                null,
                'Rollback Test',
                'rollback-' . bin2hex(random_bytes(6))
                    . '@example.test',
                password_hash(
                    'TestPassword123!',
                    PASSWORD_DEFAULT
                )
            )
        );

        throw new RuntimeException('Test rollback');
    });

    check('Rollback automat', false);

} catch (RuntimeException $exception) {
    check(
        'Rollback automat',
        $exception->getMessage() === 'Test rollback'
        && !$transaction->isActive()
        && $users->count() === $initialCounts[0]
    );
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;
echo "========================================" . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);