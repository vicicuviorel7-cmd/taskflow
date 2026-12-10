<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="grid">

    <div class="card">
        <span class="muted">Total ore lucrate</span>
        <div class="metric"><?= $e($total_hours) ?> h</div>
    </div>

    <div class="card">
        <span class="muted">Total minute</span>
        <div class="metric"><?= (int) $total_minutes ?></div>
    </div>

    <div class="card">
        <span class="muted">Pontaje filtrate</span>
        <div class="metric"><?= (int) $entries['total'] ?></div>
    </div>

</div>

<div class="card">
    <h2>Pontaj pe utilizatori</h2>

    <?php foreach ($users as $user): ?>

        <?php
        $percent = $total_minutes > 0
            ? (int) $user['total_minutes'] / $total_minutes * 100
            : 0;
        ?>

        <div class="flex">
            <strong><?= $e($user['name']) ?></strong>
            <span><?= $e($user['total_hours']) ?> ore</span>
        </div>

        <div class="progress">
            <span style="width:<?= max(0, min(100, $percent)) ?>%"></span>
        </div>

    <?php endforeach; ?>
</div>

<div class="card">
    <form method="get" action="/time" class="filters">
        <input name="search" placeholder="Cauta descriere...">
        <input type="date" name="work_date">
        <button>Filtreaza</button>
        <a class="btn" href="/time">Resetare</a>
    </form>
</div>

<div class="card table-wrap">
    <h2>Inregistrari pontaj</h2>

    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Utilizator ID</th>
                <th>Sarcina</th>
                <th>Descriere</th>
                <th>Minute</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($entries['data'] as $entry): ?>
                <tr>
                    <td><?= $e($entry['work_date']) ?></td>
                    <td><?= (int) $entry['user_id'] ?></td>
                    <td>
                        <a href="/tasks/<?= (int) $entry['task_id'] ?>">
                            #<?= (int) $entry['task_id'] ?>
                        </a>
                    </td>
                    <td><?= $e($entry['description'] ?? '') ?></td>
                    <td><?= (int) $entry['minutes_worked'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($entries['total_pages'] > 1): ?>
    <div class="card flex">
        <?php for ($i = 1; $i <= $entries['total_pages']; $i++): ?>
            <a href="?<?= $e(http_build_query(array_replace($_GET, ['page' => $i]))) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_toolbar.php'; ?>
<?php require __DIR__ . '/_reports_shortcut.php'; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
