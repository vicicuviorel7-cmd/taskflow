<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Validation\TaskDependencyValidator;
use TaskFlow\Domain\DependencyGraph;
use TaskFlow\Service\TaskDependencyService;

$passed = 0;
$failed = 0;

function checkDependency(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $result = $callback() === true;

        echo ($result ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($result) {
            $passed++;
        } else {
            $failed++;
        }
    } catch (Throwable $error) {
        $failed++;

        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
    }
}

function dependencyRejected(array $input): bool
{
    try {
        TaskDependencyValidator::validate($input);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

function throwsInvalid(callable $callback): bool
{
    try {
        $callback();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

echo "====================================" . PHP_EOL;
echo "TASKFLOW - COMMIT 15 DEPENDENCIES" . PHP_EOL;
echo "====================================" . PHP_EOL;

$valid = [
    'task_id' => 2,
    'depends_on_task_id' => 1
];

checkDependency(
    'Validator existent',
    fn(): bool =>
        class_exists(TaskDependencyValidator::class)
);

checkDependency(
    'Graph existent',
    fn(): bool =>
        class_exists(DependencyGraph::class)
);

checkDependency(
    'Service existent',
    fn(): bool =>
        class_exists(TaskDependencyService::class)
);

checkDependency(
    'Relatie valida',
    fn(): bool =>
        TaskDependencyValidator::validate($valid)
            ['task_id'] === 2
);

checkDependency(
    'ID sarcina zero respins',
    fn(): bool => dependencyRejected(
        ['task_id' => 0, 'depends_on_task_id' => 1]
    )
);

checkDependency(
    'ID dependent negativ respins',
    fn(): bool => dependencyRejected(
        ['task_id' => 2, 'depends_on_task_id' => -1]
    )
);

checkDependency(
    'Autodependenta respinsa',
    fn(): bool => dependencyRejected(
        ['task_id' => 1, 'depends_on_task_id' => 1]
    )
);

checkDependency(
    'ID text invalid respins',
    fn(): bool => dependencyRejected(
        ['task_id' => 'abc', 'depends_on_task_id' => 1]
    )
);

checkDependency(
    'ID lipsa respins',
    fn(): bool => dependencyRejected(
        ['task_id' => 2]
    )
);

$graph = new DependencyGraph();

$graph->add(2, 1);
$graph->add(3, 2);

checkDependency(
    'Prima dependenta adaugata',
    fn(): bool => $graph->has(2, 1)
);

checkDependency(
    'A doua dependenta adaugata',
    fn(): bool => $graph->has(3, 2)
);

checkDependency(
    'Dependenta inversa inexistenta',
    fn(): bool => !$graph->has(1, 2)
);

checkDependency(
    'Dependenta duplicata respinsa',
    fn(): bool => throwsInvalid(
        fn() => $graph->add(2, 1)
    )
);

checkDependency(
    'Ciclu direct respins',
    fn(): bool => throwsInvalid(
        fn() => $graph->add(1, 2)
    )
);

checkDependency(
    'Ciclu indirect respins',
    fn(): bool => throwsInvalid(
        fn() => $graph->add(1, 3)
    )
);

checkDependency(
    'Ordine corecta a sarcinilor',
    fn(): bool =>
        $graph->topologicalOrder() === [1, 2, 3]
);

checkDependency(
    'Sarcina independenta inclusa',
    fn(): bool =>
        $graph->topologicalOrder([4]) === [1, 2, 3, 4]
);

checkDependency(
    'Prerechizite sarcina 3',
    fn(): bool =>
        $graph->prerequisites(3) === [2]
);

checkDependency(
    'Stergere dependenta',
    fn(): bool =>
        $graph->remove(3, 2) === true
);

checkDependency(
    'Dependenta stearsa nu exista',
    fn(): bool =>
        !$graph->has(3, 2)
);

$service = new TaskDependencyService([
    ['task_id' => 3, 'depends_on_task_id' => 1],
    ['task_id' => 3, 'depends_on_task_id' => 2]
]);

checkDependency(
    'Doua dependente incarcate',
    fn(): bool =>
        count($service->allDependencies()) === 2
);

checkDependency(
    'Sarcina blocata fara prerechizite finalizate',
    fn(): bool =>
        !$service->canStart(3, [])
);

checkDependency(
    'Sarcina blocata partial',
    fn(): bool =>
        !$service->canStart(3, [1])
);

checkDependency(
    'Sarcina deblocata',
    fn(): bool =>
        $service->canStart(3, [1, 2])
);

checkDependency(
    'Lista sarcinilor blocante',
    fn(): bool =>
        $service->getBlockingTasks(3, [1]) === [2]
);

checkDependency(
    'Sarcina independenta poate incepe',
    fn(): bool =>
        $service->canStart(4, [])
);

checkDependency(
    'Ordinea de executie',
    fn(): bool =>
        $service->executionOrder() === [1, 2, 3]
);

checkDependency(
    'Adaugare dependenta prin Service',
    function () use ($service): bool {
        $result = $service->addDependency([
            'task_id' => 4,
            'depends_on_task_id' => 3
        ]);

        return $result['task_id'] === 4
            && $service->getDependencies(4) === [3];
    }
);

checkDependency(
    'Stergere dependenta prin Service',
    fn(): bool =>
        $service->removeDependency(4, 3)
);

checkDependency(
    'Graful accepta lista goala',
    fn(): bool =>
        (new DependencyGraph())->topologicalOrder() === []
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
