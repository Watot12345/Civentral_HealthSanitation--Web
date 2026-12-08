<?php
// tests/surveillance_mapping_clustering_test.php
// TDD Suite for Health Surveillance Mapping & Clustering (SurveillanceService + mapping.php)

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/services/SurveillanceService.php';

$passed = 0;
$failed = [];

function assert_eq(string $name, mixed $actual, mixed $expected): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
    } else {
        $failed[] = sprintf(
            "%s\n  expected: %s\n  actual:   %s",
            $name,
            var_export($expected, true),
            var_export($actual, true)
        );
    }
}

function assert_true(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
    } else {
        $failed[] = $name . ($detail !== '' ? " ($detail)" : '');
    }
}

$service = new SurveillanceService();

// =====================================================================
// 1. Communicable Disease Classification (Word-Boundary & NCD Exclusion)
// =====================================================================
assert_eq('Classifies Dengue Fever as Dengue', $service->classifyDiagnosis('Dengue Fever'), 'Dengue');
assert_eq('Classifies Acute Gastroenteritis correctly', $service->classifyDiagnosis('Acute Gastroenteritis'), 'Acute Gastroenteritis');
assert_eq('Classifies AGE abbreviation with word boundary', $service->classifyDiagnosis('AGE with mild dehydration'), 'Acute Gastroenteritis');
assert_eq('Classifies Pulmonary Tuberculosis correctly', $service->classifyDiagnosis('Pulmonary Tuberculosis'), 'Tuberculosis');
assert_eq('Excludes NCD Hypertension & does not false-match "ari"/"age"', $service->classifyDiagnosis('Primary Hypertension', 'dosage review'), null);
assert_eq('Excludes NCD Diabetes & does not false-match "ili"', $service->classifyDiagnosis('Type 2 Diabetes Mellitus', 'family history'), null);
assert_eq('Does not false-match "ari" in Urinary or "age" in stage', $service->classifyDiagnosis('Urinary Tract Infection', 'stage 1'), null);

// =====================================================================
// 2. 14-Day Rolling Spatial Cluster Detection (Real Data Logic)
// =====================================================================
assert_true(
    'SurveillanceService exposes detectSpatialClusters(array $cases)',
    method_exists($service, 'detectSpatialClusters'),
    'Expected SurveillanceService::detectSpatialClusters() for deterministic 14-day spatial clustering'
);

if (method_exists($service, 'detectSpatialClusters')) {
    $today = date('Y-m-d');
    $dayMinus3 = date('Y-m-d', strtotime('-3 days'));
    $dayMinus10 = date('Y-m-d', strtotime('-10 days'));
    $dayMinus40 = date('Y-m-d', strtotime('-40 days'));
    $dayMinus80 = date('Y-m-d', strtotime('-80 days'));

    // Case A: 3 Dengue cases in Barangay 12 within 14 days -> MUST detect 1 cluster
    $clusterCases = [
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $today],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus3],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus10],
    ];
    $detected = $service->detectSpatialClusters($clusterCases);
    assert_eq('Detects 1 cluster for 3 Dengue cases in Brgy 12 within 14 days', count($detected), 1);
    assert_eq('Cluster barangay is 12', $detected[0]['barangay'] ?? null, 12);
    assert_eq('Cluster disease is Dengue', $detected[0]['disease'] ?? null, 'Dengue');
    assert_eq('Cluster case_count is 3', $detected[0]['case_count'] ?? null, 3);

    // Case B: Only 2 Dengue cases in Barangay 12 -> below floor of 3 -> 0 clusters
    $belowThreshold = [
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $today],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus3],
    ];
    assert_eq('Does not cluster 2 cases (below minimum floor of 3)', count($service->detectSpatialClusters($belowThreshold)), 0);

    // Case C: 3 Dengue cases spread >14 days apart -> 0 clusters
    $spreadApart = [
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $today],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus40],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus80],
    ];
    assert_eq('Does not cluster 3 cases spread >14 days apart', count($service->detectSpatialClusters($spreadApart)), 0);

    // Case D: Mixed diseases (2 Dengue + 2 Measles in same barangay/week) -> 0 clusters
    $mixedDiseases = [
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $today],
        ['barangay' => 12, 'disease' => 'Dengue', 'case_date' => $dayMinus3],
        ['barangay' => 12, 'disease' => 'Measles', 'case_date' => $today],
        ['barangay' => 12, 'disease' => 'Measles', 'case_date' => $dayMinus3],
    ];
    assert_eq('Does not mix different diseases into one cluster', count($service->detectSpatialClusters($mixedDiseases)), 0);
}

