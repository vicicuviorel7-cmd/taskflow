<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Repository\StatisticsRepository;

final class DashboardController extends AbstractController
{
    private StatisticsRepository $statistics;

    public function __construct(
        ?StatisticsRepository $statistics = null
    ) {
        $this->statistics = $statistics
            ?? new StatisticsRepository();
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        return $this->render('dashboard/index', [
            'title' => 'Dashboard - TaskFlow',
            'dashboard' => $this->statistics->getDashboard()
        ]);
    }

    public function api(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->statistics->getDashboard()
        );
    }

    public function statistics(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->statistics->getDashboardStatistics()
        );
    }

    public function kanban(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->statistics->getKanbanStatistics()
        );
    }
}