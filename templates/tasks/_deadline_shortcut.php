<?php
declare(strict_types=1);

use TaskFlow\Service\AuthService;

$deadlineShortcutAuth = new AuthService();
?>

<?php if (
    $deadlineShortcutAuth->check()
    && $deadlineShortcutAuth->isAdmin()
): ?>
    <link
        rel="stylesheet"
        href="/assets/css/deadline-shortcut.css"
    >

    <section class="tf-deadline-shortcut">
        <div class="tf-deadline-shortcut-content">
            <span class="tf-deadline-shortcut-eyebrow">
                TASKFLOW / PLANIFICARE
            </span>

            <h2>Termene si alerte</h2>

            <p>
                Verifica sarcinile intarziate,
                termenele apropiate si activitatile
                care necesita atentie.
            </p>
        </div>

        <a
            href="/deadlines"
            class="tf-deadline-shortcut-button"
        >
            Vezi termenele
        </a>
    </section>
<?php endif; ?>
