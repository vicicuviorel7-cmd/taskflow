<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <h2><?= $e($task->getTitle()) ?></h2>

    <p><?= $e($task->getDescription()) ?></p>

    <p>Prioritate: <?= $e($task->getPriority()) ?></p>

    <p>Durata: <?= $e($task->getDurationDays()) ?> zile</p>
</div>

<div class="grid">
    <div class="card">
        <span class="muted">Ore estimate</span>

        <div class="metric">
            <?= $e($task->getEstimatedHours()) ?>
        </div>
    </div>

    <div class="card">
        <span class="muted">Ore lucrate</span>

        <div class="metric">
            <?= $e(round($worked_minutes / 60, 2)) ?>
        </div>
    </div>
</div>

<div class="card">
    <h2>Dependente</h2>

    <?php if ($dependencies === []): ?>
        <p>Nu exista dependente.</p>
    <?php endif; ?>

    <?php foreach ($dependencies as $dependency): ?>
        <p>
            Depinde de:
            <a href="/tasks/<?= (int) $dependency->getDependsOnTaskId() ?>">
                Sarcina #<?= (int) $dependency->getDependsOnTaskId() ?>
            </a>
        </p>
    <?php endforeach; ?>
</div>

<a class="btn" href="/tasks">Inapoi la sarcini</a>

<?php require __DIR__ . '/_crud_details.php'; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
