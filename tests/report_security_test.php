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
use TaskFlow\Service\CsvReportExporter;

$passed = 0;
$failed = 0;

function verifyReportSecurity(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $ok = $callback() === true;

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

function reportSecurityRequest(string $path): Request
{
    return new Request(
        [],
        [],
        [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => $path
        ]
    );
}

echo "TASKFLOW - REPORT SECURITY TESTS" . PHP_EOL;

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
            'Administratorul demonstrativ nu exista.'
        );
    }

    Session::set('user_id', (int) $admin->getId());
    Session::set('last_activity', time());

    $router = new Router();
    require dirname(__DIR__) . '/config/routes.php';

    $gate = new SecurityGate();
    $reports = new ReportDataService();
    $exporter = new CsvReportExporter();

    verifyReportSecurity(
        '42 rute inregistrate',
        fn(): bool =>
            count($router->getRoutes()) === 42
    );

    verifyReportSecurity(
        'Clasa Reports disponibila',
        fn(): bool =>
            class_exists(
                \TaskFlow\Controller\ReportController::class
            )
    );

    verifyReportSecurity(
        'Schema MySQL corecta',
        fn(): bool =>
            $reports->checkSchema()
    );

    $rows = $reports->fetch();

    verifyReportSecurity(
        'Date MySQL citite',
        fn(): bool => is_array($rows)
    );

    verifyReportSecurity(
        'Raport generat',
        fn(): bool =>
            $reports->report()['summary']['entry_count']
                === count($rows)
    );

    $csv = $exporter->export($rows);

    verifyReportSecurity(
        'CSV include antet',
        fn(): bool =>
            str_contains($csv, 'Proiect ID')
    );

    verifyReportSecurity(
        'CSV codificat UTF-8',
        fn(): bool =>
            str_starts_with($csv, "\xEF\xBB\xBF")
    );

    verifyReportSecurity(
        'CSV nu este gol',
        fn(): bool => strlen($csv) > 10
    );

    $dangerousRow = [
        'project_id' => 1,
        'task_id' => 1,
        'user_id' => 1,
        'work_date' => '2026-12-10',
        'minutes' => 60,
        'description' => '=SUM(1+1)'
    ];

    $safeCsv = $exporter->export([$dangerousRow]);

    verifyReportSecurity(
        'Protectie formula Excel',
        fn(): bool =>
            str_contains($safeCsv, "'=SUM(1+1)")
    );

    verifyReportSecurity(
        'Administrator autorizat',
        fn(): bool =>
            $gate->check(
                reportSecurityRequest('/reports')
            ) === null
    );

    $response = $router->dispatch(
        reportSecurityRequest('/reports')
    );

    verifyReportSecurity(
        'Pagina Reports HTTP 200',
        fn(): bool =>
            $response->getStatusCode() === 200
    );

    $html = $response->getContent();

    verifyReportSecurity(
        'Buton Export CSV in pagina',
        fn(): bool =>
            str_contains($html, '/report-export.php')
    );

    verifyReportSecurity(
        'Filtru proiect in pagina',
        fn(): bool =>
            str_contains($html, 'name="project_id"')
    );

    verifyReportSecurity(
        'Filtru utilizator in pagina',
        fn(): bool =>
            str_contains($html, 'name="user_id"')
    );

    verifyReportSecurity(
        'Dashboard HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportSecurityRequest('/dashboard')
            )->getStatusCode() === 200
    );

    verifyReportSecurity(
        'Pontaj HTTP 200',
        fn(): bool =>
            $router->dispatch(
                reportSecurityRequest('/time')
            )->getStatusCode() === 200
    );

    Session::remove('user_id');
    Session::remove('last_activity');

    verifyReportSecurity(
        'Vizitator blocat la Reports',
        fn(): bool =>
            $gate->check(
                reportSecurityRequest('/reports')
            )?->getStatusCode() === 302
    );

    verifyReportSecurity(
        'Login ramane public',
        fn(): bool =>
            $gate->check(
                reportSecurityRequest('/login')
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
