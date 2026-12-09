<?php
declare(strict_types=1);

namespace TaskFlow\Security;

use Throwable;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;

final class SecurityGate
{
    private AuthService $auth;
    private ProjectAccessPolicy $policy;
    private AuthAudit $audit;

    public function __construct(
        ?AuthService $auth = null,
        ?ProjectAccessPolicy $policy = null,
        ?AuthAudit $audit = null
    ) {
        $this->auth = $auth ?? new AuthService();
        $this->policy = $policy ?? new ProjectAccessPolicy();
        $this->audit = $audit ?? new AuthAudit();
    }

    private function deny(
        bool $api,
        int $userId
    ): Response {
        try {
            $this->audit->record('access_denied', $userId);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }

        return $api
            ? Response::json([
                'error' => 'Acces interzis.'
            ], 403)
            : Response::html(
                '<h1>403 - Acces interzis</h1>',
                403
            );
    }

    public function check(Request $request): ?Response
    {
        $path = $request->getPath();

        if (in_array($path, ['/login', '/logout'], true)) {
            return null;
        }

        $api = str_starts_with($path, '/api/');

        if (!$this->auth->check()) {
            return $api
                ? Response::json([
                    'error' => 'Autentificare necesara.'
                ], 401)
                : Response::redirect('/login');
        }

        $userId = $this->auth->id();

        if ($userId === null) {
            return $api
                ? Response::json([
                    'error' => 'Autentificare necesara.'
                ], 401)
                : Response::redirect('/login');
        }

        // Administratorul poate accesa toate modulele.
        if ($this->auth->isAdmin()) {
            return null;
        }

        // Editare si actualizare proiect:
        // proprietarul sau administratorul.
        if (preg_match(
            '#^/projects/([1-9][0-9]*)/(edit|update)$#D',
            $path,
            $matches
        )) {
            $projectId = filter_var(
                $matches[1],
                FILTER_VALIDATE_INT
            );

            if (
                $projectId !== false
                && $this->policy->canManageProject(
                    $userId,
                    $projectId
                )
            ) {
                return null;
            }

            return $this->deny($api, $userId);
        }

        // Crearea si stergerea proiectelor
        // sunt rezervate administratorilor.
        if (
            $path === '/projects/create'
            || $path === '/projects/store'
            || preg_match(
                '#^/projects/[1-9][0-9]*/delete$#D',
                $path
            )
        ) {
            return $this->deny($api, $userId);
        }

        // Detalii proiect.
        if (preg_match(
            '#^/(?:api/)?projects/([1-9][0-9]*)$#D',
            $path,
            $matches
        )) {
            $projectId = filter_var(
                $matches[1],
                FILTER_VALIDATE_INT
            );

            if (
                $projectId !== false
                && $this->policy->canViewProject(
                    $userId,
                    $projectId
                )
            ) {
                return null;
            }
        }

        // Detalii sarcina.
        if (preg_match(
            '#^/(?:api/)?tasks/([1-9][0-9]*)$#D',
            $path,
            $matches
        )) {
            $taskId = filter_var(
                $matches[1],
                FILTER_VALIDATE_INT
            );

            if (
                $taskId !== false
                && $this->policy->canViewTask(
                    $userId,
                    $taskId
                )
            ) {
                return null;
            }
        }

        // Restul listelor si statisticilor
        // raman rezervate administratorilor.
        return $this->deny($api, $userId);
    }
}
