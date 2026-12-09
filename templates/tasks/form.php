<?php
declare(strict_types=1);

use TaskFlow\Security\Csrf;

require dirname(__DIR__) . '/layout/header.php';

$isEdit = isset($task) && $task !== null;

$taskId = $isEdit ? (int) $task->getId() : 0;

$projectId = $isEdit
    ? $task->getProjectId()
    : (int) ($_GET['project_id'] ?? 0);

$assignedTo = $isEdit
    ? $task->getAssignedTo()
    : null;

$statusId = $isEdit
    ? $task->getStatusId()
    : 0;

$titleValue = $isEdit
    ? $task->getTitle()
    : '';

$descriptionValue = $isEdit
    ? ($task->getDescription() ?? '')
    : '';

$priorityValue = $isEdit
    ? $task->getPriority()
    : 'medium';

$estimatedHours = $isEdit
    ? $task->getEstimatedHours()
    : 0;

$durationDays = $isEdit
    ? $task->getDurationDays()
    : 1;

$positionValue = $isEdit
    ? $task->getPosition()
    : 0;

$action = $isEdit
    ? '/tasks/' . $taskId . '/update'
    : '/tasks/store';
?>

<link rel="stylesheet" href="/assets/css/task-form.css">

<div class="tf-task-wrap">

    <div class="card tf-task-form">

        <div class="tf-task-heading">
            <div>
                <span class="badge">
                    <?= $isEdit ? 'EDITARE SARCINA' : 'SARCINA NOUA' ?>
                </span>

                <h2>
                    <?= $isEdit
                        ? 'Modifica sarcina'
                        : 'Creeaza o sarcina' ?>
                </h2>

                <p class="muted">
                    Completeaza informatiile necesare.
                </p>
            </div>

            <a class="tf-task-back" href="/tasks">
                Inapoi la sarcini
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="tf-task-error" role="alert">
                <?= $e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $e($action) ?>">

            <?= Csrf::field() ?>

            <div class="tf-task-fields">

                <div class="tf-task-field tf-task-full">
                    <label for="title">Titlul sarcinii *</label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= $e($titleValue) ?>"
                        maxlength="150"
                        required
                        placeholder="Ex: Implementarea dashboardului"
                    >
                </div>

                <div class="tf-task-field tf-task-full">
                    <label for="description">Descriere</label>

                    <textarea
                        id="description"
                        name="description"
                        maxlength="5000"
                        rows="4"
                        placeholder="Descrie activitatea..."
                    ><?= $e($descriptionValue) ?></textarea>
                </div>

                <div class="tf-task-field">
                    <label for="project_id">Proiect *</label>

                    <select
                        id="project_id"
                        name="project_id"
                        required
                    >
                        <option value="">Alege proiectul</option>

                        <?php foreach ($projects as $project): ?>
                            <option
                                value="<?= (int) $project->getId() ?>"
                                <?= $projectId === $project->getId()
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($project->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-task-field">
                    <label for="assigned_to">Responsabil</label>

                    <select
                        id="assigned_to"
                        name="assigned_to"
                    >
                        <option value="">Neatribuita</option>

                        <?php foreach ($users as $user): ?>
                            <option
                                value="<?= (int) $user->getId() ?>"
                                <?= $assignedTo === $user->getId()
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($user->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-task-field">
                    <label for="status_id">Status *</label>

                    <select
                        id="status_id"
                        name="status_id"
                        required
                    >
                        <option value="">Alege statusul</option>

                        <?php foreach ($statuses as $status): ?>
                            <option
                                value="<?= (int) $status->getId() ?>"
                                <?= $statusId === $status->getId()
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($status->getLabel()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-task-field">
                    <label for="priority">Prioritate *</label>

                    <select
                        id="priority"
                        name="priority"
                        required
                    >
                        <?php foreach ([
                            'low' => 'Scazuta',
                            'medium' => 'Medie',
                            'high' => 'Ridicata'
                        ] as $value => $label): ?>
                            <option
                                value="<?= $e($value) ?>"
                                <?= $priorityValue === $value
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="tf-task-field">
                    <label for="estimated_hours">
                        Ore estimate
                    </label>

                    <input
                        type="number"
                        id="estimated_hours"
                        name="estimated_hours"
                        min="0"
                        max="10000"
                        step="0.25"
                        value="<?= $e($estimatedHours) ?>"
                        required
                    >
                </div>

                <div class="tf-task-field">
                    <label for="duration_days">
                        Durata (zile)
                    </label>

                    <input
                        type="number"
                        id="duration_days"
                        name="duration_days"
                        min="1"
                        max="365"
                        value="<?= $e($durationDays) ?>"
                        required
                    >
                </div>

                <div class="tf-task-field">
                    <label for="position">Pozitia in lista</label>

                    <input
                        type="number"
                        id="position"
                        name="position"
                        min="0"
                        max="100000"
                        value="<?= $e($positionValue) ?>"
                        required
                    >
                </div>
            </div>

            <div class="tf-task-actions">
                <a href="/tasks" class="tf-task-cancel">
                    Anuleaza
                </a>

                <button type="submit">
                    <?= $isEdit
                        ? 'Salveaza modificarile'
                        : 'Creeaza sarcina' ?>
                </button>
            </div>

        </form>

        <?php if ($isEdit): ?>
            <div class="tf-task-danger">
                <div>
                    <strong>Zona de stergere</strong>

                    <p class="muted">
                        Sarcinile cu dependente sau pontaje
                        nu pot fi sterse.
                    </p>
                </div>

                <form
                    method="post"
                    action="/tasks/<?= $taskId ?>/delete"
                    onsubmit="return confirm('Sigur doresti sa stergi sarcina?');"
                >
                    <?= Csrf::field() ?>

                    <button
                        type="submit"
                        class="tf-task-delete"
                    >
                        Sterge sarcina
                    </button>
                </form>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
