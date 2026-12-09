<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Security\Session;
use TaskFlow\Security\ProjectAccessPolicy;
use TaskFlow\Security\AuthAudit;
use TaskFlow\Middleware\RoleMiddleware;
use TaskFlow\Middleware\SecurityHeaders;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Entity\Project;

ob_start();

$passed = 0;
$failed = 0;

function testCheck(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        if ($test() === true) {
            echo "[OK] $name" . PHP_EOL;
            $passed++;
        } else {
            echo "[EROARE] $name" . PHP_EOL;
            $failed++;
        }
    } catch (Throwable $exception) {
        echo "[EROARE] $name: ";
        echo $exception->getMessage() . PHP_EOL;
        $failed++;
    }
}

function testRequest(string $path): Request
{
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => $path
        ]
    );
}

Session::start();
Session::remove('user_id');

$roles = new RoleMiddleware();
$policy = new ProjectAccessPolicy();
$headers = new SecurityHeaders();

echo "TASKFLOW - SECURITY TESTS" . PHP_EOL;

testCheck('RoleMiddleware exista', fn(): bool =>
    class_exists(RoleMiddleware::class)
);

testCheck('ProjectAccessPolicy exista', fn(): bool =>
    class_exists(ProjectAccessPolicy::class)
);

testCheck('SecurityHeaders exista', fn(): bool =>
    class_exists(SecurityHeaders::class)
);

testCheck('AuthAudit exista', fn(): bool =>
    class_exists(AuthAudit::class)
);

$next = static fn(
    Request $request,
    array $params
): Response => Response::html('OK');

testCheck('Rol - vizitator redirectionat', function () use (
    $roles, $next
): bool {
    $response = $roles->handle(
        testRequest('/dashboard'),
        [],
        $next,
        ['admin']
    );

    return $response->getStatusCode() === 302
        && ($response->getHeaders()['Location'] ?? '') === '/login';
});

testCheck('Rol - API respins cu 401', function () use (
    $roles, $next
): bool {
    $response = $roles->handle(
        testRequest('/api/projects'),
        [],
        $next,
        ['admin']
    );

    return $response->getStatusCode() === 401;
});

testCheck('Acces proiect - ID invalid', fn(): bool =>
    !$policy->canViewProject(0, 0)
);

testCheck('Administrare proiect - ID invalid', fn(): bool =>
    !$policy->canManageProject(0, 0)
);

testCheck('Acces sarcina - ID invalid', fn(): bool =>
    !$policy->canViewTask(0, 0)
);

$projects = new ProjectRepository();
$allProjects = $projects->findAll();

testCheck('Proiect demonstrativ disponibil', fn(): bool =>
    count($allProjects) > 0
);

testCheck('Proprietarul poate vedea proiectul', function () use (
    $allProjects, $policy
): bool {
    $project = $allProjects[0] ?? null;

    if (!$project instanceof Project) {
        return false;
    }

    return $policy->canViewProject(
        $project->getOwnerId(),
        $project->getId()
    );
});

testCheck('Proprietarul poate administra proiectul', function () use (
    $allProjects, $policy
): bool {
    $project = $allProjects[0] ?? null;

    if (!$project instanceof Project) {
        return false;
    }

    return $policy->canManageProject(
        $project->getOwnerId(),
        $project->getId()
    );
});

testCheck('Headers - nosniff', function () use (
    $headers
): bool {
    $response = $headers->apply(Response::html('OK'));

    return $response->getHeaders()
        ['X-Content-Type-Options'] === 'nosniff';
});

testCheck('Headers - frame denied', function () use (
    $headers
): bool {
    $response = $headers->apply(Response::html('OK'));

    return $response->getHeaders()
        ['X-Frame-Options'] === 'DENY';
});

testCheck('Headers - cache disabled', function () use (
    $headers
): bool {
    $response = $headers->apply(Response::html('OK'));

    return $response->getHeaders()
        ['Cache-Control'] === 'no-store';
});

testCheck('Headers middleware', function () use (
    $headers, $next
): bool {
    $response = $headers->handle(
        testRequest('/dashboard'),
        [],
        $next
    );

    return $response->getStatusCode() === 200
        && isset(
            $response->getHeaders()['Referrer-Policy']
        );
});

$temporaryFile = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'taskflow_auth_'
    . bin2hex(random_bytes(8))
    . '.log';

$audit = new AuthAudit($temporaryFile);

try {
    testCheck('Audit - eveniment login', function () use (
        $audit, $temporaryFile
    ): bool {
        $audit->record('login_success', 1);

        $content = file_get_contents($temporaryFile);

        return is_string($content)
            && str_contains($content, 'login_success');
    });

    testCheck('Audit - eveniment logout', function () use (
        $audit, $temporaryFile
    ): bool {
        $audit->record('logout', 1);

        $content = file_get_contents($temporaryFile);

        return is_string($content)
            && str_contains($content, 'logout');
    });

    testCheck('Audit - eveniment invalid respins', function () use (
        $audit
    ): bool {
        try {
            $audit->record('invalid_event');

            return false;
        } catch (RuntimeException) {
            return true;
        }
    });
} finally {
    if (is_file($temporaryFile)) {
        unlink($temporaryFile);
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
