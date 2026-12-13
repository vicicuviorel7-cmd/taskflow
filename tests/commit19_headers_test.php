<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\SecurityHeaderPolicy;

$passed = 0;
$failed = 0;

function headerCheck19(
    string $name,
    bool $ok
): void {
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

$http = SecurityHeaderPolicy::headers(false);
$https = SecurityHeaderPolicy::headers(true);

headerCheck19(
    'Cinci antete HTTP pregatite',
    count($http) === 5
);

headerCheck19(
    'Protectie MIME nosniff',
    ($http['X-Content-Type-Options'] ?? '')
        === 'nosniff'
);

headerCheck19(
    'Protectie clickjacking',
    ($http['X-Frame-Options'] ?? '')
        === 'DENY'
);

headerCheck19(
    'Politica Referer prezenta',
    isset($http['Referrer-Policy'])
);

headerCheck19(
    'Permissions Policy prezenta',
    isset($http['Permissions-Policy'])
);

headerCheck19(
    'CSP permite CSS local',
    str_contains(
        SecurityHeaderPolicy::csp(),
        "style-src 'self'"
    )
);

headerCheck19(
    'CSP permite JS local',
    str_contains(
        SecurityHeaderPolicy::csp(),
        "script-src 'self'"
    )
);

headerCheck19(
    'CSP blocheaza obiectele externe',
    str_contains(
        SecurityHeaderPolicy::csp(),
        "object-src 'none'"
    )
);

headerCheck19(
    'CSP blocheaza incadrarea in frame',
    str_contains(
        SecurityHeaderPolicy::csp(),
        "frame-ancestors 'none'"
    )
);

headerCheck19(
    'HSTS numai in configuratia HTTPS',
    !isset($http['Strict-Transport-Security'])
    && isset($https['Strict-Transport-Security'])
);

headerCheck19(
    'Antete fara CRLF',
    SecurityHeaderPolicy::validate($https)
);

headerCheck19(
    'Header injection respinsa',
    !SecurityHeaderPolicy::validate([
        'X-Test' => "ok\r\nInjected: yes"
    ])
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
