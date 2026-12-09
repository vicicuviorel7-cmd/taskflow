<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class Csrf
{
    private const KEY = 'csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);

        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));

            Session::set(self::KEY, $token);
        }

        return $token;
    }

    public static function validate(
        ?string $token
    ): bool {
        if ($token === null || $token === '') {
            return false;
        }

        $stored = Session::get(self::KEY);

        if (!is_string($stored)) {
            return false;
        }

        return hash_equals($stored, $token);
    }

    public static function regenerate(): string
    {
        Session::remove(self::KEY);

        return self::token();
    }

    public static function field(): string
    {
        $token = htmlspecialchars(
            self::token(),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        return '<input type="hidden" name="_csrf" value="'
            . $token . '">';
    }

    public static function verify(?string $token): void
    {
        if (!self::validate($token)) {
            throw new \RuntimeException(
                'Token CSRF invalid.'
            );
        }
    }
}
