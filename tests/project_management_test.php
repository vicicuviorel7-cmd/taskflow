<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Validation\ProjectValidator;
use TaskFlow\Service\ProjectManagementService;
use TaskFlow\Controller\ProjectManagementController;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Repository\ProjectRepository;

$passed = 0;
$failed = 0;

function check(string $name, callable $test): void
{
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
        echo '[EROARE] ' . $name . ': '
            . $error->getMessage() . PHP_EOL;

        $failed++;
    }
}

function rejected(array $input): bool
{
    try {
        ProjectValidator::validate($input);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$valid = [
    'team_id' => 1,
    'owner_id' => 1,
    'name' => 'Proiect demonstrativ',
    'description' => 'Test validare TaskFlow',
    'status' => 'planned',
    'priority' => 'medium',
    'start_date' => '2026-12-01',
    'end_date' => '2026-12-30'
];

echo "TASKFLOW - PROJECT MANAGEMENT TESTS" . PHP_EOL;

check('Validator exista', fn(): bool =>
    class_exists(ProjectValidator::class)
);

check('Service exista', fn(): bool =>
    class_exists(ProjectManagementService::class)
);

check('Controller exista', fn(): bool =>
    class_exists(ProjectManagementController::class)
);

check('Date valide', fn(): bool =>
    ProjectValidator::validate($valid)['name']
        === 'Proiect demonstrativ'
);

check('Nume gol respins', fn(): bool =>
    rejected(array_replace($valid, ['name' => '']))
);

check('Nume prea lung respins', fn(): bool =>
    rejected(array_replace($valid, [
        'name' => str_repeat('A', 151)
    ]))
);

check('Status invalid respins', fn(): bool =>
    rejected(array_replace($valid, [
        'status' => 'invalid'
    ]))
);

check('Prioritate invalida respinsa', fn(): bool =>
    rejected(array_replace($valid, [
        'priority' => 'invalid'
    ]))
);

check('Echipa invalida respinsa', fn(): bool =>
    rejected(array_replace($valid, [
        'team_id' => 0
    ]))
);

check('Proprietar invalid respins', fn(): bool =>
    rejected(array_replace($valid, [
        'owner_id' => -1
    ]))
);

check('Data invalida respinsa', fn(): bool =>
    rejected(array_replace($valid, [
        'start_date' => '2026-02-30'
    ]))
);

check('Interval invalid respins', fn(): bool =>
    rejected(array_replace($valid, [
        'start_date' => '2026-12-30',
        'end_date' => '2026-12-01'
    ]))
);

check('Descriere optionala', fn(): bool =>
    ProjectValidator::validate(array_replace(
        $valid,
        ['description' => '']
    ))['description'] === null
);

check('Date optionale', fn(): bool =>
    ProjectValidator::validate(array_replace(
        $valid,
        [
            'start_date' => '',
            'end_date' => ''
        ]
    ))['start_date'] === null
);

$controller = new ReflectionClass(
    ProjectManagementController::class
);

check('Controller create', fn(): bool =>
    $controller->hasMethod('create')
);

check('Controller store', fn(): bool =>
    $controller->hasMethod('store')
);

check('Controller edit', fn(): bool =>
    $controller->hasMethod('edit')
);

check('Controller update', fn(): bool =>
    $controller->hasMethod('update')
);

check('Controller destroy', fn(): bool =>
    $controller->hasMethod('destroy')
);

$users = new UserRepository();
$projects = new ProjectRepository();

check('Utilizatori disponibili', fn(): bool =>
    $users->count() >= 2
);

check('Proiectele existente sunt pastrate', fn(): bool =>
    $projects->count() >= 3
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
