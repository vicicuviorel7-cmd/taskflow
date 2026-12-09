<?php
declare(strict_types=1);

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;

use TaskFlow\Middleware\AuthMiddleware;

use TaskFlow\Controller\AuthController;
use TaskFlow\Controller\DashboardController;
use TaskFlow\Controller\ProjectController;
use TaskFlow\Controller\TaskController;
use TaskFlow\Controller\TeamController;
use TaskFlow\Controller\TimeEntryController;

$middleware = new AuthMiddleware();

$protected = static function (
    string $controller,
    string $action
) use ($middleware): Closure {
    return static function (
        Request $request,
        array $params
    ) use ($middleware, $controller, $action): Response {
        return $middleware->handle(
            $request,
            $params,
            static function (
                Request $request,
                array $params
            ) use ($controller, $action): Response {
                $instance = new $controller();

                return $instance->$action($request, $params);
            }
        );
    };
};

// Rute publice pentru autentificare.
$router->get('/login', [
    AuthController::class,
    'showLogin'
]);

$router->post('/login', [
    AuthController::class,
    'login'
]);

// Deconectare protejata.
$router->post('/logout', $protected(
    AuthController::class,
    'logout'
));

// Pagini HTML protejate.
$router->get('/', $protected(
    DashboardController::class, 'index'
));

$router->get('/dashboard', $protected(
    DashboardController::class, 'index'
));

$router->get('/projects', $protected(
    ProjectController::class, 'index'
));

$router->get('/projects/{id}', $protected(
    ProjectController::class, 'show'
));

$router->get('/tasks', $protected(
    TaskController::class, 'index'
));

$router->get('/tasks/{id}', $protected(
    TaskController::class, 'show'
));

$router->get('/kanban', $protected(
    TaskController::class, 'kanban'
));

$router->get('/teams', $protected(
    TeamController::class, 'index'
));

$router->get('/teams/{id}', $protected(
    TeamController::class, 'show'
));

$router->get('/time', $protected(
    TimeEntryController::class, 'index'
));

// API protejate.
$router->get('/api/dashboard', $protected(
    DashboardController::class, 'api'
));

$router->get('/api/statistics', $protected(
    DashboardController::class, 'statistics'
));

$router->get('/api/kanban', $protected(
    DashboardController::class, 'kanban'
));

$router->get('/api/projects', $protected(
    ProjectController::class, 'api'
));

$router->get('/api/projects/{id}', $protected(
    ProjectController::class, 'apiShow'
));

$router->get('/api/tasks', $protected(
    TaskController::class, 'api'
));

$router->get('/api/tasks/{id}', $protected(
    TaskController::class, 'apiShow'
));

$router->get('/api/teams', $protected(
    TeamController::class, 'api'
));

$router->get('/api/teams/{id}', $protected(
    TeamController::class, 'apiShow'
));

$router->get('/api/time', $protected(
    TimeEntryController::class, 'api'
));

$router->get('/api/time/statistics', $protected(
    TimeEntryController::class, 'statistics'
));

$router->get('/api/time/details', $protected(
    TimeEntryController::class, 'details'
));
