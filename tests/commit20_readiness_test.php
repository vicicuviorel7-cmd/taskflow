<?php
declare(strict_types=1);

$root = dirname(__DIR__);

$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    echo "[EROARE] Composer autoload lipseste." . PHP_EOL;
    exit(1);
}

require $autoload;

$passed = 0;
$failed = 0;

function checkCommit20(
    string $name,
    bool $condition
): void {
    global $passed, $failed;

    echo ($condition ? '[OK] ' : '[EROARE] ');
    echo $name . PHP_EOL;

    if ($condition) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "====================================" . PHP_EOL;
echo "TASKFLOW - FINAL READINESS TEST" . PHP_EOL;
echo "====================================" . PHP_EOL;

echo "PHP: " . PHP_VERSION . PHP_EOL;

checkCommit20(
    'PHP 8.5 sau mai nou',
    PHP_VERSION_ID >= 80500
);

checkCommit20(
    'Extensia PDO',
    extension_loaded('pdo')
);

checkCommit20(
    'Driver PDO MySQL',
    in_array(
        'mysql',
        PDO::getAvailableDrivers(),
        true
    )
);

checkCommit20(
    'Extensia OpenSSL',
    extension_loaded('openssl')
);

checkCommit20(
    'Extensia JSON',
    extension_loaded('json')
);

checkCommit20(
    'Composer autoload',
    is_file($autoload)
);

checkCommit20(
    'Front Controller',
    is_file($root . '/public/index.php')
);

checkCommit20(
    'Router local',
    is_file($root . '/router.php')
);

checkCommit20(
    'Configuratia rutelor',
    is_file($root . '/config/routes.php')
);

checkCommit20(
    'Autentificare',
    class_exists(
        TaskFlow\Service\AuthService::class
    )
);

checkCommit20(
    'Controlul accesului',
    class_exists(
        TaskFlow\Security\SecurityGate::class
    )
);

checkCommit20(
    'Conexiunea MySQL',
    class_exists(
        TaskFlow\Database\Database::class
    )
);

checkCommit20(
    'DeadlineAnalyzer',
    class_exists(
        TaskFlow\Service\DeadlineAnalyzer::class
    )
);

checkCommit20(
    'Activity AuditRepository',
    class_exists(
        TaskFlow\Audit\AuditRepository::class
    )
);

checkCommit20(
    'Politica antetelor HTTP',
    class_exists(
        TaskFlow\Security\SecurityHeaderPolicy::class
    )
);

checkCommit20(
    'Protectia datelor sensibile',
    class_exists(
        TaskFlow\Security\SensitiveDataRedactor::class
    )
);

checkCommit20(
    'Teste Commit 18',
    is_file(
        $root . '/tests/commit18_final_test.php'
    )
);

checkCommit20(
    'Teste Commit 19',
    is_file(
        $root . '/tests/commit19_final_test.php'
    )
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "VERIFICAREA TEHNICA A TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
