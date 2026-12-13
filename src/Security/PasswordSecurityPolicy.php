<?php
declare(strict_types=1);

namespace TaskFlow\Security;

use InvalidArgumentException;

final class PasswordSecurityPolicy
{
    public static function hash(string $password): string
    {
        if (strlen($password) < 12) {
            throw new InvalidArgumentException(
                'Parola trebuie sa aiba minimum 12 octeti.'
            );
        }

        return password_hash(
            $password,
            PASSWORD_DEFAULT
        );
    }

    public static function verify(
        string $password,
        string $hash
    ): bool {
        if ($hash === '') {
            return false;
        }

        return password_verify($password, $hash);
    }

    public static function needsRehash(
        string $hash
    ): bool {
        return password_needs_rehash(
            $hash,
            PASSWORD_DEFAULT
        );
    }

    public static function isPasswordHash(
        string $value
    ): bool {
        $info = password_get_info($value);

        return ($info['algoName'] ?? 'unknown')
            !== 'unknown';
    }
}
