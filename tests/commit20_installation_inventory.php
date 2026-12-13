<?php
declare(strict_types=1);

$root = dirname(__DIR__);

echo "TASKFLOW - INSTALLATION INVENTORY" . PHP_EOL;

$items = [
    'composer.json',
    'composer.lock',
    'router.php',
    'public/index.php',
    'config/routes.php',
    'README_FINAL.md',
    'docs/commit20_final_report.md',
    'scripts/commit18_migrate.php',
    'scripts/commit18_install_triggers.php'
];

$results = [];
$missing = [];

foreach ($items as $relative) {
    $exists = is_file($root . '/' . $relative);

    echo ($exists ? '[OK] ' : '[LIPSESTE] ') .
        $relative . PHP_EOL;

    $results[] = [
        'file' => $relative,
        'exists' => $exists
    ];

    if (!$exists) {
        $missing[] = $relative;
    }
}

$schemaFiles = [];

$directories = [
    $root . '/config',
    $root . '/scripts',
    $root . '/database',
    $root . '/migrations'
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
        if (!$file->isFile()) {
            continue;
        }

        $extension = strtolower(
            $file->getExtension()
        );

        if ($extension === 'sql') {
            $schemaFiles[] = str_replace(
                '\\',
                '/',
                substr(
                    $file->getPathname(),
                    strlen($root) + 1
                )
            );
        }
    }
}

sort($schemaFiles);

echo PHP_EOL;
echo "Fisiere SQL gasite: " .
    count($schemaFiles) . PHP_EOL;

foreach ($schemaFiles as $file) {
    echo '[SQL] ' . $file . PHP_EOL;
}

if ($schemaFiles === []) {
    echo '[ATENTIE] Nu s-au identificat' .
        ' fisiere .sql in folderele inspectate.' .
        PHP_EOL;
}

echo PHP_EOL;
echo "Fisiere esentiale lipsa: " .
    count($missing) . PHP_EOL;

$directory = $root . '/var/final-checks';

if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

$report = [
    'checked_at' => date(DATE_ATOM),
    'php_version' => PHP_VERSION,
    'required_files' => $results,
    'sql_files' => $schemaFiles,
    'missing_files' => $missing,
    'note' => 'SQL files are inventoried, not imported.'
];

file_put_contents(
    $directory . '/installation-inventory.json',
    json_encode(
        $report,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    )
);

echo "[OK] Inventar salvat local." . PHP_EOL;

exit($missing === [] ? 0 : 1);
