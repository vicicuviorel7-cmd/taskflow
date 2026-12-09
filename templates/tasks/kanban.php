<?php require dirname(__DIR__) . '/layout/header.php'; ?>

<div class="kanban">

    <?php foreach ($columns as $column): ?>

        <section class="kanban-column">

            <div class="flex">
                <h2><?= $e($column['label']) ?></h2>

                <span class="badge">
                    <?= (int) $column['total_tasks'] ?>
                </span>
            </div>

            <?php foreach ($tasks as $task): ?>

                <?php if ($task->getStatusId() === (int) $column['id']): ?>

                    <article class="card">
                        <a href="/tasks/<?= (int) $task->getId() ?>">
                            <strong><?= $e($task->getTitle()) ?></strong>
                        </a>

                        <p class="muted">
                            <?= $e($task->getDescription()) ?>
                        </p>

                        <span class="badge">
                            <?= $e($task->getPriority()) ?>
                        </span>

                        <p>
                            <?= $e($task->getEstimatedHours()) ?> ore
                        </p>
                    </article>

                <?php endif; ?>

            <?php endforeach; ?>

        </section>

    <?php endforeach; ?>

</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
