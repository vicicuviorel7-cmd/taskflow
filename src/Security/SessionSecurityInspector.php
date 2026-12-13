<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class SessionSecurityInspector
{
    public static function recommended(
        bool $https
    ): array {
        return [
            'session.use_only_cookies' => '1',
            'session.use_strict_mode' => '1',
            'session.use_trans_sid' => '0',
            'session.cookie_httponly' => '1',
            'session.cookie_secure' => $https ? '1' : '0',
            'session.cookie_samesite' => 'Lax'
        ];
    }

    public static function inspect(
        bool $https = false,
        ?array $actual = null
    ): array {
        $actual ??= [
            'session.use_only_cookies' =>
                ini_get('session.use_only_cookies'),
            'session.use_strict_mode' =>
                ini_get('session.use_strict_mode'),
            'session.use_trans_sid' =>
                ini_get('session.use_trans_sid'),
            'session.cookie_httponly' =>
                ini_get('session.cookie_httponly'),
            'session.cookie_secure' =>
                ini_get('session.cookie_secure'),
            'session.cookie_samesite' =>
                ini_get('session.cookie_samesite')
        ];

        $expected = self::recommended($https);
        $checks = [];

        foreach ($expected as $setting => $value) {
            $current = (string) ($actual[$setting] ?? '');

            $checks[$setting] = [
                'expected' => $value,
                'actual' => $current,
                'passed' => strcasecmp($current, $value) === 0
            ];
        }

        return [
            'passed' => count(array_filter(
                $checks,
                static fn(array $item): bool => $item['passed']
            )),
            'total' => count($checks),
            'checks' => $checks
        ];
    }
}
