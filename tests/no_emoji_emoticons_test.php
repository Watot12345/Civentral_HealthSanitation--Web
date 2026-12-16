<?php
// tests/no_emoji_emoticons_test.php
// TDD Suite enforcing that production code contains no Unicode emoji/emoticon
// characters and uses Font Awesome icons instead.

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
$excludeDirs = [
    '.git',
    '.gemini',
    'node_modules',
    'vendor',
    'storage',
    'tests',
    'tests_archive_do_not_deploy',
    'docs',
    'database',
    'assets/vendor',
    'scratch',
];
$extensions = ['php', 'html', 'htm', 'js', 'css'];

// Matches Unicode emojis, pictographs, emoticons, dingbats, transport/clock/star symbols,
// variation selector-16 (FE0F), and zero-width joiner (200D).
$emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{231A}-\x{23FA}\x{2B05}-\x{2B55}\x{FE0F}\x{200D}]/u';

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS)
);

$violations = [];
$scannedCount = 0;

foreach ($iterator as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }

    $path = $file->getPathname();
    $rel = str_replace('\\', '/', substr($path, strlen($rootDir) + 1));

    $skip = false;
    foreach ($excludeDirs as $ex) {
        if ($rel === $ex || str_starts_with($rel, $ex . '/')) {
            $skip = true;
            break;
        }
    }
    if ($skip) {
        continue;
    }

    $ext = strtolower($file->getExtension());
    if (!in_array($ext, $extensions, true)) {
        continue;
    }

    $scannedCount++;
    $lines = file($path);
    if ($lines === false) {
        continue;
    }

    foreach ($lines as $idx => $line) {
        if (preg_match_all($emojiPattern, $line, $matches)) {
            $found = implode(' ', array_values(array_unique($matches[0])));
            $violations[] = sprintf('%s:%d [%s]', $rel, $idx + 1, $found);
        }
    }
}

assert_true(
    'Production scanner checked at least 100 source files',
    $scannedCount >= 100,
    "Only scanned {$scannedCount} files"
);

assert_true(
    'No production source files contain Unicode emojis or emoticons',
    empty($violations),
    count($violations) . ' violation(s): ' . implode(', ', array_slice($violations, 0, 15))
        . (count($violations) > 15 ? ' ...' : '')
);

// Verify key icon-driven UI files use Font Awesome icon classes
$exportJs = file_get_contents($rootDir . '/assets/js/export.js') ?: '';
assert_true(
    'assets/js/export.js uses Font Awesome icon classes instead of emoji icons',
    str_contains($exportJs, 'fa-solid ') && !preg_match($emojiPattern, $exportJs),
    'Expected fa-solid classes and zero emojis in assets/js/export.js'
);

$systemLogsPhp = file_get_contents($rootDir . '/management/system_logs.php') ?: '';
assert_true(
    'management/system_logs.php uses Font Awesome icons in KPI badges instead of emojis',
    str_contains($systemLogsPhp, 'fa-solid ') && !preg_match($emojiPattern, $systemLogsPhp),
    'Expected fa-solid classes and zero emojis in management/system_logs.php'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All No-Emoji / Icon Replacement tests passed.\n";
