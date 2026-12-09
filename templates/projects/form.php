<?php
declare(strict_types=1);

use TaskFlow\Security\Csrf;

require dirname(__DIR__) . '/layout/header.php';

$isEdit = isset($project) && $project !== null;
$projectId = $isEdit ? (int) $project->getId() : 0;

$selectedTeam = $isEdit ? $project->getTeamId() : 0;
$selectedOwner = $isEdit ? $project->getOwnerId() : 0;

$currentName = $isEdit ? $project->getName() : '';
$currentDescription = $isEdit
    ? ($project->getDescription() ?? '')
    : '';

$currentStatus = $isEdit
    ? $project->getStatus()
    : 'planned';

$currentPriority = $isEdit
    ? $project->getPriority()
    : 'medium';

$currentStart = $isEdit
    ? ($project->getStartDate() ?? '')
    : '';

$currentEnd = $isEdit
    ? ($project->getEndDate() ?? '')
    : '';

$action = $isEdit
    ? '/projects/' . $projectId . '/update'
    : '/projects/store';
?>

<link rel="stylesheet" href="/assets/css/project-form.css">

<div class="project-form-wrap">
    <div class="card project-form-card">
        <div class="project-form-heading">
            <div>
                <span class="badge">
                    <?= $isEdit ? 'EDITARE' : 'PROIECT NOU' ?>
                </span>

                <h2>
                    <?= $isEdit
                        ? 'Modifica proiectul'
                        : 'Creeaza un proiect' ?>
                </h2>

                <p class="muted">
                    Completeaza datele proiectului TaskFlow.
                </p>
            </div>

            <a class="project-back" href="/projects">
                Inapoi la proiecte
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="project-error" role="alert">
                <?= $e($error) ?>
            </div>
        <?php endif; ?>

        <form action="<?= $e($action) ?>"
              method="post">

            <?= Csrf::field() ?>

            <div class="project-fields">
                <div class="project-field project-full">
                    <label for="name">Numele proiectului *</label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="<?= $e($currentName) ?>"
                        minlength="1"
                        maxlength="150"
                        required
                        placeholder="Ex: Platforma TaskFlow"
                    >
                </div>

                <div class="project-field project-full">
                    <label for="description">Descriere</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="5000"
                        placeholder="Descrie obiectivele proiectului..."
                    ><?= $e($currentDescription) ?></textarea>
                </div>

                <div class="project-field">
                    <label for="team_id">Echipa *</label>

                    <select name="team_id" id="team_id" required>
                        <option value="">Alege echipa</option>

                        <?php foreach ($teams as $team): ?>
                            <option
                                value="<?= (int) $team->getId() ?>"
                                <?= $selectedTeam === $team->getId()
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($team->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="project-field">
                    <label for="owner_id">Proprietar *</label>

                    <select name="owner_id" id="owner_id" required>
                        <option value="">Alege proprietarul</option>

                        <?php foreach ($users as $user): ?>
                            <option
                                value="<?= (int) $user->getId() ?>"
                                <?= $selectedOwner === $user->getId()
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($user->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="project-field">
                    <label for="status">Status *</label>

                    <select name="status" id="status" required>
                        <?php foreach ([
                            'planned' => 'Planificat',
                            'in_progress' => 'In lucru',
                            'completed' => 'Finalizat'
                        ] as $value => $label): ?>
                            <option
                                value="<?= $e($value) ?>"
                                <?= $currentStatus === $value
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="project-field">
                    <label for="priority">Prioritate *</label>

                    <select name="priority" id="priority" required>
                        <?php foreach ([
                            'low' => 'Scazuta',
                            'medium' => 'Medie',
                            'high' => 'Ridicata'
                        ] as $value => $label): ?>
                            <option
                                value="<?= $e($value) ?>"
                                <?= $currentPriority === $value
                                    ? 'selected' : '' ?>
                            >
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="project-field">
                    <label for="start_date">Data inceperii</label>

                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="<?= $e($currentStart) ?>"
                    >
                </div>

                <div class="project-field">
                    <label for="end_date">Data finalizarii</label>

                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="<?= $e($currentEnd) ?>"
                    >
                </div>
            </div>

            <div class="project-form-actions">
                <a href="/projects" class="project-cancel">
                    Anuleaza
                </a>

                <button type="submit">
                    <?= $isEdit
                        ? 'Salveaza modificarile'
                        : 'Creeaza proiectul' ?>
                </button>
            </div>
        </form>

        <?php if ($isEdit): ?>
            <div class="project-danger">
                <div>
                    <strong>Stergerea proiectului</strong>
                    <p class="muted">
                        Proiectele care contin sarcini
                        nu pot fi sterse.
                    </p>
                </div>

                <form
                    action="/projects/<?= $projectId ?>/delete"
                    method="post"
                    onsubmit="return confirm('Sigur doresti sa stergi proiectul?');"
                >
                    <?= Csrf::field() ?>

                    <button type="submit" class="delete-button">
                        Sterge proiectul
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
