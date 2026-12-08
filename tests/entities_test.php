<?php

declare(strict_types=1);

use TaskFlow\Database\Database;
use TaskFlow\Entity\User;
use TaskFlow\Entity\Role;
use TaskFlow\Entity\Team;
use TaskFlow\Entity\Project;
use TaskFlow\Entity\Task;
use TaskFlow\Entity\TaskStatus;
use TaskFlow\Entity\TaskDependency;
use TaskFlow\Entity\TimeEntry;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Testul se executa doar din terminal.');
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

$passed = 0;
$failed = 0;

function check(bool $condition, string $message): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[OK] $message" . PHP_EOL;
    } else {
        $failed++;
        echo "[EROARE] $message" . PHP_EOL;
    }
}

function section(string $title): void
{
    echo PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
}

function rejects(callable $action): bool
{
    try {
        $action();
        return false;
    } catch (InvalidArgumentException $exception) {
        return true;
    }
}

function jsonData(JsonSerializable $object): array
{
    return json_decode(
        json_encode($object, JSON_THROW_ON_ERROR),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

section('TASKFLOW - TESTAREA ENTITATILOR');

echo "Autor: Vicicu Viorel" . PHP_EOL;
echo "Commit 8 - Pasul 13" . PHP_EOL;
echo "Versiune PHP: " . PHP_VERSION . PHP_EOL;

try {
    $pdo = Database::getConnection();

    // =====================================
    // USER - 13 TESTE
    // =====================================

    section('TESTAREA ENTITATII USER');

    $users = array_map(
        static fn(array $row): User => User::fromArray($row),
        $pdo->query(
            'SELECT * FROM users ORDER BY id'
        )->fetchAll()
    );

    check(count($users) === 2, 'Utilizatorii au fost cititi.');

    foreach ($users as $item) {
        echo $item->getName() . ' | '
            . $item->getEmail() . PHP_EOL;
    }

    $user = new User(
        id: null,
        name: 'Utilizator Test',
        email: 'test@example.test',
        passwordHash: password_hash(
            'TestTaskFlow2026!',
            PASSWORD_DEFAULT
        )
    );

    check($user instanceof User, 'Obiectul User a fost creat.');
    check($user->getName() === 'Utilizator Test', 'Nume corect.');
    check($user->getEmail() === 'test@example.test', 'Email corect.');

    check(
        $user->verifyPassword('TestTaskFlow2026!'),
        'Parola corecta este acceptata.'
    );

    check(
        !$user->verifyPassword('ParolaGresita'),
        'Parola gresita este respinsa.'
    );

    $user->setPassword('ParolaNoua2026!');

    check(
        $user->verifyPassword('ParolaNoua2026!'),
        'Modificarea parolei functioneaza.'
    );

    $user->deactivate();
    check(!$user->isActive(), 'Dezactivarea functioneaza.');

    $user->activate();
    check($user->isActive(), 'Activarea functioneaza.');

    check(
        !array_key_exists('password_hash', $user->toArray()),
        'Hashul parolei este protejat.'
    );

    $userJson = jsonData($user);

    check(
        $userJson['email'] === 'test@example.test'
        && !array_key_exists('password_hash', $userJson),
        'Conversia User in JSON functioneaza.'
    );

    check(
        rejects(fn() => $user->setEmail('invalid')),
        'Emailul invalid este respins.'
    );

    check(
        rejects(fn() => $user->setName('')),
        'Numele gol este respins.'
    );

    // =====================================
    // ROLE - 13 TESTE
    // =====================================

    section('TESTAREA ENTITATII ROLE');

    $roles = array_map(
        static fn(array $row): Role => Role::fromArray($row),
        $pdo->query(
            'SELECT * FROM roles ORDER BY id'
        )->fetchAll()
    );

    check(count($roles) === 3, 'Cele 3 roluri au fost citite.');

    foreach ($roles as $item) {
        echo $item->getName() . ' | '
            . $item->getLabel() . PHP_EOL;
    }

    $admin = new Role(null, Role::ADMIN, 'Administrator');
    $manager = new Role(null, Role::MANAGER, 'Manager');
    $member = new Role(null, Role::MEMBER, 'Membru');

    check($admin instanceof Role, 'Obiectul Role a fost creat.');
    check($admin->isAdmin(), 'Rolul Administrator functioneaza.');
    check($manager->isManager(), 'Rolul Manager functioneaza.');
    check($member->isMember(), 'Rolul Membru functioneaza.');
    check(!$member->isAdmin(), 'Membrul nu este administrator.');

    check(
        $admin->getLabel() === 'Administrator',
        'Denumirea rolului este corecta.'
    );

    check(
        count(Role::getAllowedRoles()) === 3,
        'Lista rolurilor este corecta.'
    );

    $admin->setDescription('Descriere actualizata');

    check(
        $admin->getDescription() === 'Descriere actualizata',
        'Modificarea descrierii functioneaza.'
    );

    check(
        $admin->toArray()['name'] === 'admin',
        'Conversia Role in tablou functioneaza.'
    );

    check(
        jsonData($admin)['name'] === 'admin',
        'Conversia Role in JSON functioneaza.'
    );

    check(
        rejects(fn() => $admin->setName('invalid')),
        'Rolul invalid este respins.'
    );

    $admin->setName('manager');

    check($admin->isManager(), 'Modificarea rolului functioneaza.');

    // =====================================
    // TEAM - 14 TESTE
    // =====================================

    section('TESTAREA ENTITATII TEAM');

    $teams = array_map(
        static fn(array $row): Team => Team::fromArray($row),
        $pdo->query(
            'SELECT * FROM teams ORDER BY id'
        )->fetchAll()
    );

    check(count($teams) === 2, 'Cele doua echipe au fost citite.');

    foreach ($teams as $item) {
        echo $item->getName() . ' | Creator: '
            . $item->getCreatedBy() . PHP_EOL;
    }

    $team = new Team(
        id: null,
        name: 'Echipa Test',
        description: 'Echipa demonstrativa',
        createdBy: 1
    );

    check($team instanceof Team, 'Obiectul Team a fost creat.');
    check($team->getName() === 'Echipa Test', 'Denumire corecta.');

    check(
        $team->getDescription() === 'Echipa demonstrativa',
        'Descriere corecta.'
    );

    check($team->getCreatedBy() === 1, 'Creator corect.');

    check(
        $team->isCreatedBy(1) && !$team->isCreatedBy(2),
        'Verificarea creatorului functioneaza.'
    );

    $team->setName('Echipa Actualizata');

    check(
        $team->getName() === 'Echipa Actualizata',
        'Modificarea denumirii functioneaza.'
    );

    $team->setDescription('Descriere actualizata');

    check(
        $team->getDescription() === 'Descriere actualizata',
        'Modificarea descrierii functioneaza.'
    );

    check($team->hasDescription(), 'Descrierea exista.');

    $team->setDescription(null);

    check(!$team->hasDescription(), 'Descrierea optionala functioneaza.');

    $teamArray = $team->toArray();

    check(
        $teamArray['name'] === 'Echipa Actualizata'
        && $teamArray['created_by'] === 1,
        'Conversia Team in tablou functioneaza.'
    );

    check(
        jsonData($team)['name'] === 'Echipa Actualizata',
        'Conversia Team in JSON functioneaza.'
    );

    check(
        rejects(fn() => $team->setName('')),
        'Denumirea goala este respinsa.'
    );

    check(
        rejects(fn() => $team->setCreatedBy(0)),
        'Creatorul invalid este respins.'
    );

    // =====================================
    // PROJECT - 20 TESTE
    // =====================================

    section('TESTAREA ENTITATII PROJECT');

    $projects = array_map(
        static fn(array $row): Project => Project::fromArray($row),
        $pdo->query(
            'SELECT * FROM projects ORDER BY id'
        )->fetchAll()
    );

    check(count($projects) === 3, 'Cele 3 proiecte au fost citite.');

    foreach ($projects as $item) {
        echo $item->getName() . ' | '
            . $item->getStatusLabel() . PHP_EOL;
    }

    $project = new Project(
        id: null,
        teamId: 1,
        ownerId: 1,
        name: 'Proiect Test',
        description: 'Proiect demonstrativ',
        status: Project::STATUS_PLANNED,
        priority: Project::PRIORITY_HIGH,
        startDate: '2026-12-01',
        endDate: '2026-12-31'
    );

    check($project instanceof Project, 'Obiectul Project a fost creat.');
    check($project->getName() === 'Proiect Test', 'Denumire corecta.');
    check($project->getTeamId() === 1, 'Echipa corecta.');
    check($project->getOwnerId() === 1, 'Proprietar corect.');
    check($project->isPlanned(), 'Starea Planificat functioneaza.');

    $project->start();
    check($project->isInProgress(), 'Pornirea proiectului functioneaza.');

    $project->complete();
    check($project->isCompleted(), 'Finalizarea functioneaza.');

    check(
        $project->getStatusLabel() === 'Finalizat',
        'Denumirea starii este corecta.'
    );

    check(
        $project->getPriority() === Project::PRIORITY_HIGH,
        'Prioritatea este corecta.'
    );

    $project->setPriority(Project::PRIORITY_MEDIUM);

    check(
        $project->getPriorityLabel() === 'Medie',
        'Modificarea prioritatii functioneaza.'
    );

    check(
        $project->getDurationDays() === 30,
        'Calcularea duratei functioneaza.'
    );

    $project->start();

    check(
        $project->isOverdue('2027-01-01')
        && !$project->isOverdue('2026-12-31'),
        'Identificarea intarzierii functioneaza.'
    );

    $project->complete();

    check(
        !$project->isOverdue('2027-01-01'),
        'Proiectul finalizat nu este intarziat.'
    );

    check(
        rejects(fn() => $project->setName('')),
        'Denumirea goala este respinsa.'
    );

    check(
        rejects(fn() => $project->setStatus('invalid')),
        'Starea invalida este respinsa.'
    );

    check(
        rejects(fn() => $project->setPriority('invalid')),
        'Prioritatea invalida este respinsa.'
    );

    check(
        rejects(
            fn() => $project->setDates(
                '2026-12-31',
                '2026-12-01'
            )
        ),
        'Perioada invalida este respinsa.'
    );

    $projectArray = $project->toArray();

    check(
        $projectArray['name'] === 'Proiect Test'
        && $projectArray['team_id'] === 1
        && $projectArray['status'] === 'completed',
        'Conversia Project in tablou functioneaza.'
    );

    $projectJson = jsonData($project);

    check(
        $projectJson['name'] === 'Proiect Test'
        && $projectJson['priority'] === 'medium',
        'Conversia Project in JSON functioneaza.'
    );

    // =====================================
    // TASK - 25 TESTE
    // =====================================

    section('TESTAREA ENTITATII TASK');

    $tasks = array_map(
        static fn(array $row): Task => Task::fromArray($row),
        $pdo->query(
            'SELECT * FROM tasks ORDER BY id'
        )->fetchAll()
    );

    check(count($tasks) === 6, 'Cele 6 sarcini au fost citite.');

    foreach ($tasks as $item) {
        echo $item->getTitle() . ' | '
            . $item->getEstimatedHours() . ' ore | '
            . $item->getDurationDays() . ' zile'
            . PHP_EOL;
    }

    $task = new Task(
        id: null,
        projectId: 1,
        assignedTo: 1,
        statusId: 1,
        title: 'Sarcina Test',
        description: 'Sarcina demonstrativa',
        priority: Task::PRIORITY_HIGH,
        estimatedHours: 8.0,
        durationDays: 3,
        position: 1
    );

    check($task instanceof Task, 'Obiectul Task a fost creat.');
    check($task->getTitle() === 'Sarcina Test', 'Titlu corect.');
    check($task->getProjectId() === 1, 'Proiect corect.');
    check($task->getAssignedTo() === 1, 'Responsabil corect.');

    check(
        $task->isAssigned() && $task->isAssignedTo(1),
        'Verificarea responsabilului functioneaza.'
    );

    $task->unassign();
    check(!$task->isAssigned(), 'Eliminarea responsabilului functioneaza.');

    $task->assignTo(2);
    check($task->isAssignedTo(2), 'Atribuirea responsabilului functioneaza.');

    $task->setStatusId(2);
    check($task->getStatusId() === 2, 'Modificarea starii functioneaza.');

    check($task->isHighPriority(), 'Prioritate ridicata identificata.');

    $task->setPriority(Task::PRIORITY_MEDIUM);

    check(
        $task->getPriorityLabel() === 'Medie'
        && !$task->isHighPriority(),
        'Modificarea prioritatii functioneaza.'
    );

    check(
        $task->getEstimatedHours() === 8.0,
        'Ore estimate corecte.'
    );

    check(
        $task->getEstimatedMinutes() === 480,
        'Conversia in minute functioneaza.'
    );

    $task->setEstimatedHours(10.5);

    check(
        $task->getEstimatedHours() === 10.5
        && $task->getEstimatedMinutes() === 630,
        'Modificarea orelor functioneaza.'
    );

    check($task->getDurationDays() === 3, 'Durata corecta.');

    $task->setDurationDays(5);
    check($task->getDurationDays() === 5, 'Modificarea duratei functioneaza.');

    $task->setPosition(4);
    check($task->getPosition() === 4, 'Pozitionarea Kanban functioneaza.');

    check(
        rejects(fn() => $task->setTitle('')),
        'Titlul gol este respins.'
    );

    check(
        rejects(fn() => $task->setPriority('invalid')),
        'Prioritatea invalida este respinsa.'
    );

    check(
        rejects(fn() => $task->setEstimatedHours(-5)),
        'Orele negative sunt respinse.'
    );

    check(
        rejects(fn() => $task->setDurationDays(0)),
        'Durata invalida este respinsa.'
    );

    check(
        rejects(fn() => $task->setPosition(-1)),
        'Pozitia invalida este respinsa.'
    );

    $taskArray = $task->toArray();

    check(
        $taskArray['title'] === 'Sarcina Test'
        && $taskArray['assigned_to'] === 2
        && $taskArray['duration_days'] === 5,
        'Conversia Task in tablou functioneaza.'
    );

    $taskJson = jsonData($task);

    check(
        $taskJson['title'] === 'Sarcina Test'
        && $taskJson['priority'] === 'medium'
        && $taskJson['estimated_hours'] === 10.5,
        'Conversia Task in JSON functioneaza.'
    );

    $totalHours = array_sum(
        array_map(
            static fn(Task $item): float =>
                $item->getEstimatedHours(),
            $tasks
        )
    );

    check(
        abs($totalHours - 48.0) < 0.0001,
        'Totalul orelor estimate este de 48.'
    );

    // =====================================
    // TASKSTATUS - 20 TESTE
    // =====================================

    section('TESTAREA ENTITATII TASKSTATUS');

    $statuses = array_map(
        static fn(array $row): TaskStatus =>
            TaskStatus::fromArray($row),
        $pdo->query(
            'SELECT * FROM task_statuses ORDER BY position, id'
        )->fetchAll()
    );

    check(count($statuses) === 4, 'Cele 4 stari au fost citite.');

    foreach ($statuses as $item) {
        echo $item->getLabel() . ' | '
            . $item->getColor() . PHP_EOL;
    }

    $status = new TaskStatus(
        id: null,
        name: TaskStatus::TODO,
        label: 'De realizat',
        color: '#64748b',
        position: 1
    );

    check($status instanceof TaskStatus, 'Obiectul TaskStatus a fost creat.');
    check($status->getName() === 'todo', 'Nume corect.');
    check($status->getLabel() === 'De realizat', 'Denumire corecta.');
    check($status->getColor() === '#64748b', 'Culoare corecta.');
    check($status->getPosition() === 1, 'Pozitie corecta.');
    check($status->isTodo(), 'Starea TODO functioneaza.');

    $status->setName(TaskStatus::IN_PROGRESS);
    check($status->isInProgress(), 'Starea IN_PROGRESS functioneaza.');

    $status->setName(TaskStatus::REVIEW);
    check($status->isReview(), 'Starea REVIEW functioneaza.');

    $status->setName(TaskStatus::DONE);
    check($status->isDone(), 'Starea DONE functioneaza.');
    check($status->isFinal(), 'Starea finala este identificata.');

    $status->setLabel('Finalizat');
    check($status->getLabel() === 'Finalizat', 'Modificarea denumirii functioneaza.');

    $status->setColor('#16a34a');
    check($status->getColor() === '#16a34a', 'Modificarea culorii functioneaza.');

    $status->setPosition(4);
    check($status->getPosition() === 4, 'Modificarea pozitiei functioneaza.');

    check(
        rejects(fn() => $status->setName('invalid')),
        'Starea invalida este respinsa.'
    );

    check(
        rejects(fn() => $status->setLabel('')),
        'Denumirea goala este respinsa.'
    );

    check(
        rejects(fn() => $status->setColor('#XYZ123')),
        'Culoarea invalida este respinsa.'
    );

    check(
        rejects(fn() => $status->setPosition(-1)),
        'Pozitia negativa este respinsa.'
    );

    $statusArray = $status->toArray();

    check(
        $statusArray['name'] === 'done'
        && $statusArray['position'] === 4
        && $statusArray['color'] === '#16a34a',
        'Conversia TaskStatus in tablou functioneaza.'
    );

    $statusJson = jsonData($status);

    check(
        $statusJson['name'] === 'done'
        && $statusJson['label'] === 'Finalizat',
        'Conversia TaskStatus in JSON functioneaza.'
    );

    // =====================================
    // TASKDEPENDENCY - 20 TESTE
    // =====================================

    section('TESTAREA ENTITATII TASKDEPENDENCY');

    $dependencies = array_map(
        static fn(array $row): TaskDependency =>
            TaskDependency::fromArray($row),
        $pdo->query(
            'SELECT * FROM task_dependencies
             ORDER BY task_id, depends_on_task_id'
        )->fetchAll()
    );

    check(
        count($dependencies) === 4,
        'Cele 4 dependente au fost citite.'
    );

    foreach ($dependencies as $item) {
        echo $item->getDescription() . PHP_EOL;
    }

    $dependency = new TaskDependency(
        taskId: 2,
        dependsOnTaskId: 1
    );

    check(
        $dependency instanceof TaskDependency,
        'Obiectul TaskDependency a fost creat.'
    );

    check(
        $dependency->getTaskId() === 2,
        'Identificatorul sarcinii este corect.'
    );

    check(
        $dependency->getDependsOnTaskId() === 1,
        'Identificatorul dependentei este corect.'
    );

    check(
        $dependency->involvesTask(1)
        && $dependency->involvesTask(2),
        'Identificarea sarcinilor functioneaza.'
    );

    check(
        !$dependency->involvesTask(5),
        'Sarcina neasociata este identificata.'
    );

    check(
        $dependency->isDependencyOf(2),
        'Verificarea sarcinii functioneaza.'
    );

    check(
        $dependency->dependsOn(1),
        'Verificarea dependentei functioneaza.'
    );

    $sameDependency = new TaskDependency(2, 1);

    check(
        $dependency->equals($sameDependency),
        'Compararea dependentelor functioneaza.'
    );

    $reverseDependency = new TaskDependency(1, 2);

    check(
        $dependency->isReverseOf($reverseDependency),
        'Dependenta inversa este identificata.'
    );

    check(
        !$dependency->equals($reverseDependency),
        'Dependentele diferite sunt identificate.'
    );

    check(
        $dependency->getKey() === '2:1',
        'Generarea cheii functioneaza.'
    );

    $dependency->setTaskId(3);

    check(
        $dependency->getTaskId() === 3,
        'Modificarea sarcinii functioneaza.'
    );

    $dependency->setDependsOnTaskId(2);

    check(
        $dependency->getDependsOnTaskId() === 2,
        'Modificarea dependentei functioneaza.'
    );

    check(
        rejects(fn() => new TaskDependency(0, 1)),
        'Identificatorul invalid este respins.'
    );

    check(
        rejects(fn() => new TaskDependency(2, 0)),
        'Dependenta invalida este respinsa.'
    );

    check(
        rejects(fn() => new TaskDependency(2, 2)),
        'Autodependenta este respinsa.'
    );

    check(
        rejects(fn() => $dependency->setTaskId(2)),
        'Modificarea invalida este respinsa.'
    );

    $dependencyArray = $dependency->toArray();

    check(
        $dependencyArray['task_id'] === 3
        && $dependencyArray['depends_on_task_id'] === 2,
        'Conversia TaskDependency in tablou functioneaza.'
    );

    $dependencyJson = jsonData($dependency);

    check(
        $dependencyJson['task_id'] === 3
        && $dependencyJson['depends_on_task_id'] === 2,
        'Conversia TaskDependency in JSON functioneaza.'
    );

    // =====================================
    // TIMEENTRY - 20 TESTE
    // =====================================

    section('TESTAREA ENTITATII TIMEENTRY');

    $entries = array_map(
        static fn(array $row): TimeEntry =>
            TimeEntry::fromArray($row),
        $pdo->query(
            'SELECT * FROM time_entries
             ORDER BY work_date, task_id, user_id'
        )->fetchAll()
    );

    // TEST 1

    check(
        count($entries) === 4,
        'Cele 4 inregistrari de pontaj au fost citite.'
    );

    foreach ($entries as $item) {
        echo str_repeat('-', 60) . PHP_EOL;
        echo 'ID: ' . $item->getId() . PHP_EOL;
        echo 'Sarcina ID: ' . $item->getTaskId() . PHP_EOL;
        echo 'Utilizator ID: ' . $item->getUserId() . PHP_EOL;
        echo 'Data: ' . $item->getWorkDate() . PHP_EOL;
        echo 'Durata: ' . $item->getFormattedDuration() . PHP_EOL;
        echo 'Descriere: ' . $item->getDescription() . PHP_EOL;
    }

    $entry = new TimeEntry(
        id: null,
        taskId: 1,
        userId: 1,
        workDate: '2026-12-08',
        minutesWorked: 150,
        description: 'Testarea aplicatiei TaskFlow'
    );

    // TEST 2

    check(
        $entry instanceof TimeEntry,
        'Obiectul TimeEntry a fost creat.'
    );

    // TEST 3

    check(
        $entry->getTaskId() === 1,
        'Identificatorul sarcinii este corect.'
    );

    // TEST 4

    check(
        $entry->getUserId() === 1,
        'Identificatorul utilizatorului este corect.'
    );

    // TEST 5

    check(
        $entry->getWorkDate() === '2026-12-08',
        'Data pontajului este corecta.'
    );

    // TEST 6

    check(
        $entry->getMinutesWorked() === 150,
        'Minutele lucrate sunt corecte.'
    );

    // TEST 7

    check(
        $entry->getHoursWorked() === 2.5,
        'Conversia minutelor in ore functioneaza.'
    );

    // TEST 8

    check(
        $entry->getFormattedDuration() === '2 h 30 min',
        'Formatarea duratei functioneaza.'
    );

    // TEST 9

    check(
        $entry->hasDescription()
        && $entry->getDescription() ===
            'Testarea aplicatiei TaskFlow',
        'Descrierea pontajului este corecta.'
    );

    // TEST 10

    check(
        $entry->belongsToUser(1)
        && !$entry->belongsToUser(2),
        'Verificarea utilizatorului functioneaza.'
    );

    // TEST 11

    check(
        $entry->belongsToTask(1)
        && !$entry->belongsToTask(2),
        'Verificarea sarcinii functioneaza.'
    );

    // TEST 12

    $entry->setMinutesWorked(240);

    check(
        $entry->getMinutesWorked() === 240
        && $entry->getHoursWorked() === 4.0,
        'Modificarea timpului lucrat functioneaza.'
    );

    // TEST 13

    $entry->setWorkDate('2026-12-09');

    check(
        $entry->getWorkDate() === '2026-12-09',
        'Modificarea datei functioneaza.'
    );

    // TEST 14

    check(
        rejects(fn() => $entry->setTaskId(0)),
        'Sarcina invalida este respinsa.'
    );

    // TEST 15

    check(
        rejects(fn() => $entry->setUserId(0)),
        'Utilizatorul invalid este respins.'
    );

    // TEST 16

    check(
        rejects(fn() => $entry->setWorkDate('2026-02-30')),
        'Data invalida este respinsa.'
    );

    // TEST 17

    check(
        rejects(fn() => $entry->setMinutesWorked(0))
        && rejects(fn() => $entry->setMinutesWorked(-10))
        && rejects(fn() => $entry->setMinutesWorked(1441)),
        'Duratele invalide sunt respinse.'
    );

    // TEST 18

    $entryArray = $entry->toArray();

    check(
        $entryArray['task_id'] === 1
        && $entryArray['user_id'] === 1
        && $entryArray['minutes_worked'] === 240,
        'Conversia TimeEntry in tablou functioneaza.'
    );

    // TEST 19

    $entryJson = jsonData($entry);

    check(
        $entryJson['minutes_worked'] === 240
        && $entryJson['work_date'] === '2026-12-09',
        'Conversia TimeEntry in JSON functioneaza.'
    );

    // TEST 20

    $totalMinutes = array_sum(
        array_map(
            static fn(TimeEntry $item): int =>
                $item->getMinutesWorked(),
            $entries
        )
    );

    check(
        $totalMinutes === 600,
        'Totalul timpului lucrat este de 600 minute.'
    );

    // =====================================
    // ECHIPE SI MEMBRI
    // =====================================

    section('ECHIPELE SI MEMBRII TASKFLOW');

    $members = $pdo->query(
        'SELECT t.name AS team_name,
                u.name AS member_name
         FROM team_members tm
         INNER JOIN teams t ON t.id = tm.team_id
         INNER JOIN users u ON u.id = tm.user_id
         ORDER BY t.id, u.id'
    )->fetchAll();

    foreach ($members as $item) {
        echo $item['team_name'] . ' | '
            . $item['member_name'] . PHP_EOL;
    }

    // =====================================
    // PROIECTE
    // =====================================

    section('PROIECTELE TASKFLOW');

    $projectDetails = $pdo->query(
        'SELECT p.name AS project_name,
                t.name AS team_name,
                u.name AS owner_name
         FROM projects p
         INNER JOIN teams t ON t.id = p.team_id
         INNER JOIN users u ON u.id = p.owner_id
         ORDER BY p.id'
    )->fetchAll();

    foreach ($projectDetails as $item) {
        echo $item['project_name'] . ' | '
            . $item['team_name'] . ' | '
            . $item['owner_name'] . PHP_EOL;
    }

    // =====================================
    // SARCINI SI RESPONSABILI
    // =====================================

    section('SARCINILE TASKFLOW');

    $taskDetails = $pdo->query(
        'SELECT t.title,
                p.name AS project_name,
                u.name AS assigned_name,
                s.label AS status_label
         FROM tasks t
         INNER JOIN projects p ON p.id = t.project_id
         LEFT JOIN users u ON u.id = t.assigned_to
         INNER JOIN task_statuses s ON s.id = t.status_id
         ORDER BY t.project_id, t.position, t.id'
    )->fetchAll();

    foreach ($taskDetails as $item) {
        echo $item['title'] . ' | '
            . $item['project_name'] . ' | '
            . ($item['assigned_name'] ?? 'Neatribuit')
            . ' | '
            . $item['status_label'] . PHP_EOL;
    }

    // =====================================
    // STATISTICA KANBAN
    // =====================================

    section('STATISTICA KANBAN');

    $statistics = $pdo->query(
        'SELECT s.id, s.name, s.label, s.position,
                COUNT(t.id) AS total
         FROM task_statuses s
         LEFT JOIN tasks t ON t.status_id = s.id
         GROUP BY s.id, s.name, s.label, s.position
         ORDER BY s.position, s.id'
    )->fetchAll();

    $totalTasks = 0;
    $completedTasks = 0;

    foreach ($statistics as $item) {
        $total = (int) $item['total'];

        $totalTasks += $total;

        if ($item['name'] === TaskStatus::DONE) {
            $completedTasks += $total;
        }

        echo $item['label'] . ': '
            . $total . PHP_EOL;
    }

    $progress = $totalTasks > 0
        ? round($completedTasks / $totalTasks * 100, 2)
        : 0;

    echo 'Progres general: ' . $progress . '%' . PHP_EOL;

    // =====================================
    // DEPENDENTELE DINTRE SARCINI
    // =====================================

    section('DEPENDENTELE DINTRE SARCINI');

    $dependencyDetails = $pdo->query(
        'SELECT t.title AS task_title,
                d.title AS dependency_title,
                t.duration_days AS task_duration,
                d.duration_days AS dependency_duration
         FROM task_dependencies td
         INNER JOIN tasks t ON t.id = td.task_id
         INNER JOIN tasks d ON d.id = td.depends_on_task_id
         ORDER BY td.task_id, td.depends_on_task_id'
    )->fetchAll();

    foreach ($dependencyDetails as $item) {
        echo $item['task_title']
            . ' (' . $item['task_duration'] . ' zile)'
            . ' depinde de '
            . $item['dependency_title']
            . ' (' . $item['dependency_duration'] . ' zile)'
            . PHP_EOL;
    }

    echo 'Total dependente: '
        . count($dependencies) . PHP_EOL;

    // =====================================
    // RAPORT DETALIAT DE PONTAJ
    // =====================================

    section('RAPORT DE PONTAJ TASKFLOW');

    $timeDetails = $pdo->query(
        'SELECT u.name AS user_name,
                t.title AS task_title,
                p.name AS project_name,
                te.work_date,
                te.minutes_worked,
                te.description
         FROM time_entries te
         INNER JOIN users u ON u.id = te.user_id
         INNER JOIN tasks t ON t.id = te.task_id
         INNER JOIN projects p ON p.id = t.project_id
         ORDER BY te.work_date, te.user_id, te.task_id'
    )->fetchAll();

    foreach ($timeDetails as $item) {
        echo str_repeat('-', 60) . PHP_EOL;

        echo 'Utilizator: '
            . $item['user_name'] . PHP_EOL;

        echo 'Proiect: '
            . $item['project_name'] . PHP_EOL;

        echo 'Sarcina: '
            . $item['task_title'] . PHP_EOL;

        echo 'Data: '
            . $item['work_date'] . PHP_EOL;

        echo 'Minute lucrate: '
            . $item['minutes_worked'] . PHP_EOL;

        echo 'Ore lucrate: '
            . number_format(
                (int) $item['minutes_worked'] / 60,
                2
            ) . PHP_EOL;

        echo 'Descriere: '
            . ($item['description'] ?? '-') . PHP_EOL;
    }

    // =====================================
    // PONTAJ PE UTILIZATOR
    // =====================================

    section('PONTAJ PE UTILIZATOR');

    $userStatistics = $pdo->query(
        'SELECT u.id,
                u.name,
                COALESCE(SUM(te.minutes_worked), 0)
                    AS total_minutes
         FROM users u
         LEFT JOIN time_entries te ON te.user_id = u.id
         GROUP BY u.id, u.name
         ORDER BY total_minutes DESC, u.id'
    )->fetchAll();

    foreach ($userStatistics as $item) {
        $minutes = (int) $item['total_minutes'];

        echo $item['name'] . ': '
            . $minutes . ' minute | '
            . number_format($minutes / 60, 2)
            . ' ore' . PHP_EOL;
    }

    // =====================================
    // STATISTICA GENERALA
    // =====================================

    section('STATISTICA GENERALA TASKFLOW');

    $actualHours = $totalMinutes / 60;
    $difference = $totalHours - $actualHours;

    echo 'Total utilizatori: ' . count($users) . PHP_EOL;
    echo 'Total roluri: ' . count($roles) . PHP_EOL;
    echo 'Total echipe: ' . count($teams) . PHP_EOL;
    echo 'Total proiecte: ' . count($projects) . PHP_EOL;
    echo 'Total sarcini: ' . count($tasks) . PHP_EOL;
    echo 'Total stari: ' . count($statuses) . PHP_EOL;
    echo 'Total dependente: ' . count($dependencies) . PHP_EOL;
    echo 'Total pontaje: ' . count($entries) . PHP_EOL;

    echo 'Total minute lucrate: '
        . $totalMinutes . PHP_EOL;

    echo 'Total ore estimate: '
        . $totalHours . PHP_EOL;

    echo 'Total ore lucrate: '
        . $actualHours . PHP_EOL;

    echo 'Diferenta estimat - efectiv: '
        . $difference . ' ore' . PHP_EOL;

    echo 'Progres general: '
        . $progress . '%' . PHP_EOL;

} catch (Throwable $exception) {
    $failed++;

    echo PHP_EOL;
    echo '[EROARE] '
        . $exception->getMessage() . PHP_EOL;

} finally {
    Database::disconnect();
    $pdo = null;
}

// =====================================
// REZULTATUL FINAL
// =====================================

section('REZULTATUL FINAL - TASKFLOW');

echo "Entitati planificate: 8" . PHP_EOL;
echo "Teste planificate: 145" . PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

if ($failed === 0 && $passed === 145) {
    echo "Rata de succes: 100%" . PHP_EOL;
    echo "STATUS: TOATE TESTELE AU TRECUT!" . PHP_EOL;
    exit(0);
}

echo "STATUS: VERIFICATI ERORILE!" . PHP_EOL;
exit(1);