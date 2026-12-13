<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$files = [
    'README_FINAL.md',
    'docs/commit20_final_report.md',
    'tests/commit20_readiness_test.php',
    'tests/commit20_final_test.php',
    'tests/commit20_portability_test.php',
    'tests/commit20_database_check.php'
];

$passed = 0;
$failed = 0;

echo "TASKFLOW - VERIFICARE FINALA PROIECT" . PHP_EOL;

foreach ($files as $file) {
    $path = $root . '/' . $file;

    $ok = is_file($path)
        && filesize($path) > 0;

    echo ($ok ? '[OK] ' : '[EROARE] ');
    echo $file . PHP_EOL;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

echo PHP_EOL;
echo "Verificari reusite: $passed" . PHP_EOL;
echo "Verificari esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
