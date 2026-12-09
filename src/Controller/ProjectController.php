<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\FilterRepository;

final class ProjectController extends AbstractController
{
    private ProjectRepository $projects;
    private TaskRepository $tasks;
    private FilterRepository $filters;

    public function __construct()
    {
        $this->projects = new ProjectRepository();
        $this->tasks = new TaskRepository();
        $this->filters = new FilterRepository();
    }

    private function getProjects(Request $request): array
    {
        return $this->filters->projects(
            [
                'search' => $request->getString('search'),
                'status' => $request->getString('status'),
                'priority' => $request->getString('priority')
            ],
            $request->getString('sort', 'id'),
            $request->getString('direction', 'ASC'),
            max(1, $request->getInt('page', 1)),
            min(100, max(1, $request->getInt('per_page', 10)))
        );
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        return $this->render('projects/index', [
            'title' => 'Proiecte - TaskFlow',
            'projects' => $this->getProjects($request)
        ]);
    }

    public function show(
        Request $request,
        array $params = []
    ): Response {
        $id = filter_var(
            $params['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            return $this->notFound('Proiect inexistent.');
        }

        $project = $this->projects->findById($id);

        if ($project === null) {
            return $this->notFound('Proiect inexistent.');
        }

        return $this->render('projects/show', [
            'title' => $project->getName(),
            'project' => $project,
            'tasks' => $this->tasks->findByProject($id),
            'members' => $this->projects->getMembers($id),
            'progress' => $this->projects->getProgress($id)
        ]);
    }

    public function api(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->getProjects($request)
        );
    }

    public function apiShow(
        Request $request,
        array $params = []
    ): Response {
        $id = filter_var(
            $params['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            return $this->json([
                'error' => 'Proiect inexistent.'
            ], 404);
        }

        $project = $this->projects->findById($id);

        if ($project === null) {
            return $this->json([
                'error' => 'Proiect inexistent.'
            ], 404);
        }

        return $this->json([
            'project' => $project,
            'tasks' => $this->tasks->findByProject($id),
            'progress' => $this->projects->getProgress($id)
        ]);
    }
}