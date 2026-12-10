<?php
declare(strict_types=1);

namespace TaskFlow\Service;

use RuntimeException;

final class CsvReportExporter
{
    private static function safeText(
        string $value
    ): string {
        // Evitam executarea unor formule
        // la deschiderea fisierului in Excel.
        if (preg_match(
            '/^[\s\x{FEFF}]*[=+\-@]/u',
            $value
        ) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    public function export(
        array $rows
    ): string {
        // Validare si normalizare.
        $aggregator = new ReportAggregator();
        $rows = $aggregator->filter($rows);

        $stream = fopen('php://temp', 'w+');

        if ($stream === false) {
            throw new RuntimeException(
                'Nu s-a putut crea fisierul CSV.'
            );
        }

        try {
            // BOM pentru afisarea caracterelor
            // romanesti in Microsoft Excel.
            if (fwrite($stream, "\xEF\xBB\xBF") === false) {
                throw new RuntimeException(
                    'Nu s-a putut scrie antetul UTF-8.'
                );
            }

            $header = [
                'Proiect ID',
                'Sarcina ID',
                'Utilizator ID',
                'Data',
                'Minute',
                'Ore',
                'Descriere'
            ];

            if (
                fputcsv(
                    $stream,
                    $header,
                    ',',
                    '"',
                    ''
                ) === false
            ) {
                throw new RuntimeException(
                    'Antetul CSV nu a putut fi scris.'
                );
            }

            foreach ($rows as $row) {
                $columns = [
                    $row['project_id'],
                    $row['task_id'],
                    $row['user_id'],
                    $row['work_date'],
                    $row['minutes'],
                    number_format(
                        $row['minutes'] / 60,
                        2,
                        '.',
                        ''
                    ),
                    self::safeText(
                        $row['description']
                    )
                ];

                if (
                    fputcsv(
                        $stream,
                        $columns,
                        ',',
                        '"',
                        ''
                    ) === false
                ) {
                    throw new RuntimeException(
                        'O inregistrare CSV nu a putut fi scrisa.'
                    );
                }
            }

            rewind($stream);

            $content = stream_get_contents($stream);

            if ($content === false) {
                throw new RuntimeException(
                    'CSV nu a putut fi citit.'
                );
            }

            return $content;

        } finally {
            fclose($stream);
        }
    }

    public function filename(): string
    {
        return 'taskflow-report-' .
            date('Y-m-d') .
            '.csv';
    }
}
