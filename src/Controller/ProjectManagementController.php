<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;
use TaskFlow\Service\AuthService;
use TaskFlow\Service\ProjectManagementService;
use TaskFlow\Repository\TeamRepository;
use TaskFlow\Repository\UserRepository;

final class ProjectManagementController extends AbstractController
{
    private ProjectManagementService $service;
    private AuthService $auth;

    public function __construct(
        ?ProjectManagementService $service = null,
        ?AuthService $auth = null
    ) {
        $this->service = $service
            ?? new ProjectManagementService();

        $this->auth = $auth ?? new AuthService();
    }

    private function currentUserId(): int
    {
        $id = $this->auth->id();

        if ($id === null) {
            throw new RuntimeException(
                'Autentificare necesara.',
                401
            );
        }

        return $id;
    }

    private function projectId(array $params): int
    {
        $id = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id <= 0) {
            throw new InvalidArgumentException(
                'Identificatorul proiectului este invalid.'
            );
        }

        return $id;
    }

    private function form(
        mixed $project = null,
        ?string $error = null,
        int $status = 200
    ): Response {
        $teams = new TeamRepository();
        $users = new UserRepository();

        return $this->render('projects/form', [
            'title' => $project === null
                ? 'Proiect nou - TaskFlow'
                : 'Modificare proiect - TaskFlow',
            'project' => $project,
            'teams' => $teams->findAll(),
            'users' => $users->findActive(),
            'error' => $error
        ], $status);
    }

    private function invalidCsrf(Request $request): bool
    {
        return !Csrf::validate(
            $request->getString('_csrf')
        );
    }

    public function create(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->auth->isAdmin()) {
            return $this->forbidden();
        }

        return $this->form();
    }

    public function store(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->auth->isAdmin()) {
            return $this->forbidden();
        }

        if ($this->invalidCsrf($request)) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $id = $this->service->create(
                $this->currentUserId(),
                $request->all()
            );

            Session::flash(
                'project_success',
                'Proiectul a fost creat cu succes.'
            );

            return $this->redirect('/projects/' . $id);

        } catch (InvalidArgumentException $error) {
            return $this->form(
                null,
                $error->getMessage(),
                422
            );

        } catch (RuntimeException $error) {
            return $this->forbidden();
        }
    }

    public function edit(
        Request $request,
        array $params = []
    ): Response {
        try {
            $project = $this->service->findForEdit(
                $this->currentUserId(),
                $this->projectId($params)
            );

            if ($project === null) {
                return $this->notFound();
            }

            return $this->form($project);

        } catch (InvalidArgumentException $error) {
            return $this->notFound();

        } catch (RuntimeException $error) {
            return $this->forbidden();
        }
    }

    public function update(
        Request $request,
        array $params = []
    ): Response {
        if ($this->invalidCsrf($request)) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $id = $this->projectId($params);

            $updated = $this->service->update(
                $this->currentUserId(),
                $id,
                $request->all()
            );

            if (!$updated) {
                return $this->notFound();
            }

            Session::flash(
                'project_success',
                'Modificarile au fost salvate cu succes.'
            );

            return $this->redirect('/projects/' . $id);

        } catch (InvalidArgumentException $error) {
            return $this->badRequest(
                $error->getMessage()
            );

        } catch (RuntimeException $error) {
            return $this->forbidden();
        }
    }

    public function destroy(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->auth->isAdmin()) {
            return $this->forbidden();
        }

        if ($this->invalidCsrf($request)) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $id = $this->projectId($params);

            $deleted = $this->service->delete(
                $this->currentUserId(),
                $id
            );

            if ($deleted) {
                Session::flash(
                    'project_success',
                    'Proiectul a fost sters cu succes.'
                );
            } else {
                Session::flash(
                    'project_error',
                    'Proiectul nu poate fi sters. ' .
                    'Verifica sarcinile si membrii asociati.'
                );
            }

            return $this->redirect('/projects');

        } catch (InvalidArgumentException $error) {
            return $this->badRequest(
                $error->getMessage()
            );

        } catch (RuntimeException $error) {
            Session::flash(
                'project_error',
                'Operatia nu a putut fi finalizata.'
            );

            return $this->redirect('/projects');

        } catch (Throwable $error) {
            error_log($error->__toString());

            Session::flash(
                'project_error',
                'A aparut o eroare la stergerea proiectului.'
            );

            return $this->redirect('/projects');
        }
    }
}
