<?php
declare(strict_types=1);

use TaskFlow\Security\Session;
use TaskFlow\Service\AuthService;

require dirname(__DIR__) . '/layout/header.php';

$auth = new AuthService();
$isAdmin = $auth->isAdmin();

$success = Session::getFlash('project_success');
$error = Session::getFlash('project_error');

$items = $projects['data'] ?? [];
$total = (int) ($projects['total'] ?? 0);
$totalPages = (int) ($projects['total_pages'] ?? 0);
$currentPage = (int) ($projects['page'] ?? 1);

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';

$search = is_string($search) ? $search : '';
$status = is_string($status) ? $status : '';
$priority = is_string($priority) ? $priority : '';
?>

<link rel="stylesheet" href="/assets/css/project-actions.css">

<div class="project-toolbar">
    <div>
        <h2>Managementul proiectelor</h2>
        <p class="muted">
            Organizeaza si urmareste proiectele echipei.
        </p>
    </div>

    <?php if ($isAdmin): ?>
        <a href="/projects/create" class="tf-button">
            + Creeaza proiect
        </a>
    <?php endif; ?>
</div>

<?php if (is_string($success) && $success !== ''): ?>
    <div class="tf-alert tf-success" role="status">
        <strong>Succes!</strong>
        <?= $e($success) ?>
    </div>
<?php endif; ?>

<?php if (is_string($error) && $error !== ''): ?>
    <div class="tf-alert tf-error" role="alert">
        <strong>Atentie!</strong>
        <?= $e($error) ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="get" action="/projects" class="filters">
        <input
            name="search"
            placeholder="Cauta proiect..."
            value="<?= $e($search) ?>"
        >

        <select name="status">
            <option value="">Toate starile</option>

            <?php foreach ([
                'planned' => 'Planificat',
                'in_progress' => 'In lucru',
                'completed' => 'Finalizat'
            ] as $value => $label): ?>
                <option
                    value="<?= $e($value) ?>"
                    <?= $status === $value ? 'selected' : '' ?>
                >
                    <?= $e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="priority">
            <option value="">Toate prioritatile</option>

            <?php foreach ([
                'low' => 'Scazuta',
                'medium' => 'Medie',
                'high' => 'Ridicata'
            ] as $value => $label): ?>
                <option
                    value="<?= $e($value) ?>"
                    <?= $priority === $value ? 'selected' : '' ?>
                >
                    <?= $e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Filtreaza</button>
        <a class="tf-button tf-outline" href="/projects">
            Resetare
        </a>
    </form>

    <p class="muted">
        Total proiecte: <strong><?= $total ?></strong>
    </p>
</div>

<?php if ($items === []): ?>
    <div class="card tf-empty">
        <h2>Nu au fost gasite proiecte</h2>
        <p class="muted">
            Modifica filtrele sau adauga un proiect nou.
        </p>
    </div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($items as $project): ?>
            <?php
            $id = (int) $project['id'];
            ?>

            <article class="card tf-project-card">
                <div class="tf-card-top">
                    <span class="badge">
                        <?= $e($project['status']) ?>
                    </span>

                    <span class="muted">
                        #<?= $id ?>
                    </span>
                </div>

                <h2><?= $e($project['name']) ?></h2>

                <p class="muted">
                    <?= $e($project['description'] ?? '') ?>
                </p>

                <p>
                    Prioritate:
                    <strong>
                        <?= $e($project['priority']) ?>
                    </strong>
                </p>

                <p class="muted">
                    Termen:
                    <?= $e($project['end_date'] ?? '-') ?>
                </p>

                <div class="tf-card-actions">
                    <a
                        class="tf-button"
                        href="/projects/<?= $id ?>"
                    >
                        Detalii
                    </a>

                    <?php if ($isAdmin): ?>
                        <a
                            class="tf-button tf-outline"
                            href="/projects/<?= $id ?>/edit"
                        >
                            Editeaza
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
    <nav class="card tf-pagination" aria-label="Paginare">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php
            $query = $_GET;
            $query['page'] = $i;
            ?>

            <a
                class="<?= $i === $currentPage ? 'current' : '' ?>"
                href="/projects?<?= $e(http_build_query($query)) ?>"
            >
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
