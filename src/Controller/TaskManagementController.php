<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use InvalidArgumentException;
use RuntimeException;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;
use TaskFlow\Service\AuthService;
use TaskFlow\Service\TaskManagementService;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\UserRepository;

final class TaskManagementController extends AbstractController
{
    private TaskManagementService $service;
    private AuthService $auth;

    public function __construct(
        ?TaskManagementService $service = null,
        ?AuthService $auth = null
    ) {
        $this->service = $service
            ?? new TaskManagementService();

        $this->auth = $auth
            ?? new AuthService();
    }

    private function userId(): int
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

    private function taskId(array $params): int
    {
        $id = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $id === false
            || $id === null
            || $id <= 0
        ) {
            throw new InvalidArgumentException(
                'ID sarcina invalid.'
            );
        }

        return $id;
    }

    private function form(
        mixed $task = null,
        ?string $error = null,
        int $statusCode = 200
    ): Response {
        $projects = new ProjectRepository();
        $statuses = new TaskStatusRepository();
        $users = new UserRepository();

        return $this->render('tasks/form', [
            'title' => $task === null
                ? 'Sarcina noua - TaskFlow'
                : 'Modificare sarcina - TaskFlow',
            'task' => $task,
            'projects' => $projects->findAll(),
            'statuses' => $statuses->findOrdered(),
            'users' => $users->findActive(),
            'error' => $error
        ], $statusCode);
    }

    public function create(
        Request $request,
        array $params = []
    ): Response {
        try {
            $this->userId();

            return $this->form();
        } catch (RuntimeException) {
            return $this->forbidden();
        }
    }

    public function store(
        Request $request,
        array $params = []
    ): Response {
        if (!Csrf::validate(
            $request->getString('_csrf')
        )) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $id = $this->service->create(
                $this->userId(),
                $request->all()
            );

            Session::flash(
                'task_success',
                'Sarcina a fost creata cu succes.'
            );

            return $this->redirect('/tasks/' . $id);

        } catch (InvalidArgumentException $error) {
            return $this->form(
                null,
                $error->getMessage(),
                422
            );

        } catch (RuntimeException) {
            return $this->forbidden();
        }
    }

    public function edit(
        Request $request,
        array $params = []
    ): Response {
        try {
            $task = $this->service->findForEdit(
                $this->userId(),
                $this->taskId($params)
            );

            if ($task === null) {
                return $this->notFound();
            }

            return $this->form($task);

        } catch (InvalidArgumentException) {
            return $this->notFound();
        } catch (RuntimeException) {
            return $this->forbidden();
        }
    }

    public function update(
        Request $request,
        array $params = []
    ): Response {
        if (!Csrf::validate(
            $request->getString('_csrf')
        )) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $id = $this->taskId($params);

            $updated = $this->service->update(
                $this->userId(),
                $id,
                $request->all()
            );

            if (!$updated) {
                return $this->notFound();
            }

            Session::flash(
                'task_success',
                'Sarcina a fost modificata cu succes.'
            );

            return $this->redirect('/tasks/' . $id);

        } catch (InvalidArgumentException $error) {
            return $this->badRequest(
                $error->getMessage()
            );

        } catch (RuntimeException) {
            return $this->forbidden();
        }
    }

    public function destroy(
        Request $request,
        array $params = []
    ): Response {
        if (!Csrf::validate(
            $request->getString('_csrf')
        )) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $deleted = $this->service->delete(
                $this->userId(),
                $this->taskId($params)
            );

            Session::flash(
                $deleted ? 'task_success' : 'task_error',
                $deleted
                    ? 'Sarcina a fost stearsa cu succes.'
                    : 'Sarcina nu poate fi stearsa. Verifica dependentele si pontajele.'
            );

            return $this->redirect('/tasks');

        } catch (InvalidArgumentException $error) {
            return $this->badRequest(
                $error->getMessage()
            );

        } catch (RuntimeException) {
            return $this->forbidden();
        }
    }
}
