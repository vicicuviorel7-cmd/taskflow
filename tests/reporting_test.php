<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Validation\ReportFilterValidator;
use TaskFlow\Service\ReportAggregator;
use TaskFlow\Service\CsvReportExporter;

$passed = 0;
$failed = 0;

function checkReport(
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

function invalidReport(
    array $input
): bool {
    try {
        ReportFilterValidator::validate($input);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$rows = [
    [
        'project_id' => 1,
        'task_id' => 1,
        'user_id' => 1,
        'work_date' => '2026-12-01',
        'minutes' => 120,
        'description' => 'Proiectare'
    ],
    [
        'project_id' => 1,
        'task_id' => 2,
        'user_id' => 2,
        'work_date' => '2026-12-01',
        'minutes' => 180,
        'description' => 'Implementare'
    ],
    [
        'project_id' => 2,
        'task_id' => 3,
        'user_id' => 1,
        'work_date' => '2026-12-02',
        'minutes' => 240,
        'description' => 'Testare'
    ],
    [
        'project_id' => 1,
        'task_id' => 2,
        'user_id' => 2,
        'work_date' => '2026-12-02',
        'minutes' => 60,
        'description' => '=SUM(1+1)'
    ]
];

$aggregator = new ReportAggregator();
$exporter = new CsvReportExporter();

$summary = $aggregator->summarize($rows);
$csv = $exporter->export($rows);

echo "====================================" . PHP_EOL;
echo "TASKFLOW - COMMIT 16 REPORT TESTS" . PHP_EOL;
echo "====================================" . PHP_EOL;

checkReport(
    'Validator exista',
    fn(): bool => class_exists(
        ReportFilterValidator::class
    )
);

checkReport(
    'Aggregator exista',
    fn(): bool => class_exists(
        ReportAggregator::class
    )
);

checkReport(
    'Exporter CSV exista',
    fn(): bool => class_exists(
        CsvReportExporter::class
    )
);

checkReport(
    'Filtre goale acceptate',
    fn(): bool =>
        ReportFilterValidator::validate([])
            ['project_id'] === null
);

checkReport(
    'Data valida acceptata',
    fn(): bool =>
        ReportFilterValidator::validate([
            'date_from' => '2026-12-01'
        ])['date_from'] === '2026-12-01'
);

checkReport(
    'Data invalida respinsa',
    fn(): bool => invalidReport([
        'date_from' => '2026-02-30'
    ])
);

checkReport(
    'Format data invalid respins',
    fn(): bool => invalidReport([
        'date_from' => '01/12/2026'
    ])
);

checkReport(
    'Interval invers respins',
    fn(): bool => invalidReport([
        'date_from' => '2026-12-31',
        'date_to' => '2026-12-01'
    ])
);

checkReport(
    'Proiect invalid respins',
    fn(): bool => invalidReport([
        'project_id' => 0
    ])
);

checkReport(
    'Utilizator invalid respins',
    fn(): bool => invalidReport([
        'user_id' => -2
    ])
);

checkReport(
    'Identificator text acceptat',
    fn(): bool =>
        ReportFilterValidator::validate([
            'project_id' => '2'
        ])['project_id'] === 2
);

checkReport(
    'Patru inregistrari',
    fn(): bool =>
        $summary['entry_count'] === 4
);

checkReport(
    'Total 600 minute',
    fn(): bool =>
        $summary['total_minutes'] === 600
);

checkReport(
    'Total 10 ore',
    fn(): bool =>
        $summary['total_hours'] === 10.0
);

checkReport(
    'Medie 150 minute',
    fn(): bool =>
        $summary['average_minutes'] === 150.0
);

checkReport(
    'Doua proiecte',
    fn(): bool =>
        $summary['project_count'] === 2
);

checkReport(
    'Doi utilizatori',
    fn(): bool =>
        $summary['user_count'] === 2
);

checkReport(
    'Proiect 1 - 360 minute',
    fn(): bool =>
        $summary['by_project'][1] === 360
);

checkReport(
    'Proiect 2 - 240 minute',
    fn(): bool =>
        $summary['by_project'][2] === 240
);

checkReport(
    'Utilizator 1 - 360 minute',
    fn(): bool =>
        $summary['by_user'][1] === 360
);

checkReport(
    'Prima zi - 300 minute',
    fn(): bool =>
        $summary['by_date']['2026-12-01'] === 300
);

checkReport(
    'Filtrare dupa proiect',
    fn(): bool =>
        count($aggregator->filter(
            $rows,
            ['project_id' => 1]
        )) === 3
);

checkReport(
    'Filtrare dupa utilizator',
    fn(): bool =>
        count($aggregator->filter(
            $rows,
            ['user_id' => 1]
        )) === 2
);

checkReport(
    'Filtrare dupa data',
    fn(): bool =>
        count($aggregator->filter(
            $rows,
            ['date_from' => '2026-12-02']
        )) === 2
);

checkReport(
    'Filtre combinate',
    fn(): bool =>
        count($aggregator->filter(
            $rows,
            [
                'project_id' => 1,
                'user_id' => 2,
                'date_to' => '2026-12-01'
            ]
        )) === 1
);

checkReport(
    'Raport construit',
    fn(): bool =>
        $aggregator->build(
            $rows,
            ['project_id' => 2]
        )['summary']['total_minutes'] === 240
);

checkReport(
    'Raport gol',
    fn(): bool =>
        $aggregator->summarize([])
            ['total_minutes'] === 0
);

checkReport(
    'CSV contine antetul',
    fn(): bool =>
        str_contains($csv, 'Proiect ID')
);

checkReport(
    'CSV contine datele',
    fn(): bool =>
        str_contains($csv, 'Proiectare')
);

checkReport(
    'CSV include UTF-8 BOM',
    fn(): bool =>
        str_starts_with($csv, "\xEF\xBB\xBF")
);

checkReport(
    'Protectie formula Excel',
    fn(): bool =>
        str_contains($csv, "'=SUM(1+1)")
);

checkReport(
    'CSV gol are antet',
    fn(): bool =>
        str_contains(
            $exporter->export([]),
            'Proiect ID'
        )
);

checkReport(
    'Nume fisier CSV',
    fn(): bool =>
        str_starts_with(
            $exporter->filename(),
            'taskflow-report-'
        )
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
