<?php
declare(strict_types=1);

use TaskFlow\Service\AuthService;

$reportsNavigationAuth = new AuthService();
?>

<?php if ($reportsNavigationAuth->isAdmin()): ?>
    <a
        href="/reports"
        class="tf-reports-nav-link"
        title="Rapoarte si statistici"
    >
        Rapoarte
    </a>
<?php endif; ?>
