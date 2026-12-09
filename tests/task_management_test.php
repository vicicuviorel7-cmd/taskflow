<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Validation\TaskValidator;
use TaskFlow\Service\TaskManagementService;
use TaskFlow\Controller\TaskManagementController;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Entity\Task;

$passed = 0;
$failed = 0;

function checkTask(
    string $name,
    callable $test
): void {
    global $passed, $failed;

    try {
        $ok = $test() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($ok) {
            $passed++;
        } else {
            $failed++;
        }
    } catch (Throwable $error) {
        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
        $failed++;
    }
}

function taskRejected(array $input): bool
{
    try {
        TaskValidator::validate($input);

        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$valid = [
    'project_id' => 1,
    'assigned_to' => 1,
    'status_id' => 1,
    'title' => 'Sarcina demonstrativa',
    'description' => 'Test validare TaskFlow',
    'priority' => 'medium',
    'estimated_hours' => '4.5',
    'duration_days' => 2,
    'position' => 1
];

echo "===================================" . PHP_EOL;
echo "TASKFLOW - TASK MANAGEMENT TESTS" . PHP_EOL;
echo "===================================" . PHP_EOL;

checkTask('TaskValidator exista', fn(): bool =>
    class_exists(TaskValidator::class)
);

checkTask('TaskManagementService exista', fn(): bool =>
    class_exists(TaskManagementService::class)
);

checkTask('TaskManagementController exista', fn(): bool =>
    class_exists(TaskManagementController::class)
);

checkTask('Validare date corecte', fn(): bool =>
    TaskValidator::validate($valid)['title']
        === 'Sarcina demonstrativa'
);

checkTask('Titlu gol respins', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['title' => '']
    ))
);

checkTask('Titlu prea lung respins', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['title' => str_repeat('A', 151)]
    ))
);

checkTask('Prioritate invalida respinsa', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['priority' => 'invalid']
    ))
);

checkTask('Proiect invalid respins', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['project_id' => 0]
    ))
);

checkTask('Responsabil invalid respins', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['assigned_to' => -1]
    ))
);

checkTask('Status invalid respins', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['status_id' => 0]
    ))
);

checkTask('Ore negative respinse', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['estimated_hours' => -2]
    ))
);

checkTask('Durata invalida respinsa', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['duration_days' => 0]
    ))
);

checkTask('Pozitie invalida respinsa', fn(): bool =>
    taskRejected(array_replace(
        $valid,
        ['position' => -1]
    ))
);

checkTask('Descriere optionala', fn(): bool =>
    TaskValidator::validate(
        array_replace($valid, [
            'description' => ''
        ])
    )['description'] === null
);

checkTask('Responsabil optional', fn(): bool =>
    TaskValidator::validate(
        array_replace($valid, [
            'assigned_to' => ''
        ])
    )['assigned_to'] === null
);

checkTask('Ore estimate transformate', fn(): bool =>
    TaskValidator::validate($valid)
        ['estimated_hours'] === 4.5
);

$controller = new ReflectionClass(
    TaskManagementController::class
);

checkTask('Controller create', fn(): bool =>
    $controller->hasMethod('create')
);

checkTask('Controller store', fn(): bool =>
    $controller->hasMethod('store')
);

checkTask('Controller edit', fn(): bool =>
    $controller->hasMethod('edit')
);

checkTask('Controller update', fn(): bool =>
    $controller->hasMethod('update')
);

checkTask('Controller destroy', fn(): bool =>
    $controller->hasMethod('destroy')
);

$tasks = new TaskRepository();
$statuses = new TaskStatusRepository();
$projects = new ProjectRepository();

checkTask('Sarcini demonstrative existente', fn(): bool =>
    $tasks->count() >= 6
);

checkTask('Statusuri disponibile', fn(): bool =>
    $statuses->count() === 4
);

checkTask('Proiecte disponibile', fn(): bool =>
    $projects->count() >= 3
);

checkTask('Maparea entitatii Task', function () use (
    $tasks
): bool {
    $task = $tasks->findAll()[0] ?? null;

    return $task instanceof Task;
});

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
