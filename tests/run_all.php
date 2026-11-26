<?php
// tests/run_all.php
// Unified CLI test runner across all 5 modules + core test suites.
// Usage: /opt/lampp/bin/php tests/run_all.php

declare(strict_types=1);

$phpBin = PHP_BINARY ?: 'php';
$testFiles = glob(__DIR__ . '/*_test.php');
sort($testFiles);

if (empty($testFiles)) {
    echo "No test files found in " . __DIR__ . "\n";
    exit(1);
}

$totalSuites = count($testFiles);
$passedSuites = 0;
$failedSuites = [];
$totalAssertions = 0;

echo "======================================================\n";
echo "  CAPSTONE UNIFIED TEST RUNNER ({$totalSuites} suites)\n";
echo "======================================================\n\n";

foreach ($testFiles as $file) {
    $name = basename($file);
    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($file) . ' 2>&1';
    $outputLines = [];
    $exitCode = 0;
    exec($cmd, $outputLines, $exitCode);
    $output = implode("\n", $outputLines);

    $suitePassed = 0;
    if (preg_match('/(?:Total\s+)?Passed:\s*(\d+)/i', $output, $m)) {
        $suitePassed = (int)$m[1];
        $totalAssertions += $suitePassed;
    }

    if ($exitCode === 0) {
        $passedSuites++;
        printf("[PASS] %-48s (%d assertions)\n", $name, $suitePassed);
    } else {
        $failedSuites[] = $name;
        printf("[FAIL] %-48s (exit %d)\n", $name, $exitCode);
        echo "----- output -----\n{$output}\n------------------\n";
    }
}

echo "\n======================================================\n";
printf("Suites: %d/%d passed | Total Assertions: %d\n", $passedSuites, $totalSuites, $totalAssertions);
echo "======================================================\n";

if (!empty($failedSuites)) {
    echo "Failed suites: " . implode(', ', $failedSuites) . "\n";
    exit(1);
}

exit(0);
