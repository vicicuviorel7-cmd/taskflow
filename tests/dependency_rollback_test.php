<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;
use TaskFlow\Domain\DependencyGraph;
use TaskFlow\Service\TaskDependencyManagementService;

$passed = 0;
$failed = 0;

function verifyRollback(string $name, bool $ok): void
{
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ')
        . $name . PHP_EOL;

    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "TASKFLOW - DEPENDENCY ROLLBACK TEST" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Conexiune PDO invalida.');
    }

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('Este necesar MySQL/MariaDB.');
    }

    foreach (['projects', 'tasks', 'task_dependencies'] as $table) {
        $stmt = $pdo->query(
            "SHOW TABLE STATUS LIKE '" . $table . "'"
        );

        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !is_array($info)
            || strcasecmp((string) ($info['Engine'] ?? ''), 'InnoDB') !== 0
        ) {
            throw new RuntimeException(
                'Tabela ' . $table . ' trebuie sa fie InnoDB.'
            );
        }
    }

    $service = new TaskDependencyManagementService($pdo);

    $tasks = $service->listTasks();
    $relations = $service->listDependencies();

    $candidate = null;

    foreach ($tasks as $first) {
        foreach ($tasks as $second) {
            $a = (int) $first['id'];
            $b = (int) $second['id'];

            if (
                $a === $b
                || (int) $first['project_id']
                    !== (int) $second['project_id']
            ) {
                continue;
            }

            try {
                $graph = new DependencyGraph($relations);
                $graph->add($a, $b);

                $candidate = [
                    'task_id' => $a,
                    'depends_on_task_id' => $b
                ];

                break 2;
            } catch (InvalidArgumentException) {
                // Pereche deja existenta sau dependenta circulara.
            }
        }
    }

    if ($candidate === null) {
        throw new RuntimeException(
            'Nu exista o pereche sigura pentru test.'
        );
    }

    $before = $service->countDependencies();

    if ($pdo->inTransaction()) {
        throw new RuntimeException(
            'Exista deja o tranzactie activa.'
        );
    }

    $pdo->beginTransaction();

    try {
        verifyRollback(
            'Tranzactie pornita',
            $pdo->inTransaction()
        );

        $service->add($candidate);

        verifyRollback(
            'Dependenta adaugata',
            $service->countDependencies() === $before + 1
        );

        $found = false;

        foreach ($service->listDependencies() as $relation) {
            if ($relation === $candidate) {
                $found = true;
                break;
            }
        }

        verifyRollback(
            'Dependenta poate fi citita',
            $found
        );

        $deleted = $service->remove($candidate);

        verifyRollback(
            'Dependenta eliminata',
            $deleted
        );

        verifyRollback(
            'Numarul initial restaurat',
            $service->countDependencies() === $before
        );

    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            echo "[INFO] ROLLBACK executat." . PHP_EOL;
        }
    }

    verifyRollback(
        'Tranzactie inchisa',
        !$pdo->inTransaction()
    );

    verifyRollback(
        'Datele initiale pastrate',
        $service->countDependencies() === $before
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE] ' . $error->getMessage() . PHP_EOL;

    if (
        isset($pdo)
        && $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        try {
            $pdo->rollBack();
            echo "[INFO] ROLLBACK dupa eroare." . PHP_EOL;
        } catch (Throwable $rollbackError) {
            echo '[EROARE ROLLBACK] '
                . $rollbackError->getMessage() . PHP_EOL;
        }
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
