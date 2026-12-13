<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class SensitiveDataRedactor
{
    private const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'pwd',
        'token',
        'secret',
        'authorization',
        'cookie',
        'session',
        'api_key',
        'access_key',
        'credit_card',
        'csrf'
    ];

    private static function isSensitive(
        string $key
    ): bool {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $word) {
            if (str_contains($normalized, $word)) {
                return true;
            }
        }

        return false;
    }

    public static function clean(
        array $data,
        int $depth = 0
    ): array {
        if ($depth >= 5) {
            return [
                '_truncated' => '[LIMIT REACHED]'
            ];
        }

        $result = [];
        $count = 0;

        foreach ($data as $key => $value) {
            $count++;

            if ($count > 100) {
                $result['_truncated'] =
                    '[TOO MANY FIELDS]';
                break;
            }

            $name = (string) $key;

            if (self::isSensitive($name)) {
                $result[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $result[$key] = self::clean(
                    $value,
                    $depth + 1
                );

                continue;
            }

            if (is_string($value)) {
                $result[$key] = strlen($value) > 500
                    ? substr($value, 0, 500) . '...'
                    : $value;

                continue;
            }

            if (
                is_int($value)
                || is_float($value)
                || is_bool($value)
                || $value === null
            ) {
                $result[$key] = $value;
                continue;
            }

            $result[$key] = '[UNSUPPORTED VALUE]';
        }

        return $result;
    }
}
