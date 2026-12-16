<?php
// tests/official_graphical_report_test.php
// TDD Suite for Official LGU Graphical PDF Report Generation in ExportService:
// 1. computeReportAnalytics() aggregates real counts, status/category breakdowns, and completion rates
// 2. Empty datasets return clean zero-state analytics (no fake/mock rows)
// 3. renderChartPngDataUri() generates a real base64 PNG bar chart via PHP GD
// 4. buildPdfHtml() includes LGU letterhead, KPI summary, embedded chart graphic, data table, and signatory block
// 5. renderPdfBytes() compiles the HTML + embedded PNG chart through Dompdf into a valid %PDF- binary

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
require_once $rootDir . '/app/services/ExportService.php';

use App\Services\ExportService;

assert_true(
    'ExportService::computeReportAnalytics() exists',
    method_exists(ExportService::class, 'computeReportAnalytics'),
    'Expected ExportService::computeReportAnalytics()'
);

assert_true(
    'ExportService::renderChartPngDataUri() exists',
    method_exists(ExportService::class, 'renderChartPngDataUri'),
    'Expected ExportService::renderChartPngDataUri()'
);

assert_true(
    'ExportService::buildPdfHtml() exists',
    method_exists(ExportService::class, 'buildPdfHtml'),
    'Expected ExportService::buildPdfHtml()'
);

assert_true(
    'ExportService::renderPdfBytes() exists',
    method_exists(ExportService::class, 'renderPdfBytes'),
    'Expected ExportService::renderPdfBytes()'
);

if (
    method_exists(ExportService::class, 'computeReportAnalytics')
    && method_exists(ExportService::class, 'renderChartPngDataUri')
    && method_exists(ExportService::class, 'buildPdfHtml')
    && method_exists(ExportService::class, 'renderPdfBytes')
) {
    $headers = ['Permit Number', 'Applicant / Business Name', 'Barangay', 'Status', 'Issued Date'];
    $rows = [
        ['PRM-001', 'Alpha Bakery', 'Brgy. 176', 'Approved', '2026-12-01'],
        ['PRM-002', 'Beta Eatery', 'Brgy. 176', 'Approved', '2026-12-02'],
        ['PRM-003', 'Gamma Mart', 'Brgy. 171', 'Pending', '2026-12-03'],
        ['PRM-004', 'Delta Cafe', 'Brgy. 172', 'Rejected', '2026-12-04'],
    ];

    // 1. Analytics computation on real rows
    $analytics = ExportService::computeReportAnalytics($headers, $rows);
    assert_true(
        'computeReportAnalytics() calculates exact total_records=4',
        ($analytics['total_records'] ?? 0) === 4,
        'Got: ' . json_encode($analytics)
    );
    assert_true(
        'computeReportAnalytics() groups Status column accurately',
        ($analytics['status_counts']['Approved'] ?? 0) === 2
            && ($analytics['status_counts']['Pending'] ?? 0) === 1
            && ($analytics['status_counts']['Rejected'] ?? 0) === 1,
        'Got status_counts: ' . json_encode($analytics['status_counts'] ?? null)
    );
    assert_true(
        'computeReportAnalytics() groups Barangay/Category column accurately',
        ($analytics['category_counts']['Brgy. 176'] ?? 0) === 2,
        'Got category_counts: ' . json_encode($analytics['category_counts'] ?? null)
    );
    assert_true(
        'computeReportAnalytics() computes 50.0% positive completion/compliance rate (2 of 4 Approved)',
        abs((float)($analytics['positive_rate'] ?? -1) - 50.0) < 0.01,
        'Got positive_rate: ' . json_encode($analytics['positive_rate'] ?? null)
    );

    // 2. Empty dataset produces clean zero-state (no hardcoded/mock data)
    $emptyAnalytics = ExportService::computeReportAnalytics($headers, []);
    assert_true(
        'Empty dataset returns total_records=0 and empty distributions',
        ($emptyAnalytics['total_records'] ?? -1) === 0
            && empty($emptyAnalytics['status_counts'])
            && empty($emptyAnalytics['category_counts']),
        'Got: ' . json_encode($emptyAnalytics)
    );

    // 3. GD PNG chart generation
    $chartUri = ExportService::renderChartPngDataUri($analytics['status_counts'], 'Status Distribution');
    assert_true(
        'renderChartPngDataUri() returns a valid base64 PNG data URI',
        is_string($chartUri) && str_starts_with($chartUri, 'data:image/png;base64,') && strlen($chartUri) > 200,
        'Got chartUri prefix: ' . substr((string)$chartUri, 0, 40)
    );

    // 4. Official LGU PDF HTML structure
    $html = ExportService::buildPdfHtml(
        ['headers' => $headers, 'rows' => $rows],
        'Sanitary Permits Report',
        1000,
        [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'prepared_by' => 'Maria Santos',
        ]
    );
    $emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{231A}-\x{23FA}\x{2B05}-\x{2B55}\x{FE0F}\x{200D}]/u';

    assert_true(
        'buildPdfHtml() includes official LGU Republic & City Health Department letterhead',
        str_contains($html, 'Republic of the Philippines')
            && str_contains($html, 'City Government of Caloocan')
            && str_contains($html, 'City Health Department'),
        'Missing official LGU letterhead in PDF HTML'
    );
    assert_true(
        'buildPdfHtml() includes reporting period and executive KPI summary',
        str_contains($html, '2026-12-01')
            && str_contains($html, '2026-12-31')
            && str_contains($html, 'Executive Summary'),
        'Missing reporting period or Executive Summary in PDF HTML'
    );
    assert_true(
        'buildPdfHtml() embeds generated PNG chart graphic',
        str_contains($html, 'data:image/png;base64,'),
        'Expected embedded PNG chart data URI in PDF HTML'
    );
    assert_true(
        'buildPdfHtml() includes official Signatory Block and RA 10173 Data Privacy footer',
        str_contains($html, 'Prepared by:')
            && str_contains($html, 'Reviewed by:')
            && str_contains($html, 'Approved by:')
            && str_contains($html, 'RA 10173'),
        'Missing signatory block or RA 10173 notice in PDF HTML'
    );
    assert_true(
        'buildPdfHtml() contains zero Unicode emojis',
        !preg_match($emojiPattern, $html),
        'Found Unicode emoji in generated PDF HTML'
    );

    // 5. Real Dompdf compilation produces valid PDF binary
    $pdfBytes = ExportService::renderPdfBytes(
        ['headers' => $headers, 'rows' => $rows],
        'Sanitary Permits Report',
        1000,
        ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']
    );
    assert_true(
        'renderPdfBytes() produces a valid Dompdf binary (%PDF- header, > 2KB)',
        str_starts_with($pdfBytes, '%PDF-') && strlen($pdfBytes) > 2000,
        'PDF size=' . strlen($pdfBytes) . ' prefix=' . substr($pdfBytes, 0, 8)
    );
}

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Official Graphical Report tests passed.\n";
