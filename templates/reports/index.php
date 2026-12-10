<?php
declare(strict_types=1);

use TaskFlow\Service\WorkTimeCalculator;

require dirname(__DIR__) . '/layout/header.php';

$summary = $report['summary'];
$entries = $report['entries'];

$projectNames = [];
$userNames = [];

foreach ($projects as $project) {
    $projectNames[(int) $project['id']] =
        (string) $project['name'];
}

foreach ($users as $user) {
    $userNames[(int) $user['id']] =
        (string) $user['name'];
}

$getFilter = static function (
    array $filters,
    string $key
): string {
    return (string) ($filters[$key] ?? '');
};

$exportQuery = http_build_query(
    array_filter(
        $filters,
        static fn(mixed $value): bool =>
            $value !== null && $value !== ''
    )
);

$exportUrl = '/report-export.php';

if ($exportQuery !== '') {
    $exportUrl .= '?' . $exportQuery;
}
?>

<link rel="stylesheet" href="/assets/css/reports.css">

<div class="tf-report-page">

    <div class="tf-report-heading">
        <div>
            <span class="tf-report-eyebrow">
                TASKFLOW / REPORTS
            </span>

            <h2>Rapoarte de activitate</h2>

            <p>
                Analizeaza timpul lucrat pe proiecte,
                utilizatori si perioade.
            </p>
        </div>

        <a
            class="tf-report-button"
            href="<?= $e($exportUrl) ?>"
        >
            Export CSV
        </a>
    </div>

    <?php if ($error !== null): ?>
        <div class="tf-report-error" role="alert">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <div class="tf-report-stats">
        <div class="tf-report-stat">
            <span>Timp total</span>
            <strong>
                <?= $e(
                    WorkTimeCalculator::format(
                        (int) $summary['total_minutes']
                    )
                ) ?>
            </strong>
        </div>

        <div class="tf-report-stat">
            <span>Pontaje</span>
            <strong>
                <?= (int) $summary['entry_count'] ?>
            </strong>
        </div>

        <div class="tf-report-stat">
            <span>Proiecte</span>
            <strong>
                <?= (int) $summary['project_count'] ?>
            </strong>
        </div>

        <div class="tf-report-stat">
            <span>Utilizatori</span>
            <strong>
                <?= (int) $summary['user_count'] ?>
            </strong>
        </div>
    </div>

    <section class="card tf-report-card">
        <h3>Filtreaza raportul</h3>

        <form method="get" action="/reports">
            <div class="tf-report-filters">

                <div class="tf-report-field">
                    <label for="project_id">Proiect</label>

                    <select name="project_id" id="project_id">
                        <option value="">Toate proiectele</option>

                        <?php foreach ($projects as $project): ?>
                            <option
                                value="<?= (int) $project['id'] ?>"
                                <?= $getFilter($filters, 'project_id')
                                    === (string) $project['id']
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($project['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-report-field">
                    <label for="user_id">Utilizator</label>

                    <select name="user_id" id="user_id">
                        <option value="">Toti utilizatorii</option>

                        <?php foreach ($users as $user): ?>
                            <option
                                value="<?= (int) $user['id'] ?>"
                                <?= $getFilter($filters, 'user_id')
                                    === (string) $user['id']
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($user['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-report-field">
                    <label for="date_from">De la data</label>

                    <input
                        type="date"
                        name="date_from"
                        id="date_from"
                        value="<?= $e(
                            $getFilter($filters, 'date_from')
                        ) ?>"
                    >
                </div>

                <div class="tf-report-field">
                    <label for="date_to">Pana la data</label>

                    <input
                        type="date"
                        name="date_to"
                        id="date_to"
                        value="<?= $e(
                            $getFilter($filters, 'date_to')
                        ) ?>"
                    >
                </div>
            </div>

            <div class="tf-report-actions">
                <a href="/reports" class="tf-report-reset">
                    Reseteaza
                </a>

                <button type="submit" class="tf-report-button">
                    Aplica filtrele
                </button>
            </div>
        </form>
    </section>

    <section class="card tf-report-card">
        <h3>Distribuirea timpului pe proiecte</h3>

        <?php if ($summary['by_project'] === []): ?>
            <p class="muted">
                Nu exista pontaje pentru filtrele selectate.
            </p>
        <?php else: ?>
            <?php foreach (
                $summary['by_project'] as $projectId => $minutes
            ): ?>
                <?php
                $percentage = $summary['total_minutes'] > 0
                    ? round(
                        $minutes * 100
                        / $summary['total_minutes'],
                        1
                    )
                    : 0;
                ?>

                <div class="tf-report-chart-row">
                    <div class="tf-report-chart-label">
                        <strong>
                            <?= $e(
                                $projectNames[(int) $projectId]
                                ?? ('Proiect #' . $projectId)
                            ) ?>
                        </strong>

                        <span>
                            <?= $e(
                                WorkTimeCalculator::format(
                                    (int) $minutes
                                )
                            ) ?>
                        </span>
                    </div>

                    <div class="tf-report-progress">
                        <span style="width:<?= $percentage ?>%"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="card tf-report-card">
        <h3>Inregistrarile din raport</h3>

        <div class="tf-report-table-scroll">
            <table class="tf-report-table">
                <thead>
                    <tr>
                        <th>Proiect</th>
                        <th>Sarcina ID</th>
                        <th>Utilizator</th>
                        <th>Data</th>
                        <th>Timp</th>
                        <th>Descriere</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td>
                                <?= $e(
                                    $projectNames[$entry['project_id']]
                                    ?? ('Proiect #' . $entry['project_id'])
                                ) ?>
                            </td>

                            <td>
                                #<?= (int) $entry['task_id'] ?>
                            </td>

                            <td>
                                <?= $e(
                                    $userNames[$entry['user_id']]
                                    ?? ('Utilizator #' . $entry['user_id'])
                                ) ?>
                            </td>

                            <td><?= $e($entry['work_date']) ?></td>

                            <td>
                                <?= $e(
                                    WorkTimeCalculator::format(
                                        $entry['minutes']
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= $e(
                                    $entry['description'] ?: '-'
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($entries === []): ?>
            <p class="muted">Nu au fost gasite inregistrari.</p>
        <?php endif; ?>
    </section>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
