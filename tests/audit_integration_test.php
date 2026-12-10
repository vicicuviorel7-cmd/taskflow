<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Audit\AuditRepository;
use TaskFlow\Core\Router;
use TaskFlow\Database\Database;
use TaskFlow\Http\Request;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Security\Session;

$passed = 0;
$failed = 0;

function verifyAuditIntegration(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $ok = $callback() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($ok) {
            $passed++;
        } else {
            $failed++;
        }

    } catch (Throwable $error) {
        $failed++;

        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
    }
}

function auditHttpRequest(string $uri): Request
{
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => $uri
        ]
    );
}

echo "TASKFLOW - COMMIT 18 INTEGRATION" . PHP_EOL;

try {
    Session::start();

    $pdo = Database::getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'Conexiunea PDO nu exista.'
        );
    }

    if (
        $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
        !== 'mysql'
    ) {
        throw new RuntimeException(
            'Testul necesita MySQL sau MariaDB.'
        );
    }

    $tableStatement = $pdo->query(
        "SHOW TABLE STATUS LIKE 'audit_events'"
    );

    $tableInfo = $tableStatement->fetch(
        PDO::FETCH_ASSOC
    );

    if (
        !is_array($tableInfo)
        || strcasecmp(
            (string) ($tableInfo['Engine'] ?? ''),
            'InnoDB'
        ) !== 0
    ) {
        throw new RuntimeException(
            'Tabela audit_events trebuie sa fie InnoDB.'
        );
    }

    $users = new UserRepository($pdo);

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
            'Administratorul demonstrativ lipseste.'
        );
    }

    $adminId = (int) $admin->getId();

    Session::set('user_id', $adminId);
    Session::set('last_activity', time());

    $repository = new AuditRepository($pdo);

    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    verifyAuditIntegration(
        '44 rute inregistrate',
        fn(): bool =>
            count($router->getRoutes()) === 44
    );

    verifyAuditIntegration(
        'Tabela audit accesibila',
        fn(): bool =>
            $repository->count() >= 0
    );

    verifyAuditIntegration(
        'Lista evenimentelor disponibila',
        fn(): bool =>
            is_array($repository->recent())
    );

    verifyAuditIntegration(
        'Pagina Activity exista',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/activity/index.php'
            )
    );

    verifyAuditIntegration(
        'Design CSS existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/activity-page.css'
            )
    );

    verifyAuditIntegration(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                auditHttpRequest('/activity')
            ) === null
    );

    $before = $repository->count();

    if ($pdo->inTransaction()) {
        throw new RuntimeException(
            'Exista deja o tranzactie activa.'
        );
    }

    $pdo->beginTransaction();

    try {
        verifyAuditIntegration(
            'Tranzactie inceputa',
            fn(): bool =>
                $pdo->inTransaction()
        );

        $eventId = $repository->record([
            'action' => 'task.update',
            'outcome' => 'success',
            'actor_id' => $adminId,
            'entity_id' => 1,
            'occurred_at' =>
                '2026-12-10T12:00:00+00:00'
        ]);

        verifyAuditIntegration(
            'Eveniment inserat',
            fn(): bool =>
                $eventId > 0
        );

        verifyAuditIntegration(
            'Numar evenimente crescut',
            fn(): bool =>
                $repository->count() === $before + 1
        );

        $found = false;

        foreach (
            $repository->recent(500) as $event
        ) {
            if ($event['id'] === $eventId) {
                $found = true;

                break;
            }
        }

        verifyAuditIntegration(
            'Eveniment citit din MySQL',
            fn(): bool => $found
        );

        $filtered = $repository->recent(
            100,
            'task.update',
            $adminId,
            'success'
        );

        verifyAuditIntegration(
            'Filtre MySQL functionale',
            function () use ($filtered): bool {
                foreach ($filtered as $event) {
                    if (
                        $event['action'] !== 'task.update'
                        || $event['outcome'] !== 'success'
                    ) {
                        return false;
                    }
                }

                return true;
            }
        );

        $response = $router->dispatch(
            auditHttpRequest('/activity')
        );

        verifyAuditIntegration(
            'Activity HTTP 200',
            fn(): bool =>
                $response->getStatusCode() === 200
        );

        verifyAuditIntegration(
            'Pagina contine filtre',
            fn(): bool =>
                str_contains(
                    $response->getContent(),
                    'name="action"'
                )
        );

        verifyAuditIntegration(
            'Dashboard HTTP 200',
            fn(): bool =>
                $router->dispatch(
                    auditHttpRequest('/dashboard')
                )->getStatusCode() === 200
        );

        verifyAuditIntegration(
            'Sarcini HTTP 200',
            fn(): bool =>
                $router->dispatch(
                    auditHttpRequest('/tasks')
                )->getStatusCode() === 200
        );

        verifyAuditIntegration(
            'Pontaj HTTP 200',
            fn(): bool =>
                $router->dispatch(
                    auditHttpRequest('/time')
                )->getStatusCode() === 200
        );

        verifyAuditIntegration(
            'Rapoarte HTTP 200',
            fn(): bool =>
                $router->dispatch(
                    auditHttpRequest('/reports')
                )->getStatusCode() === 200
        );

        verifyAuditIntegration(
            'Deadlines HTTP 200',
            fn(): bool =>
                $router->dispatch(
                    auditHttpRequest('/deadlines')
                )->getStatusCode() === 200
        );

    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();

            echo "[INFO] ROLLBACK executat." . PHP_EOL;
        }
    }

    verifyAuditIntegration(
        'Tranzactie inchisa',
        fn(): bool =>
            !$pdo->inTransaction()
    );

    verifyAuditIntegration(
        'Datele initiale pastrate',
        fn(): bool =>
            $repository->count() === $before
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    verifyAuditIntegration(
        'Vizitator blocat',
        fn(): bool =>
            $gate->check(
                auditHttpRequest('/activity')
            )?->getStatusCode() === 302
    );

    verifyAuditIntegration(
        'Login public',
        fn(): bool =>
            $gate->check(
                auditHttpRequest('/login')
            ) === null
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE INITIALIZARE] ';
    echo $error->getMessage() . PHP_EOL;

    if (
        isset($pdo)
        && $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        try {
            $pdo->rollBack();

            echo "[INFO] ROLLBACK dupa eroare." .
                PHP_EOL;
        } catch (Throwable $rollbackError) {
            echo '[EROARE ROLLBACK] ' .
                $rollbackError->getMessage() .
                PHP_EOL;
        }
    }

} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::remove('user_id');
        Session::remove('last_activity');
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
