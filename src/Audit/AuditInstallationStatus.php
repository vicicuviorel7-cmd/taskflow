<?php
declare(strict_types=1);

namespace TaskFlow\Audit;

use PDO;
use TaskFlow\Database\Database;
use Throwable;

final class AuditInstallationStatus
{
    public const TRIGGERS = [
        'tf_audit_projects_insert',
        'tf_audit_projects_update',
        'tf_audit_projects_delete',
        'tf_audit_tasks_insert',
        'tf_audit_tasks_update',
        'tf_audit_tasks_delete',
        'tf_audit_time_entries_insert',
        'tf_audit_time_entries_update',
        'tf_audit_time_entries_delete'
    ];

    public static function inspect(
        ?PDO $pdo = null
    ): array {
        try {
            $pdo ??= Database::getConnection();

            $statement = $pdo->query(
                'SELECT TRIGGER_NAME
                 FROM information_schema.TRIGGERS
                 WHERE TRIGGER_SCHEMA = DATABASE()'
            );

            $installed = $statement->fetchAll(
                PDO::FETCH_COLUMN
            );

            $missing = array_values(array_diff(
                self::TRIGGERS,
                $installed
            ));

            return [
                'active' => $missing === [],
                'installed' =>
                    count(self::TRIGGERS) - count($missing),
                'expected' => count(self::TRIGGERS),
                'missing' => $missing
            ];

        } catch (Throwable) {
            return [
                'active' => false,
                'installed' => 0,
                'expected' => count(self::TRIGGERS),
                'missing' => self::TRIGGERS
            ];
        }
    }
}
