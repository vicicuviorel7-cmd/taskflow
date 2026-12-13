<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$passed = 0;
$failed = 0;

function portabilityCheck(
    string $name,
    bool $ok
): void {
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "TASKFLOW - PORTABILITY TEST" . PHP_EOL;

$required = [
    'Composer' => 'composer.json',
    'Router' => 'router.php',
    'Front Controller' => 'public/index.php',
    'Rute' => 'config/routes.php',
    'README final' => 'README_FINAL.md',
    'Raport final' => 'docs/commit20_final_report.md',
    'Migrare audit' => 'scripts/commit18_migrate.php',
    'Instalare triggere' =>
        'scripts/commit18_install_triggers.php'
];

foreach ($required as $name => $relativePath) {
    portabilityCheck(
        $name,
        is_file($root . '/' . $relativePath)
    );
}

$directories = [
    'Cod PHP' => 'src',
    'Sabloane' => 'templates',
    'Teste' => 'tests',
    'Documentatie' => 'docs'
];

foreach ($directories as $name => $relativePath) {
    portabilityCheck(
        $name,
        is_dir($root . '/' . $relativePath)
    );
}

portabilityCheck(
    'PHP 8.5+',
    PHP_VERSION_ID >= 80500
);

portabilityCheck(
    'PDO MySQL disponibil',
    in_array(
        'mysql',
        PDO::getAvailableDrivers(),
        true
    )
);

portabilityCheck(
    'JSON disponibil',
    extension_loaded('json')
);

portabilityCheck(
    'Autoload Composer local',
    is_file($root . '/vendor/autoload.php')
);

echo PHP_EOL;
echo "Verificari reusite: $passed" . PHP_EOL;
echo "Verificari esuate: $failed" . PHP_EOL;
echo "Total verificari: " . ($passed + $failed) . PHP_EOL;

echo PHP_EOL;
echo "NOTA: Acest test verifica mediul si" . PHP_EOL;
echo "structura locala. Nu reproduce instalarea" . PHP_EOL;
echo "si nu verifica importul schemei MySQL." . PHP_EOL;

exit($failed === 0 ? 0 : 1);
