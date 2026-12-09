<?php
declare(strict_types=1);

namespace TaskFlow\Http;

use InvalidArgumentException;

final class Response
{
    public function __construct(
        private string $content = '',
        private int $statusCode = 200,
        private array $headers = []
    ) {
        if ($statusCode < 100 || $statusCode > 599) {
            throw new InvalidArgumentException(
                'Cod HTTP invalid.'
            );
        }
    }

    public static function html(
        string $content,
        int $statusCode = 200
    ): self {
        return new self(
            $content,
            $statusCode,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    public static function json(
        mixed $data,
        int $statusCode = 200
    ): self {
        return new self(
            json_encode(
                $data,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            ),
            $statusCode,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redirect(
        string $url,
        int $statusCode = 302
    ): self {
        if (
            !str_starts_with($url, '/')
            || str_starts_with($url, '//')
            || preg_match('/[\x00-\x20\x7F\\\\]/', $url)
        ) {
            throw new InvalidArgumentException(
                'Adresa de redirectionare invalida.'
            );
        }

        if (!in_array(
            $statusCode,
            [301, 302, 303, 307, 308],
            true
        )) {
            throw new InvalidArgumentException(
                'Cod de redirectionare invalid.'
            );
        }

        return new self(
            '',
            $statusCode,
            ['Location' => $url]
        );
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function setHeader(
        string $name,
        string $value
    ): self {
        if (
            !preg_match('/^[A-Za-z0-9-]+$/', $name)
            || preg_match('/[\r\n]/', $value)
        ) {
            throw new InvalidArgumentException(
                'Antet HTTP invalid.'
            );
        }

        $this->headers[$name] = $value;

        return $this;
    }

    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        if (
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD'
            && !in_array($this->statusCode, [204, 304], true)
        ) {
            echo $this->content;
        }
    }
}