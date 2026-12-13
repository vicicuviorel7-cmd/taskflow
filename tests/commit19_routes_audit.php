<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$routesFile = $root . '/config/routes.php';

echo "TASKFLOW - ROUTES SECURITY AUDIT" .
    PHP_EOL;

if (!is_file($routesFile)) {
    echo "[EROARE] routes.php lipseste." .
        PHP_EOL;
    exit(1);
}

$content = file_get_contents($routesFile);

if ($content === false) {
    echo "[EROARE] Nu pot citi routes.php." .
        PHP_EOL;
    exit(1);
}

$checks = [
    'Login' => "'/login'",
    'Dashboard' => "'/dashboard'",
    'Projects' => "'/projects'",
    'Tasks' => "'/tasks'",
    'Deadlines' => "'/deadlines'",
    'Activity Log' => "'/activity'"
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $path) {
    $ok = str_contains($content, $path);

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

$activityMatches = preg_match_all(
    '~\$router->get\s*\(\s*[\'"]/activity[\'"]~',
    $content
);

$activityOnce = $activityMatches === 1;

echo ($activityOnce ? '[OK] ' : '[EROARE] ') .
    'Ruta GET Activity este unica' .
    PHP_EOL;

$activityOnce ? $passed++ : $failed++;

$protectedActivity = preg_match(
    '~\$router->get\s*\(\s*[\'"]/activity[\'"]\s*,\s*\$protected\s*\(~s',
    $content
) === 1;

echo ($protectedActivity ? '[OK] ' : '[EROARE] ') .
    'Activity foloseste ruta protejata' .
    PHP_EOL;

$protectedActivity ? $passed++ : $failed++;

echo PHP_EOL;
echo "Verificari reusite: $passed" . PHP_EOL;
echo "Verificari esuate: $failed" . PHP_EOL;

echo "NOTA: Testul verifica declararea rutelor, " .
    "nu toate deciziile de autorizare." .
    PHP_EOL;

exit($failed === 0 ? 0 : 1);
