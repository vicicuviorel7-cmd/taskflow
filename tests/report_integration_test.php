<?php
declare(strict_types=1);

ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Security\Session;
use TaskFlow\Security\SecurityGate;
use TaskFlow\Repository\UserRepository;
use TaskFlow\Service\ReportDataService;
use TaskFlow\Service\ReportAggregator;
use TaskFlow\Service\CsvReportExporter;

$passed = 0;
$failed = 0;

function checkReports(
    string $name,
    callable $test
): void {
    global $passed, $failed;

    try {
        $ok = $test() === true;

        echo ($ok ? '[OK] ' : '[EROARE] ');
        echo $name . PHP_EOL;

        if ($ok) {
            $passed++;
        } else {
            $failed++;
        }

    } catch (Throwable $error) {
        $failed++;

        echo '[EROARE] ' . $name . ': ';
        echo $error->getMessage() . PHP_EOL;
    }
}

function reportRequest(
    string $method,
    string $uri
): Request {
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri
        ]
    );
}

try {
    Session::start();

    $users = new UserRepository();
    $admin = $users->findByEmail(
        'viorel@example.test'
    );

    if (
        $admin === null
        || $admin->getId() === null
        || !$users->hasRole(
            (int) $admin->getId(),
            'admin'
        )
    ) {
        throw new RuntimeException(
            'Administratorul nu este configurat.'
        );
    }

    Session::set('user_id', (int) $admin->getId());
    Session::set('last_activity', time());

    $service = new ReportDataService();
    $aggregator = new ReportAggregator();
    $exporter = new CsvReportExporter();

    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();

    echo "TASKFLOW - COMMIT 16 INTEGRATION" . PHP_EOL;

    checkReports(
        '42 rute inregistrate',
        fn(): bool =>
            count($router->getRoutes()) === 42
    );

    checkReports(
        'Schema MySQL compatibila',
        fn(): bool =>
            $service->checkSchema()
    );

    checkReports(
        'Proiecte disponibile',
        fn(): bool =>
            count($service->projects()) >= 1
    );

    checkReports(
        'Utilizatori disponibili',
        fn(): bool =>
            count($service->users()) >= 1
    );

    $rows = $service->fetch();

    checkReports(
        'Citire pontaje din MySQL',
        fn(): bool =>
            is_array($rows)
    );

    checkReports(
        'Date normalizate',
        fn(): bool =>
            $rows === []
            || (
                is_int($rows[0]['project_id'])
                && is_int($rows[0]['minutes'])
            )
    );

    $summary = $aggregator->summarize($rows);

    checkReports(
        'Numar pontaje corect',
        fn(): bool =>
            $summary['entry_count'] === count($rows)
    );

    checkReports(
        'Total minute corect',
        fn(): bool =>
            $summary['total_minutes']
            === array_sum(
                array_column($rows, 'minutes')
            )
    );

    checkReports(
        'Filtru proiect functioneaza',
        function () use ($service): bool {
            $projects = $service->projects();

            if ($projects === []) {
                return false;
            }

            $projectId = (int) $projects[0]['id'];

            foreach (
                $service->fetch([
                    'project_id' => $projectId
                ])
                as $row
            ) {
                if ($row['project_id'] !== $projectId) {
                    return false;
                }
            }

            return true;
        }
    );

    checkReports(
        'Filtru data functioneaza',
        function () use ($service): bool {
            foreach (
                $service->fetch([
                    'date_from' => '2026-12-01'
                ])
                as $row
            ) {
                if ($row['work_date'] < '2026-12-01') {
                    return false;
                }
            }

            return true;
        }
    );

    $csv = $exporter->export($rows);

    checkReports(
        'CSV generat',
        fn(): bool =>
            str_contains($csv, 'Proiect ID')
    );

    checkReports(
        'CSV UTF-8',
        fn(): bool =>
            str_starts_with(
                $csv,
                "\xEF\xBB\xBF"
            )
    );

    checkReports(
        'Endpoint export existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/report-export.php'
            )
    );

    checkReports(
        'Formular Reports existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/templates/reports/index.php'
            )
    );

    checkReports(
        'CSS Reports existent',
        fn(): bool =>
            is_file(
                dirname(__DIR__) .
                '/public/assets/css/reports.css'
            )
    );

    checkReports(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                reportRequest('GET', '/reports')
            ) === null
    );

    checkReports(
        'Reports HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportRequest('GET', '/reports')
            )->getStatusCode() === 200
    );

    checkReports(
        'Dashboard HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportRequest('GET', '/dashboard')
            )->getStatusCode() === 200
    );

    checkReports(
        'Kanban HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportRequest('GET', '/kanban')
            )->getStatusCode() === 200
    );

    checkReports(
        'Pontaj HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportRequest('GET', '/time')
            )->getStatusCode() === 200
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    checkReports(
        'Vizitator blocat',
        fn(): bool =>
            $gate->check(
                reportRequest('GET', '/reports')
            )?->getStatusCode() === 302
    );

    checkReports(
        'Login ramane public',
        fn(): bool =>
            $gate->check(
                reportRequest('GET', '/login')
            ) === null
    );

} catch (Throwable $error) {
    $failed++;

    echo '[EROARE INITIALIZARE] ';
    echo $error->getMessage() . PHP_EOL;

} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::remove('user_id');
        Session::remove('last_activity');
    }
}

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

ob_end_flush();

exit($failed === 0 ? 0 : 1);
