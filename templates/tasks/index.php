<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <form method="get" action="/tasks" class="filters">
        <input name="search" placeholder="Cauta sarcina...">

        <select name="status_id">
            <option value="">Toate starile</option>

            <?php foreach ($statuses as $status): ?>
                <option value="<?= (int) $status->getId() ?>">
                    <?= $e($status->getLabel()) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="priority">
            <option value="">Toate prioritatile</option>
            <option value="low">Scazuta</option>
            <option value="medium">Medie</option>
            <option value="high">Ridicata</option>
        </select>

        <button>Filtreaza</button>
        <a class="btn" href="/tasks">Resetare</a>
    </form>

    <p>Total sarcini: <?= (int) $tasks['total'] ?></p>
</div>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Titlu</th>
                <th>Prioritate</th>
                <th>Ore estimate</th>
                <th>Durata</th>
                <th>Actiune</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($tasks['data'] as $task): ?>
                <tr>
                    <td><?= (int) $task['id'] ?></td>
                    <td><?= $e($task['title']) ?></td>
                    <td>
                        <span class="badge">
                            <?= $e($task['priority']) ?>
                        </span>
                    </td>
                    <td><?= $e($task['estimated_hours']) ?></td>
                    <td><?= $e($task['duration_days']) ?> zile</td>
                    <td>
                        <a href="/tasks/<?= (int) $task['id'] ?>">
                            Detalii
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($tasks['total_pages'] > 1): ?>
    <div class="card flex">
        <?php for ($i = 1; $i <= $tasks['total_pages']; $i++): ?>
            <a href="?<?= $e(http_build_query(array_replace($_GET, ['page' => $i]))) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_crud_list.php'; ?>
<?php require __DIR__ . '/_dependency_link.php'; ?>
<?php require __DIR__ . '/_deadline_shortcut.php'; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
