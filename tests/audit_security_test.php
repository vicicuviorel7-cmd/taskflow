<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Audit\AuditInstallationStatus;
use TaskFlow\Audit\AuditRepository;
use TaskFlow\Core\Router;
use TaskFlow\Database\Database;
use TaskFlow\Http\Request;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Security\Session;

$passed = 0;
$failed = 0;

function auditSecurityCheck(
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

        echo '[EROARE] ' . $name . ': ' .
            $error->getMessage() . PHP_EOL;
    }
}

function auditSecurityRequest(string $uri): Request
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

echo "TASKFLOW - AUDIT SECURITY TEST" . PHP_EOL;

try {
    Session::start();

    $pdo = Database::getConnection();
    $repository = new AuditRepository($pdo);

    $status = AuditInstallationStatus::inspect($pdo);

    $router = new Router();
    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    Session::remove('user_id');
    Session::remove('last_activity');

    auditSecurityCheck(
        '44 rute inregistrate',
        fn(): bool =>
            count($router->getRoutes()) === 44
    );

    auditSecurityCheck(
        'Vizitatorul este redirectionat',
        fn(): bool =>
            $gate->check(
                auditSecurityRequest('/activity')
            )?->getStatusCode() === 302
    );

    auditSecurityCheck(
        'Login ramane public',
        fn(): bool =>
            $gate->check(
                auditSecurityRequest('/login')
            ) === null
    );

    auditSecurityCheck(
        'Noua triggere instalate',
        fn(): bool =>
            $status['active'] === true
            && $status['installed'] === 9
    );

    auditSecurityCheck(
        'Tabela audit accesibila',
        fn(): bool =>
            $repository->count() >= 0
    );

    auditSecurityCheck(
        'Sablonul de stare exista',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/activity/_audit_status.php'
            )
    );

    auditSecurityCheck(
        'Sablonul meniului exista',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/activity/_menu_link.php'
            )
    );

    auditSecurityCheck(
        'Designul meniului exista',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/activity-menu.css'
            )
    );

    auditSecurityCheck(
        'Designul mesajelor exista',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/activity-status.css'
            )
    );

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
            'Administratorul demonstrativ nu exista.'
        );
    }

    Session::set(
        'user_id',
        (int) $admin->getId()
    );

    Session::set('last_activity', time());

    auditSecurityCheck(
        'Administratorul este autentificat',
        fn(): bool =>
            $gate->check(
                auditSecurityRequest('/activity')
            ) === null
    );

    $response = $router->dispatch(
        auditSecurityRequest('/activity')
    );

    $html = $response->getContent();

    auditSecurityCheck(
        'Pagina Activity HTTP 200',
        fn(): bool =>
            $response->getStatusCode() === 200
    );

    auditSecurityCheck(
        'Mesaj de stare prezent',
        fn(): bool =>
            str_contains(
                $html,
                'Audit MySQL activ'
            )
    );

    auditSecurityCheck(
        'Formular de filtrare prezent',
        fn(): bool =>
            str_contains($html, 'name="action"')
            && str_contains($html, 'name="outcome"')
    );

    auditSecurityCheck(
        'Legatura Activity Log prezenta',
        fn(): bool =>
            str_contains($html, 'href="/activity"')
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE INITIALIZARE] ' .
        $error->getMessage() . PHP_EOL;
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::remove('user_id');
        Session::remove('last_activity');
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

ob_end_flush();

exit($failed === 0 ? 0 : 1);
