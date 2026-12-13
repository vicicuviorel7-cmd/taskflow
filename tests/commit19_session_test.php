<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\SessionSecurityInspector;

$passed = 0;
$failed = 0;

function sessionCheck19(
    string $name,
    bool $ok
): void {
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

$http = SessionSecurityInspector::recommended(false);
$https = SessionSecurityInspector::recommended(true);

sessionCheck19(
    'Strict mode activ in politica',
    $http['session.use_strict_mode'] === '1'
);

sessionCheck19(
    'HttpOnly activ in politica',
    $http['session.cookie_httponly'] === '1'
);

sessionCheck19(
    'SameSite Lax',
    $http['session.cookie_samesite'] === 'Lax'
);

sessionCheck19(
    'Cookie only',
    $http['session.use_only_cookies'] === '1'
);

sessionCheck19(
    'URL session ID dezactivat',
    $http['session.use_trans_sid'] === '0'
);

sessionCheck19(
    'Secure cookie pe HTTPS',
    $https['session.cookie_secure'] === '1'
);

sessionCheck19(
    'HTTP local nu necesita Secure cookie',
    $http['session.cookie_secure'] === '0'
);

$result = SessionSecurityInspector::inspect(
    true,
    $https
);

sessionCheck19(
    'Configuratia recomandata validata',
    $result['passed'] === 6
    && $result['total'] === 6
);

$unsafe = $http;
$unsafe['session.cookie_httponly'] = '0';

$result = SessionSecurityInspector::inspect(
    false,
    $unsafe
);

sessionCheck19(
    'Configuratia nesigura este detectata',
    $result['passed'] === 5
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
