<?php
declare(strict_types=1);

use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;
use TaskFlow\Security\ProjectAccessPolicy;
use TaskFlow\Service\AuthService;

require dirname(__DIR__) . '/layout/header.php';

$auth = new AuthService();
$policy = new ProjectAccessPolicy();

$currentUserId = $auth->id();
$projectId = (int) $project->getId();

$canEdit = $currentUserId !== null
    && $policy->canManageProject(
        $currentUserId,
        $projectId
    );

$isAdmin = $auth->isAdmin();

$canDelete = $isAdmin
    && $tasks === []
    && $members === [];

$success = Session::getFlash('project_success');
$error = Session::getFlash('project_error');

$percentage = max(
    0,
    min(100, (float) $progress)
);
?>

<link rel="stylesheet" href="/assets/css/project-actions.css">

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
    <div class="project-toolbar">
        <div>
            <span class="badge">
                <?= $e($project->getStatus()) ?>
            </span>

            <h2><?= $e($project->getName()) ?></h2>

            <p class="muted">
                <?= $e($project->getDescription() ?? '') ?>
            </p>
        </div>

        <?php if ($canEdit): ?>
            <a
                class="tf-button"
                href="/projects/<?= $projectId ?>/edit"
            >
                Editeaza proiectul
            </a>
        <?php endif; ?>
    </div>

    <div class="grid">
        <div class="tf-info">
            <span class="muted">Prioritate</span>
            <strong><?= $e($project->getPriority()) ?></strong>
        </div>

        <div class="tf-info">
            <span class="muted">Data inceperii</span>
            <strong>
                <?= $e($project->getStartDate() ?? '-') ?>
            </strong>
        </div>

        <div class="tf-info">
            <span class="muted">Data finalizarii</span>
            <strong>
                <?= $e($project->getEndDate() ?? '-') ?>
            </strong>
        </div>
    </div>

    <div class="flex">
        <strong>Progresul proiectului</strong>
        <strong><?= $e($percentage) ?>%</strong>
    </div>

    <div class="progress">
        <span style="width:<?= $percentage ?>%"></span>
    </div>

    <a
        class="tf-button"
        href="/kanban?project_id=<?= $projectId ?>"
    >
        Deschide Kanban
    </a>
</div>

<div class="card">
    <h2>Sarcinile proiectului</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Sarcina</th>
                    <th>Prioritate</th>
                    <th>Ore estimate</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td>
                            <a href="/tasks/<?= (int) $task->getId() ?>">
                                <?= $e($task->getTitle()) ?>
                            </a>
                        </td>

                        <td>
                            <?= $e($task->getPriority()) ?>
                        </td>

                        <td>
                            <?= $e($task->getEstimatedHours()) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($tasks === []): ?>
        <p class="muted">
            Proiectul nu are sarcini.
        </p>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Membrii proiectului</h2>

    <?php if ($members === []): ?>
        <p class="muted">Nu exista membri asociati.</p>
    <?php else: ?>
        <?php foreach ($members as $member): ?>
            <p><?= $e($member['name'] ?? '-') ?></p>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
    <div class="card tf-danger-zone">
        <div>
            <h2>Zona de administrare</h2>

            <p class="muted">
                Stergerea proiectului este permanenta.
                Proiectele cu sarcini sau membri
                asociati trebuie pastrate.
            </p>
        </div>

        <?php if ($canDelete): ?>
            <form
                action="/projects/<?= $projectId ?>/delete"
                method="post"
                onsubmit="return confirm('Sigur doresti sa stergi acest proiect?');"
            >
                <?= Csrf::field() ?>

                <button
                    class="tf-button tf-danger"
                    type="submit"
                >
                    Sterge proiectul
                </button>
            </form>
        <?php else: ?>
            <span class="badge">
                Stergerea este indisponibila
            </span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<a href="/projects" class="tf-button tf-outline">
    Inapoi la proiecte
</a>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
