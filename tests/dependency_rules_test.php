<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Domain\DependencyGraph;
use TaskFlow\Service\TaskDependencyManagementService;

$passed = 0;
$failed = 0;

function checkRule(
    string $name,
    callable $test
): void {
    global $passed, $failed;

    try {
        $ok = $test() === true;
        echo ($ok ? '[OK] ' : '[EROARE] ');
        $ok ? $passed++ : $failed++;
        echo $name . PHP_EOL;
    } catch (Throwable $error) {
        $failed++;
        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
    }
}

function expectInvalid(callable $test): bool
{
    try {
        $test();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

echo "TASKFLOW - DEPENDENCY RULES" . PHP_EOL;

$graph = new DependencyGraph();

$graph->add(2, 1);
$graph->add(3, 2);

checkRule(
    'Ciclu direct blocat',
    fn(): bool => expectInvalid(
        fn() => $graph->add(1, 2)
    )
);

checkRule(
    'Ciclu indirect blocat',
    fn(): bool => expectInvalid(
        fn() => $graph->add(1, 3)
    )
);

checkRule(
    'Autodependenta blocata',
    fn(): bool => expectInvalid(
        fn() => $graph->add(1, 1)
    )
);

checkRule(
    'Relatie duplicata blocata',
    fn(): bool => expectInvalid(
        fn() => $graph->add(2, 1)
    )
);

checkRule(
    'Ordine corecta',
    fn(): bool =>
        $graph->topologicalOrder() === [1, 2, 3]
);

$service = new TaskDependencyManagementService();

$tasks = $service->listTasks();
$relations = $service->listDependencies();

checkRule(
    'Sarcini citite din MySQL',
    fn(): bool => count($tasks) >= 2
);

checkRule(
    'Dependente citite din MySQL',
    fn(): bool => is_array($relations)
);

checkRule(
    'Relatii fara autodependente',
    function () use ($relations): bool {
        foreach ($relations as $relation) {
            if (
                $relation['task_id']
                === $relation['depends_on_task_id']
            ) {
                return false;
            }
        }

        return true;
    }
);

checkRule(
    'Dependente in acelasi proiect',
    function () use ($tasks, $relations): bool {
        $projects = [];

        foreach ($tasks as $task) {
            $projects[(int) $task['id']] =
                (int) $task['project_id'];
        }

        foreach ($relations as $relation) {
            $a = $projects[$relation['task_id']] ?? null;
            $b = $projects[$relation['depends_on_task_id']] ?? null;

            if ($a === null || $b === null || $a !== $b) {
                return false;
            }
        }

        return true;
    }
);

checkRule(
    'Graful existent fara cicluri',
    fn(): bool =>
        count(
            (new DependencyGraph($relations))->all()
        ) === count($relations)
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
