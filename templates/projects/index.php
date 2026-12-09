<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <form method="get" action="/projects" class="filters">
        <input name="search" placeholder="Cauta proiect...">

        <select name="status">
            <option value="">Toate starile</option>
            <option value="planned">Planificat</option>
            <option value="in_progress">In lucru</option>
            <option value="completed">Finalizat</option>
        </select>

        <select name="priority">
            <option value="">Toate prioritatile</option>
            <option value="low">Scazuta</option>
            <option value="medium">Medie</option>
            <option value="high">Ridicata</option>
        </select>

        <button>Filtreaza</button>
        <a class="btn" href="/projects">Resetare</a>
    </form>

    <p>Total proiecte: <?= (int) $projects['total'] ?></p>
</div>

<div class="grid">
    <?php foreach ($projects['data'] as $project): ?>
        <article class="card">
            <span class="badge"><?= $e($project['status']) ?></span>

            <h2><?= $e($project['name']) ?></h2>

            <p class="muted">
                <?= $e($project['description'] ?? '') ?>
            </p>

            <p>Prioritate: <?= $e($project['priority']) ?></p>

            <p>Termen: <?= $e($project['end_date'] ?? '-') ?></p>

            <a class="btn" href="/projects/<?= (int) $project['id'] ?>">
                Vezi proiectul
            </a>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($projects['total_pages'] > 1): ?>
    <div class="card flex">
        <?php for ($i = 1; $i <= $projects['total_pages']; $i++): ?>
            <a href="?<?= $e(http_build_query(array_replace($_GET, ['page' => $i]))) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
