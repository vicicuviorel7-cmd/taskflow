<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Repository\TeamRepository;

final class TeamController extends AbstractController
{
    private TeamRepository $teams;

    public function __construct(
        ?TeamRepository $teams = null
    ) {
        $this->teams = $teams ?? new TeamRepository();
    }

    private function getTeams(Request $request): array
    {
        $search = $request->getString('search');

        return $search !== ''
            ? $this->teams->search($search)
            : $this->teams->findAll();
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        return $this->render('teams/index', [
            'title' => 'Echipe - TaskFlow',
            'teams' => $this->getTeams($request),
            'statistics' => $this->teams->getStatistics()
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
            return $this->notFound('Echipa inexistenta.');
        }

        $team = $this->teams->findById($id);

        if ($team === null) {
            return $this->notFound('Echipa inexistenta.');
        }

        return $this->render('teams/show', [
            'title' => $team->getName(),
            'team' => $team,
            'members' => $this->teams->getMembers($id),
            'projects' => $this->teams->getProjects($id)
        ]);
    }

    public function api(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->getTeams($request)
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
                'error' => 'Echipa inexistenta.'
            ], 404);
        }

        $team = $this->teams->findById($id);

        if ($team === null) {
            return $this->json([
                'error' => 'Echipa inexistenta.'
            ], 404);
        }

        return $this->json([
            'team' => $team,
            'members' => $this->teams->getMembers($id),
            'projects' => $this->teams->getProjects($id)
        ]);
    }
}