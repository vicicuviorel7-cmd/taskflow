<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Database\Database;
use TaskFlow\Entity\Task;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Service\TaskManagementService;

$passed = 0;
$failed = 0;

function verifyTaskCrud(
    string $name,
    bool $result
): void {
    global $passed, $failed;

    echo ($result ? '[OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "TASKFLOW - TASK CRUD TRANSACTION TESTS" . PHP_EOL;

try {
    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'Conexiunea PDO nu este disponibila.'
        );
    }

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException(
            'Testul necesita MySQL/MariaDB cu InnoDB.'
        );
    }

    $table = $pdo->query(
        "SHOW TABLE STATUS LIKE 'tasks'"
    )->fetch(PDO::FETCH_ASSOC);

    if (
        !is_array($table)
        || strcasecmp(
            (string) ($table['Engine'] ?? ''),
            'InnoDB'
        ) !== 0
    ) {
        throw new RuntimeException(
            'Tabela tasks nu este confirmata ca InnoDB.'
        );
    }

    $users = new UserRepository($pdo);
    $projects = new ProjectRepository($pdo);
    $statuses = new TaskStatusRepository($pdo);
    $tasks = new TaskRepository($pdo);

    $admin = $users->findByEmail(
        'viorel@example.test'
    );

    if (
        $admin === null
        || $admin->getId() === null
        || !$users->hasRole(
            (int) $admin->getId(),
            'admin'
        )
    ) {
        throw new RuntimeException(
            'Contul administrator nu este configurat.'
        );
    }

    $projectList = $projects->findAll();
    $statusList = $statuses->findOrdered();

    $project = $projectList[0] ?? null;
    $status = $statusList[0] ?? null;

    if ($project === null || $status === null) {
        throw new RuntimeException(
            'Lipsesc proiectele sau statusurile.'
        );
    }

    $userId = (int) $admin->getId();
    $projectId = (int) $project->getId();
    $statusId = (int) $status->getId();

    // Repository-urile injectate folosesc acelasi PDO.
    $service = new TaskManagementService(
        $tasks,
        $projects,
        $statuses,
        $users
    );

    $originalCount = $tasks->count();

    $input = [
        'project_id' => $projectId,
        'assigned_to' => null,
        'status_id' => $statusId,
        'title' => 'TASKFLOW CRUD TEST TEMPORAR',
        'description' => 'Sarcina pentru testare',
        'priority' => 'medium',
        'estimated_hours' => 4.5,
        'duration_days' => 2,
        'position' => 0
    ];

    if ($pdo->inTransaction()) {
        throw new RuntimeException(
            'Exista deja o tranzactie activa.'
        );
    }

    if (!$pdo->beginTransaction()) {
        throw new RuntimeException(
            'Tranzactia nu a putut fi pornita.'
        );
    }

    try {
        verifyTaskCrud(
            'Tranzactie pornita',
            $pdo->inTransaction()
        );

        $taskId = $service->create(
            $userId,
            $input
        );

        verifyTaskCrud(
            'Creare sarcina',
            $taskId > 0
        );

        $created = $tasks->findById($taskId);

        verifyTaskCrud(
            'Citire sarcina',
            $created instanceof Task
        );

        verifyTaskCrud(
            'Titlu initial corect',
            $created instanceof Task
            && $created->getTitle()
                === $input['title']
        );

        verifyTaskCrud(
            'Proiect asociat corect',
            $created instanceof Task
            && $created->getProjectId() === $projectId
        );

        verifyTaskCrud(
            'Numar sarcini crescut',
            $tasks->count() === $originalCount + 1
        );

        $input['title'] = 'TASKFLOW CRUD TEST MODIFICAT';
        $input['description'] = 'Descriere actualizata';
        $input['priority'] = 'high';
        $input['estimated_hours'] = 8;

        $updated = $service->update(
            $userId,
            $taskId,
            $input
        );

        verifyTaskCrud(
            'Actualizare sarcina',
            $updated
        );

        $modified = $tasks->findById($taskId);

        verifyTaskCrud(
            'Titlu modificat',
            $modified instanceof Task
            && $modified->getTitle()
                === 'TASKFLOW CRUD TEST MODIFICAT'
        );

        verifyTaskCrud(
            'Prioritate modificata',
            $modified instanceof Task
            && $modified->getPriority() === 'high'
        );

        verifyTaskCrud(
            'Permisiune editare',
            $service->findForEdit(
                $userId,
                $taskId
            ) instanceof Task
        );

        $deleted = $service->delete(
            $userId,
            $taskId
        );

        verifyTaskCrud(
            'Stergere sarcina',
            $deleted
        );

        verifyTaskCrud(
            'Sarcina stearsa',
            $tasks->findById($taskId) === null
        );

    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            echo "[INFO] ROLLBACK executat." . PHP_EOL;
        }
    }

    verifyTaskCrud(
        'Tranzactie inchisa',
        !$pdo->inTransaction()
    );

    verifyTaskCrud(
        'Numar initial de sarcini pastrat',
        $tasks->count() === $originalCount
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE] ';
    echo $error->getMessage() . PHP_EOL;

    if (isset($pdo) && $pdo instanceof PDO) {
        if ($pdo->inTransaction()) {
            try {
                $pdo->rollBack();
                echo "[INFO] ROLLBACK executat dupa eroare."
                    . PHP_EOL;
            } catch (Throwable $rollbackError) {
                echo '[EROARE ROLLBACK] ';
                echo $rollbackError->getMessage() . PHP_EOL;
            }
        }
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total verificari: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
