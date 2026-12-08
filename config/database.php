<?php

declare(strict_types=1);

/**
 * TaskFlow - Configurarea bazei de date
 * Autor: Vicicu Viorel
 * Commit 8 - Conexiunea PDO
 * Compatibilitate: PHP 8.2+
 */

return [
    'driver' => 'mysql',

    'host' => getenv('DB_HOST') ?: '127.0.0.1',

    'port' => (int) (getenv('DB_PORT') ?: 3306),

    'database' => getenv('DB_DATABASE') ?: 'taskflow',

    'username' => getenv('DB_USERNAME') ?: 'root',

    'password' => getenv('DB_PASSWORD') !== false
        ? getenv('DB_PASSWORD')
        : '',

    'charset' => 'utf8mb4',

    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        PDO::ATTR_EMULATE_PREPARES => false,

        PDO::ATTR_PERSISTENT => false,
    ],
];