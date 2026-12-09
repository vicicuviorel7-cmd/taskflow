<?php
declare(strict_types=1);

use TaskFlow\Entity\Task;
use TaskFlow\Security\Csrf;
use TaskFlow\Security\Session;
use TaskFlow\Security\ProjectAccessPolicy;
use TaskFlow\Service\AuthService;

$crudAuth = new AuthService();
$crudPolicy = new ProjectAccessPolicy();

$crudUserId = $crudAuth->id();

$crudTask = isset($task) && $task instanceof Task
    ? $task
    : null;

$crudCanManage = false;

if ($crudTask !== null && $crudUserId !== null) {
    $crudCanManage = $crudAuth->isAdmin()
        || $crudPolicy->canManageProject(
            $crudUserId,
            $crudTask->getProjectId()
        );
}

$crudSuccess = Session::getFlash('task_success');
$crudError = Session::getFlash('task_error');
?>

<link rel="stylesheet" href="/assets/css/task-actions.css">

<section class="tf-crud-panel">
    <?php if (
        is_string($crudSuccess)
        && $crudSuccess !== ''
    ): ?>
        <div class="tf-crud-alert tf-crud-success"
             role="status">
            <strong>Succes!</strong>
            <?= htmlspecialchars(
                $crudSuccess,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <?php if (
        is_string($crudError)
        && $crudError !== ''
    ): ?>
        <div class="tf-crud-alert tf-crud-error"
             role="alert">
            <strong>Atentie!</strong>
            <?= htmlspecialchars(
                $crudError,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <?php if ($crudTask !== null && $crudCanManage): ?>
        <div class="tf-crud-header">
            <div>
                <span class="tf-crud-label">
                    ADMINISTRARE SARCINA
                </span>

                <h2>Actiuni disponibile</h2>

                <p>
                    Modifica informatiile sarcinii
                    sau gestioneaza stergerea.
                </p>
            </div>

            <a
                class="tf-crud-button"
                href="/tasks/<?= (int) $crudTask->getId() ?>/edit"
            >
                Editeaza sarcina
            </a>
        </div>

        <div class="tf-crud-danger-zone">
            <div>
                <h3>Stergerea sarcinii</h3>

                <p>
                    Stergerea este permanenta.
                    Sarcinile cu dependente sau
                    pontaje pot fi protejate
                    de regulile bazei de date.
                </p>
            </div>

            <form
                method="post"
                action="/tasks/<?= (int) $crudTask->getId() ?>/delete"
                onsubmit="return confirm('Sigur doresti sa stergi aceasta sarcina?');"
            >
                <?= Csrf::field() ?>

                <button
                    type="submit"
                    class="tf-crud-button tf-crud-danger"
                >
                    Sterge sarcina
                </button>
            </form>
        </div>
    <?php endif; ?>

    <a href="/tasks" class="tf-crud-back">
        Inapoi la sarcini
    </a>
</section>
