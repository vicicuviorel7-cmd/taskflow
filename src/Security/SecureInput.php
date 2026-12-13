<?php
declare(strict_types=1);

namespace TaskFlow\Security;

use InvalidArgumentException;

final class SecureInput
{
    public static function positiveId(
        mixed $value
    ): int {
        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException(
                'Identificator invalid.'
            );
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            throw new InvalidArgumentException(
                'Identificator invalid.'
            );
        }

        return $id;
    }

    public static function text(
        mixed $value,
        int $maxLength = 255
    ): string {
        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Text invalid.'
            );
        }

        if ($maxLength < 1 || $maxLength > 10000) {
            throw new InvalidArgumentException(
                'Limita textului este invalida.'
            );
        }

        $value = trim($value);

        if (
            $value === ''
            || strlen($value) > $maxLength
            || !preg_match('//u', $value)
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)
        ) {
            throw new InvalidArgumentException(
                'Text gol, invalid sau prea lung.'
            );
        }

        return $value;
    }

    public static function safeReturnPath(
        mixed $path,
        string $fallback = '/dashboard'
    ): string {
        if (!is_string($path)) {
            return $fallback;
        }

        // Acceptam numai cai interne simple.
        // Nu acceptam domenii, query strings,
        // backslash, puncte sau secvente codificate.
        if (
            preg_match(
                '~\A/(?!/)[A-Za-z0-9/_-]*\z~D',
                $path
            ) !== 1
        ) {
            return $fallback;
        }

        return $path;
    }

    public static function verifyCsrfToken(
        mixed $expected,
        mixed $provided
    ): bool {
        if (
            !is_string($expected)
            || !is_string($provided)
            || !preg_match('/\A[a-f0-9]{64}\z/D', $expected)
            || !preg_match('/\A[a-f0-9]{64}\z/D', $provided)
        ) {
            return false;
        }

        return hash_equals(
            $expected,
            $provided
        );
    }

    public static function escape(
        mixed $value
    ): string {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
