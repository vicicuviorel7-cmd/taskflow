<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use InvalidArgumentException;
use RuntimeException;
use TaskFlow\Entity\Project;
use TaskFlow\Repository\ProjectRepository;
use TaskFlow\Repository\TeamRepository;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Security\ProjectAccessPolicy;
use TaskFlow\Validation\ProjectValidator;

final class ProjectManagementService
{
    private ProjectRepository $projects;
    private TeamRepository $teams;
    private UserRepository $users;
    private ProjectAccessPolicy $policy;

    public function __construct(
        ?ProjectRepository $projects = null,
        ?TeamRepository $teams = null,
        ?UserRepository $users = null,
        ?ProjectAccessPolicy $policy = null
    ) {
        $this->projects = $projects
            ?? new ProjectRepository();

        $this->teams = $teams
            ?? new TeamRepository();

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

    public function create(
        int $currentUserId,
        array $input
    ): int {
        $this->requireUser($currentUserId);

        if (!$this->users->hasRole(
            $currentUserId,
            'admin'
        )) {
            throw new RuntimeException(
                'Doar administratorul poate crea proiecte.',
                403
            );
        }

        $data = ProjectValidator::validate($input);

        if ($this->teams->findById($data['team_id']) === null) {
            throw new InvalidArgumentException(
                'Echipa nu exista.'
            );
        }

        $owner = $this->users->findById(
            $data['owner_id']
        );

        if ($owner === null || !$owner->isActive()) {
            throw new InvalidArgumentException(
                'Proprietarul nu exista sau este inactiv.'
            );
        }

        $project = new Project(
            null,
            $data['team_id'],
            $data['owner_id'],
            $data['name'],
            $data['description'],
            $data['status'],
            $data['priority'],
            $data['start_date'],
            $data['end_date']
        );

        return $this->projects->create($project);
    }

    public function update(
        int $currentUserId,
        int $projectId,
        array $input
    ): bool {
        $this->requireUser($currentUserId);

        if (!$this->policy->canManageProject(
            $currentUserId,
            $projectId
        )) {
            throw new RuntimeException(
                'Nu ai dreptul sa modifici proiectul.',
                403
            );
        }

        $project = $this->projects->findById($projectId);

        if (!$project instanceof Project) {
            return false;
        }

        $data = ProjectValidator::validate($input);

        if ($this->teams->findById($data['team_id']) === null) {
            throw new InvalidArgumentException(
                'Echipa nu exista.'
            );
        }

        $owner = $this->users->findById(
            $data['owner_id']
        );

        if ($owner === null || !$owner->isActive()) {
            throw new InvalidArgumentException(
                'Proprietarul nu exista sau este inactiv.'
            );
        }

        // Numai administratorul poate transfera
        // proiectul catre o alta echipa sau persoana.
        $isAdmin = $this->users->hasRole(
            $currentUserId,
            'admin'
        );

        if (
            !$isAdmin
            && (
                $data['team_id'] !== $project->getTeamId()
                || $data['owner_id'] !== $project->getOwnerId()
            )
        ) {
            throw new RuntimeException(
                'Nu poti schimba echipa sau proprietarul.',
                403
            );
        }

        $project->setTeamId($data['team_id']);
        $project->setOwnerId($data['owner_id']);
        $project->setName($data['name']);
        $project->setDescription($data['description']);
        $project->setStatus($data['status']);
        $project->setPriority($data['priority']);
        $project->setDates(
            $data['start_date'],
            $data['end_date']
        );

        return $this->projects->update($project);
    }

    public function delete(
        int $currentUserId,
        int $projectId
    ): bool {
        $this->requireUser($currentUserId);

        if (!$this->users->hasRole(
            $currentUserId,
            'admin'
        )) {
            throw new RuntimeException(
                'Doar administratorul poate sterge proiecte.',
                403
            );
        }

        if ($projectId <= 0) {
            return false;
        }

        // Repository-ul refuza stergerea
        // proiectelor care contin sarcini.
        return $this->projects->delete($projectId);
    }

    public function findForEdit(
        int $currentUserId,
        int $projectId
    ): ?Project {
        $this->requireUser($currentUserId);

        if (!$this->policy->canManageProject(
            $currentUserId,
            $projectId
        )) {
            throw new RuntimeException(
                'Acces interzis.',
                403
            );
        }

        return $this->projects->findById($projectId);
    }
}
