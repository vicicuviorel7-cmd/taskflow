<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$tests = [
    'Verificare tehnica' =>
        'commit20_readiness_test.php',

    'Regresie Commit 18' =>
        'commit18_final_test.php',

    'Securitate Commit 19' =>
        'commit19_stage3_test.php'
];

$passed = 0;
$failed = 0;
$report = [];

$report[] = 'TASKFLOW - FINAL PROJECT TEST';
$report[] = 'PHP: ' . PHP_VERSION;
$report[] = 'Date: ' . date(DATE_ATOM);
$report[] = str_repeat('=', 55);

foreach ($tests as $name => $filename) {
    $path = __DIR__ . DIRECTORY_SEPARATOR .
        $filename;

    echo PHP_EOL;
    echo "========== $name ==========" . PHP_EOL;

    if (!is_file($path)) {
        echo "[LIPSESTE] $filename" . PHP_EOL;
        $report[] = "[LIPSESTE] $filename";
        $failed++;
        continue;
    }

    $command = escapeshellarg(PHP_BINARY)
        . ' ' . escapeshellarg($path)
        . ' 2>&1';

    $output = [];
    $exitCode = 1;

    exec($command, $output, $exitCode);

    foreach ($output as $line) {
        echo $line . PHP_EOL;
    }

    $ok = $exitCode === 0;

    echo ($ok ? '[SUITA OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    $report[] = ($ok ? '[OK] ' : '[EROARE] ')
        . $name;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

$report[] = str_repeat('=', 55);
$report[] = "Grupe reusite: $passed";
$report[] = "Grupe esuate: $failed";
$report[] = "Total grupe: " . count($tests);

echo PHP_EOL;
echo implode(
    PHP_EOL,
    array_slice($report, -3)
) . PHP_EOL;

$directory = $root . '/var/final-checks';

if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

file_put_contents(
    $directory . '/test-results.txt',
    implode(PHP_EOL, $report) . PHP_EOL
);

if ($failed === 0) {
    echo "TOATE GRUPELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
