<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use PDO;
use RuntimeException;
use InvalidArgumentException;
use Throwable;
use TaskFlow\Database\Database;
use TaskFlow\Domain\DependencyGraph;
use TaskFlow\Validation\TaskDependencyValidator;

final class TaskDependencyManagementService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    private function dependencyColumn(): string
    {
        $statement = $this->pdo->query(
            'SHOW COLUMNS FROM `task_dependencies`'
        );

        $columns = array_column(
            $statement->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );

        if (!in_array('task_id', $columns, true)) {
            throw new RuntimeException(
                'Lipseste coloana task_id.'
            );
        }

        foreach ([
            'depends_on_task_id',
            'depends_on_id',
            'prerequisite_task_id'
        ] as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Nu am identificat coloana dependentei ' .
            'din tabela task_dependencies.'
        );
    }

    private function dependenciesSql(): string
    {
        $column = $this->dependencyColumn();

        return 'SELECT `task_id`, `' . $column .
            '` AS depends_on_task_id FROM `task_dependencies`';
    }

    public function listTasks(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, project_id, title
             FROM tasks
             ORDER BY project_id ASC, id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listDependencies(): array
    {
        $statement = $this->pdo->query(
            $this->dependenciesSql() .
            ' ORDER BY task_id ASC, depends_on_task_id ASC'
        );

        return array_map(
            static fn(array $row): array => [
                'task_id' => (int) $row['task_id'],
                'depends_on_task_id' =>
                    (int) $row['depends_on_task_id']
            ],
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function countDependencies(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM task_dependencies'
        )->fetchColumn();
    }

    private function taskProject(int $taskId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT project_id FROM tasks WHERE id = :id'
        );

        $statement->execute([':id' => $taskId]);

        $projectId = $statement->fetchColumn();

        if ($projectId === false) {
            throw new InvalidArgumentException(
                'Sarcina nu exista: ' . $taskId
            );
        }

        return (int) $projectId;
    }

    private function validatePair(array $data): int
    {
        $projectA = $this->taskProject(
            $data['task_id']
        );

        $projectB = $this->taskProject(
            $data['depends_on_task_id']
        );

        if ($projectA !== $projectB) {
            throw new InvalidArgumentException(
                'Sarcinile trebuie sa apartina aceluiasi proiect.'
            );
        }

        return $projectA;
    }

    private function lockProject(int $projectId): void
    {
        if (
            $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
            !== 'mysql'
        ) {
            throw new RuntimeException(
                'Scrierea necesita MySQL/MariaDB.'
            );
        }

        $statement = $this->pdo->prepare(
            'SELECT id FROM projects
             WHERE id = :id FOR UPDATE'
        );

        $statement->execute([':id' => $projectId]);

        if ($statement->fetchColumn() === false) {
            throw new RuntimeException(
                'Proiectul nu exista.'
            );
        }

        $statement->closeCursor();
    }

    public function add(array $input): void
    {
        $data = TaskDependencyValidator::validate(
            $input
        );

        $this->validatePair($data);

        $ownTransaction = !$this->pdo->inTransaction();

        if ($ownTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $projectId = $this->validatePair($data);

            $this->lockProject($projectId);

            $relations = $this->listDependencies();

            $graph = new DependencyGraph($relations);

            $graph->add(
                $data['task_id'],
                $data['depends_on_task_id']
            );

            $column = $this->dependencyColumn();

            $sql = 'INSERT INTO `task_dependencies`
                (`task_id`, `' . $column . '`)
                VALUES (:task_id, :depends_on_id)';

            $statement = $this->pdo->prepare($sql);

            $statement->execute([
                ':task_id' => $data['task_id'],
                ':depends_on_id' =>
                    $data['depends_on_task_id']
            ]);

            if ($ownTransaction) {
                $this->pdo->commit();
            }

        } catch (Throwable $error) {
            if (
                $ownTransaction
                && $this->pdo->inTransaction()
            ) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function remove(array $input): bool
    {
        $data = TaskDependencyValidator::validate(
            $input
        );

        $projectId = $this->validatePair($data);
        $ownTransaction = !$this->pdo->inTransaction();

        if ($ownTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->lockProject($projectId);

            $column = $this->dependencyColumn();

            $sql = 'DELETE FROM `task_dependencies`
                WHERE `task_id` = :task_id
                AND `' . $column . '` = :depends_on_id';

            $statement = $this->pdo->prepare($sql);

            $statement->execute([
                ':task_id' => $data['task_id'],
                ':depends_on_id' =>
                    $data['depends_on_task_id']
            ]);

            $deleted = $statement->rowCount() > 0;

            if ($ownTransaction) {
                $this->pdo->commit();
            }

            return $deleted;

        } catch (Throwable $error) {
            if (
                $ownTransaction
                && $this->pdo->inTransaction()
            ) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function executionOrder(): array
    {
        $graph = new DependencyGraph(
            $this->listDependencies()
        );

        $ids = array_map(
            static fn(array $task): int =>
                (int) $task['id'],
            $this->listTasks()
        );

        return $graph->topologicalOrder($ids);
    }
}
