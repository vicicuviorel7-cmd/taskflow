<?php
declare(strict_types=1);

use TaskFlow\Service\AuthService;

$dependencyAuth = new AuthService();
?>

<link rel="stylesheet" href="/assets/css/dependency-link.css">

<?php if ($dependencyAuth->isAdmin()): ?>
    <section class="dependency-shortcut">
        <div>
            <span class="dependency-shortcut-label">
                PLANIFICARE PROIECTE
            </span>

            <h2>Dependente intre sarcini</h2>

            <p>
                Stabileste ordinea activitatilor
                si previne dependentele circulare.
            </p>
        </div>

        <a href="/dependencies"
           class="dependency-shortcut-button">
            Gestioneaza dependentele
        </a>
    </section>
<?php endif; ?>
