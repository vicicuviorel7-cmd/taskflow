<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Security\Session;
use TaskFlow\Service\AuthService;
use TaskFlow\Service\ReportDataService;
use TaskFlow\Service\CsvReportExporter;
use TaskFlow\Validation\ReportFilterValidator;

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

try {
    Session::start();

    $auth = new AuthService();

    if (
        !$auth->check()
        || !$auth->isAdmin()
        || $auth->id() === null
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Acces interzis.';
        exit;
    }

    $filters = ReportFilterValidator::validate([
        'date_from' => $_GET['date_from'] ?? null,
        'date_to' => $_GET['date_to'] ?? null,
        'project_id' => $_GET['project_id'] ?? null,
        'user_id' => $_GET['user_id'] ?? null
    ]);

    $reports = new ReportDataService();
    $rows = $reports->fetch($filters);

    $exporter = new CsvReportExporter();
    $csv = $exporter->export($rows);

    header('Content-Type: text/csv; charset=UTF-8');
    header(
        'Content-Disposition: attachment; filename="' .
        $exporter->filename() .
        '"'
    );
    header('Content-Length: ' . strlen($csv));

    echo $csv;
    exit;

} catch (InvalidArgumentException $error) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');

    echo 'Filtre invalide: ' . $error->getMessage();
    exit;

} catch (Throwable $error) {
    error_log($error->__toString());

    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');

    echo 'Exportul CSV nu a putut fi generat.';
    exit;
}
