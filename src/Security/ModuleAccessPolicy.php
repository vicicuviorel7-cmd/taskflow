<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class ModuleAccessPolicy
{
    private const ADMIN_ONLY = [
        'activity',
        'security-audit'
    ];

    private const AUTHENTICATED = [
        'dashboard',
        'projects',
        'tasks',
        'kanban',
        'time',
        'dependencies',
        'reports'
    ];

    public static function canAccess(
        ?string $role,
        string $module
    ): bool {
        $role = strtolower(trim($role ?? ''));

        if ($module === 'login') {
            return true;
        }

        if (in_array($module, self::ADMIN_ONLY, true)) {
            return $role === 'admin';
        }

        if (
            in_array($module, self::AUTHENTICATED, true)
        ) {
            return in_array(
                $role,
                ['admin', 'member'],
                true
            );
        }

        if ($module === 'deadlines') {
            return $role === 'admin';
        }

        return false;
    }
}
