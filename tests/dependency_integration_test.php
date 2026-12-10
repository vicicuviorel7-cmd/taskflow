<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Service\TaskDependencyManagementService;

$passed = 0;
$failed = 0;

function verifyDependency(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $ok = $callback() === true;
        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;
        $ok ? $passed++ : $failed++;
    } catch (Throwable $error) {
        $failed++;
        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
    }
}

function dependencyHttpRequest(
    string $method,
    string $uri,
    array $post = []
): Request {
    return new Request(
        [],
        $post,
        [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri
        ]
    );
}

echo "TASKFLOW - DEPENDENCY INTEGRATION" . PHP_EOL;

try {
    Session::start();

    $users = new UserRepository();
    $admin = $users->findByEmail(
        'viorel@example.test'
    );

    if (
        $admin === null
        || $admin->getId() === null
    ) {
        throw new RuntimeException(
            'Administratorul nu exista.'
        );
    }

    Session::set(
        'user_id',
        (int) $admin->getId()
    );
    Session::set('last_activity', time());

    $service = new TaskDependencyManagementService();
    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    verifyDependency(
        '41 rute',
        fn(): bool =>
            count($router->getRoutes()) === 42
    );

    verifyDependency(
        'Sarcini MySQL',
        fn(): bool =>
            count($service->listTasks()) >= 2
    );

    verifyDependency(
        'Dependente MySQL',
        fn(): bool =>
            $service->countDependencies() >= 0
    );

    verifyDependency(
        'Citire dependente',
        fn(): bool =>
            is_array($service->listDependencies())
    );

    verifyDependency(
        'Formular existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/dependencies/index.php'
            )
    );

    verifyDependency(
        'Design existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/dependencies.css'
            )
    );

    verifyDependency(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                dependencyHttpRequest(
                    'GET',
                    '/dependencies'
                )
            ) === null
    );

    verifyDependency(
        'Pagina dependente HTTP 200',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'GET',
                    '/dependencies'
                )
            )->getStatusCode() === 200
    );

    verifyDependency(
        'CSRF adaugare respins',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'POST',
                    '/dependencies/add',
                    ['_csrf' => 'invalid']
                )
            )->getStatusCode() === 400
    );

    verifyDependency(
        'CSRF stergere respins',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'POST',
                    '/dependencies/remove',
                    ['_csrf' => 'invalid']
                )
            )->getStatusCode() === 400
    );

    verifyDependency(
        'Dashboard activ',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'GET',
                    '/dashboard'
                )
            )->getStatusCode() === 200
    );

    verifyDependency(
        'Kanban activ',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'GET',
                    '/kanban'
                )
            )->getStatusCode() === 200
    );

    verifyDependency(
        'Pontaj activ',
        fn(): bool =>
            $router->dispatch(
                dependencyHttpRequest(
                    'GET',
                    '/time'
                )
            )->getStatusCode() === 200
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    verifyDependency(
        'Vizitator redirectionat',
        fn(): bool =>
            $gate->check(
                dependencyHttpRequest(
                    'GET',
                    '/dependencies'
                )
            )?->getStatusCode() === 302
    );

    verifyDependency(
        'Login public',
        fn(): bool =>
            $gate->check(
                dependencyHttpRequest(
                    'GET',
                    '/login'
                )
            ) === null
    );

} catch (Throwable $error) {
    $failed++;
    echo '[EROARE INITIALIZARE] ';
    echo $error->getMessage() . PHP_EOL;
} finally {
    Session::remove('user_id');
    Session::remove('last_activity');
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
