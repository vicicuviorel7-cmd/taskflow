<?php
declare(strict_types=1);
?>

<link rel="stylesheet" href="/assets/css/deadline-legend.css">

<section class="tf-deadline-legend" aria-label="Legenda alertelor">
    <h3>Cum interpretam alertele?</h3>

    <div class="tf-deadline-legend-grid">
        <div class="tf-deadline-legend-item">
            <span class="tf-deadline-dot tf-dot-overdue"></span>

            <div>
                <strong>Intarziata</strong>
                <p>Termenul a fost depasit.</p>
            </div>
        </div>

        <div class="tf-deadline-legend-item">
            <span class="tf-deadline-dot tf-dot-today"></span>

            <div>
                <strong>Astazi</strong>
                <p>Sarcina este scadenta astazi.</p>
            </div>
        </div>

        <div class="tf-deadline-legend-item">
            <span class="tf-deadline-dot tf-dot-soon"></span>

            <div>
                <strong>In curand</strong>
                <p>Termenul se apropie.</p>
            </div>
        </div>

        <div class="tf-deadline-legend-item">
            <span class="tf-deadline-dot tf-dot-done"></span>

            <div>
                <strong>Finalizata</strong>
                <p>Activitatea este incheiata.</p>
            </div>
        </div>
    </div>
</section>
