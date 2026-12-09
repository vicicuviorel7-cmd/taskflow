<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\Session;
use TaskFlow\Security\Csrf;
use TaskFlow\Service\AuthService;
use TaskFlow\Repository\UserRepository;

ob_start();

$passed = 0;
$failed = 0;

function check(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        if ($test() === true) {
            echo "[OK] $name" . PHP_EOL;
            $passed++;
        } else {
            echo "[EROARE] $name" . PHP_EOL;
            $failed++;
        }
    } catch (Throwable $exception) {
        echo "[EROARE] $name: ";
        echo $exception->getMessage() . PHP_EOL;
        $failed++;
    }
}

echo "====================================" . PHP_EOL;
echo "       TASKFLOW - AUTH TESTS" . PHP_EOL;
echo "====================================" . PHP_EOL;

check('Session class', fn(): bool =>
    class_exists(Session::class)
);

check('CSRF class', fn(): bool =>
    class_exists(Csrf::class)
);

check('AuthService class', fn(): bool =>
    class_exists(AuthService::class)
);

check('Session start', function (): bool {
    Session::start();

    return session_status() === PHP_SESSION_ACTIVE;
});

check('Session set', function (): bool {
    Session::set('test_name', 'TaskFlow');

    return Session::get('test_name') === 'TaskFlow';
});

check('Session has', fn(): bool =>
    Session::has('test_name')
);

check('Session remove', function (): bool {
    Session::remove('test_name');

    return !Session::has('test_name');
});

check('Session default', fn(): bool =>
    Session::get('missing_key', 'default') === 'default'
);

check('Session regenerate', function (): bool {
    $old = session_id();

    Session::regenerate();

    return session_id() !== $old;
});

check('Flash message', function (): bool {
    Session::flash('success', 'TaskFlow OK');

    return Session::getFlash('success') === 'TaskFlow OK';
});

check('Flash removed', fn(): bool =>
    Session::getFlash('success') === null
);

check('CSRF length', fn(): bool =>
    strlen(Csrf::token()) === 64
);

check('CSRF valid', fn(): bool =>
    Csrf::validate(Csrf::token())
);

check('CSRF invalid', fn(): bool =>
    !Csrf::validate('invalid-token')
);

check('CSRF empty', fn(): bool =>
    !Csrf::validate('')
);

check('CSRF null', fn(): bool =>
    !Csrf::validate(null)
);

check('CSRF regenerate', function (): bool {
    $old = Csrf::token();

    $new = Csrf::regenerate();

    return $old !== $new
        && !Csrf::validate($old)
        && Csrf::validate($new);
});

check('CSRF HTML field', fn(): bool =>
    str_contains(Csrf::field(), 'name="_csrf"')
);

check('CSRF verify valid', function (): bool {
    Csrf::verify(Csrf::token());

    return true;
});

check('CSRF verify invalid', function (): bool {
    try {
        Csrf::verify('wrong-token');

        return false;
    } catch (RuntimeException) {
        return true;
    }
});

check('Auth guest', function (): bool {
    Session::remove('user_id');

    $auth = new AuthService();

    return $auth->guest();
});

check('Auth invalid email', function (): bool {
    $auth = new AuthService();

    return !$auth->login('invalid-email', 'password');
});

check('Auth empty password', function (): bool {
    $auth = new AuthService();

    return !$auth->login('viorel@example.test', '');
});

check('Auth unknown user', function (): bool {
    $auth = new AuthService();

    return !$auth->login(
        'unknown@example.invalid',
        'InvalidPassword123!'
    );
});

check('Auth repository connection', function (): bool {
    $users = new UserRepository();

    return $users->count() > 0;
});

check('Auth guest roles', function (): bool {
    $auth = new AuthService();

    return $auth->roles() === [];
});

check('Auth guest admin', function (): bool {
    $auth = new AuthService();

    return !$auth->isAdmin();
});

check('Session logout', function (): bool {
    $auth = new AuthService();

    Session::set('test_logout', true);

    $auth->logout();

    return session_status() !== PHP_SESSION_ACTIVE
        && $_SESSION === [];
});

echo PHP_EOL;
echo "====================================" . PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;
echo "====================================" . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
