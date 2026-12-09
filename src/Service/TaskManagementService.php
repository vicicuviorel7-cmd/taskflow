<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use InvalidArgumentException;
use RuntimeException;
use TaskFlow\Entity\Task;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskStatusRepository;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\ProjectAccessPolicy;
use TaskFlow\Validation\TaskValidator;

final class TaskManagementService
{
    private TaskRepository $tasks;
    private ProjectRepository $projects;
    private TaskStatusRepository $statuses;
    private UserRepository $users;
    private ProjectAccessPolicy $policy;

    public function __construct(
        ?TaskRepository $tasks = null,
        ?ProjectRepository $projects = null,
        ?TaskStatusRepository $statuses = null,
        ?UserRepository $users = null,
        ?ProjectAccessPolicy $policy = null
    ) {
        $this->tasks = $tasks
            ?? new TaskRepository();

        $this->projects = $projects
            ?? new ProjectRepository();

        $this->statuses = $statuses
            ?? new TaskStatusRepository();

        $this->users = $users
            ?? new UserRepository();

        $this->policy = $policy
            ?? new ProjectAccessPolicy();
    }

    private function requireUser(int $userId): void
    {
        $user = $this->users->findById($userId);

        if ($user === null || !$user->isActive()) {
            throw new RuntimeException(
                'Autentificare necesara.',
                401
            );
        }
    }

    private function requireProjectPermission(
        int $userId,
        int $projectId
    ): void {
        $this->requireUser($userId);

        if (!$this->policy->canManageProject(
            $userId,
            $projectId
        )) {
            throw new RuntimeException(
                'Nu ai permisiunea de a gestiona sarcinile.',
                403
            );
        }
    }

    private function checkReferences(array $data): void
    {
        if (
            $this->projects->findById(
                $data['project_id']
            ) === null
        ) {
            throw new InvalidArgumentException(
                'Proiectul selectat nu exista.'
            );
        }

        if (
            $this->statuses->findById(
                $data['status_id']
            ) === null
        ) {
            throw new InvalidArgumentException(
                'Statusul selectat nu exista.'
            );
        }

        if ($data['assigned_to'] !== null) {
            $user = $this->users->findById(
                $data['assigned_to']
            );

            if ($user === null || !$user->isActive()) {
                throw new InvalidArgumentException(
                    'Responsabilul nu exista sau este inactiv.'
                );
            }

            if (!$this->policy->canViewProject(
                $data['assigned_to'],
                $data['project_id']
            )) {
                throw new InvalidArgumentException(
                    'Responsabilul nu are acces la proiect.'
                );
            }
        }
    }

    public function create(
        int $currentUserId,
        array $input
    ): int {
        $data = TaskValidator::validate($input);

        $this->requireProjectPermission(
            $currentUserId,
            $data['project_id']
        );

        $this->checkReferences($data);

        $task = new Task(
            null,
            $data['project_id'],
            $data['assigned_to'],
            $data['status_id'],
            $data['title'],
            $data['description'],
            $data['priority'],
            $data['estimated_hours'],
            $data['duration_days'],
            $data['position']
        );

        return $this->tasks->create($task);
    }

    public function update(
        int $currentUserId,
        int $taskId,
        array $input
    ): bool {
        $this->requireUser($currentUserId);

        $task = $this->tasks->findById($taskId);

        if (!$task instanceof Task) {
            return false;
        }

        $this->requireProjectPermission(
            $currentUserId,
            $task->getProjectId()
        );

        $data = TaskValidator::validate($input);

        // Mutarea unei sarcini intre proiecte
        // este rezervata administratorului.
        if (
            $data['project_id'] !== $task->getProjectId()
        ) {
            if (!$this->users->hasRole(
                $currentUserId,
                'admin'
            )) {
                throw new RuntimeException(
                    'Nu poti muta sarcina in alt proiect.',
                    403
                );
            }

            $this->requireProjectPermission(
                $currentUserId,
                $data['project_id']
            );
        }

        $this->checkReferences($data);

        $task->setProjectId($data['project_id']);
        $task->setAssignedTo($data['assigned_to']);
        $task->setStatusId($data['status_id']);
        $task->setTitle($data['title']);
        $task->setDescription($data['description']);
        $task->setPriority($data['priority']);
        $task->setEstimatedHours(
            $data['estimated_hours']
        );
        $task->setDurationDays(
            $data['duration_days']
        );
        $task->setPosition($data['position']);

        return $this->tasks->update($task);
    }

    public function delete(
        int $currentUserId,
        int $taskId
    ): bool {
        $this->requireUser($currentUserId);

        $task = $this->tasks->findById($taskId);

        if (!$task instanceof Task) {
            return false;
        }

        $this->requireProjectPermission(
            $currentUserId,
            $task->getProjectId()
        );

        return $this->tasks->delete($taskId);
    }

    public function findForEdit(
        int $currentUserId,
        int $taskId
    ): ?Task {
        $this->requireUser($currentUserId);

        $task = $this->tasks->findById($taskId);

        if (!$task instanceof Task) {
            return null;
        }

        $this->requireProjectPermission(
            $currentUserId,
            $task->getProjectId()
        );

        return $task;
    }
}
