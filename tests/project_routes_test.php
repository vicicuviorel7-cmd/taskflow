<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Repository\ProjectRepository;

ob_start();

$passed = 0;
$failed = 0;

function testCrud(string $name, callable $test): void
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

function crudRequest(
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
$projects = new ProjectRepository();

$admin = $users->findByEmail('viorel@example.test');
$projectList = $projects->findAll();

if ($admin === null || $admin->getId() === null) {
    exit("Contul administrator nu exista.\n");
}

if ($projectList === []) {
    exit("Nu exista proiecte demonstrative.\n");
}

$projectId = $projectList[0]->getId();

if ($projectId === null) {
    exit("Proiectul nu are ID valid.\n");
}

Session::set('user_id', $admin->getId());
Session::set('last_activity', time());

$router = new Router();

require dirname(__DIR__) . '/config/routes.php';

$gate = new SecurityGate();

echo "TASKFLOW - PROJECT CRUD ROUTES TESTS" . PHP_EOL;

testCrud('30 rute inregistrate', fn(): bool =>
    count($router->getRoutes()) === 35
);

testCrud('Fisier formular existent', fn(): bool =>
    is_file(
        dirname(__DIR__) . '/templates/projects/form.php'
    )
);

testCrud('Fisier CSS existent', fn(): bool =>
    is_file(
        dirname(__DIR__)
            . '/public/assets/css/project-form.css'
    )
);

testCrud('Administrator poate deschide creare', fn(): bool =>
    $gate->check(
        crudRequest('GET', '/projects/create')
    ) === null
);

testCrud('Pagina creare HTTP 200', fn(): bool =>
    $router->dispatch(
        crudRequest('GET', '/projects/create')
    )->getStatusCode() === 200
);

$createPage = $router->dispatch(
    crudRequest('GET', '/projects/create')
)->getContent();

testCrud('Formular nume proiect', fn(): bool =>
    str_contains($createPage, 'name="name"')
);

testCrud('Formular echipa', fn(): bool =>
    str_contains($createPage, 'name="team_id"')
);

testCrud('Formular proprietar', fn(): bool =>
    str_contains($createPage, 'name="owner_id"')
);

testCrud('Formular token CSRF', fn(): bool =>
    str_contains($createPage, 'name="_csrf"')
);

testCrud('Formular status', fn(): bool =>
    str_contains($createPage, 'name="status"')
);

testCrud('Pagina editare HTTP 200', fn(): bool =>
    $router->dispatch(
        crudRequest(
            'GET',
            '/projects/' . $projectId . '/edit'
        )
    )->getStatusCode() === 200
);

$editPage = $router->dispatch(
    crudRequest(
        'GET',
        '/projects/' . $projectId . '/edit'
    )
)->getContent();

testCrud('Editare afiseaza numele', fn(): bool =>
    str_contains(
        $editPage,
        $projectList[0]->getName()
    )
);

testCrud('Creare cu CSRF invalid respinsa', fn(): bool =>
    $router->dispatch(
        crudRequest(
            'POST',
            '/projects/store',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testCrud('Update cu CSRF invalid respins', fn(): bool =>
    $router->dispatch(
        crudRequest(
            'POST',
            '/projects/' . $projectId . '/update',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testCrud('Delete cu CSRF invalid respins', fn(): bool =>
    $router->dispatch(
        crudRequest(
            'POST',
            '/projects/' . $projectId . '/delete',
            ['_csrf' => 'invalid']
        )
    )->getStatusCode() === 400
);

testCrud('Lista proiectelor ramane activa', fn(): bool =>
    $router->dispatch(
        crudRequest('GET', '/projects')
    )->getStatusCode() === 200
);

testCrud('Dashboard ramane activ', fn(): bool =>
    $router->dispatch(
        crudRequest('GET', '/dashboard')
    )->getStatusCode() === 200
);

Session::remove('user_id');
Session::remove('last_activity');

testCrud('Vizitatorul nu poate crea', fn(): bool =>
    $gate->check(
        crudRequest('GET', '/projects/create')
    )?->getStatusCode() === 302
);

testCrud('Vizitatorul nu poate edita', fn(): bool =>
    $gate->check(
        crudRequest(
            'GET',
            '/projects/' . $projectId . '/edit'
        )
    )?->getStatusCode() === 302
);

testCrud('Login ramane public', fn(): bool =>
    $gate->check(
        crudRequest('GET', '/login')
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
