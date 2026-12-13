<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class SecurityHeaderPolicy
{
    public static function headers(bool $https = false): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' =>
                'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'none'",
                "form-action 'self'",
                "img-src 'self' data: https:",
                "style-src 'self' 'unsafe-inline'",
                "script-src 'self'",
                "connect-src 'self'"
            ])
        ];

        if ($https) {
            $headers['Strict-Transport-Security'] =
                'max-age=31536000';
        }

        return $headers;
    }

    public static function validate(
        array $headers
    ): bool {
        foreach ($headers as $name => $value) {
            if (
                !is_string($name)
                || !is_string($value)
                || $name === ''
            ) {
                return false;
            }

            if (
                preg_match('/[\r\n]/', $name)
                || preg_match('/[\r\n]/', $value)
            ) {
                return false;
            }
        }

        return true;
    }

    public static function csp(): string
    {
        return self::headers()[
            'Content-Security-Policy'
        ];
    }
}
