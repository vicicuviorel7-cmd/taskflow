<?php
declare(strict_types=1);

$deadlineItems = $deadlineItems ?? [];
$deadlineSummary = $deadlineSummary ?? [];

$escapeDeadline = static fn(mixed $value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$labels = [
    'overdue' => 'Intarziata',
    'today' => 'Astazi',
    'soon' => 'In curand',
    'upcoming' => 'Planificata',
    'no_deadline' => 'Fara termen',
    'completed' => 'Finalizata'
];
?>

<link rel="stylesheet" href="/assets/css/deadlines.css">

<section class="tf-deadlines">

    <div class="tf-deadlines-heading">
        <div>
            <span class="tf-deadlines-eyebrow">
                TASKFLOW / DEADLINES
            </span>

            <h2>Termene si alerte</h2>

            <p>
                Monitorizeaza sarcinile care
                necesita atentie.
            </p>
        </div>
    </div>

    <div class="tf-deadlines-stats">
        <?php foreach ([
            'overdue' => 'Intarziate',
            'today' => 'Astazi',
            'soon' => 'In curand'
        ] as $key => $label): ?>
            <div class="tf-deadlines-stat">
                <span>
                    <?= $escapeDeadline($label) ?>
                </span>

                <strong>
                    <?= (int) ($deadlineSummary[$key] ?? 0) ?>
                </strong>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="tf-deadlines-list">
        <h3>Sarcini care necesita atentie</h3>

        <?php if ($deadlineItems === []): ?>
            <p class="tf-deadlines-empty">
                Nu exista alerte pentru perioada selectata.
            </p>
        <?php else: ?>
            <?php foreach ($deadlineItems as $item): ?>
                <?php
                $status = (string) $item['status'];
                $days = $item['days_remaining'];

                if ($status === 'overdue') {
                    $details = 'Depasita cu ' .
                        abs((int) $days) . ' zile';
                } elseif ($status === 'today') {
                    $details = 'Termenul este astazi';
                } elseif ($status === 'soon') {
                    $details = 'Mai sunt ' .
                        (int) $days . ' zile';
                } else {
                    $details = (string) (
                        $item['due_date'] ?? 'Fara termen'
                    );
                }
                ?>

                <article class="tf-deadline-item">
                    <div class="tf-deadline-info">

                        <a href="/tasks/<?= (int) $item['id'] ?>">
                            <?= $escapeDeadline($item['title']) ?>
                        </a>

                        <span>
                            <?= $escapeDeadline($details) ?>
                        </span>
                    </div>

                    <span class="tf-deadline-status tf-status-<?= $escapeDeadline($status) ?>">
                        <?= $escapeDeadline(
                            $labels[$status] ?? $status
                        ) ?>
                    </span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
