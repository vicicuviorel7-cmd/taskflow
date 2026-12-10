<?php
declare(strict_types=1);

use TaskFlow\Service\AuthService;

$reportsShortcutAuth = new AuthService();
?>

<?php if ($reportsShortcutAuth->isAdmin()): ?>
    <link
        rel="stylesheet"
        href="/assets/css/reports-shortcut.css"
    >

    <section class="tf-reports-shortcut">
        <div>
            <span class="tf-reports-shortcut-label">
                TASKFLOW / ANALYTICS
            </span>

            <h2>Rapoarte si statistici</h2>

            <p>
                Analizeaza orele lucrate,
                filtreaza activitatile si
                exporta rezultatele in CSV.
            </p>
        </div>

        <a href="/reports" class="tf-reports-shortcut-button">
            Vezi rapoartele
        </a>
    </section>
<?php endif; ?>
