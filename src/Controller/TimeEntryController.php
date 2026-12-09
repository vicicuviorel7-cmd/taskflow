<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Repository\TimeEntryRepository;
use TaskFlow\Repository\FilterRepository;

final class TimeEntryController extends AbstractController
{
    private TimeEntryRepository $entries;
    private FilterRepository $filters;

    public function __construct()
    {
        $this->entries = new TimeEntryRepository();
        $this->filters = new FilterRepository();
    }

    private function getEntries(Request $request): array
    {
        $filters = [
            'search' => $request->getString('search'),
            'work_date' => $request->getString('work_date')
        ];

        foreach (['task_id', 'user_id'] as $key) {
            $value = $request->getInt($key);

            if ($value > 0) {
                $filters[$key] = $value;
            }
        }

        return $this->filters->timeEntries(
            $filters,
            $request->getString('sort', 'work_date'),
            $request->getString('direction', 'DESC'),
            max(1, $request->getInt('page', 1)),
            min(100, max(1, $request->getInt('per_page', 10)))
        );
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        return $this->render('time/index', [
            'title' => 'Pontaj - TaskFlow',
            'entries' => $this->getEntries($request),
            'total_minutes' => $this->entries->getTotalMinutes(),
            'total_hours' => $this->entries->getTotalHours(),
            'users' => $this->entries->getUserStatistics()
        ]);
    }

    public function api(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->getEntries($request)
        );
    }

    public function statistics(
        Request $request,
        array $params = []
    ): Response {
        return $this->json([
            'total_minutes' =>
                $this->entries->getTotalMinutes(),
            'total_hours' =>
                $this->entries->getTotalHours(),
            'users' =>
                $this->entries->getUserStatistics(),
            'daily' =>
                $this->entries->getDailyStatistics()
        ]);
    }

    public function details(
        Request $request,
        array $params = []
    ): Response {
        return $this->json(
            $this->entries->getDetails()
        );
    }
}