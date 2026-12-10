<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$tests = [
    'mvc_test.php',
    'auth_test.php',
    'auth_routes_test.php',
    'security_test.php',
    'security_integration_test.php',

    'project_management_test.php',
    'project_routes_test.php',
    'project_crud_transaction_test.php',

    'task_management_test.php',
    'task_routes_test.php',
    'task_crud_transaction_test.php',

    'time_tracking_test.php',
    'time_schema_check.php',
    'time_entry_integration_test.php',
    'time_entry_rollback_test.php',

    'task_dependency_test.php',
    'dependency_schema_check.php',
    'dependency_integration_test.php',
    'dependency_rules_test.php',
    'dependency_rollback_test.php',

    'reporting_test.php',
    'report_integration_test.php',
    'report_security_test.php',

    'deadline_test.php',
    'deadline_schema_check.php',
    'deadline_integration_test.php',
    'deadline_security_test.php',
    'deadline_visual_test.php',

    'audit_test.php',
    'audit_integration_test.php',
    'audit_security_test.php',
    'audit_trigger_test.php'
];

$passed = 0;
$failed = 0;
$missing = 0;
$report = [];

$report[] = 'TASKFLOW - COMMIT 18 FINAL TEST';
$report[] = 'PHP: ' . PHP_VERSION;
$report[] = 'Date: ' . date(DATE_ATOM);
$report[] = str_repeat('=', 55);

foreach ($tests as $file) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;

    echo PHP_EOL . 'TEST: ' . $file . PHP_EOL;

    if (!is_file($path)) {
        echo '[LIPSESTE]' . PHP_EOL;
        $missing++;
        $report[] = '[LIPSESTE] ' . $file;
        continue;
    }

    $command = escapeshellarg(PHP_BINARY)
        . ' '
        . escapeshellarg($path)
        . ' 2>&1';

    $output = [];
    $exitCode = 1;

    exec($command, $output, $exitCode);

    foreach ($output as $line) {
        echo $line . PHP_EOL;
    }

    $status = $exitCode === 0
        ? '[OK]'
        : '[EROARE]';

    echo $status . ' ' . $file . PHP_EOL;

    $report[] = $status . ' ' . $file;

    if ($exitCode === 0) {
        $passed++;
    } else {
        $failed++;
    }
}

$report[] = str_repeat('=', 55);
$report[] = 'Suite reusite: ' . $passed;
$report[] = 'Suite esuate: ' . $failed;
$report[] = 'Suite lipsa: ' . $missing;
$report[] = 'Total asteptat: ' . count($tests);

echo PHP_EOL;
echo implode(PHP_EOL, array_slice($report, -4));
echo PHP_EOL;

$directory = $root . '/var';

if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

file_put_contents(
    $directory . '/commit18-test-results.txt',
    implode(PHP_EOL, $report) . PHP_EOL
);

if ($failed === 0 && $missing === 0) {
    echo "TOATE SUITELE AU TRECUT!" . PHP_EOL;
    exit(0);
}

echo "VERIFICA ERORILE INAINTE DE COMMIT." . PHP_EOL;
exit(1);
