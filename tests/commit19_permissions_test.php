<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\ModuleAccessPolicy;

$cases = [
    ['admin', 'activity', true],
    ['member', 'activity', false],
    [null, 'activity', false],
    ['admin', 'deadlines', true],
    ['member', 'deadlines', false],
    [null, 'deadlines', false],
    ['admin', 'dashboard', true],
    ['member', 'dashboard', true],
    [null, 'dashboard', false],
    [null, 'login', true],
    ['admin', 'unknown', false],
    ['member', 'security-audit', false]
];

$passed = 0;
$failed = 0;

foreach ($cases as $index => $case) {
    [$role, $module, $expected] = $case;

    $actual = ModuleAccessPolicy::canAccess(
        $role,
        $module
    );

    $ok = $actual === $expected;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        'Caz ' . ($index + 1) .
        ': ' . ($role ?? 'guest') .
        ' / ' . $module . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
