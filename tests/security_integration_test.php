<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Middleware\SecurityHeaders;

ob_start();

$passed = 0;
$failed = 0;

function verify(string $name, callable $test): void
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
    } catch (Throwable $error) {
        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
        $failed++;
    }
}

function makeRequest(string $path): Request
{
    return new Request([], [], [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => $path
    ]);
}

Session::start();

Session::remove('user_id');
Session::remove('last_activity');

$gate = new SecurityGate();

echo "TASKFLOW - FINAL SECURITY TESTS" . PHP_EOL;

verify('Login ramane public', fn(): bool =>
    $gate->check(makeRequest('/login')) === null
);

verify('Logout ramane pe ruta existenta', fn(): bool =>
    $gate->check(makeRequest('/logout')) === null
);

verify('Vizitator Dashboard 302', fn(): bool =>
    $gate->check(makeRequest('/dashboard'))
        ?->getStatusCode() === 302
);

verify('Vizitator proiecte 302', fn(): bool =>
    $gate->check(makeRequest('/projects'))
        ?->getStatusCode() === 302
);

verify('Vizitator sarcini 302', fn(): bool =>
    $gate->check(makeRequest('/tasks'))
        ?->getStatusCode() === 302
);

verify('Vizitator API 401', fn(): bool =>
    $gate->check(makeRequest('/api/dashboard'))
        ?->getStatusCode() === 401
);

$users = new UserRepository();
$admin = $users->findByEmail('viorel@example.test');

verify('Cont administrator existent', fn(): bool =>
    $admin !== null && $admin->isActive()
);

verify('Rol administrator', fn(): bool =>
    $admin !== null
    && $users->hasRole($admin->getId(), 'admin')
);

if ($admin !== null && $admin->isActive()) {
    Session::set('user_id', $admin->getId());
    Session::set('last_activity', time());

    verify('Administrator Dashboard permis', fn(): bool =>
        $gate->check(makeRequest('/dashboard')) === null
    );

    verify('Administrator proiecte permis', fn(): bool =>
        $gate->check(makeRequest('/projects')) === null
    );

    verify('Administrator API permis', fn(): bool =>
        $gate->check(makeRequest('/api/dashboard')) === null
    );

    $projects = new ProjectRepository();
    $list = $projects->findAll();

    verify('Administrator detalii proiect', function () use (
        $gate, $list
    ): bool {
        if ($list === []) {
            return false;
        }

        $id = $list[0]->getId();

        return $gate->check(
            makeRequest('/projects/' . $id)
        ) === null;
    });
}

$headers = new SecurityHeaders();
$response = $headers->apply(Response::html('TaskFlow'));

verify('Antet nosniff', fn(): bool =>
    ($response->getHeaders()['X-Content-Type-Options'] ?? '')
        === 'nosniff'
);

verify('Antet frame protection', fn(): bool =>
    ($response->getHeaders()['X-Frame-Options'] ?? '')
        === 'DENY'
);

verify('Antet cache protection', fn(): bool =>
    ($response->getHeaders()['Cache-Control'] ?? '')
        === 'no-store'
);

Session::remove('user_id');
Session::remove('last_activity');

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
