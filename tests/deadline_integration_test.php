<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Service\DeadlineDataService;
use TaskFlow\Service\DeadlineAnalyzer;

$passed = 0;
$failed = 0;

function verifyDeadlineIntegration(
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

function deadlineRequest(
    string $method,
    string $uri
): Request {
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri
        ]
    );
}

echo "TASKFLOW - COMMIT 17 INTEGRATION" . PHP_EOL;

try {
    Session::start();

    $users = new UserRepository();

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

    Session::set(
        'user_id',
        (int) $admin->getId()
    );

    Session::set(
        'last_activity',
        time()
    );

    $service = new DeadlineDataService();
    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    verifyDeadlineIntegration(
        '44 rute inregistrate',
        fn(): bool =>
            count($router->getRoutes()) === 44
    );

    verifyDeadlineIntegration(
        'Serviciu MySQL disponibil',
        fn(): bool =>
            class_exists(DeadlineDataService::class)
    );

    verifyDeadlineIntegration(
        'Schema MySQL compatibila',
        fn(): bool =>
            $service->checkSchema()
    );

    $tasks = $service->fetchTasks();

    verifyDeadlineIntegration(
        'Sarcini citite din MySQL',
        fn(): bool =>
            is_array($tasks)
    );

    verifyDeadlineIntegration(
        'Sarcini demonstrative existente',
        fn(): bool =>
            count($tasks) >= 1
    );

    verifyDeadlineIntegration(
        'Date normalizate',
        fn(): bool =>
            $tasks === []
            || (
                is_int($tasks[0]['id'])
                && is_int($tasks[0]['project_id'])
                && is_bool($tasks[0]['is_completed'])
            )
    );

    $analyzer = new DeadlineAnalyzer();
    $summary = $analyzer->summarize($tasks);

    verifyDeadlineIntegration(
        'Numar sarcini corect',
        fn(): bool =>
            $summary['total'] === count($tasks)
    );

    verifyDeadlineIntegration(
        'Categoriile acopera toate sarcinile',
        fn(): bool =>
            array_sum([
                $summary['overdue'],
                $summary['today'],
                $summary['soon'],
                $summary['upcoming'],
                $summary['no_deadline'],
                $summary['completed']
            ]) === count($tasks)
    );

    verifyDeadlineIntegration(
        'Alerte calculate',
        fn(): bool =>
            is_array($analyzer->alerts($tasks))
    );

    $report = $service->report();

    verifyDeadlineIntegration(
        'Raport MySQL generat',
        fn(): bool =>
            $report['summary']['total'] === count($tasks)
    );

    verifyDeadlineIntegration(
        'Filtru proiect functioneaza',
        function () use ($service, $tasks): bool {
            if ($tasks === []) {
                return false;
            }

            $projectId = $tasks[0]['project_id'];

            foreach (
                $service->fetchTasks($projectId) as $task
            ) {
                if ($task['project_id'] !== $projectId) {
                    return false;
                }
            }

            return true;
        }
    );

    verifyDeadlineIntegration(
        'Sablon alerte existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/deadlines/_alerts.php'
            )
    );

    verifyDeadlineIntegration(
        'Pagina Deadlines existenta',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/deadlines/index.php'
            )
    );

    verifyDeadlineIntegration(
        'Design CSS existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/deadlines.css'
            )
    );

    verifyDeadlineIntegration(
        'Design pagina existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/deadlines-page.css'
            )
    );

    verifyDeadlineIntegration(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                deadlineRequest('GET', '/deadlines')
            ) === null
    );

    $response = $router->dispatch(
        deadlineRequest('GET', '/deadlines')
    );

    verifyDeadlineIntegration(
        'Deadlines HTTP 200',
        fn(): bool =>
            $response->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Pagina contine formularul',
        fn(): bool =>
            str_contains(
                $response->getContent(),
                'name="warning_days"'
            )
    );

    verifyDeadlineIntegration(
        'Dashboard HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/dashboard')
            )->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Proiecte HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/projects')
            )->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Sarcini HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/tasks')
            )->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Kanban HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/kanban')
            )->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Pontaj HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/time')
            )->getStatusCode() === 200
    );

    verifyDeadlineIntegration(
        'Rapoarte HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineRequest('GET', '/reports')
            )->getStatusCode() === 200
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    verifyDeadlineIntegration(
        'Vizitator blocat',
        fn(): bool =>
            $gate->check(
                deadlineRequest('GET', '/deadlines')
            )?->getStatusCode() === 302
    );

    verifyDeadlineIntegration(
        'Login ramane public',
        fn(): bool =>
            $gate->check(
                deadlineRequest('GET', '/login')
            ) === null
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE INITIALIZARE] ';
    echo $error->getMessage() . PHP_EOL;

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
