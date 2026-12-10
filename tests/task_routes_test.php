<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Repository\TaskRepository;

ob_start();

$passed = 0;
$failed = 0;

function testRoute(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        $ok = $test() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($ok) {
            $passed++;
        } else {
            $failed++;
        }
    } catch (Throwable $exception) {
        echo '[EROARE] ' . $name . ': ';
        echo $exception->getMessage() . PHP_EOL;
        $failed++;
    }
}

function taskRequest(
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
Session::remove('login_attempts');

$users = new UserRepository();
$tasks = new TaskRepository();

$admin = $users->findByEmail('viorel@example.test');
$taskList = $tasks->findAll();

if (
    $admin === null
    || $admin->getId() === null
    || !$users->hasRole($admin->getId(), 'admin')
) {
    exit("[EROARE] Administratorul nu este configurat.\n");
}

if ($taskList === []) {
    exit("[EROARE] Nu exista sarcini demonstrative.\n");
}

$taskId = $taskList[0]->getId();

Session::set('user_id', $admin->getId());
Session::set('last_activity', time());

$router = new Router();
require dirname(__DIR__) . '/config/routes.php';

$gate = new SecurityGate();

echo "TASKFLOW - TASK CRUD ROUTES TESTS" . PHP_EOL;

testRoute('35 rute inregistrate', fn(): bool =>
    count($router->getRoutes()) === 42
);

testRoute('Formular PHP existent', fn(): bool =>
    is_file(
        dirname(__DIR__) . '/templates/tasks/form.php'
    )
);

testRoute('CSS formular existent', fn(): bool =>
    is_file(
        dirname(__DIR__)
        . '/public/assets/css/task-form.css'
    )
);

testRoute('Administrator poate crea', fn(): bool =>
    $gate->check(
        taskRequest('GET', '/tasks/create')
    ) === null
);

testRoute('Pagina creare HTTP 200', fn(): bool =>
    $router->dispatch(
        taskRequest('GET', '/tasks/create')
    )->getStatusCode() === 200
);

$form = $router->dispatch(
    taskRequest('GET', '/tasks/create')
)->getContent();

foreach ([
    'title',
    'description',
    'project_id',
    'assigned_to',
    'status_id',
    'priority',
    'estimated_hours',
    'duration_days',
    'position',
    '_csrf'
] as $field) {
    testRoute(
        'Formular camp ' . $field,
        fn(): bool => str_contains(
            $form,
            'name="' . $field . '"'
        )
    );
}

testRoute('Pagina editare HTTP 200', fn(): bool =>
    $router->dispatch(
        taskRequest(
            'GET',
            '/tasks/' . $taskId . '/edit'
        )
    )->getStatusCode() === 200
);

testRoute('Creare CSRF invalid', fn(): bool =>
    $router->dispatch(
        taskRequest('POST', '/tasks/store', [
            '_csrf' => 'invalid'
        ])
    )->getStatusCode() === 400
);

testRoute('Actualizare CSRF invalid', fn(): bool =>
    $router->dispatch(
        taskRequest(
            'POST',
            '/tasks/' . $taskId . '/update',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testRoute('Stergere CSRF invalid', fn(): bool =>
    $router->dispatch(
        taskRequest(
            'POST',
            '/tasks/' . $taskId . '/delete',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testRoute('Sarcini vechi functioneaza', fn(): bool =>
    $router->dispatch(
        taskRequest('GET', '/tasks')
    )->getStatusCode() === 200
);

testRoute('Kanban functioneaza', fn(): bool =>
    $router->dispatch(
        taskRequest('GET', '/kanban')
    )->getStatusCode() === 200
);

testRoute('Dashboard functioneaza', fn(): bool =>
    $router->dispatch(
        taskRequest('GET', '/dashboard')
    )->getStatusCode() === 200
);

testRoute('Proiecte functioneaza', fn(): bool =>
    $router->dispatch(
        taskRequest('GET', '/projects')
    )->getStatusCode() === 200
);

Session::remove('user_id');
Session::remove('last_activity');

testRoute('Vizitator creare blocata', fn(): bool =>
    $gate->check(
        taskRequest('GET', '/tasks/create')
    )?->getStatusCode() === 302
);

testRoute('Vizitator editare blocata', fn(): bool =>
    $gate->check(
        taskRequest(
            'GET',
            '/tasks/' . $taskId . '/edit'
        )
    )?->getStatusCode() === 302
);

testRoute('Login ramane public', fn(): bool =>
    $gate->check(
        taskRequest('GET', '/login')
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
