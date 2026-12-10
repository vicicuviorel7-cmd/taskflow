<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use InvalidArgumentException;
use TaskFlow\Audit\AuditEventValidator;
use TaskFlow\Audit\AuditRepository;
use TaskFlow\Audit\AuditTrail;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;

final class ActivityController extends AbstractController
{
    private AuthService $auth;
    private AuditRepository $repository;

    public function __construct(
        ?AuthService $auth = null,
        ?AuditRepository $repository = null
    ) {
        $this->auth = $auth ?? new AuthService();

        $this->repository = $repository
            ?? new AuditRepository();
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

        $actionInput = $request->getString('action');
        $actorInput = $request->getString('actor_id');
        $outcomeInput = $request->getString('outcome');

        $action = $actionInput === ''
            ? null
            : $actionInput;

        $outcome = $outcomeInput === ''
            ? null
            : $outcomeInput;

        $actorId = null;
        $error = null;
        $events = [];

        try {
            if ($actorInput !== '') {
                $actorId = filter_var(
                    $actorInput,
                    FILTER_VALIDATE_INT
                );

                if (
                    $actorId === false
                    || $actorId <= 0
                ) {
                    throw new InvalidArgumentException(
                        'ID utilizator invalid.'
                    );
                }
            }

            $events = $this->repository->recent(
                100,
                $action,
                $actorId,
                $outcome
            );

        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        }

        // Statistici pentru evenimentele afisate.
        $trail = new AuditTrail($events);

        return $this->render('activity/index', [
            'title' => 'Jurnal de activitate - TaskFlow',
            'auditEvents' => $events,
            'auditSummary' => $trail->summary(),
            'auditActions' => AuditEventValidator::ACTIONS,
            'selectedAction' => $actionInput,
            'selectedActor' => $actorInput,
            'selectedOutcome' => $outcomeInput,
            'auditError' => $error
        ]);
    }
}
