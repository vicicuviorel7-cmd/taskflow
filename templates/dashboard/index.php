<?php
require dirname(__DIR__) . '/layout/header.php';

$s = $dashboard['statistics'];
?>

<div class="grid">

    <?php
    $metrics = [
        'Utilizatori' => $s['total_users'],
        'Echipe' => $s['total_teams'],
        'Proiecte' => $s['total_projects'],
        'Sarcini' => $s['total_tasks'],
        'Finalizate' => $s['completed_tasks'],
        'Ore lucrate' => $s['worked_hours'] . ' h',
        'Ore estimate' => $s['estimated_hours'] . ' h',
        'Progres general' => $s['completion_rate'] . '%'
    ];
    ?>

    <?php foreach ($metrics as $label => $value): ?>
        <div class="card">
            <div class="muted"><?= $e($label) ?></div>
            <div class="metric"><?= $e($value) ?></div>
            <span class="badge">TaskFlow</span>
        </div>
    <?php endforeach; ?>

</div>

<div class="card">
    <h2>Progresul proiectelor</h2>

    <?php foreach ($dashboard['projects'] as $project): ?>
        <?php
        $progress = max(
            0,
            min(100, (float) $project['progress'])
        );
        ?>

        <div class="flex">
            <a href="/projects/<?= (int) $project['id'] ?>">
                <?= $e($project['name']) ?>
            </a>

            <strong><?= $e($progress) ?>%</strong>
        </div>

        <div class="progress">
            <span style="width:<?= $progress ?>%"></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>Situatia sarcinilor</h2>

    <div class="grid">
        <?php foreach ($dashboard['kanban'] as $column): ?>
            <div class="card">
                <?= $e($column['label']) ?>

                <div class="metric">
                    <?= (int) $column['total_tasks'] ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h2>Sarcini recente</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Sarcina</th>
                    <th>Proiect</th>
                    <th>Responsabil</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dashboard['recent_tasks'] as $task): ?>
                    <tr>
                        <td>
                            <a href="/tasks/<?= (int) $task['id'] ?>">
                                <?= $e($task['title']) ?>
                            </a>
                        </td>
                        <td><?= $e($task['project_name']) ?></td>
                        <td><?= $e($task['assigned_user'] ?? '-') ?></td>
                        <td>
                            <span class="badge">
                                <?= $e($task['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
