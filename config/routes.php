<?php
declare(strict_types=1);

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Middleware\AuthMiddleware;

use TaskFlow\Controller\AuthController;
use TaskFlow\Controller\DashboardController;
use TaskFlow\Controller\ProjectController;
use TaskFlow\Controller\ProjectManagementController;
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

// Autentificare si deconectare.
$router->get('/login', [
    AuthController::class, 'showLogin'
]);

$router->post('/login', [
    AuthController::class, 'login'
]);

$router->post('/logout', $protected(
    AuthController::class, 'logout'
));

// Dashboard.
$router->get('/', $protected(
    DashboardController::class, 'index'
));

$router->get('/dashboard', $protected(
    DashboardController::class, 'index'
));

// Lista proiectelor.
$router->get('/projects', $protected(
    ProjectController::class, 'index'
));

// CRUD - rutele specifice sunt inainte
// de /projects/{id}.
$router->get('/projects/create', $protected(
    ProjectManagementController::class, 'create'
));

$router->post('/projects/store', $protected(
    ProjectManagementController::class, 'store'
));

$router->get('/projects/{id}/edit', $protected(
    ProjectManagementController::class, 'edit'
));

$router->post('/projects/{id}/update', $protected(
    ProjectManagementController::class, 'update'
));

$router->post('/projects/{id}/delete', $protected(
    ProjectManagementController::class, 'destroy'
));

// Detalii proiect.
$router->get('/projects/{id}', $protected(
    ProjectController::class, 'show'
));

// Sarcini.
$router->get('/tasks', $protected(
    TaskController::class, 'index'
));

$router->get('/tasks/{id}', $protected(
    TaskController::class, 'show'
));

$router->get('/kanban', $protected(
    TaskController::class, 'kanban'
));

// Echipe.
$router->get('/teams', $protected(
    TeamController::class, 'index'
));

$router->get('/teams/{id}', $protected(
    TeamController::class, 'show'
));

// Pontaj.
$router->get('/time', $protected(
    TimeEntryController::class, 'index'
));

// API - Dashboard.
$router->get('/api/dashboard', $protected(
    DashboardController::class, 'api'
));

$router->get('/api/statistics', $protected(
    DashboardController::class, 'statistics'
));

$router->get('/api/kanban', $protected(
    DashboardController::class, 'kanban'
));

// API - Proiecte.
$router->get('/api/projects', $protected(
    ProjectController::class, 'api'
));

$router->get('/api/projects/{id}', $protected(
    ProjectController::class, 'apiShow'
));

// API - Sarcini.
$router->get('/api/tasks', $protected(
    TaskController::class, 'api'
));

$router->get('/api/tasks/{id}', $protected(
    TaskController::class, 'apiShow'
));

// API - Echipe.
$router->get('/api/teams', $protected(
    TeamController::class, 'api'
));

$router->get('/api/teams/{id}', $protected(
    TeamController::class, 'apiShow'
));

// API - Pontaj.
$router->get('/api/time', $protected(
    TimeEntryController::class, 'api'
));

$router->get('/api/time/statistics', $protected(
    TimeEntryController::class, 'statistics'
));

$router->get('/api/time/details', $protected(
    TimeEntryController::class, 'details'
));
