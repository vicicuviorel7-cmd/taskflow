<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Validation\DeadlineValidator;
use TaskFlow\Service\DeadlineAnalyzer;

$passed = 0;
$failed = 0;

function checkDeadline(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $ok = $callback() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($ok) {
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

function deadlineRejected(array $input): bool
{
    try {
        DeadlineValidator::validate($input);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$today = new DateTimeImmutable('2026-12-10');

$analyzer = new DeadlineAnalyzer($today, 3);

$base = [
    'id' => 1,
    'project_id' => 1,
    'title' => 'Sarcina demonstrativa',
    'priority' => 'medium',
    'due_date' => '2026-12-10',
    'is_completed' => false
];

$tasks = [
    array_replace($base, [
        'id' => 1,
        'title' => 'Sarcina intarziata',
        'due_date' => '2026-12-08'
    ]),
    array_replace($base, [
        'id' => 2,
        'title' => 'Sarcina de astazi'
    ]),
    array_replace($base, [
        'id' => 3,
        'title' => 'Sarcina apropiata',
        'due_date' => '2026-12-13',
        'priority' => 'high'
    ]),
    array_replace($base, [
        'id' => 4,
        'title' => 'Sarcina viitoare',
        'due_date' => '2026-12-20'
    ]),
    array_replace($base, [
        'id' => 5,
        'title' => 'Sarcina fara termen',
        'due_date' => null
    ]),
    array_replace($base, [
        'id' => 6,
        'title' => 'Sarcina finalizata',
        'due_date' => '2026-12-01',
        'is_completed' => true
    ])
];

echo "===================================" . PHP_EOL;
echo "TASKFLOW - COMMIT 17 DEADLINE TESTS" . PHP_EOL;
echo "===================================" . PHP_EOL;

checkDeadline(
    'Validator exista',
    fn(): bool =>
        class_exists(DeadlineValidator::class)
);

checkDeadline(
    'Analyzer exista',
    fn(): bool =>
        class_exists(DeadlineAnalyzer::class)
);

checkDeadline(
    'Date valide',
    fn(): bool =>
        DeadlineValidator::validate($base)['id'] === 1
);

checkDeadline(
    'ID invalid respins',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, ['id' => 0])
        )
);

checkDeadline(
    'Proiect invalid respins',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, ['project_id' => -1])
        )
);

checkDeadline(
    'Titlu gol respins',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, ['title' => ''])
        )
);

checkDeadline(
    'Titlu lung respins',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, [
                'title' => str_repeat('A', 151)
            ])
        )
);

checkDeadline(
    'Prioritate invalida respinsa',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, [
                'priority' => 'extreme'
            ])
        )
);

checkDeadline(
    'Prioritate urgent acceptata',
    fn(): bool =>
        DeadlineValidator::validate(
            array_replace($base, [
                'priority' => 'urgent'
            ])
        )['priority'] === 'urgent'
);

checkDeadline(
    'Data invalida respinsa',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, [
                'due_date' => '2026-02-30'
            ])
        )
);

checkDeadline(
    'Data optionala',
    fn(): bool =>
        DeadlineValidator::validate(
            array_replace($base, [
                'due_date' => null
            ])
        )['due_date'] === null
);

checkDeadline(
    'Finalizare invalida respinsa',
    fn(): bool =>
        deadlineRejected(
            array_replace($base, [
                'is_completed' => 'yes'
            ])
        )
);

checkDeadline(
    'Intarziere detectata',
    fn(): bool =>
        $analyzer->analyze($tasks[0])['status']
            === 'overdue'
);

checkDeadline(
    'Intarziere doua zile',
    fn(): bool =>
        $analyzer->analyze($tasks[0])
            ['days_remaining'] === -2
);

checkDeadline(
    'Scadenta astazi',
    fn(): bool =>
        $analyzer->analyze($tasks[1])['status']
            === 'today'
);

checkDeadline(
    'Scadenta in trei zile',
    fn(): bool =>
        $analyzer->analyze($tasks[2])['status']
            === 'soon'
);

checkDeadline(
    'Sarcina viitoare',
    fn(): bool =>
        $analyzer->analyze($tasks[3])['status']
            === 'upcoming'
);

checkDeadline(
    'Sarcina fara termen',
    fn(): bool =>
        $analyzer->analyze($tasks[4])['status']
            === 'no_deadline'
);

checkDeadline(
    'Sarcina finalizata',
    fn(): bool =>
        $analyzer->analyze($tasks[5])['status']
            === 'completed'
);

$summary = $analyzer->summarize($tasks);

checkDeadline(
    'Total sase sarcini',
    fn(): bool =>
        $summary['total'] === 6
);

checkDeadline(
    'O sarcina intarziata',
    fn(): bool =>
        $summary['overdue'] === 1
);

checkDeadline(
    'O sarcina astazi',
    fn(): bool =>
        $summary['today'] === 1
);

checkDeadline(
    'O sarcina apropiata',
    fn(): bool =>
        $summary['soon'] === 1
);

checkDeadline(
    'Trei alerte importante',
    fn(): bool =>
        count($analyzer->alerts($tasks)) === 3
);

checkDeadline(
    'Intarziata apare prima',
    fn(): bool =>
        $analyzer->analyzeAll($tasks)[0]['id'] === 1
);

checkDeadline(
    'Finalizata apare ultima',
    fn(): bool =>
        $analyzer->analyzeAll($tasks)[5]['id'] === 6
);

checkDeadline(
    'Lista goala acceptata',
    fn(): bool =>
        $analyzer->summarize([])['total'] === 0
);

checkDeadline(
    'Design CSS existent',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/public/assets/css/deadlines.css'
        )
);

checkDeadline(
    'Sablon HTML existent',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/templates/deadlines/_alerts.php'
        )
);

checkDeadline(
    'Sablonul afiseaza alertele',
    function () use (
        $analyzer,
        $tasks,
        $summary
    ): bool {
        $deadlineItems = $analyzer->alerts($tasks);
        $deadlineSummary = $summary;

        ob_start();

        try {
            require dirname(__DIR__) .
                '/templates/deadlines/_alerts.php';

            $html = ob_get_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return is_string($html)
            && str_contains($html, 'Sarcina intarziata')
            && str_contains($html, 'Sarcina de astazi')
            && str_contains($html, 'Sarcina apropiata');
    }
);

checkDeadline(
    'HTML protejat contra XSS',
    function () use ($analyzer, $base): bool {
        $dangerous = array_replace($base, [
            'title' => '<script>alert(1)</script>'
        ]);

        $deadlineItems = $analyzer->alerts([$dangerous]);
        $deadlineSummary = $analyzer->summarize([$dangerous]);

        ob_start();

        try {
            require dirname(__DIR__) .
                '/templates/deadlines/_alerts.php';

            $html = ob_get_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return is_string($html)
            && !str_contains($html, '<script>')
            && str_contains($html, '&lt;script&gt;');
    }
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
