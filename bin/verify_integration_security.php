<?php

declare(strict_types=1);

$root = realpath(__DIR__ . '/..');
$citizenRoot = '/home/your/CitizenApp-HealthSanitation';
$passed = 0;
$failed = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "PASS {$name}\n";
    } else {
        $failed[] = $name . ($detail !== '' ? " — {$detail}" : '');
        echo "FAIL {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

function envValue(string $file, string $key): ?string
{
    if (!is_readable($file)) return null;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$name, $value] = explode('=', $line, 2);
        if (trim($name) !== $key) continue;
        $value = trim($value);
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }
        return $value !== '' ? $value : null;
    }
    return null;
}

$phpEnv = envValue($root . '/.env', 'SUPABASE_URL');
$appEnv = envValue($citizenRoot . '/.env', 'EXPO_PUBLIC_SUPABASE_URL');
check('Both apps use the same Supabase project URL', $phpEnv !== null && $appEnv !== null && rtrim($phpEnv, '/') === rtrim($appEnv, '/'));

check('PHP Supabase service key is configured', envValue($root . '/.env', 'SUPABASE_SERVICE_KEY') !== null);
check('Database PII encryption key is configured', envValue($root . '/.env', 'DB_ENCRYPTION_KEY') !== null);

$appEdgeIndex = file_get_contents($citizenRoot . '/supabase/functions/citizen-health/index.ts') ?: '';
$appEdgeLogic = file_get_contents($citizenRoot . '/supabase/functions/citizen-health/logic.ts') ?: '';
check('Citizen Edge Function requires a dedicated signing secret', str_contains($appEdgeIndex, "Deno.env.get('CITIZEN_HEALTH_SIGNING_SECRET')") && str_contains($appEdgeIndex, '"CITIZEN_HEALTH_SIGNING_SECRET"') === false);
check('Citizen Edge Function refuses plaintext PII fallback', str_contains($appEdgeIndex, 'refusing to write plaintext PII') && !str_contains($appEdgeIndex, 'return plaintext'));
check('Public endpoint no longer queries consultations', !str_contains($appEdgeIndex, "selectRows(\n            'consultations'") && !str_contains($appEdgeLogic, 'bundle.patientBarangays'));
check('Citizen API allows only GET/POST protected routes', str_contains($appEdgeLogic, "'Access-Control-Allow-Methods': 'GET, POST, OPTIONS'") && str_contains($appEdgeLogic, 'req.method === \'GET\'') && str_contains($appEdgeLogic, 'req.method === \'POST\''));

$permitController = file_get_contents($root . '/app/Controllers/PermitController.php') ?: '';
check('Permit updates require a dedicated PERMITS_EDIT capability', str_contains($permitController, 'Permissions::PERMITS_EDIT'));

$phpMigrations = glob($root . '/database/migrations/*citizen*.sql') ?: [];
$appMigrations = glob($citizenRoot . '/supabase/migrations/*citizen*.sql') ?: [];
$phpMigMap = [];
foreach ($phpMigrations as $path) {
    $norm = str_replace('_', '', basename($path));
    $phpMigMap[$norm] = $path;
}
$appMigMap = [];
foreach ($appMigrations as $path) {
    $norm = str_replace('_', '', basename($path));
    $appMigMap[$norm] = $path;
}
$allMigKeys = array_unique(array_merge(array_keys($phpMigMap), array_keys($appMigMap)));
sort($allMigKeys);
$mismatchedMigs = [];
foreach ($allMigKeys as $key) {
    if (!isset($phpMigMap[$key]) || !isset($appMigMap[$key])) {
        $mismatchedMigs[] = $key . ' (missing in ' . (!isset($phpMigMap[$key]) ? 'PHP' : 'CitizenApp') . ')';
        continue;
    }
    $a = file_get_contents($phpMigMap[$key]) ?: '';
    $b = file_get_contents($appMigMap[$key]) ?: '';
    if ($a === '' || $a !== $b) {
        $mismatchedMigs[] = $key . ' (content differs)';
    }
}
check(
    'CitizenApp and PHP integration migrations match (' . count($allMigKeys) . ' files)',
    !empty($allMigKeys) && empty($mismatchedMigs),
    implode(', ', $mismatchedMigs)
);

check('Mobile Edge PII write path requires DB_ENCRYPTION_KEY', str_contains($appEdgeIndex, "Deno.env.get('DB_ENCRYPTION_KEY')") && str_contains($appEdgeIndex, 'if (!dbEncryptionKey)'));

$dirtyEdgeOutput = [];
$dirtyEdgeExit = 0;
exec(
    'git -C ' . escapeshellarg($citizenRoot) . ' status --porcelain -- supabase/functions supabase/migrations 2>&1',
    $dirtyEdgeOutput,
    $dirtyEdgeExit
);
check(
    'CitizenApp supabase/functions and supabase/migrations are cleanly committed',
    $dirtyEdgeExit === 0 && empty(array_filter(array_map('trim', $dirtyEdgeOutput))),
    implode('; ', $dirtyEdgeOutput)
);

if ($failed) {
    echo "\nDeployment verification failed: " . count($failed) . " issue(s).\n";
    exit(1);
}

echo "\nDeployment verification passed: {$passed} checks.\n";
