<?php
declare(strict_types=1);

require dirname(__DIR__) . '/layout/header.php';
?>

<link rel="stylesheet" href="/assets/css/deadlines.css">
<link rel="stylesheet" href="/assets/css/deadlines-page.css">

<div class="tf-deadlines-page">

    <div class="tf-deadlines-toolbar">
        <div>
            <span class="tf-deadlines-eyebrow">
                TASKFLOW / DEADLINES
            </span>

            <h2>Monitorizarea termenelor</h2>

            <p class="muted">
                Identifica sarcinile intarziate,
                cele scadente astazi si cele
                care trebuie finalizate curand.
            </p>
        </div>

        <a href="/tasks" class="tf-deadlines-back">
            Inapoi la sarcini
        </a>
    </div>

    <?php if ($error !== null): ?>
        <div class="tf-deadlines-error" role="alert">
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <section class="card tf-deadlines-filter-card">
        <h3>Filtreaza termenele</h3>

        <form method="get" action="/deadlines">
            <div class="tf-deadlines-filter-grid">
                <div>
                    <label for="project_id">
                        ID proiect (optional)
                    </label>

                    <input
                        type="number"
                        id="project_id"
                        name="project_id"
                        min="1"
                        value="<?= htmlspecialchars(
                            (string) $selectedProject,
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            'UTF-8'
                        ) ?>"
                        placeholder="Toate proiectele"
                    >
                </div>

                <div>
                    <label for="warning_days">
                        Avertizare cu cate zile inainte
                    </label>

                    <select
                        name="warning_days"
                        id="warning_days"
                    >
                        <?php foreach ([1, 3, 5, 7, 14, 30] as $days): ?>
                            <option
                                value="<?= $days ?>"
                                <?= $warningDays === $days
                                    ? 'selected' : '' ?>
                            >
                                <?= $days ?> zile
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="tf-deadlines-filter-actions">
                <a href="/deadlines">Reseteaza</a>

                <button type="submit">
                    Aplica filtrele
                </button>
            </div>
        </form>
    </section>

    <?php
    require __DIR__ . '/_legend.php';
    require __DIR__ . '/_alerts.php';
    ?>

    <section class="card tf-deadlines-all-card">
        <h3>Toate sarcinile analizate</h3>

        <?php if ($deadlineTasks === []): ?>
            <p class="muted">
                Nu exista sarcini pentru filtrele selectate.
            </p>
        <?php else: ?>
            <div class="tf-deadlines-table-scroll">
                <table class="tf-deadlines-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Sarcina</th>
                            <th>Proiect</th>
                            <th>Prioritate</th>
                            <th>Termen</th>
                            <th>Status alerta</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($deadlineTasks as $task): ?>
                            <tr>
                                <td>#<?= (int) $task['id'] ?></td>

                                <td>
                                    <a href="/tasks/<?= (int) $task['id'] ?>">
                                        <?= htmlspecialchars(
                                            $task['title'],
                                            ENT_QUOTES | ENT_SUBSTITUTE,
                                            'UTF-8'
                                        ) ?>
                                    </a>
                                </td>

                                <td>
                                    #<?= (int) $task['project_id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $task['priority'],
                                        ENT_QUOTES | ENT_SUBSTITUTE,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $task['due_date'] ?? '-',
                                        ENT_QUOTES | ENT_SUBSTITUTE,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $task['status'],
                                        ENT_QUOTES | ENT_SUBSTITUTE,
                                        'UTF-8'
                                    ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
