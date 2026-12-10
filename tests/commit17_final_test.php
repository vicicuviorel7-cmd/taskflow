<?php
declare(strict_types=1);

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
    'deadline_visual_test.php'
];

$passed = 0;
$failed = 0;

echo "========================================" . PHP_EOL;
echo "TASKFLOW - TESTARE FINALA COMMIT 17" . PHP_EOL;
echo "========================================" . PHP_EOL;

foreach ($tests as $file) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;

    echo PHP_EOL;
    echo 'TEST: ' . $file . PHP_EOL;

    if (!is_file($path)) {
        echo '[LIPSESTE] ' . $file . PHP_EOL;
        $failed++;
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

    if ($exitCode === 0) {
        $passed++;
        echo '[SUITA OK] ' . $file . PHP_EOL;
    } else {
        $failed++;
        echo '[SUITA ESUATA] ' . $file . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========== REZULTAT FINAL ==========" . PHP_EOL;
echo "Suite reusite: $passed" . PHP_EOL;
echo "Suite esuate: $failed" . PHP_EOL;
echo "Total suite: " . count($tests) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE SUITELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
