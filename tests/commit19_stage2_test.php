<?php
declare(strict_types=1);

$tests = [
    'commit19_security_test.php',
    'commit19_session_test.php',
    'commit19_password_test.php',
    'commit19_permissions_test.php',
    'commit19_headers_test.php'
];

$passed = 0;
$failed = 0;

echo "====================================" . PHP_EOL;
echo "TASKFLOW - COMMIT 19 TESTARE COMUNA" . PHP_EOL;
echo "====================================" . PHP_EOL;

foreach ($tests as $file) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;

    echo PHP_EOL . "TEST: $file" . PHP_EOL;

    if (!is_file($path)) {
        echo "[LIPSESTE] $file" . PHP_EOL;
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
        echo "[SUITA OK] $file" . PHP_EOL;
    } else {
        $failed++;
        echo "[SUITA ESUATA] $file" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========== REZULTAT ==========" . PHP_EOL;
echo "Suite reusite: $passed" . PHP_EOL;
echo "Suite esuate: $failed" . PHP_EOL;
echo "Total suite: " . count($tests) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE SUITELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
