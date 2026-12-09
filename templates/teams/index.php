<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <form method="get" action="/teams" class="filters">
        <input name="search" placeholder="Cauta echipa...">
        <button>Cauta</button>
        <a class="btn" href="/teams">Resetare</a>
    </form>
</div>

<div class="grid">

    <?php foreach ($teams as $team): ?>

        <article class="card">
            <span class="badge">Echipa</span>

            <h2><?= $e($team->getName()) ?></h2>

            <p><?= $e($team->getDescription()) ?></p>

            <a class="btn" href="/teams/<?= (int) $team->getId() ?>">
                Vezi echipa
            </a>
        </article>

    <?php endforeach; ?>

</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
