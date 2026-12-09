<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\TaskDependencyRepository;
use TaskFlow\Repository\FilterRepository;

final class TaskController extends AbstractController
{
    private TaskRepository $tasks;
    private TaskStatusRepository $statuses;
    private TaskDependencyRepository $dependencies;
    private FilterRepository $filters;

    public function __construct()
    {
        $this->tasks = new TaskRepository();
        $this->statuses = new TaskStatusRepository();
        $this->dependencies = new TaskDependencyRepository();
        $this->filters = new FilterRepository();
    }

    private function getTasks(Request $request): array
    {
        $filters = [
            'search' => $request->getString('search'),
            'priority' => $request->getString('priority')
        ];

        foreach (['project_id', 'assigned_to', 'status_id'] as $key) {
            $value = $request->getInt($key);

            if ($value > 0) {
                $filters[$key] = $value;
            }
        }

        return $this->filters->tasks(
            $filters,
            $request->getString('sort', 'id'),
            $request->getString('direction', 'ASC'),
            max(1, $request->getInt('page', 1)),
            min(100, max(1, $request->getInt('per_page', 10)))
        );
    }

    private function validId(array $params): ?int
    {
        $id = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        return $id !== false && $id !== null && $id > 0
            ? $id
            : null;
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        return $this->render('tasks/index', [
            'title' => 'Sarcini - TaskFlow',
            'tasks' => $this->getTasks($request),
            'statuses' => $this->statuses->findOrdered()
        ]);
    }

    public function show(
        Request $request,
        array $params = []
    ): Response {
        $id = $this->validId($params);

        if ($id === null) {
            return $this->notFound('Sarcina inexistenta.');
        }

        $task = $this->tasks->findById($id);

        if ($task === null) {
            return $this->notFound('Sarcina inexistenta.');
        }

        return $this->render('tasks/show', [
            'title' => $task->getTitle(),
            'task' => $task,
            'dependencies' => $this->dependencies->findByTask($id),
            'worked_minutes' => $this->tasks->getWorkedMinutes($id)
        ]);
    }

    public function kanban(
        Request $request,
        array $params = []
    ): Response {
        $projectId = $request->getInt('project_id');

        return $this->render('tasks/kanban', [
            'title' => 'Kanban - TaskFlow',
            'columns' => $this->tasks->getKanban(
                $projectId > 0 ? $projectId : null
            ),
            'tasks' => $projectId > 0
                ? $this->tasks->findByProject($projectId)
                : $this->tasks->findAll()
        ]);
    }

    public function api(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->getTasks($request)
        );
    }

    public function apiShow(
        Request $request,
        array $params = []
    ): Response {
        $id = $this->validId($params);

        if ($id === null) {
            return $this->json([
                'error' => 'Sarcina inexistenta.'
            ], 404);
        }

        $task = $this->tasks->findById($id);

        if ($task === null) {
            return $this->json([
                'error' => 'Sarcina inexistenta.'
            ], 404);
        }

        return $this->json([
            'task' => $task,
            'dependencies' => $this->dependencies->findByTask($id),
            'worked_minutes' => $this->tasks->getWorkedMinutes($id)
        ]);
    }
}