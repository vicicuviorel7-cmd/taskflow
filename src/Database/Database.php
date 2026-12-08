<?php
namespace TaskFlow\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * TaskFlow - Clasa Database
 *
 * Autor: Vicicu Viorel
 * Commit 8 - Conexiunea PDO
 * Compatibilitate: PHP 8.2+
 */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $configPath = dirname(__DIR__, 2)
            . '/config/database.php';

        if (!is_file($configPath)) {
            throw new RuntimeException(
                'Fisierul de configurare nu exista.'
            );
        }

        $config = require $configPath;

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );

            return self::$connection;

        } catch (PDOException $exception) {
            error_log(
                'TaskFlow PDO: ' . $exception->getMessage()
            );

            throw new RuntimeException(
                'Conectarea la baza de date a esuat.',
                0,
                $exception
            );
        }
    }

    public static function isConnected(): bool
    {
        try {
            self::getConnection()->query('SELECT 1');

            return true;

        } catch (RuntimeException $exception) {
            return false;
        }
    }

    public static function disconnect(): void
    {
        self::$connection = null;
    }
}