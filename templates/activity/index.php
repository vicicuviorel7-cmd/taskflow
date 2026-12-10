<?php
declare(strict_types=1);

require dirname(__DIR__) . '/layout/header.php';
?>

<link rel="stylesheet" href="/assets/css/activity-page.css">

<div class="tf-activity-page">

    <section class="tf-activity-top">
        <div>
            <span class="tf-activity-eyebrow">
                TASKFLOW / ADMINISTRATION
            </span>

            <h2>Monitorizarea activitatii</h2>

            <p>
                Consulta evenimentele de audit
                si identifica operatiile reusite
                sau esuate.
            </p>
        </div>

        <a href="/dashboard" class="tf-activity-back">
            Inapoi la Dashboard
        </a>
    </section>

    <?php require __DIR__ . '/_audit_status.php'; ?>
<?php if ($auditError !== null): ?>
        <div class="tf-activity-error" role="alert">
            <?= htmlspecialchars(
                $auditError,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <section class="tf-activity-filter-card">
        <div class="tf-activity-filter-title">
            <h3>Filtreaza evenimentele</h3>
            <p>
                Sunt afisate cel mult 100
                de evenimente recente.
            </p>
        </div>

        <form action="/activity" method="get">
            <div class="tf-activity-filter-grid">

                <div>
                    <label for="action">Actiune</label>

                    <select name="action" id="action">
                        <option value="">
                            Toate actiunile
                        </option>

                        <?php foreach ($auditActions as $action): ?>
                            <option
                                value="<?= htmlspecialchars(
                                    $action,
                                    ENT_QUOTES | ENT_SUBSTITUTE,
                                    'UTF-8'
                                ) ?>"
                                <?= $selectedAction === $action
                                    ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars(
                                    $action,
                                    ENT_QUOTES | ENT_SUBSTITUTE,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="actor_id">Utilizator ID</label>

                    <input
                        type="number"
                        name="actor_id"
                        id="actor_id"
                        min="1"
                        placeholder="Toti utilizatorii"
                        value="<?= htmlspecialchars(
                            (string) $selectedActor,
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            'UTF-8'
                        ) ?>"
                    >
                </div>

                <div>
                    <label for="outcome">Rezultat</label>

                    <select name="outcome" id="outcome">
                        <option value="">Toate rezultatele</option>

                        <option
                            value="success"
                            <?= $selectedOutcome === 'success'
                                ? 'selected' : '' ?>
                        >
                            Succes
                        </option>

                        <option
                            value="failure"
                            <?= $selectedOutcome === 'failure'
                                ? 'selected' : '' ?>
                        >
                            Esec
                        </option>
                    </select>
                </div>

            </div>

            <div class="tf-activity-actions">
                <a href="/activity" class="tf-activity-reset">
                    Reseteaza
                </a>

                <button type="submit">
                    Aplica filtrele
                </button>
            </div>
        </form>
    </section>

    <?php
    require __DIR__ . '/_audit_panel.php';
    ?>

</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
