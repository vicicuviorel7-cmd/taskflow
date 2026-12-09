<?php
declare(strict_types=1);

use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;

require dirname(__DIR__) . '/layout/header.php';

$success = Session::getFlash('dependency_success');
$error = Session::getFlash('dependency_error');

$taskNames = [];
$projectIds = [];

foreach ($tasks as $task) {
    $id = (int) $task['id'];

    $taskNames[$id] = (string) $task['title'];
    $projectIds[$id] = (int) $task['project_id'];
}
?>

<link rel="stylesheet" href="/assets/css/dependencies.css">

<div class="dependency-page">

    <div class="dependency-heading">
        <div>
            <span class="dependency-label">
                TASKFLOW / DEPENDENTE
            </span>

            <h2>Dependentele sarcinilor</h2>

            <p class="muted">
                Stabileste ordinea de executare a
                sarcinilor din acelasi proiect.
            </p>
        </div>

        <a href="/tasks" class="dependency-back">
            Inapoi la sarcini
        </a>
    </div>

    <?php if (is_string($success) && $success !== ''): ?>
        <div class="dependency-alert dependency-success"
             role="status">
            <?= htmlspecialchars(
                $success,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <?php if (is_string($error) && $error !== ''): ?>
        <div class="dependency-alert dependency-error"
             role="alert">
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <div class="dependency-grid">

        <section class="card dependency-card">
            <h3>Adauga o dependenta</h3>

            <p class="muted">
                Sarcina selectata va depinde de
                finalizarea celeilalte sarcini.
            </p>

            <form action="/dependencies/add" method="post">
                <?= Csrf::field() ?>

                <div class="dependency-field">
                    <label for="task_id">
                        Sarcina care depinde *
                    </label>

                    <select id="task_id" name="task_id" required>
                        <option value="">Alege sarcina</option>

                        <?php foreach ($tasks as $task): ?>
                            <option value="<?= (int) $task['id'] ?>">
                                #<?= (int) $task['id'] ?>
                                -
                                <?= $e($task['title']) ?>
                                (Proiect #<?= (int) $task['project_id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="dependency-arrow">
                    Depinde de
                </div>

                <div class="dependency-field">
                    <label for="depends_on_task_id">
                        Sarcina care trebuie finalizata *
                    </label>

                    <select
                        id="depends_on_task_id"
                        name="depends_on_task_id"
                        required
                    >
                        <option value="">
                            Alege sarcina predecesoare
                        </option>

                        <?php foreach ($tasks as $task): ?>
                            <option value="<?= (int) $task['id'] ?>">
                                #<?= (int) $task['id'] ?>
                                -
                                <?= $e($task['title']) ?>
                                (Proiect #<?= (int) $task['project_id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="dependency-button">
                    + Adauga dependenta
                </button>
            </form>
        </section>

        <section class="card dependency-card">
            <div class="dependency-list-heading">
                <div>
                    <h3>Dependente existente</h3>
                    <p class="muted">
                        Relatii salvate in MySQL
                    </p>
                </div>

                <span class="dependency-counter">
                    <?= count($relations) ?>
                </span>
            </div>

            <?php if ($relations === []): ?>
                <p class="muted">
                    Nu exista dependente inregistrate.
                </p>
            <?php else: ?>
                <div class="dependency-relations">
                    <?php foreach ($relations as $relation): ?>
                        <?php
                        $taskId = $relation['task_id'];
                        $beforeId = $relation['depends_on_task_id'];
                        ?>

                        <div class="dependency-relation">
                            <div class="dependency-relation-text">
                                <strong>
                                    <?= $e(
                                        $taskNames[$taskId]
                                        ?? ('Sarcina #' . $taskId)
                                    ) ?>
                                </strong>

                                <span>
                                    Depinde de
                                </span>

                                <strong>
                                    <?= $e(
                                        $taskNames[$beforeId]
                                        ?? ('Sarcina #' . $beforeId)
                                    ) ?>
                                </strong>
                            </div>

                            <form
                                action="/dependencies/remove"
                                method="post"
                                onsubmit="return confirm('Elimini aceasta dependenta?');"
                            >
                                <?= Csrf::field() ?>

                                <input
                                    type="hidden"
                                    name="task_id"
                                    value="<?= $taskId ?>"
                                >

                                <input
                                    type="hidden"
                                    name="depends_on_task_id"
                                    value="<?= $beforeId ?>"
                                >

                                <button
                                    type="submit"
                                    class="dependency-delete"
                                >
                                    Elimina
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
