<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Service\DeadlineDataService;

echo "TASKFLOW - DIAGNOSTIC DEADLINES" . PHP_EOL;

try {
    $service = new DeadlineDataService();

    echo "[1] Verificare schema MySQL..." . PHP_EOL;

    $service->checkSchema();

    echo "[OK] Schema MySQL" . PHP_EOL;

    echo "[2] Citire sarcini..." . PHP_EOL;

    $tasks = $service->fetchTasks();

    echo "[OK] Sarcini citite: " .
        count($tasks) . PHP_EOL;

    echo "[3] Generare raport..." . PHP_EOL;

    $report = $service->report();

    echo "[OK] Raport generat: " .
        $report['summary']['total'] .
        " sarcini" . PHP_EOL;

    echo "TOATE VERIFICARILE AU TRECUT!" . PHP_EOL;

} catch (Throwable $error) {
    echo PHP_EOL;
    echo "[EROARE] " . $error->getMessage() . PHP_EOL;
    echo "Fisier: " . $error->getFile() . PHP_EOL;
    echo "Linia: " . $error->getLine() . PHP_EOL;
    exit(1);
}
