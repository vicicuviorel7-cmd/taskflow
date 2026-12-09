<?php
declare(strict_types=1);

namespace TaskFlow\Security;

use RuntimeException;

final class AuthAudit
{
    private const EVENTS = [
        'login_success',
        'login_failed',
        'logout',
        'access_denied',
        'session_expired'
    ];

    private string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file
            ?? dirname(__DIR__, 2)
                . '/var/logs/auth.log';
    }

    public function record(
        string $event,
        ?int $userId = null
    ): void {
        if (!in_array($event, self::EVENTS, true)) {
            throw new RuntimeException(
                'Eveniment de audit invalid.'
            );
        }

        if ($userId !== null && $userId <= 0) {
            throw new RuntimeException(
                'Identificator de utilizator invalid.'
            );
        }

        $directory = dirname($this->file);

        if (
            !is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException(
                'Directorul jurnalului nu poate fi creat.'
            );
        }

        $data = [
            'timestamp' => gmdate('c'),
            'event' => $event,
            'user_id' => $userId
        ];

        $line = json_encode(
            $data,
            JSON_THROW_ON_ERROR
        ) . PHP_EOL;

        if (
            file_put_contents(
                $this->file,
                $line,
                FILE_APPEND | LOCK_EX
            ) === false
        ) {
            throw new RuntimeException(
                'Evenimentul nu a putut fi salvat.'
            );
        }
    }

    public function getFilePath(): string
    {
        return $this->file;
    }
}
