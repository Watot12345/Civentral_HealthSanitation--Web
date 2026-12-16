<?php
// tests/realtime_sync_service_test.php
// TDD Suite for Hybrid Real-Time Sync across all 5 Civentral ERP modules:
// 1. RealtimeSyncService covers all 12 core module tables across 5 departments
// 2. Delta detection returns only records newer than `since` and flags Citizen App origin
// 3. Department/role scoping filters modules appropriately
// 4. api/realtime/sync.php enforces session authentication (HTTP 401)
// 5. assets/js/supabase-config.js implements modal-safe auto-refresh and multi-module hub

declare(strict_types=1);

$passed = 0;
$failed = [];

function assert_true(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
    } else {
        $failed[] = $name . ($detail !== '' ? " ($detail)" : '');
    }
}

$rootDir = realpath(__DIR__ . '/..');
$serviceFile = $rootDir . '/app/services/RealtimeSyncService.php';
$endpointFile = $rootDir . '/api/realtime/sync.php';
$jsFile = $rootDir . '/assets/js/supabase-config.js';

assert_true(
    'RealtimeSyncService.php exists',
    file_exists($serviceFile),
    'Missing app/services/RealtimeSyncService.php'
);

assert_true(
    'api/realtime/sync.php exists',
    file_exists($endpointFile),
    'Missing api/realtime/sync.php'
);

if (file_exists($serviceFile)) {
    require_once $serviceFile;

    $manifest = RealtimeSyncService::getModuleManifest();
    $expectedModules = [
        'appointments',
        'patients',
        'triage',
        'consultations',
        'prescriptions',
        'immunizations',
        'permits',
        'inspections',
        'service_requests',
        'maintenance_records',
        'surveillance_cases',
        'surveillance_alerts',
    ];
    $missingModules = array_values(array_diff($expectedModules, array_keys($manifest)));
    assert_true(
        'RealtimeSyncService manifest covers all 12 core tables across all 5 modules',
        empty($missingModules),
        'Missing modules: ' . implode(', ', $missingModules)
    );

    // Test-only fake DB injected into RealtimeSyncService
    $fakeRowsByTable = [
        'appointments' => [
            [
                'id' => 101,
                'appointment_id' => 'APT-2026-0101',
                'citizen_user_id' => 42,
                'status' => 'pending',
                'created_at' => '2026-12-10T05:50:00+08:00',
                'updated_at' => '2026-12-10T06:05:00+08:00',
            ],
            [
                'id' => 100,
                'appointment_id' => 'APT-2026-0100',
                'citizen_user_id' => null,
                'status' => 'confirmed',
                'created_at' => '2026-12-10T05:00:00+08:00',
                'updated_at' => '2026-12-10T05:10:00+08:00',
            ],
        ],
        'permits' => [
            [
                'id' => 55,
                'permit_number' => 'PRM-2026-0055',
                'citizen_user_id' => 77,
                'status' => 'pending',
                'created_at' => '2026-12-10T06:06:00+08:00',
            ],
        ],
        'service_requests' => [
            [
                'id' => 88,
                'request_code' => 'SR-2026-0088',
                'citizen_user_id' => null,
                'status' => 'scheduled',
                'updated_at' => '2026-12-10T06:07:00+08:00',
            ],
        ],
    ];

    $fetcher = static function (string $table) use ($fakeRowsByTable): array {
        return $fakeRowsByTable[$table] ?? [];
    };

    $syncService = new RealtimeSyncService(null, $fetcher);

    // 1. Admin gets all changed modules after `since`
    $deltaAdmin = $syncService->getDeltaSince('2026-12-10T06:00:00+08:00', 'System Administrator', '');
    assert_true(
        'Delta detection filters strictly to records newer than since',
        ($deltaAdmin['changes']['appointments']['count'] ?? 0) === 1,
        'Expected 1 appointment change, got ' . json_encode($deltaAdmin['changes']['appointments'] ?? null)
    );
    assert_true(
        'Delta detection flags citizen_app_count when citizen_user_id is present',
        ($deltaAdmin['changes']['appointments']['citizen_app_count'] ?? 0) === 1
            && ($deltaAdmin['changes']['permits']['citizen_app_count'] ?? 0) === 1
            && ($deltaAdmin['changes']['service_requests']['citizen_app_count'] ?? 0) === 0,
        'Unexpected citizen_app_count values: ' . json_encode($deltaAdmin['changes'])
    );
    assert_true(
        'Delta response includes server_time and total_changes',
        !empty($deltaAdmin['server_time']) && ($deltaAdmin['total_changes'] ?? 0) === 3,
        'Expected total_changes=3 and server_time, got ' . json_encode($deltaAdmin)
    );

    // 2. Role/Department scoping: Sanitary Inspector only receives Sanitation modules, not Health Center appointments
    $deltaSanitation = $syncService->getDeltaSince('2026-12-10T06:00:00+08:00', 'Sanitary Inspector', 'Sanitation');
    assert_true(
        'Sanitation role receives permit changes',
        isset($deltaSanitation['changes']['permits']) && $deltaSanitation['changes']['permits']['count'] === 1,
        'Expected permits in sanitation delta'
    );
    assert_true(
        'Sanitation role does not receive Health Center appointment changes',
        !isset($deltaSanitation['changes']['appointments']),
        'Appointments should be scoped out for Sanitary Inspector'
    );

    // 3. Explicit module filter narrows results
    $deltaFiltered = $syncService->getDeltaSince(
        '2026-12-10T06:00:00+08:00',
        'System Administrator',
        '',
        ['service_requests']
    );
    assert_true(
        'Explicit module filter returns only requested module changes',
        array_keys($deltaFiltered['changes']) === ['service_requests'],
        'Got modules: ' . implode(', ', array_keys($deltaFiltered['changes']))
    );
}

if (file_exists($endpointFile)) {
    $epSrc = file_get_contents($endpointFile) ?: '';
    assert_true(
        'api/realtime/sync.php enforces authenticated session guard returning 401',
        str_contains($epSrc, 'http_response_code(401)') && str_contains($epSrc, 'logged_in'),
        'Expected session auth check with HTTP 401 in api/realtime/sync.php'
    );
}

$jsSrc = file_get_contents($jsFile) ?: '';
assert_true(
    'assets/js/supabase-config.js implements modal-safe auto-refresh deferral',
    str_contains($jsSrc, 'isAnyModalOpen') && str_contains($jsSrc, 'pendingRealtimeModules'),
    'Expected isAnyModalOpen and pendingRealtimeModules queue in assets/js/supabase-config.js'
);
assert_true(
    'assets/js/supabase-config.js wires authenticated PHP delta-sync poller to api/realtime/sync.php',
    str_contains($jsSrc, 'api/realtime/sync.php') && str_contains($jsSrc, 'civentral:moduleUpdated'),
    'Expected api/realtime/sync.php poller and civentral:moduleUpdated event in assets/js/supabase-config.js'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Realtime Sync Service tests passed.\n";
