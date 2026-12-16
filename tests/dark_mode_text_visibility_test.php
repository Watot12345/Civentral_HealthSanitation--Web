<?php
// tests/dark_mode_text_visibility_test.php
// TDD Suite enforcing dark-mode text visibility & WCAG AA (>= 4.5:1) contrast
// for all dark semantic text classes used across the Civentral ERP UI.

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

function relativeLuminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2)) / 255.0;
    $g = hexdec(substr($hex, 2, 2)) / 255.0;
    $b = hexdec(substr($hex, 4, 2)) / 255.0;

    $linear = static function (float $c): float {
        return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    };

    return 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
}

function contrastRatio(string $hex1, string $hex2): float
{
    $l1 = relativeLuminance($hex1);
    $l2 = relativeLuminance($hex2);
    $bright = max($l1, $l2);
    $dark = min($l1, $l2);
    return ($bright + 0.05) / ($dark + 0.05);
}

$rootDir = realpath(__DIR__ . '/..');
$headerSrc = file_get_contents($rootDir . '/includes/header.php') ?: '';

// 1. Every dark semantic text class used across the codebase must have an explicit html.dark override
$requiredDarkTextSelectors = [
    'html.dark .text-emerald-700',
    'html.dark .text-emerald-800',
    'html.dark .text-emerald-900',
    'html.dark .text-green-700',
    'html.dark .text-amber-700',
    'html.dark .text-amber-800',
    'html.dark .text-amber-900',
    'html.dark .text-yellow-700',
    'html.dark .text-orange-700',
    'html.dark .text-rose-700',
    'html.dark .text-rose-800',
    'html.dark .text-rose-900',
    'html.dark .text-red-700',
    'html.dark .text-red-800',
    'html.dark .text-blue-700',
    'html.dark .text-blue-800',
    'html.dark .text-blue-900',
    'html.dark .text-sky-700',
    'html.dark .text-sky-800',
    'html.dark .text-cyan-700',
    'html.dark .text-purple-700',
    'html.dark .text-purple-800',
    'html.dark .text-purple-900',
    'html.dark .text-violet-700',
    'html.dark .text-indigo-700',
    'html.dark .text-indigo-800',
    'html.dark .text-teal-700',
    'html.dark .text-teal-800',
    'html.dark .text-teal-900',
];

$missingTextSelectors = [];
foreach ($requiredDarkTextSelectors as $sel) {
    if (!str_contains($headerSrc, $sel)) {
        $missingTextSelectors[] = $sel;
    }
}

assert_true(
    'includes/header.php overrides all dark semantic text-600/700/800/900 classes in html.dark',
    empty($missingTextSelectors),
    'Missing selectors: ' . implode(', ', array_slice($missingTextSelectors, 0, 10))
        . (count($missingTextSelectors) > 10 ? ' ... (' . count($missingTextSelectors) . ' total)' : '')
);

// 2. Additional light pastel backgrounds must also be darkened in html.dark
$requiredDarkBgSelectors = [
    'html.dark .bg-indigo-50',
    'html.dark .bg-orange-50',
    'html.dark .bg-yellow-50',
    'html.dark .bg-cyan-50',
    'html.dark .bg-green-50',
    'html.dark [class*="bg-blue-50/"]',
    'html.dark [class*="bg-red-50/"]',
    'html.dark [class*="bg-amber-50/"]',
    'html.dark [class*="bg-[#EEF5FF]"]',
    'html.dark [class*="text-[#1a2e44]"]',
    'html.dark [class*="text-[#176B87]"]',
    'html.dark .text-c3',
    'html.dark [class*="text-[#4a6080]"]',
];
$missingBgSelectors = [];
foreach ($requiredDarkBgSelectors as $sel) {
    if (!str_contains($headerSrc, $sel)) {
        $missingBgSelectors[] = $sel;
    }
}
assert_true(
    'includes/header.php darkens pastel opacity cards and arbitrary hex text/bg classes in html.dark',
    empty($missingBgSelectors),
    'Missing selectors: ' . implode(', ', $missingBgSelectors)
);

// 3. Verify WCAG AA (>= 4.5:1) contrast of dark-mode semantic text colors against elevated surface (#1f2e45)
$surfaceAlt = '#1f2e45';
$semanticDarkTextColors = [
    'primary' => '#f1f5f9',
    'secondary' => '#cbd5e1',
    'muted' => '#94a3b8',
    'emerald' => '#6ee7b7',
    'amber' => '#fcd34d',
    'rose' => '#fda4af',
    'blue' => '#93c5fd',
    'sky' => '#7dd3fc',
    'purple' => '#d8b4fe',
    'indigo' => '#a5b4fc',
    'teal' => '#5eead4',
    'orange' => '#fdba74',
];

$lowContrast = [];
foreach ($semanticDarkTextColors as $name => $hex) {
    $ratio = contrastRatio($hex, $surfaceAlt);
    if ($ratio < 4.5) {
        $lowContrast[] = sprintf('%s (%s: %.2f:1)', $name, $hex, $ratio);
    }
}
assert_true(
    'All dark-mode semantic text colors achieve >= 4.5:1 WCAG AA contrast on #1f2e45',
    empty($lowContrast),
    'Low contrast: ' . implode(', ', $lowContrast)
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Dark Mode Text Visibility tests passed.\n";