// =====================================================================
// 3. Mapping UI & Interactive Filter Bug / UX Checks (mapping.php)
// =====================================================================
$mappingHtml = file_get_contents(__DIR__ . '/../modules/surveillence/mapping.php');

assert_true(
    'Time slider supports all 6 months (0..5) plus All Months (6)',
    str_contains($mappingHtml, 'id="timeSlider" min="0" max="6" value="6"'),
    'Expected timeSlider max="6" value="6" so current month (index 5) is selectable'
);

assert_true(
    'handleTimeSlider treats 6 as All Months instead of hijacking index 5',
    str_contains($mappingHtml, 'if (val === 6)'),
    'Expected handleTimeSlider to check val === 6 for All Months'
);

assert_true(
    'handleTimeSlider also filters layer-heatmap when scrubbing months',
    str_contains($mappingHtml, "map.setFilter('layer-heatmap'"),
    'Expected handleTimeSlider to sync layer-heatmap filter with layer-points'
);

assert_true(
    'Map toolbar consolidates layer checkboxes into a single Layers dropdown',
    str_contains($mappingHtml, 'id="layersMenuBtn"') && str_contains($mappingHtml, 'id="layersMenuPanel"'),
    'Expected consolidated Layers dropdown (layersMenuBtn / layersMenuPanel) to avoid filter clutter'
);

assert_true(
    'No residual "Triaged" or "District 1" wording in mapping.php',
    !str_contains($mappingHtml, 'Triaged') && !str_contains($mappingHtml, 'District 1'),
    'Expected mapping.php to use generalized location & unmapped record terminology'
);

assert_true(
    'Duplicate built-in maplibregl.GeolocateControl is removed from mapping.php',
    !str_contains($mappingHtml, 'maplibregl.GeolocateControl'),
    'Expected only the custom My Location button so there are not two competing location controls'
);

assert_true(
    'locateUser checks window.isSecureContext before geolocation to explain HTTP/LAN failures',
    str_contains($mappingHtml, 'window.isSecureContext'),
    'Expected locateUser to detect insecure origin (non-HTTPS/non-localhost) and explain why location failed'
);

assert_true(
    'locateUser error handler distinguishes geolocation error codes (PERMISSION_DENIED, POSITION_UNAVAILABLE, TIMEOUT)',
    str_contains($mappingHtml, 'PERMISSION_DENIED') && str_contains($mappingHtml, 'POSITION_UNAVAILABLE') && str_contains($mappingHtml, 'TIMEOUT'),
    'Expected locateUser error toast to report the specific geolocation failure reason'
);

assert_true(
    'locateUser checks case bounds before flying to user location',
    str_contains($mappingHtml, 'isWithinCaseBounds('),
    'Expected locateUser to only flyTo user location when it falls within the active case bounds'
);

assert_true(
    'resetMapView always fits all cases instead of flying back to userLocationCoords',
    preg_match('/function\s+resetMapView\s*\(\)\s*\{[^}]*fitAllCases\(\)/s', $mappingHtml) === 1
        && preg_match('/function\s+resetMapView\s*\(\)\s*\{[^}]*userLocationCoords/s', $mappingHtml) !== 1,
    'Expected resetMapView() to always fit all cases so out-of-jurisdiction staff can return to clusters'
);

assert_true(
    'mapping.php includes distance-to-nearest-cluster readout and Haversine helper',
    str_contains($mappingHtml, 'gisNearestClusterBadge') && str_contains($mappingHtml, 'findNearestCluster') && str_contains($mappingHtml, 'haversineDistanceKm'),
    'Expected distance-to-nearest-cluster badge and Haversine calculation'
);

// =====================================================================
// Summary
// =====================================================================
echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Surveillance Mapping & Clustering tests passed.\n";
