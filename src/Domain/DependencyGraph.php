<?php
declare(strict_types=1);

namespace TaskFlow\Domain;

use InvalidArgumentException;
use RuntimeException;
use TaskFlow\Validation\TaskDependencyValidator;

final class DependencyGraph
{
    private array $dependencies = [];

    public function __construct(array $relations = [])
    {
        foreach ($relations as $relation) {
            if (!is_array($relation)) {
                throw new InvalidArgumentException(
                    'Relatie invalida.'
                );
            }

            $data = TaskDependencyValidator::validate(
                $relation
            );

            $this->add(
                $data['task_id'],
                $data['depends_on_task_id']
            );
        }
    }

    public function add(int $taskId, int $dependsOnId): void
    {
        TaskDependencyValidator::validate([
            'task_id' => $taskId,
            'depends_on_task_id' => $dependsOnId
        ]);

        if ($this->has($taskId, $dependsOnId)) {
            throw new InvalidArgumentException(
                'Dependenta exista deja.'
            );
        }

        if ($this->reaches($dependsOnId, $taskId)) {
            throw new InvalidArgumentException(
                'Dependenta circulara detectata.'
            );
        }

        $this->dependencies[$taskId][$dependsOnId] = true;
    }

    public function has(int $taskId, int $dependsOnId): bool
    {
        return isset(
            $this->dependencies[$taskId][$dependsOnId]
        );
    }

    public function remove(int $taskId, int $dependsOnId): bool
    {
        if (!$this->has($taskId, $dependsOnId)) {
            return false;
        }

        unset($this->dependencies[$taskId][$dependsOnId]);

        if ($this->dependencies[$taskId] === []) {
            unset($this->dependencies[$taskId]);
        }

        return true;
    }

    private function reaches(int $start, int $target): bool
    {
        $stack = [$start];
        $visited = [];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $target) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            foreach (
                $this->dependencies[$current] ?? []
                as $next => $_
            ) {
                $stack[] = (int) $next;
            }
        }

        return false;
    }

    public function prerequisites(int $taskId): array
    {
        $result = array_map(
            'intval',
            array_keys($this->dependencies[$taskId] ?? [])
        );

        sort($result, SORT_NUMERIC);

        return $result;
    }

    public function all(): array
    {
        $result = [];

        foreach ($this->dependencies as $taskId => $items) {
            foreach ($items as $dependsOnId => $_) {
                $result[] = [
                    'task_id' => (int) $taskId,
                    'depends_on_task_id' => (int) $dependsOnId
                ];
            }
        }

        usort(
            $result,
            static fn(array $a, array $b): int =>
                [$a['task_id'], $a['depends_on_task_id']]
                <=>
                [$b['task_id'], $b['depends_on_task_id']]
        );

        return $result;
    }

    public function topologicalOrder(array $taskIds = []): array
    {
        $nodes = [];

        foreach ($taskIds as $id) {
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException(
                    'ID sarcina invalid.'
                );
            }

            $nodes[$id] = true;
        }

        foreach ($this->all() as $relation) {
            $nodes[$relation['task_id']] = true;
            $nodes[$relation['depends_on_task_id']] = true;
        }

        $indegree = [];
        $successors = [];

        foreach (array_keys($nodes) as $id) {
            $indegree[$id] = 0;
            $successors[$id] = [];
        }

        foreach ($this->all() as $relation) {
            $task = $relation['task_id'];
            $required = $relation['depends_on_task_id'];

            $indegree[$task]++;
            $successors[$required][] = $task;
        }

        $ready = [];

        foreach ($indegree as $id => $degree) {
            if ($degree === 0) {
                $ready[] = (int) $id;
            }
        }

        sort($ready, SORT_NUMERIC);

        $ordered = [];

        while ($ready !== []) {
            $id = array_shift($ready);
            $ordered[] = $id;

            foreach ($successors[$id] as $next) {
                $indegree[$next]--;

                if ($indegree[$next] === 0) {
                    $ready[] = $next;
                }
            }

            sort($ready, SORT_NUMERIC);
        }

        if (count($ordered) !== count($nodes)) {
            throw new RuntimeException(
                'Graful contine un ciclu.'
            );
        }

        return $ordered;
    }
}
