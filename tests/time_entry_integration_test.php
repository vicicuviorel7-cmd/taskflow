<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Service\TimeEntryManagementService;

ob_start();

$passed = 0;
$failed = 0;

function testTimeIntegration(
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
        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
        $failed++;
    }
}

function timeRequest(
    string $method,
    string $path,
    array $body = []
): Request {
    return new Request(
        [],
        $body,
        [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $path
        ]
    );
}

Session::start();

$users = new UserRepository();
$admin = $users->findByEmail('viorel@example.test');

if (
    $admin === null
    || $admin->getId() === null
    || !$users->hasRole(
        (int) $admin->getId(),
        'admin'
    )
) {
    echo "[EROARE] Administratorul lipseste.\n";
    exit(1);
}

Session::set('user_id', (int) $admin->getId());
Session::set('last_activity', time());

$router = new Router();

require dirname(__DIR__) . '/config/routes.php';

$gate = new SecurityGate();
$service = new TimeEntryManagementService();

echo "TASKFLOW - COMMIT 14 MYSQL INTEGRATION" . PHP_EOL;

testTimeIntegration(
    '37 rute inregistrate',
    fn(): bool => count($router->getRoutes()) === 42
);

testTimeIntegration(
    'Serviciu pontaj existent',
    fn(): bool => class_exists(
        TimeEntryManagementService::class
    )
);

testTimeIntegration(
    'Tabela pontaj accesibila',
    fn(): bool => $service->countEntries() >= 0
);

testTimeIntegration(
    'Sarcini disponibile',
    fn(): bool => count($service->listTasks()) > 0
);

testTimeIntegration(
    'Formular PHP existent',
    fn(): bool => is_file(
        dirname(__DIR__) . '/templates/time/entry-form.php'
    )
);

testTimeIntegration(
    'Design CSS existent',
    fn(): bool => is_file(
        dirname(__DIR__) .
        '/public/assets/css/time-entry-form.css'
    )
);

testTimeIntegration(
    'Administrator autorizat',
    fn(): bool => $gate->check(
        timeRequest('GET', '/time/new')
    ) === null
);

testTimeIntegration(
    'Formular HTTP 200',
    fn(): bool => $router->dispatch(
        timeRequest('GET', '/time/new')
    )->getStatusCode() === 200
);

$html = $router->dispatch(
    timeRequest('GET', '/time/new')
)->getContent();

foreach (
    ['task_id', 'work_date', 'minutes', 'description', '_csrf']
    as $field
) {
    testTimeIntegration(
        'Formular camp ' . $field,
        fn(): bool => str_contains(
            $html,
            'name="' . $field . '"'
        )
    );
}

testTimeIntegration(
    'CSRF invalid respins',
    fn(): bool => $router->dispatch(
        timeRequest(
            'POST',
            '/time/save',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testTimeIntegration(
    'Dashboard HTTP 200',
    fn(): bool => $router->dispatch(
        timeRequest('GET', '/dashboard')
    )->getStatusCode() === 200
);

testTimeIntegration(
    'Kanban HTTP 200',
    fn(): bool => $router->dispatch(
        timeRequest('GET', '/kanban')
    )->getStatusCode() === 200
);

testTimeIntegration(
    'Proiecte HTTP 200',
    fn(): bool => $router->dispatch(
        timeRequest('GET', '/projects')
    )->getStatusCode() === 200
);

testTimeIntegration(
    'Sarcini HTTP 200',
    fn(): bool => $router->dispatch(
        timeRequest('GET', '/tasks')
    )->getStatusCode() === 200
);

Session::remove('user_id');
Session::remove('last_activity');

testTimeIntegration(
    'Vizitator blocat',
    fn(): bool => $gate->check(
        timeRequest('GET', '/time/new')
    )?->getStatusCode() === 302
);

testTimeIntegration(
    'Login public',
    fn(): bool => $gate->check(
        timeRequest('GET', '/login')
    ) === null
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
