<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;

ob_start();

$passed = 0;
$failed = 0;

function check(
    string $name,
    callable $test
): void {
    global $passed, $failed;

    try {
        $ok = $test() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        $ok ? $passed++ : $failed++;
    } catch (Throwable $exception) {
        echo '[EROARE] ' . $name . ': ';
        echo $exception->getMessage() . PHP_EOL;
        $failed++;
    }
}

function request(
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

$router = new Router();

require dirname(__DIR__) . '/config/routes.php';

Session::start();
Session::remove('user_id');
Session::remove('login_attempts');

echo "TASKFLOW - AUTH ROUTES TESTS" . PHP_EOL;

check('Rute inregistrate', fn(): bool =>
    count($router->getRoutes()) === 30
);

check('Login GET', fn(): bool =>
    $router->dispatch(
        request('GET', '/login')
    )->getStatusCode() === 200
);

check('Formular email', fn(): bool =>
    str_contains(
        $router->dispatch(
            request('GET', '/login')
        )->getContent(),
        'name="email"'
    )
);

check('Formular parola', fn(): bool =>
    str_contains(
        $router->dispatch(
            request('GET', '/login')
        )->getContent(),
        'name="password"'
    )
);

check('Formular CSRF', fn(): bool =>
    str_contains(
        $router->dispatch(
            request('GET', '/login')
        )->getContent(),
        'name="_csrf"'
    )
);

check('Dashboard protejat', fn(): bool =>
    $router->dispatch(
        request('GET', '/dashboard')
    )->getStatusCode() === 302
);

check('Proiecte protejate', fn(): bool =>
    $router->dispatch(
        request('GET', '/projects')
    )->getStatusCode() === 302
);

check('Sarcini protejate', fn(): bool =>
    $router->dispatch(
        request('GET', '/tasks')
    )->getStatusCode() === 302
);

check('Kanban protejat', fn(): bool =>
    $router->dispatch(
        request('GET', '/kanban')
    )->getStatusCode() === 302
);

check('Echipe protejate', fn(): bool =>
    $router->dispatch(
        request('GET', '/teams')
    )->getStatusCode() === 302
);

check('Pontaj protejat', fn(): bool =>
    $router->dispatch(
        request('GET', '/time')
    )->getStatusCode() === 302
);

check('API protejat', fn(): bool =>
    $router->dispatch(
        request('GET', '/api/dashboard')
    )->getStatusCode() === 401
);

check('Login CSRF invalid', fn(): bool =>
    $router->dispatch(
        request('POST', '/login', [
            'email' => 'viorel@example.test',
            'password' => 'test',
            '_csrf' => 'invalid'
        ])
    )->getStatusCode() === 419
);

check('Login parola gresita', fn(): bool =>
    $router->dispatch(
        request('POST', '/login', [
            'email' => 'viorel@example.test',
            'password' => 'parola-gresita',
            '_csrf' => Csrf::token()
        ])
    )->getStatusCode() === 401
);

check('Logout nu accepta GET', fn(): bool =>
    $router->dispatch(
        request('GET', '/logout')
    )->getStatusCode() === 405
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

Session::remove('login_attempts');

ob_end_flush();

exit($failed === 0 ? 0 : 1);
