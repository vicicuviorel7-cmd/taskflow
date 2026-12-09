<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

use PDO;
use TaskFlow\Database\Database;

final class StatisticsRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    private function countRows(string $table): int
    {
        $allowed = [
            'users',
            'teams',
            'projects',
            'tasks',
            'task_dependencies',
            'time_entries'
        ];

        if (!in_array($table, $allowed, true)) {
            throw new \InvalidArgumentException('Tabel invalid.');
        }

        return (int) $this->pdo
            ->query("SELECT COUNT(*) FROM `$table`")
            ->fetchColumn();
    }

    public function getDashboardStatistics(): array
    {
        $totalTasks = $this->countRows('tasks');

        $completedTasks = (int) $this->pdo->query(
            "SELECT COUNT(*)
             FROM tasks t
             INNER JOIN task_statuses s
                 ON s.id = t.status_id
             WHERE s.name = 'done'"
        )->fetchColumn();

        $workedMinutes = (int) $this->pdo->query(
            'SELECT COALESCE(SUM(minutes_worked), 0)
             FROM time_entries'
        )->fetchColumn();

        $estimatedHours = (float) $this->pdo->query(
            'SELECT COALESCE(SUM(estimated_hours), 0)
             FROM tasks'
        )->fetchColumn();

        $activeUsers = (int) $this->pdo->query(
            'SELECT COUNT(*) FROM users WHERE is_active = 1'
        )->fetchColumn();

        $completedProjects = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM projects
             WHERE status = 'completed'"
        )->fetchColumn();

        return [
            'total_users' => $this->countRows('users'),
            'active_users' => $activeUsers,
            'total_teams' => $this->countRows('teams'),
            'total_projects' => $this->countRows('projects'),
            'completed_projects' => $completedProjects,
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'total_dependencies' =>
                $this->countRows('task_dependencies'),
            'total_time_entries' =>
                $this->countRows('time_entries'),
            'estimated_hours' => $estimatedHours,
            'worked_minutes' => $workedMinutes,
            'worked_hours' => round($workedMinutes / 60, 2),
            'completion_rate' => $totalTasks > 0
                ? round($completedTasks / $totalTasks * 100, 2)
                : 0.0
        ];
    }

    public function getProjectStatistics(): array
    {
        $sql = "
            SELECT
                p.id,
                p.name,
                p.status,
                p.priority,
                COUNT(t.id) AS total_tasks,
                COALESCE(
                    SUM(
                        CASE WHEN s.name = 'done'
                        THEN 1 ELSE 0 END
                    ),
                    0
                ) AS completed_tasks,
                COALESCE(SUM(t.estimated_hours), 0)
                    AS estimated_hours,
                COALESCE(SUM(te.worked_minutes), 0)
                    AS worked_minutes
            FROM projects p
            LEFT JOIN tasks t
                ON t.project_id = p.id
            LEFT JOIN task_statuses s
                ON s.id = t.status_id
            LEFT JOIN (
                SELECT
                    task_id,
                    SUM(minutes_worked) AS worked_minutes
                FROM time_entries
                GROUP BY task_id
            ) te ON te.task_id = t.id
            GROUP BY
                p.id, p.name, p.status, p.priority
            ORDER BY p.id
        ";

        $rows = $this->pdo
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $total = (int) $row['total_tasks'];
            $completed = (int) $row['completed_tasks'];

            $row['progress'] = $total > 0
                ? round($completed / $total * 100, 2)
                : 0.0;

            $row['worked_hours'] = round(
                (int) $row['worked_minutes'] / 60,
                2
            );
        }

        unset($row);

        return $rows;
    }

    public function getKanbanStatistics(): array
    {
        return $this->pdo->query(
            'SELECT
                s.id,
                s.name,
                s.label,
                s.color,
                COUNT(t.id) AS total_tasks
             FROM task_statuses s
             LEFT JOIN tasks t ON t.status_id = s.id
             GROUP BY
                s.id, s.name, s.label,
                s.color, s.position
             ORDER BY s.position ASC, s.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserStatistics(): array
    {
        return $this->pdo->query(
            'SELECT
                u.id,
                u.name,
                u.is_active,
                COALESCE(t.total_tasks, 0)
                    AS total_tasks,
                COALESCE(te.total_minutes, 0)
                    AS total_minutes,
                ROUND(
                    COALESCE(te.total_minutes, 0) / 60,
                    2
                ) AS total_hours
             FROM users u
             LEFT JOIN (
                SELECT
                    assigned_to,
                    COUNT(*) AS total_tasks
                FROM tasks
                GROUP BY assigned_to
             ) t ON t.assigned_to = u.id
             LEFT JOIN (
                SELECT
                    user_id,
                    SUM(minutes_worked) AS total_minutes
                FROM time_entries
                GROUP BY user_id
             ) te ON te.user_id = u.id
             ORDER BY total_minutes DESC, u.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPriorityStatistics(): array
    {
        return $this->pdo->query(
            'SELECT
                priority,
                COUNT(*) AS total_tasks
             FROM tasks
             GROUP BY priority
             ORDER BY total_tasks DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentTasks(int $limit = 5): array
    {
        $limit = max(1, min(100, $limit));

        $statement = $this->pdo->prepare(
            'SELECT
                t.id,
                t.title,
                t.priority,
                p.name AS project_name,
                s.label AS status,
                u.name AS assigned_user
             FROM tasks t
             INNER JOIN projects p ON p.id = t.project_id
             INNER JOIN task_statuses s
                 ON s.id = t.status_id
             LEFT JOIN users u ON u.id = t.assigned_to
             ORDER BY t.id DESC
             LIMIT :limit'
        );

        $statement->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDashboard(): array
    {
        return [
            'statistics' => $this->getDashboardStatistics(),
            'projects' => $this->getProjectStatistics(),
            'kanban' => $this->getKanbanStatistics(),
            'users' => $this->getUserStatistics(),
            'priorities' => $this->getPriorityStatistics(),
            'recent_tasks' => $this->getRecentTasks()
        ];
    }
}