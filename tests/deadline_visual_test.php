<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Service\DeadlineAnalyzer;

$passed = 0;
$failed = 0;

function verifyDeadlineVisual(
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

$analyzer = new DeadlineAnalyzer(
    new DateTimeImmutable('2026-12-10'),
    3
);

$base = [
    'id' => 1,
    'project_id' => 1,
    'title' => 'Sarcina demonstrativa',
    'priority' => 'medium',
    'due_date' => '2026-12-10',
    'is_completed' => false
];

$overdue = array_replace(
    $base,
    ['due_date' => '2026-12-09']
);

$today = $base;

$soon = array_replace(
    $base,
    ['due_date' => '2026-12-13']
);

$future = array_replace(
    $base,
    ['due_date' => '2026-12-14']
);

$done = array_replace(
    $base,
    [
        'due_date' => '2026-12-01',
        'is_completed' => true
    ]
);

$withoutDate = array_replace(
    $base,
    ['due_date' => null]
);

echo "TASKFLOW - DEADLINE VISUAL TEST" . PHP_EOL;

verifyDeadlineVisual(
    'Termen depasit',
    fn(): bool =>
        $analyzer->analyze($overdue)['status']
            === 'overdue'
);

verifyDeadlineVisual(
    'Termen astazi',
    fn(): bool =>
        $analyzer->analyze($today)['status']
            === 'today'
);

verifyDeadlineVisual(
    'Termen in trei zile',
    fn(): bool =>
        $analyzer->analyze($soon)['status']
            === 'soon'
);

verifyDeadlineVisual(
    'Termen peste interval',
    fn(): bool =>
        $analyzer->analyze($future)['status']
            === 'upcoming'
);

verifyDeadlineVisual(
    'Finalizata nu este intarziata',
    fn(): bool =>
        $analyzer->analyze($done)['status']
            === 'completed'
);

verifyDeadlineVisual(
    'Data optionala acceptata',
    fn(): bool =>
        $analyzer->analyze($withoutDate)['status']
            === 'no_deadline'
);

verifyDeadlineVisual(
    'Limita intervalului corecta',
    fn(): bool =>
        $analyzer->analyze($soon)['days_remaining']
            === 3
);

verifyDeadlineVisual(
    'Diferenta dintre luni',
    function (): bool {
        $calendar = new DeadlineAnalyzer(
            new DateTimeImmutable('2026-12-31')
        );

        return $calendar->analyze([
            'id' => 2,
            'project_id' => 1,
            'title' => 'Sarcina de ianuarie',
            'priority' => 'high',
            'due_date' => '2027-01-02',
            'is_completed' => false
        ])['days_remaining'] === 2;
    }
);

verifyDeadlineVisual(
    'Legenda PHP exista',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/templates/deadlines/_legend.php'
        )
);

verifyDeadlineVisual(
    'Legenda CSS exista',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/public/assets/css/deadline-legend.css'
        )
);

verifyDeadlineVisual(
    'Buton CSS exista',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/public/assets/css/deadline-shortcut.css'
        )
);

verifyDeadlineVisual(
    'Legenda HTML se afiseaza',
    function (): bool {
        ob_start();

        try {
            require dirname(__DIR__) .
                '/templates/deadlines/_legend.php';

            $html = ob_get_clean();

        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return is_string($html)
            && str_contains($html, 'Intarziata')
            && str_contains($html, 'Finalizata');
    }
);

$dangerous = array_replace($base, [
    'title' => '<script>alert(1)</script>'
]);

verifyDeadlineVisual(
    'Titlul HTML periculos este escapat',
    function () use (
        $analyzer,
        $dangerous
    ): bool {
        $deadlineItems = $analyzer->alerts([
            $dangerous
        ]);

        $deadlineSummary = $analyzer->summarize([
            $dangerous
        ]);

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
            && str_contains(
                $html,
                '&lt;script&gt;'
            );
    }
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
