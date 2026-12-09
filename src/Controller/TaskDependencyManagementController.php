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
use TaskFlow\Service\TaskDependencyManagementService;

final class TaskDependencyManagementController
    extends AbstractController
{
    private AuthService $auth;
    private TaskDependencyManagementService $service;

    public function __construct(
        ?AuthService $auth = null,
        ?TaskDependencyManagementService $service = null
    ) {
        $this->auth = $auth ?? new AuthService();

        $this->service = $service
            ?? new TaskDependencyManagementService();
    }

    private function authorized(): bool
    {
        return $this->auth->check()
            && $this->auth->isAdmin()
            && $this->auth->id() !== null;
    }

    public function index(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->authorized()) {
            return $this->forbidden();
        }

        return $this->render(
            'dependencies/index',
            [
                'title' => 'Dependente sarcini - TaskFlow',
                'tasks' => $this->service->listTasks(),
                'relations' =>
                    $this->service->listDependencies()
            ]
        );
    }

    public function store(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->authorized()) {
            return $this->forbidden();
        }

        if (!Csrf::validate(
            $request->getString('_csrf')
        )) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $this->service->add($request->all());

            Session::flash(
                'dependency_success',
                'Dependenta a fost adaugata cu succes.'
            );

            return $this->redirect('/dependencies');

        } catch (InvalidArgumentException $error) {
            Session::flash(
                'dependency_error',
                $error->getMessage()
            );

            return $this->redirect('/dependencies');

        } catch (Throwable $error) {
            error_log($error->__toString());

            Session::flash(
                'dependency_error',
                'Nu s-a putut adauga dependenta.'
            );

            return $this->redirect('/dependencies');
        }
    }

    public function destroy(
        Request $request,
        array $params = []
    ): Response {
        if (!$this->authorized()) {
            return $this->forbidden();
        }

        if (!Csrf::validate(
            $request->getString('_csrf')
        )) {
            return $this->badRequest(
                'Token CSRF invalid.'
            );
        }

        try {
            $deleted = $this->service->remove(
                $request->all()
            );

            Session::flash(
                $deleted
                    ? 'dependency_success'
                    : 'dependency_error',
                $deleted
                    ? 'Dependenta a fost eliminata.'
                    : 'Dependenta nu a fost gasita.'
            );

            return $this->redirect('/dependencies');

        } catch (InvalidArgumentException $error) {
            Session::flash(
                'dependency_error',
                $error->getMessage()
            );

            return $this->redirect('/dependencies');

        } catch (Throwable $error) {
            error_log($error->__toString());

            Session::flash(
                'dependency_error',
                'Nu s-a putut elimina dependenta.'
            );

            return $this->redirect('/dependencies');
        }
    }
}
