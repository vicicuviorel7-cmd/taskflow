<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;
use TaskFlow\Service\DeadlineDataService;

final class DeadlineController extends AbstractController
{
    private AuthService $auth;
    private DeadlineDataService $service;

    public function __construct(
        ?AuthService $auth = null,
        ?DeadlineDataService $service = null
    ) {
        $this->auth = $auth ?? new AuthService();
        $this->service = $service
            ?? new DeadlineDataService();
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        if (
            !$this->auth->check()
            || !$this->auth->isAdmin()
            || $this->auth->id() === null
        ) {
            return $this->forbidden();
        }

        $error = null;

        $result = [
            'tasks' => [],
            'alerts' => [],
            'summary' => [
                'total' => 0,
                'overdue' => 0,
                'today' => 0,
                'soon' => 0,
                'upcoming' => 0,
                'no_deadline' => 0,
                'completed' => 0
            ]
        ];

        $projectInput = $request->getString(
            'project_id'
        );

        $warningInput = $request->getString(
            'warning_days'
        );

        $projectId = null;
        $warningDays = 3;

        try {
            if ($projectInput !== '') {
                $projectId = filter_var(
                    $projectInput,
                    FILTER_VALIDATE_INT
                );

                if ($projectId === false || $projectId <= 0) {
                    throw new InvalidArgumentException(
                        'ID proiect invalid.'
                    );
                }
            }

            if ($warningInput !== '') {
                $warningDays = filter_var(
                    $warningInput,
                    FILTER_VALIDATE_INT
                );

                if (
                    $warningDays === false
                    || $warningDays < 1
                    || $warningDays > 30
                ) {
                    throw new InvalidArgumentException(
                        'Intervalul trebuie sa fie 1-30 zile.'
                    );
                }
            }

            $result = $this->service->report(
                $projectId,
                $warningDays
            );

        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();

        } catch (RuntimeException $exception) {
            error_log($exception->__toString());
            $error = 'Nu s-au putut incarca alertele. ' .
                'Verifica schema MySQL si statusurile.';

        } catch (Throwable $exception) {
            error_log($exception->__toString());
            $error = 'A aparut o eroare la generarea alertelor.';
        }

        return $this->render('deadlines/index', [
            'title' => 'Termene si alerte - TaskFlow',
            'deadlineItems' => $result['alerts'],
            'deadlineSummary' => $result['summary'],
            'deadlineTasks' => $result['tasks'],
            'selectedProject' => $projectInput,
            'warningDays' => $warningDays,
            'error' => $error
        ]);
    }
}
