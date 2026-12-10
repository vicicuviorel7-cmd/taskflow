<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use TaskFlow\Audit\AuditEventValidator;
use TaskFlow\Audit\AuditTrail;

$passed = 0;
$failed = 0;

function checkAudit(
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

function auditRejected(array $input): bool
{
    try {
        AuditEventValidator::validate($input);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$events = [
    [
        'action' => 'auth.login',
        'actor_id' => 1,
        'entity_id' => null,
        'outcome' => 'success',
        'occurred_at' => '2026-12-10T09:00:00+00:00'
    ],
    [
        'action' => 'project.create',
        'actor_id' => 1,
        'entity_id' => 3,
        'outcome' => 'success',
        'occurred_at' => '2026-12-10T10:00:00+00:00'
    ],
    [
        'action' => 'task.update',
        'actor_id' => 2,
        'entity_id' => 5,
        'outcome' => 'success',
        'occurred_at' => '2026-12-10T11:00:00+00:00'
    ],
    [
        'action' => 'auth.login',
        'actor_id' => null,
        'entity_id' => null,
        'outcome' => 'failure',
        'occurred_at' => '2026-12-10T12:00:00+00:00'
    ],
    [
        'action' => 'report.export',
        'actor_id' => 1,
        'entity_id' => null,
        'outcome' => 'success',
        'occurred_at' => '2026-12-10T13:00:00+00:00'
    ]
];

$trail = new AuditTrail($events);
$summary = $trail->summary();

echo "===================================" . PHP_EOL;
echo "TASKFLOW - COMMIT 18 AUDIT TESTS" . PHP_EOL;
echo "===================================" . PHP_EOL;

checkAudit(
    'Validator existent',
    fn(): bool =>
        class_exists(AuditEventValidator::class)
);

checkAudit(
    'AuditTrail existent',
    fn(): bool =>
        class_exists(AuditTrail::class)
);

checkAudit(
    'Eveniment valid',
    fn(): bool =>
        AuditEventValidator::validate($events[0])
            ['action'] === 'auth.login'
);

checkAudit(
    'Actiune necunoscuta respinsa',
    fn(): bool => auditRejected(
        array_replace($events[0], [
            'action' => 'unknown.action'
        ])
    )
);

checkAudit(
    'ID negativ respins',
    fn(): bool => auditRejected(
        array_replace($events[0], [
            'actor_id' => -1
        ])
    )
);

checkAudit(
    'ID text invalid respins',
    fn(): bool => auditRejected(
        array_replace($events[0], [
            'entity_id' => 'abc'
        ])
    )
);

checkAudit(
    'Rezultat invalid respins',
    fn(): bool => auditRejected(
        array_replace($events[0], [
            'outcome' => 'pending'
        ])
    )
);

checkAudit(
    'Data invalida respinsa',
    fn(): bool => auditRejected(
        array_replace($events[0], [
            'occurred_at' => '2026-02-30T10:00:00+00:00'
        ])
    )
);

checkAudit(
    'Data lipsa respinsa',
    fn(): bool => auditRejected([
        'action' => 'auth.login'
    ])
);

checkAudit(
    'Autentificare esuata anonima acceptata',
    fn(): bool =>
        AuditEventValidator::validate($events[3])
            ['actor_id'] === null
);

checkAudit(
    'Parola nu este pastrata',
    function () use ($events): bool {
        $input = $events[0];
        $input['password'] = 'secret';

        return !array_key_exists(
            'password',
            AuditEventValidator::validate($input)
        );
    }
);

checkAudit(
    'Tokenul nu este pastrat',
    function () use ($events): bool {
        $input = $events[0];
        $input['csrf_token'] = 'example';

        return !array_key_exists(
            'csrf_token',
            AuditEventValidator::validate($input)
        );
    }
);

checkAudit(
    'Cinci evenimente',
    fn(): bool =>
        $trail->count() === 5
);

checkAudit(
    'Patru operatii reusite',
    fn(): bool =>
        $summary['success'] === 4
);

checkAudit(
    'O operatie esuata',
    fn(): bool =>
        $summary['failure'] === 1
);

checkAudit(
    'Doi utilizatori identificati',
    fn(): bool =>
        $summary['unique_actors'] === 2
);

checkAudit(
    'Doua evenimente autentificare',
    fn(): bool =>
        $summary['by_action']['auth.login'] === 2
);

checkAudit(
    'Filtru actiune',
    fn(): bool =>
        count($trail->filter('auth.login')) === 2
);

checkAudit(
    'Filtru utilizator',
    fn(): bool =>
        count($trail->filter(null, 1)) === 3
);

checkAudit(
    'Filtru rezultat',
    fn(): bool =>
        count($trail->filter(null, null, 'failure')) === 1
);

checkAudit(
    'Filtre combinate',
    fn(): bool =>
        count($trail->filter('auth.login', 1, 'success')) === 1
);

checkAudit(
    'Cel mai recent eveniment',
    fn(): bool =>
        $trail->latest(1)[0]['action'] === 'report.export'
);

checkAudit(
    'Ultimele trei evenimente',
    fn(): bool =>
        count($trail->latest(3)) === 3
);

checkAudit(
    'Lista goala acceptata',
    fn(): bool =>
        (new AuditTrail())->count() === 0
);

checkAudit(
    'Fisier CSS existent',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/public/assets/css/activity-log.css'
        )
);

checkAudit(
    'Sablon PHP existent',
    fn(): bool =>
        is_file(
            dirname(__DIR__) .
            '/templates/activity/_audit_panel.php'
        )
);

checkAudit(
    'Sablonul afiseaza evenimente',
    function () use ($events): bool {
        $auditEvents = $events;

        ob_start();

        try {
            require dirname(__DIR__) .
                '/templates/activity/_audit_panel.php';

            $html = ob_get_clean();

        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return is_string($html)
            && str_contains($html, 'project.create')
            && str_contains($html, 'report.export')
            && str_contains($html, 'Jurnal de activitate');
    }
);

checkAudit(
    'Sablonul nu afiseaza parole',
    function () use ($events): bool {
        $auditEvents = $events;
        $auditEvents[0]['password'] = 'TOPSECRET123';

        ob_start();

        try {
            require dirname(__DIR__) .
                '/templates/activity/_audit_panel.php';

            $html = ob_get_clean();

        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return is_string($html)
            && !str_contains($html, 'TOPSECRET123');
    }
);

echo PHP_EOL;
echo "Teste reusite: $passed" . PHP_EOL;
echo "Teste esuate: $failed" . PHP_EOL;
echo "Total teste: " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo "TOATE TESTELE AU TRECUT!" . PHP_EOL;
}

exit($failed === 0 ? 0 : 1);
