<?php
declare(strict_types=1);

namespace TaskFlow\Security;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name('TASKFLOW_SESSION');

        $secure = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
            && $_SERVER['HTTPS'] !== '';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        if (!session_start()) {
            throw new \RuntimeException(
                'Sesiunea nu a putut fi pornita.'
            );
        }
    }

    public static function set(
        string $key,
        mixed $value
    ): void {
        self::start();

        $_SESSION[$key] = $value;
    }

    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        self::start();

        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();

        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::start();

        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        self::start();

        if (!session_regenerate_id(true)) {
            throw new \RuntimeException(
                'ID-ul sesiunii nu a putut fi regenerat.'
            );
        }
    }

    public static function flash(
        string $key,
        string $message
    ): void {
        self::set('flash_' . $key, $message);
    }

    public static function getFlash(
        string $key
    ): ?string {
        $message = self::get('flash_' . $key);

        self::remove('flash_' . $key);

        return is_string($message)
            ? $message
            : null;
    }

    public static function destroy(): void
    {
        self::start();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax'
            ]);
        }

        session_destroy();
    }
}
