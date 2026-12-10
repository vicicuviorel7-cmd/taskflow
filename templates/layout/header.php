@'
<?php
use TaskFlow\Security\Csrf;

$e = static fn(mixed $value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$current = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$menu = [
    '/dashboard' => 'Dashboard',
    '/projects' => 'Proiecte',
    '/tasks' => 'Sarcini',
    '/kanban' => 'Kanban',
    '/teams' => 'Echipe',
    '/time' => 'Pontaj'
];
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title><?= $e($title ?? 'TaskFlow') ?></title>
    <link rel="stylesheet" href="/assets/css/mvc.css">
    <script src="/assets/js/mvc.js" defer></script>
</head>
<body>

<aside class="sidebar">
    <div class="logo">Task<span>Flow</span></div>

    <nav>
        <?php foreach ($menu as $url => $label): ?>
            <?php
            $active = $current === $url
                || str_starts_with((string) $current, $url . '/')
                || ($current === '/' && $url === '/dashboard');
            ?>
            <a href="<?= $e($url) ?>"
               class="<?= $active ? 'active' : '' ?>">
                <?= $e($label) ?>
            </a>
        <?php endforeach; ?>
    <?php require __DIR__ . '/_reports_nav.php'; ?>
<?php require dirname(__DIR__) . '/activity/_menu_link.php'; ?>
</nav>

    <form action="/logout" method="post"
          style="margin-top:30px">
        <?= Csrf::field() ?>
        <button type="submit"
                style="width:100%;background:#dc2626">
            Deconectare
        </button>
    </form>

    <p style="color:#94a3b8;margin-top:35px">
        TaskFlow MVC<br>
        PHP 8.5
    </p>
</aside>

<main class="main">
    <header class="topbar">
        <div>
            <h1><?= $e($title ?? 'TaskFlow') ?></h1>
            <span class="muted">
                Management de proiecte si pontaj
            </span>
        </div>

        <button id="themeToggle" type="button">
            Dark Mode
        </button>
    </header>