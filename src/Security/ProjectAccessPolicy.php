<?php
declare(strict_types=1);

namespace TaskFlow\Security;

use TaskFlow\Entity\Project;
use TaskFlow\Entity\Task;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TaskRepository;
use TaskFlow\Repository\UserRepository;

final class ProjectAccessPolicy
{
    private ProjectRepository $projects;
    private TaskRepository $tasks;
    private UserRepository $users;

    public function __construct(
        ?ProjectRepository $projects = null,
        ?TaskRepository $tasks = null,
        ?UserRepository $users = null
    ) {
        $this->projects = $projects ?? new ProjectRepository();
        $this->tasks = $tasks ?? new TaskRepository();
        $this->users = $users ?? new UserRepository();
    }

    public function canViewProject(
        int $userId,
        int $projectId
    ): bool {
        if ($userId <= 0 || $projectId <= 0) {
            return false;
        }

        $user = $this->users->findById($userId);

        if ($user === null || !$user->isActive()) {
            return false;
        }

        $project = $this->projects->findById($projectId);

        if (!$project instanceof Project) {
            return false;
        }

        if ($this->users->hasRole($userId, 'admin')) {
            return true;
        }

        if ($project->getOwnerId() === $userId) {
            return true;
        }

        return $this->projects->hasMember(
            $projectId,
            $userId
        );
    }

    public function canManageProject(
        int $userId,
        int $projectId
    ): bool {
        if ($userId <= 0 || $projectId <= 0) {
            return false;
        }

        $user = $this->users->findById($userId);

        if ($user === null || !$user->isActive()) {
            return false;
        }

        $project = $this->projects->findById($projectId);

        if (!$project instanceof Project) {
            return false;
        }

        return $this->users->hasRole($userId, 'admin')
            || $project->getOwnerId() === $userId;
    }

    public function canViewTask(
        int $userId,
        int $taskId
    ): bool {
        if ($taskId <= 0) {
            return false;
        }

        $task = $this->tasks->findById($taskId);

        if (!$task instanceof Task) {
            return false;
        }

        return $this->canViewProject(
            $userId,
            $task->getProjectId()
        );
    }
}
