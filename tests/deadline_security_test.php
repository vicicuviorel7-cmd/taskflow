<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Security\Session;

$passed = 0;
$failed = 0;

function deadlineSecurityCheck(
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

function deadlineSecurityRequest(
    string $uri
): Request {
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => $uri
        ]
    );
}

echo "TASKFLOW - DEADLINE SECURITY TEST" . PHP_EOL;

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

    Session::set('last_activity', time());

    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    deadlineSecurityCheck(
        '44 rute active',
        fn(): bool =>
            count($router->getRoutes()) === 44
    );

    deadlineSecurityCheck(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                deadlineSecurityRequest('/deadlines')
            ) === null
    );

    $response = $router->dispatch(
        deadlineSecurityRequest('/deadlines')
    );

    $html = $response->getContent();

    deadlineSecurityCheck(
        'Pagina Deadlines HTTP 200',
        fn(): bool =>
            $response->getStatusCode() === 200
    );

    deadlineSecurityCheck(
        'Formular proiect disponibil',
        fn(): bool =>
            str_contains($html, 'name="project_id"')
    );

    deadlineSecurityCheck(
        'Formular avertizare disponibil',
        fn(): bool =>
            str_contains($html, 'name="warning_days"')
    );

    deadlineSecurityCheck(
        'Legenda alertelor disponibila',
        fn(): bool =>
            str_contains(
                $html,
                'Cum interpretam alertele?'
            )
    );

    deadlineSecurityCheck(
        'CSS legenda disponibil',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/deadline-legend.css'
            )
    );

    deadlineSecurityCheck(
        'Buton Sarcini existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/tasks/_deadline_shortcut.php'
            )
    );

    deadlineSecurityCheck(
        'Dashboard HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineSecurityRequest('/dashboard')
            )->getStatusCode() === 200
    );

    deadlineSecurityCheck(
        'Sarcini HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineSecurityRequest('/tasks')
            )->getStatusCode() === 200
    );

    deadlineSecurityCheck(
        'Kanban HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineSecurityRequest('/kanban')
            )->getStatusCode() === 200
    );

    deadlineSecurityCheck(
        'Rapoarte HTTP 200',
        fn(): bool =>
            $router->dispatch(
                deadlineSecurityRequest('/reports')
            )->getStatusCode() === 200
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    deadlineSecurityCheck(
        'Vizitator redirectionat',
        fn(): bool =>
            $gate->check(
                deadlineSecurityRequest('/deadlines')
            )?->getStatusCode() === 302
    );

    deadlineSecurityCheck(
        'Login public',
        fn(): bool =>
            $gate->check(
                deadlineSecurityRequest('/login')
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

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
