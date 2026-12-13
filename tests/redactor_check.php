<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\SensitiveDataRedactor;

$data = [
    'action' => 'auth.login',
    'user_id' => 1,
    'password' => 'secret123',
    'csrf_token' => 'abcdef'
];

$result = SensitiveDataRedactor::clean($data);

echo "TASKFLOW - TEST PROTECTIE DATE" . PHP_EOL;

print_r($result);

if (
    $result['password'] === '[REDACTED]'
    && $result['csrf_token'] === '[REDACTED]'
) {
    echo "[OK] Datele sensibile sunt protejate!" . PHP_EOL;
} else {
    echo "[EROARE] Protectia nu functioneaza!" . PHP_EOL;
    exit(1);
}
