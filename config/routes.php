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
use TaskFlow\Controller\TaskManagementController;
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

// Autentificare.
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

// Proiecte - CRUD.
$router->get('/projects', $protected(
    ProjectController::class, 'index'
));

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

$router->get('/projects/{id}', $protected(
    ProjectController::class, 'show'
));

// Sarcini - CRUD.
$router->get('/tasks', $protected(
    TaskController::class, 'index'
));

$router->get('/tasks/create', $protected(
    TaskManagementController::class, 'create'
));

$router->post('/tasks/store', $protected(
    TaskManagementController::class, 'store'
));

$router->get('/tasks/{id}/edit', $protected(
    TaskManagementController::class, 'edit'
));

$router->post('/tasks/{id}/update', $protected(
    TaskManagementController::class, 'update'
));

$router->post('/tasks/{id}/delete', $protected(
    TaskManagementController::class, 'destroy'
));

$router->get('/tasks/{id}', $protected(
    TaskController::class, 'show'
));

// Kanban.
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

// Commit 14 - Pontaj CRUD.
$router->get('/time/new', $protected(
    \TaskFlow\Controller\TimeEntryManagementController::class,
    'create'
));

$router->post('/time/save', $protected(
    \TaskFlow\Controller\TimeEntryManagementController::class,
    'store'
));

// API Dashboard.
$router->get('/api/dashboard', $protected(
    DashboardController::class, 'api'
));

$router->get('/api/statistics', $protected(
    DashboardController::class, 'statistics'
));

$router->get('/api/kanban', $protected(
    DashboardController::class, 'kanban'
));

// API proiecte.
$router->get('/api/projects', $protected(
    ProjectController::class, 'api'
));

$router->get('/api/projects/{id}', $protected(
    ProjectController::class, 'apiShow'
));

// API sarcini.
$router->get('/api/tasks', $protected(
    TaskController::class, 'api'
));

$router->get('/api/tasks/{id}', $protected(
    TaskController::class, 'apiShow'
));

// API echipe.
$router->get('/api/teams', $protected(
    TeamController::class, 'api'
));

$router->get('/api/teams/{id}', $protected(
    TeamController::class, 'apiShow'
));

// API pontaj.
$router->get('/api/time', $protected(
    TimeEntryController::class, 'api'
));

$router->get('/api/time/statistics', $protected(
    TimeEntryController::class, 'statistics'
));

$router->get('/api/time/details', $protected(
    TimeEntryController::class, 'details'
));

// Commit 14 - Lista pontajelor.
$router->get('/time/entries', $protected(
    \TaskFlow\Controller\TimeEntryListController::class,
    'index'
));

// Commit 15 - Management dependente.
$router->get('/dependencies', $protected(
    \TaskFlow\Controller\TaskDependencyManagementController::class,
    'index'
));

$router->post('/dependencies/add', $protected(
    \TaskFlow\Controller\TaskDependencyManagementController::class,
    'store'
));

$router->post('/dependencies/remove', $protected(
    \TaskFlow\Controller\TaskDependencyManagementController::class,
    'destroy'
));

// Commit 16 - Rapoarte.
$router->get('/reports', $protected(
    \TaskFlow\Controller\ReportController::class,
    'index'
));

// Commit 17 - Monitorizarea termenelor.
$router->get('/deadlines', $protected(
    \TaskFlow\Controller\DeadlineController::class,
    'index'
));

// Commit 18 - Jurnal de activitate.
$router->get('/activity', $protected(
    \TaskFlow\Controller\ActivityController::class,
    'index'
));
