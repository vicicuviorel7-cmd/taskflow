<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Service\AuthService;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Security\Session;

$passed = 0;
$failed = 0;

function authAuditCheck(
    string $name,
    bool $ok
): void {
    global $passed, $failed;

    echo ($ok ? '[OK] ' : '[EROARE] ') .
        $name . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

echo "TASKFLOW - AUTHENTICATION AUDIT" . PHP_EOL;

authAuditCheck(
    'AuthService disponibil',
    class_exists(AuthService::class)
);

authAuditCheck(
    'SecurityGate disponibil',
    class_exists(SecurityGate::class)
);

authAuditCheck(
    'Session disponibil',
    class_exists(Session::class)
);

authAuditCheck(
    'AuthService verifica autentificarea',
    method_exists(AuthService::class, 'check')
);

authAuditCheck(
    'AuthService verifica administratorul',
    method_exists(AuthService::class, 'isAdmin')
);

authAuditCheck(
    'AuthService poate obtine ID utilizator',
    method_exists(AuthService::class, 'id')
);

$root = dirname(__DIR__);

authAuditCheck(
    'Fisierul de rute exista',
    is_file($root . '/config/routes.php')
);

authAuditCheck(
    'Front controller exista',
    is_file($root . '/public/index.php')
);

authAuditCheck(
    'Pagina Login exista in rute',
    is_file($root . '/config/routes.php')
    && str_contains(
        file_get_contents($root . '/config/routes.php'),
        "'/login'"
    )
);

authAuditCheck(
    'Controller Activity disponibil',
    class_exists(
        TaskFlow\Controller\ActivityController::class
    )
);

echo PHP_EOL;

$patterns = [
    'password_hash' => '/\bpassword_hash\s*\(/',
    'password_verify' => '/\bpassword_verify\s*\(/',
    'session_regenerate_id' =>
        '/\bsession_regenerate_id\s*\(/',
    'hash_equals' => '/\bhash_equals\s*\(/'
];

$counts = array_fill_keys(
    array_keys($patterns),
    0
);

$directories = [
    $root . '/src',
    $root . '/config',
    $root . '/public'
];

foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $directory,
            FilesystemIterator::SKIP_DOTS
        )
    );

    foreach ($iterator as $file) {
        if (
            !$file->isFile()
            || strtolower($file->getExtension()) !== 'php'
        ) {
            continue;
        }

        $content = file_get_contents(
            $file->getPathname()
        );

        if ($content === false) {
            continue;
        }

        foreach ($patterns as $name => $pattern) {
            $counts[$name] += preg_match_all(
                $pattern,
                $content
            );
        }
    }
}

echo "Mecanisme detectate in codul sursa:" .
    PHP_EOL;

foreach ($counts as $name => $count) {
    echo "  $name: $count aparitii" . PHP_EOL;
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;

echo "NOTA: Prezenta unei functii in cod nu " .
    "demonstreaza ca este apelata corect." .
    PHP_EOL;

exit($failed === 0 ? 0 : 1);
