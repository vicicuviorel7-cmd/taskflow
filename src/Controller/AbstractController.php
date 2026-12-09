<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use Throwable;
use RuntimeException;
use TaskFlow\Http\Response;

abstract class AbstractController
{
    protected function render(
        string $template,
        array $data = [],
        int $statusCode = 200
    ): Response {
        $directory = realpath(
            dirname(__DIR__, 2) . '/templates'
        );

        if ($directory === false) {
            throw new RuntimeException(
                'Directorul templates nu exista.'
            );
        }

        $file = realpath(
            $directory
            . DIRECTORY_SEPARATOR
            . $template
            . '.php'
        );

        if (
            $file === false
            || !is_file($file)
            || !str_starts_with(
                $file,
                $directory . DIRECTORY_SEPARATOR
            )
        ) {
            throw new RuntimeException(
                'Sablonul solicitat nu exista.'
            );
        }

        $content = $this->renderFile($file, $data);

        return Response::html(
            $content,
            $statusCode
        );
    }

    private function renderFile(
        string $file,
        array $data
    ): string {
        extract($data, EXTR_SKIP);

        $level = ob_get_level();

        ob_start();

        try {
            require $file;

            return (string) ob_get_clean();

        } catch (Throwable $exception) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $exception;
        }
    }

    protected function json(
        mixed $data,
        int $statusCode = 200
    ): Response {
        return Response::json(
            $data,
            $statusCode
        );
    }

    protected function redirect(
        string $url,
        int $statusCode = 302
    ): Response {
        return Response::redirect(
            $url,
            $statusCode
        );
    }

    protected function notFound(
        string $message = 'Pagina nu a fost gasita.'
    ): Response {
        return Response::html(
            '<h1>404</h1><p>'
            . $this->escape($message)
            . '</p>',
            404
        );
    }

    protected function forbidden(): Response
    {
        return Response::html(
            '<h1>403 - Acces interzis</h1>',
            403
        );
    }

    protected function badRequest(
        string $message = 'Cerere invalida.'
    ): Response {
        return Response::json(
            ['error' => $message],
            400
        );
    }

    protected function escape(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}