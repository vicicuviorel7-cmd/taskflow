<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;
use TaskFlow\Service\ReportDataService;

final class ReportController extends AbstractController
{
    private AuthService $auth;
    private ReportDataService $reports;

    public function __construct(
        ?AuthService $auth = null,
        ?ReportDataService $reports = null
    ) {
        $this->auth = $auth ?? new AuthService();
        $this->reports = $reports ?? new ReportDataService();
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        if (
            !$this->auth->check()
            || !$this->auth->isAdmin()
        ) {
            return $this->forbidden();
        }

        $filters = [
            'date_from' => $request->getString('date_from'),
            'date_to' => $request->getString('date_to'),
            'project_id' => $request->getString('project_id'),
            'user_id' => $request->getString('user_id')
        ];

        $error = null;
        $report = [
            'summary' => [
                'total_minutes' => 0,
                'total_hours' => 0.0,
                'entry_count' => 0,
                'average_minutes' => 0.0,
                'project_count' => 0,
                'user_count' => 0,
                'by_project' => [],
                'by_user' => [],
                'by_task' => [],
                'by_date' => []
            ],
            'entries' => []
        ];

        try {
            $report = $this->reports->report($filters);

        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();

        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Raportul nu poate fi generat. ' .
                'Verifica filtrele sau structura MySQL.';

        } catch (Throwable $exception) {
            error_log($exception->__toString());
            $error = 'A aparut o eroare la generarea raportului.';
        }

        return $this->render('reports/index', [
            'title' => 'Rapoarte - TaskFlow',
            'report' => $report,
            'filters' => $filters,
            'projects' => $this->reports->projects(),
            'users' => $this->reports->users(),
            'error' => $error
        ]);
    }
}
