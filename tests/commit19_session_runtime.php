<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\SessionSecurityInspector;

echo "TASKFLOW - SESSION RUNTIME AUDIT" . PHP_EOL;
echo "PHP: " . PHP_VERSION . PHP_EOL;
echo "SAPI: " . PHP_SAPI . PHP_EOL;

$settings = [
    'session.use_only_cookies',
    'session.use_strict_mode',
    'session.use_trans_sid',
    'session.cookie_httponly',
    'session.cookie_secure',
    'session.cookie_samesite'
];

$actual = [];

foreach ($settings as $setting) {
    $value = ini_get($setting);
    $actual[$setting] = $value === false
        ? ''
        : (string) $value;
}

$result = SessionSecurityInspector::inspect(
    false,
    $actual
);

foreach ($result['checks'] as $name => $check) {
    $status = $check['passed']
        ? '[OK]'
        : '[ATENTIE]';

    echo $status . ' ' . $name . PHP_EOL;

    echo '  Actual: ' .
        ($check['actual'] === '' ? '(gol)' : $check['actual']) .
        PHP_EOL;

    echo '  Recomandat: ' .
        $check['expected'] . PHP_EOL;
}

echo PHP_EOL;

echo 'Configurari conforme: ' .
    $result['passed'] . '/' .
    $result['total'] . PHP_EOL;

echo "NOTA: Acesta este mediul PHP CLI." . PHP_EOL;
echo "Serverul web poate avea alta configuratie." .
    PHP_EOL;

// Raport informativ, fara modificari.
$directory = dirname(__DIR__) .
    '/var/security-reports';

if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

$report = [
    'php_version' => PHP_VERSION,
    'sapi' => PHP_SAPI,
    'https_expected' => false,
    'settings' => $result
];

file_put_contents(
    $directory . '/session-audit.json',
    json_encode(
        $report,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    )
);

echo "[OK] Raportul a fost salvat." . PHP_EOL;
