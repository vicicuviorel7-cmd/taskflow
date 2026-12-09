<?php
declare(strict_types=1);

namespace TaskFlow\Http;

final class Request
{
    public function __construct(
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $server = [],
        private readonly array $files = []
    ) {
    }

    public static function capture(): self
    {
        return new self(
            $_GET,
            $_POST,
            $_SERVER,
            $_FILES
        );
    }

    public function getMethod(): string
    {
        return strtoupper(
            $this->server['REQUEST_METHOD'] ?? 'GET'
        );
    }

    public function getPath(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';

        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return '/';
        }

        return '/' . trim($path, '/');
    }

    public function query(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->query[$key] ?? $default;
    }

    public function input(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->body[$key]
            ?? $this->query[$key]
            ?? $default;
    }

    public function all(): array
    {
        return array_replace(
            $this->query,
            $this->body
        );
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body)
            || array_key_exists($key, $this->query);
    }

    public function isGet(): bool
    {
        return $this->getMethod() === 'GET';
    }

    public function isPost(): bool
    {
        return $this->getMethod() === 'POST';
    }

    public function getHeader(
        string $name,
        ?string $default = null
    ): ?string {
        $key = strtoupper(
            str_replace('-', '_', $name)
        );

        if (!in_array(
            $key,
            ['CONTENT_TYPE', 'CONTENT_LENGTH'],
            true
        )) {
            $key = 'HTTP_' . $key;
        }

        return isset($this->server[$key])
            ? (string) $this->server[$key]
            : $default;
    }

    public function getFile(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function getClientIp(): string
    {
        return $this->server['REMOTE_ADDR']
            ?? '127.0.0.1';
    }

    public function getInt(
        string $key,
        int $default = 0
    ): int {
        $value = filter_var(
            $this->input($key),
            FILTER_VALIDATE_INT
        );

        return $value === false
            ? $default
            : $value;
    }

    public function getString(
        string $key,
        string $default = ''
    ): string {
        $value = $this->input($key, $default);

        return is_scalar($value)
            ? trim((string) $value)
            : $default;
    }
}
