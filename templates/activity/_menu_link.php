<?php
declare(strict_types=1);

use TaskFlow\Service\AuthService;

$activityMenuAuth = new AuthService();
?>

<link rel="stylesheet" href="/assets/css/activity-menu.css">
<?php if (
    $activityMenuAuth->check()
    && $activityMenuAuth->isAdmin()
): ?>
    <a
        href="/activity"
        class="tf-activity-menu-link"
        title="Jurnal de activitate"
    >
        Activity Log
    </a>
<?php endif; ?>
