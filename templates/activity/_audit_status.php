<?php
declare(strict_types=1);

use TaskFlow\Audit\AuditInstallationStatus;

$auditInstallStatus = AuditInstallationStatus::inspect();
?>

<link rel="stylesheet" href="/assets/css/activity-status.css">

<section
    class="tf-audit-notice <?= $auditInstallStatus['active']
        ? 'tf-audit-notice-ok'
        : 'tf-audit-notice-warning' ?>"
    role="status"
>
    <?php if ($auditInstallStatus['active']): ?>
        <strong>Audit MySQL activ</strong>

        <p>
            Cele 9 triggere pentru proiecte,
            sarcini si pontaj sunt instalate.
            Modificarile noi sunt inregistrate
            automat in jurnal.
        </p>
    <?php else: ?>
        <strong>Configurare audit incompleta</strong>

        <p>
            Triggere detectate:
            <?= (int) $auditInstallStatus['installed'] ?>
            din
            <?= (int) $auditInstallStatus['expected'] ?>.
            Verifica instalarea din terminal.
        </p>
    <?php endif; ?>

    <small>
        Identitatea utilizatorului nu este
        inca atasata automat evenimentelor SQL.
    </small>
</section>
