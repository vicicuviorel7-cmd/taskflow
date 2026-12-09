<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <h2><?= $e($project->getName()) ?></h2>

    <p><?= $e($project->getDescription()) ?></p>

    <p>Status: <?= $e($project->getStatus()) ?></p>

    <p>Prioritate: <?= $e($project->getPriority()) ?></p>

    <strong>Progres: <?= $e($progress) ?>%</strong>

    <div class="progress">
        <span style="width:<?= max(0, min(100, (float) $progress)) ?>%"></span>
    </div>

    <a class="btn" href="/kanban?project_id=<?= (int) $project->getId() ?>">
        Deschide Kanban
    </a>
</div>

<div class="card">
    <h2>Sarcinile proiectului</h2>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Sarcina</th>
                <th>Prioritate</th>
                <th>Ore estimate</th>
            </tr>

            <?php foreach ($tasks as $task): ?>
                <tr>
                    <td>
                        <a href="/tasks/<?= (int) $task->getId() ?>">
                            <?= $e($task->getTitle()) ?>
                        </a>
                    </td>
                    <td><?= $e($task->getPriority()) ?></td>
                    <td><?= $e($task->getEstimatedHours()) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<div class="card">
    <h2>Membrii proiectului</h2>

    <?php foreach ($members as $member): ?>
        <p><?= $e($member['name'] ?? '-') ?></p>
    <?php endforeach; ?>
</div>

<a class="btn" href="/projects">Inapoi la proiecte</a>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
