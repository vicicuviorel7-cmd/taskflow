<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$suites = [
    'Commit 19 - Security' =>
        'commit19_stage3_test.php',

    'Commit 18 - Regression' =>
        'commit18_final_test.php'
];

$passed = 0;
$failed = 0;
$report = [];

$report[] = 'TASKFLOW - COMMIT 19 FINAL TEST';
$report[] = 'PHP: ' . PHP_VERSION;
$report[] = 'Date: ' . date(DATE_ATOM);
$report[] = str_repeat('=', 50);

foreach ($suites as $name => $file) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;

    echo PHP_EOL;
    echo "========== $name ==========" . PHP_EOL;

    if (!is_file($path)) {
        echo "[LIPSESTE] $file" . PHP_EOL;

        $report[] = "[LIPSESTE] $file";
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
        echo "[SUITA OK] $name" . PHP_EOL;

        $report[] = "[OK] $name";
        $passed++;
    } else {
        echo "[SUITA ESUATA] $name" . PHP_EOL;

        $report[] = "[EROARE] $name";
        $failed++;
    }
}

$report[] = str_repeat('=', 50);
$report[] = "Grupe reusite: $passed";
$report[] = "Grupe esuate: $failed";
$report[] = "Total grupe: " . count($suites);

echo PHP_EOL;
echo implode(PHP_EOL, array_slice($report, -3));
echo PHP_EOL;

$directory = $root . '/var/security-reports';

if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

file_put_contents(
    $directory . '/commit19-final-results.txt',
    implode(PHP_EOL, $report) . PHP_EOL
);

if ($failed === 0) {
    echo "TOATE GRUPELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
