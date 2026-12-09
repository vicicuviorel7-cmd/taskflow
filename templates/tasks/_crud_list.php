<?php
declare(strict_types=1);

use TaskFlow\Security\Session;
use TaskFlow\Service\AuthService;

$crudAuth = new AuthService();
$crudCanCreate = $crudAuth->isAdmin();

$crudSuccess = Session::getFlash('task_success');
$crudError = Session::getFlash('task_error');
?>

<link rel="stylesheet" href="/assets/css/task-actions.css">

<section class="tf-crud-panel">
    <div class="tf-crud-header">
        <div>
            <span class="tf-crud-label">
                TASKFLOW / SARCINI
            </span>

            <h2>Gestionarea sarcinilor</h2>

            <p>
                Creeaza si organizeaza activitatile
                proiectelor tale.
            </p>
        </div>

        <?php if ($crudCanCreate): ?>
            <a
                href="/tasks/create"
                class="tf-crud-button"
            >
                + Creeaza sarcina
            </a>
        <?php endif; ?>
    </div>

    <?php if (
        is_string($crudSuccess)
        && $crudSuccess !== ''
    ): ?>
        <div class="tf-crud-alert tf-crud-success"
             role="status">
            <strong>Operatie reusita!</strong>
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
</section>
