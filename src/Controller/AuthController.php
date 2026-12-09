<?php
declare(strict_types=1);

namespace TaskFlow\Controller;

use Throwable;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;
use TaskFlow\Security\AuthAudit;
use TaskFlow\Service\AuthService;

final class AuthController extends AbstractController
{
    private AuthService $auth;
    private AuthAudit $audit;

    public function __construct(
        ?AuthService $auth = null,
        ?AuthAudit $audit = null
    ) {
        $this->auth = $auth ?? new AuthService();
        $this->audit = $audit ?? new AuthAudit();
    }

    private function record(
        string $event,
        ?int $userId = null
    ): void {
        try {
            $this->audit->record($event, $userId);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
    }

    public function showLogin(
        Request $request,
        array $params = []
    ): Response {
        if ($this->auth->check()) {
            return $this->redirect('/dashboard');
        }

        return $this->render('auth/login', [
            'title' => 'Conectare - TaskFlow',
            'error' => Session::getFlash('auth_error'),
            'email' => ''
        ]);
    }

    public function login(
        Request $request,
        array $params = []
    ): Response {
        $email = $request->getString('email');
        $password = $request->input('password', '');

        if (!Csrf::validate($request->getString('_csrf'))) {
            return $this->render('auth/login', [
                'title' => 'Conectare - TaskFlow',
                'error' => 'Sesiunea formularului a expirat.',
                'email' => $email
            ], 419);
        }

        $attempts = Session::get('login_attempts', []);
        $now = time();

        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts = array_values(array_filter(
            $attempts,
            static fn(mixed $value): bool =>
                is_int($value) && ($now - $value) < 900
        ));

        if (count($attempts) >= 5) {
            $this->record('login_failed');

            return $this->render('auth/login', [
                'title' => 'Conectare - TaskFlow',
                'error' => 'Prea multe incercari. Reincearca mai tarziu.',
                'email' => $email
            ], 429);
        }

        $validInput = is_string($password)
            && strlen($password) <= 4096;

        if (
            $validInput
            && $this->auth->login($email, $password)
        ) {
            Session::remove('login_attempts');

            $this->record(
                'login_success',
                $this->auth->id()
            );

            return $this->redirect('/dashboard');
        }

        $attempts[] = $now;
        Session::set('login_attempts', $attempts);

        $this->record('login_failed');

        return $this->render('auth/login', [
            'title' => 'Conectare - TaskFlow',
            'error' => 'Email sau parola incorecta.',
            'email' => $email
        ], 401);
    }

    public function logout(
        Request $request,
        array $params = []
    ): Response {
        if (!Csrf::validate($request->getString('_csrf'))) {
            return Response::html(
                '<h1>419 - Token CSRF invalid</h1>',
                419
            );
        }

        $userId = $this->auth->id();

        $this->record('logout', $userId);

        $this->auth->logout();

        return $this->redirect('/login');
    }
}
