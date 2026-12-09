<?php
declare(strict_types=1);

use TaskFlow\Controller\DashboardController;
use TaskFlow\Controller\ProjectController;
use TaskFlow\Controller\TaskController;
use TaskFlow\Controller\TeamController;
use TaskFlow\Controller\TimeEntryController;

$router->get('/', [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);

$router->get('/projects', [ProjectController::class, 'index']);
$router->get('/projects/{id}', [ProjectController::class, 'show']);

$router->get('/tasks', [TaskController::class, 'index']);
$router->get('/tasks/{id}', [TaskController::class, 'show']);

$router->get('/kanban', [TaskController::class, 'kanban']);

$router->get('/teams', [TeamController::class, 'index']);
$router->get('/teams/{id}', [TeamController::class, 'show']);

$router->get('/time', [TimeEntryController::class, 'index']);

$router->get('/api/dashboard', [DashboardController::class, 'api']);
$router->get('/api/statistics', [DashboardController::class, 'statistics']);
$router->get('/api/kanban', [DashboardController::class, 'kanban']);

$router->get('/api/projects', [ProjectController::class, 'api']);
$router->get('/api/projects/{id}', [ProjectController::class, 'apiShow']);

$router->get('/api/tasks', [TaskController::class, 'api']);
$router->get('/api/tasks/{id}', [TaskController::class, 'apiShow']);

$router->get('/api/teams', [TeamController::class, 'api']);
$router->get('/api/teams/{id}', [TeamController::class, 'apiShow']);

$router->get('/api/time', [TimeEntryController::class, 'api']);
$router->get('/api/time/statistics', [TimeEntryController::class, 'statistics']);
$router->get('/api/time/details', [TimeEntryController::class, 'details']);
