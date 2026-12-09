<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use InvalidArgumentException;
use TaskFlow\Domain\DependencyGraph;
use TaskFlow\Validation\TaskDependencyValidator;

final class TaskDependencyService
{
    private DependencyGraph $graph;

    public function __construct(
        array $relations = []
    ) {
        $this->graph = new DependencyGraph(
            $relations
        );
    }

    public function addDependency(
        array $input
    ): array {
        $data = TaskDependencyValidator::validate(
            $input
        );

        $this->graph->add(
            $data['task_id'],
            $data['depends_on_task_id']
        );

        return $data;
    }

    public function removeDependency(
        int $taskId,
        int $dependsOnId
    ): bool {
        return $this->graph->remove(
            $taskId,
            $dependsOnId
        );
    }

    public function getDependencies(
        int $taskId
    ): array {
        if ($taskId <= 0) {
            throw new InvalidArgumentException(
                'ID sarcina invalid.'
            );
        }

        return $this->graph->prerequisites(
            $taskId
        );
    }

    public function canStart(
        int $taskId,
        array $completedTaskIds
    ): bool {
        if ($taskId <= 0) {
            throw new InvalidArgumentException(
                'ID sarcina invalid.'
            );
        }

        $completed = [];

        foreach ($completedTaskIds as $id) {
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException(
                    'Lista sarcinilor finalizate este invalida.'
                );
            }

            $completed[$id] = true;
        }

        foreach (
            $this->graph->prerequisites($taskId)
            as $requiredId
        ) {
            if (!isset($completed[$requiredId])) {
                return false;
            }
        }

        return true;
    }

    public function getBlockingTasks(
        int $taskId,
        array $completedTaskIds
    ): array {
        if ($taskId <= 0) {
            throw new InvalidArgumentException(
                'ID sarcina invalid.'
            );
        }

        $completed = [];

        foreach ($completedTaskIds as $id) {
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException(
                    'Lista sarcinilor finalizate este invalida.'
                );
            }

            $completed[$id] = true;
        }

        return array_values(array_filter(
            $this->graph->prerequisites($taskId),
            static fn(int $id): bool =>
                !isset($completed[$id])
        ));
    }

    public function executionOrder(
        array $taskIds = []
    ): array {
        return $this->graph->topologicalOrder(
            $taskIds
        );
    }

    public function allDependencies(): array
    {
        return $this->graph->all();
    }
}
