<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Core\Router;
use TaskFlow\Controller\AbstractController;

// Controller utilizat exclusiv pentru testare.
final class TestController extends AbstractController
{
    public function testJson(): Response
    {
        return $this->json(['mvc' => true]);
    }

    public function testEscape(): string
    {
        return $this->escape('<script>');
    }
}

// Functia de verificare a testelor.
function check(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        $result = $test();

        if ($result === true) {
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

// Creeaza o cerere HTTP pentru testare.
function createTestRequest(
    string $method,
    string $path
): Request {
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $path
        ]
    );
}

$passed = 0;
$failed = 0;

echo "====================================" . PHP_EOL;
echo "       TASKFLOW - MVC TESTS" . PHP_EOL;
echo "====================================" . PHP_EOL;

// TESTE REQUEST

$request = new Request(
    ['page' => '2'],
    ['name' => 'TaskFlow'],
    [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/projects/15?page=2',
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_ACCEPT' => 'application/json'
    ]
);

check('Request method', fn(): bool =>
    $request->getMethod() === 'POST'
);

check('Request path', fn(): bool =>
    $request->getPath() === '/projects/15'
);

check('Request query', fn(): bool =>
    $request->query('page') === '2'
);

check('Request input', fn(): bool =>
    $request->input('name') === 'TaskFlow'
);

check('Request integer', fn(): bool =>
    $request->getInt('page') === 2
);

check('Request string', fn(): bool =>
    $request->getString('name') === 'TaskFlow'
);

check('Request POST', fn(): bool =>
    $request->isPost()
);

check('Request header', fn(): bool =>
    $request->getHeader('Accept') === 'application/json'
);

check('Request IP', fn(): bool =>
    $request->getClientIp() === '127.0.0.1'
);

// TESTE RESPONSE

check('Response HTML', function (): bool {
    $response = Response::html('<h1>TaskFlow</h1>');

    return $response->getContent() === '<h1>TaskFlow</h1>';
});

check('Response status', fn(): bool =>
    Response::html('TaskFlow')->getStatusCode() === 200
);

check('Response JSON', function (): bool {
    $response = Response::json(['success' => true]);

    $data = json_decode(
        $response->getContent(),
        true
    );

    return ($data['success'] ?? false) === true;
});

check('Response redirect', fn(): bool =>
    Response::redirect('/projects')->getStatusCode() === 302
);

// TESTE ROUTER

$router = new Router();

$router->get(
    '/',
    function (Request $request, array $params): Response {
        return Response::html('TaskFlow MVC');
    }
);

$router->get(
    '/projects/{id}',
    function (Request $request, array $params): Response {
        return Response::json([
            'project_id' => (int) ($params['id'] ?? 0)
        ]);
    }
);

$router->post(
    '/tasks',
    function (Request $request, array $params): Response {
        return Response::json(
            ['created' => true],
            201
        );
    }
);

check('Router homepage', function () use ($router): bool {
    $response = $router->dispatch(
        createTestRequest('GET', '/')
    );

    return $response->getContent() === 'TaskFlow MVC';
});

check('Router parametri', function () use ($router): bool {
    $response = $router->dispatch(
        createTestRequest('GET', '/projects/15')
    );

    $data = json_decode(
        $response->getContent(),
        true
    );

    return ($data['project_id'] ?? null) === 15;
});

check('Router POST', function () use ($router): bool {
    $response = $router->dispatch(
        createTestRequest('POST', '/tasks')
    );

    return $response->getStatusCode() === 201;
});

check('Router 404', function () use ($router): bool {
    $response = $router->dispatch(
        createTestRequest('GET', '/unknown')
    );

    return $response->getStatusCode() === 404;
});

check('Router 405', function () use ($router): bool {
    $response = $router->dispatch(
        createTestRequest('POST', '/projects/15')
    );

    return $response->getStatusCode() === 405;
});

check('Router total rute', fn(): bool =>
    count($router->getRoutes()) === 3
);

// TESTE CONTROLLER

$controller = new TestController();

check('Controller JSON', function () use ($controller): bool {
    $response = $controller->testJson();

    return $response->getStatusCode() === 200;
});

check('Controller XSS', function () use ($controller): bool {
    return $controller->testEscape() === '&lt;script&gt;';
});

// REZULTATE

echo PHP_EOL;
echo "====================================" . PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;
echo "====================================" . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);