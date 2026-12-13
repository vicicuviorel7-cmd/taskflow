<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\SecurityHeaderPolicy;
use TaskFlow\Security\SecureInput;
use TaskFlow\Security\SensitiveDataRedactor;

$passed = 0;
$failed = 0;

function test19(string $name, callable $check): void
{
    global $passed, $failed;

    try {
        if ($check() === true) {
            $passed++;
            echo "[OK] $name" . PHP_EOL;
        } else {
            $failed++;
            echo "[EROARE] $name" . PHP_EOL;
        }
    } catch (Throwable $e) {
        $failed++;
        echo "[EROARE] $name: " .
            $e->getMessage() . PHP_EOL;
    }
}

function rejected19(callable $fn): bool
{
    try {
        $fn();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

echo "TASKFLOW - COMMIT 19 SECURITY TESTS" . PHP_EOL;

$headers = SecurityHeaderPolicy::headers();
$https = SecurityHeaderPolicy::headers(true);
$token = bin2hex(random_bytes(32));

test19('Politica HTTP', fn() => count($headers) === 5);
test19('Nosniff', fn() => ($headers['X-Content-Type-Options'] ?? '') === 'nosniff');
test19('Clickjacking', fn() => ($headers['X-Frame-Options'] ?? '') === 'DENY');
test19('CSP', fn() => str_contains(SecurityHeaderPolicy::csp(), "object-src 'none'"));
test19('Antete valide', fn() => SecurityHeaderPolicy::validate($headers));
test19('CRLF blocat', fn() => !SecurityHeaderPolicy::validate(['X-Test' => "abc\r\nInjected"]));
test19('HSTS absent pe HTTP', fn() => !isset($headers['Strict-Transport-Security']));
test19('HSTS pe HTTPS', fn() => isset($https['Strict-Transport-Security']));

test19('ID valid', fn() => SecureInput::positiveId('25') === 25);
test19('ID negativ blocat', fn() => rejected19(fn() => SecureInput::positiveId(-5)));
test19('ID invalid blocat', fn() => rejected19(fn() => SecureInput::positiveId('abc')));
test19('Text valid', fn() => SecureInput::text(' TaskFlow ') === 'TaskFlow');
test19('Text gol blocat', fn() => rejected19(fn() => SecureInput::text('  ')));
test19('Text lung blocat', fn() => rejected19(fn() => SecureInput::text(str_repeat('A', 30), 10)));
test19('Cale interna', fn() => SecureInput::safeReturnPath('/dashboard') === '/dashboard');
test19('URL extern blocat', fn() => SecureInput::safeReturnPath('https://example.com') === '/dashboard');
test19('Dublu slash blocat', fn() => SecureInput::safeReturnPath('//example.com') === '/dashboard');
test19('Backslash blocat', fn() => SecureInput::safeReturnPath('/\\example.com') === '/dashboard');
test19('CSRF valid', fn() => SecureInput::verifyCsrfToken($token, $token));
test19('CSRF invalid', fn() => !SecureInput::verifyCsrfToken($token, str_repeat('z', 64)));
test19('Protectie XSS', fn() => SecureInput::escape('<script>') === '&lt;script&gt;');

$data = SensitiveDataRedactor::clean([
    'action' => 'auth.login',
    'password' => 'secret123',
    'csrf_token' => 'abcdef',
    'user' => ['api_key' => 'private'],
    'description' => 'Login successful'
]);

test19('Parola ascunsa', fn() => $data['password'] === '[REDACTED]');
test19('CSRF ascuns', fn() => $data['csrf_token'] === '[REDACTED]');
test19('API key ascunsa', fn() => $data['user']['api_key'] === '[REDACTED]');
test19('Date normale pastrate', fn() => $data['description'] === 'Login successful');

test19('Text lung limitat', function () {
    $value = SensitiveDataRedactor::clean([
        'message' => str_repeat('A', 1000)
    ]);
    return strlen($value['message']) === 503;
});

test19('Autoload Composer', fn() =>
    class_exists(SecurityHeaderPolicy::class)
    && class_exists(SecureInput::class)
    && class_exists(SensitiveDataRedactor::class)
);

test19('Audit anterior existent', fn() =>
    is_file(dirname(__DIR__) . '/src/Audit/AuditRepository.php')
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);
