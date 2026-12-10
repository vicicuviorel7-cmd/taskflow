<?php
declare(strict_types=1);

use TaskFlow\Audit\AuditTrail;

$auditEvents = $auditEvents ?? [];
$auditTrail = new AuditTrail($auditEvents);
$auditSummary = $auditTrail->summary();

$auditEscape = static fn(mixed $value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
?>

<link rel="stylesheet" href="/assets/css/activity-log.css">

<section class="tf-audit-panel">
    <header class="tf-audit-heading">
        <div>
            <span class="tf-audit-eyebrow">
                TASKFLOW / AUDIT
            </span>

            <h2>Jurnal de activitate</h2>

            <p>
                Evenimentele si operatiile
                importante ale aplicatiei.
            </p>
        </div>
    </header>

    <div class="tf-audit-stats">
        <div class="tf-audit-stat">
            <span>Total evenimente</span>
            <strong><?= $auditSummary['total'] ?></strong>
        </div>

        <div class="tf-audit-stat">
            <span>Operatii reusite</span>
            <strong><?= $auditSummary['success'] ?></strong>
        </div>

        <div class="tf-audit-stat">
            <span>Operatii esuate</span>
            <strong><?= $auditSummary['failure'] ?></strong>
        </div>
    </div>

    <div class="tf-audit-list">
        <h3>Activitate recenta</h3>

        <?php if ($auditEvents === []): ?>
            <p class="tf-audit-empty">
                Nu exista evenimente inregistrate.
            </p>
        <?php else: ?>
            <?php foreach ($auditTrail->latest(100) as $event): ?>
                <article class="tf-audit-event">
                    <div class="tf-audit-event-info">
                        <strong>
                            <?= $auditEscape($event['action']) ?>
                        </strong>

                        <span>
                            Utilizator:
                            <?= $event['actor_id'] === null
                                ? 'Necunoscut'
                                : '#' . (int) $event['actor_id'] ?>
                        </span>

                        <small>
                            <?= $auditEscape(
                                $event['occurred_at']
                            ) ?>
                        </small>
                    </div>

                    <span class="tf-audit-status tf-audit-<?= $auditEscape($event['outcome']) ?>">
                        <?= $event['outcome'] === 'success'
                            ? 'Succes'
                            : 'Esec' ?>
                    </span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
