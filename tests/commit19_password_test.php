<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\PasswordSecurityPolicy;

$passed = 0;
$failed = 0;

function passwordCheck19(
    string $name,
    bool $ok
): void {
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

$password = 'TaskFlow-Test-2026!';
$hash = PasswordSecurityPolicy::hash($password);

passwordCheck19(
    'Hash generat',
    $hash !== ''
);

passwordCheck19(
    'Parola nu este stocata direct',
    $hash !== $password
);

passwordCheck19(
    'Parola corecta este acceptata',
    PasswordSecurityPolicy::verify($password, $hash)
);

passwordCheck19(
    'Parola gresita este respinsa',
    !PasswordSecurityPolicy::verify(
        'Parola-Gresita!',
        $hash
    )
);

passwordCheck19(
    'Hash recunoscut de PHP',
    PasswordSecurityPolicy::isPasswordHash($hash)
);

passwordCheck19(
    'Hashul actual nu necesita actualizare',
    !PasswordSecurityPolicy::needsRehash($hash)
);

passwordCheck19(
    'Textul simplu nu este hash de parola',
    !PasswordSecurityPolicy::isPasswordHash($password)
);

$shortRejected = false;

try {
    PasswordSecurityPolicy::hash('123');
} catch (InvalidArgumentException) {
    $shortRejected = true;
}

passwordCheck19(
    'Parola prea scurta este respinsa',
    $shortRejected
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
