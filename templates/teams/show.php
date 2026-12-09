<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <h2><?= $e($team->getName()) ?></h2>
    <p><?= $e($team->getDescription()) ?></p>
</div>

<div class="card">
    <h2>Membrii echipei</h2>

    <table>
        <tr>
            <th>Nume</th>
            <th>Email</th>
        </tr>

        <?php foreach ($members as $member): ?>
            <tr>
                <td><?= $e($member['name'] ?? '-') ?></td>
                <td><?= $e($member['email'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="card">
    <h2>Proiectele echipei</h2>

    <?php foreach ($projects as $project): ?>
        <p>
            <a href="/projects/<?= (int) $project['id'] ?>">
                <?= $e($project['name']) ?>
            </a>
        </p>
    <?php endforeach; ?>
</div>

<a class="btn" href="/teams">Inapoi la echipe</a>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
