<?php
// tests/workflow_automation_notifications_test.php
// TDD Suite for WorkflowAutomationService:
// 1. Clean, emoji-free notification templates for Appointments, Permits, Service Requests, Surveillance
// 2. Dual-channel dispatch: staff in-app/broadcast + citizen email (only when valid email exists)
// 3. Non-blocking failure isolation when SMTP/mail throws an exception
// 4. Core controllers/services invoke WorkflowAutomationService on status changes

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
$serviceFile = $rootDir . '/app/services/WorkflowAutomationService.php';

assert_true(
    'WorkflowAutomationService.php exists',
    file_exists($serviceFile),
    'Missing app/services/WorkflowAutomationService.php'
);

if (file_exists($serviceFile)) {
    require_once $serviceFile;

    $emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{231A}-\x{23FA}\x{2B05}-\x{2B55}\x{FE0F}\x{200D}]/u';

    // 1. Message template building across all 4 workflow domains
    $aptMsg = WorkflowAutomationService::buildStatusMessage('appointment', 'confirmed', [
        'reference' => 'APT-2026-001',
        'recipient_name' => 'Juan Dela Cruz',
        'date' => '2026-12-15',
    ]);
    assert_true(
        'Appointment confirmed template includes subject, body, and zero emojis',
        !empty($aptMsg['subject']) && !empty($aptMsg['body'])
            && str_contains($aptMsg['body'], 'APT-2026-001')
            && !preg_match($emojiPattern, $aptMsg['subject'] . ' ' . $aptMsg['body']),
        'Got: ' . json_encode($aptMsg)
    );

    $permitMsg = WorkflowAutomationService::buildStatusMessage('permit', 'approved', [
        'reference' => 'PRM-2026-019',
        'recipient_name' => 'Maria Santos',
    ]);
    assert_true(
        'Permit approved template includes reference and zero emojis',
        str_contains($permitMsg['subject'], 'Permit')
            && str_contains($permitMsg['body'], 'PRM-2026-019')
            && !preg_match($emojiPattern, $permitMsg['subject'] . ' ' . $permitMsg['body']),
        'Got: ' . json_encode($permitMsg)
    );

    $srMsg = WorkflowAutomationService::buildStatusMessage('service_request', 'completed', [
        'reference' => 'SR-2026-044',
        'recipient_name' => 'Pedro Reyes',
    ]);
    assert_true(
        'Service request completed template includes reference and zero emojis',
        str_contains($srMsg['body'], 'SR-2026-044')
            && !preg_match($emojiPattern, $srMsg['subject'] . ' ' . $srMsg['body']),
        'Got: ' . json_encode($srMsg)
    );

    $alertMsg = WorkflowAutomationService::buildStatusMessage('surveillance_alert', 'critical', [
        'reference' => 'Dengue - Brgy. 176',
        'recipient_name' => 'Surveillance Team',
    ]);
    assert_true(
        'Surveillance critical alert template includes reference and zero emojis',
        str_contains($alertMsg['body'], 'Dengue')
            && !preg_match($emojiPattern, $alertMsg['subject'] . ' ' . $alertMsg['body']),
        'Got: ' . json_encode($alertMsg)
    );

    // 2. Dual-channel dispatch with valid citizen email
    $sentEmails = [];
    $loggedEvents = [];
    $emailDispatcher = static function (string $to, string $name, string $subject, string $body) use (&$sentEmails): bool {
        $sentEmails[] = compact('to', 'name', 'subject', 'body');
        return true;
    };
    $activityLogger = static function (string $action, array $meta) use (&$loggedEvents): void {
        $loggedEvents[] = ['action' => $action, 'meta' => $meta];
    };

    $workflow = new WorkflowAutomationService($emailDispatcher, $activityLogger);
    $res = $workflow->notifyStatusChange('appointment', 'confirmed', [
        'reference' => 'APT-2026-009',
        'recipient_name' => 'Ana Lopez',
        'recipient_email' => 'ana.lopez@example.com',
        'department' => 'Health Center',
    ]);

    assert_true(
        'Dual-channel dispatch sends email when valid recipient_email is provided',
        $res['email_sent'] === true && count($sentEmails) === 1 && $sentEmails[0]['to'] === 'ana.lopez@example.com',
        'Got: ' . json_encode($res)
    );
    assert_true(
        'Dual-channel dispatch logs staff workflow event and returns realtime payload',
        count($loggedEvents) === 1 && ($res['realtime_event']['module'] ?? '') === 'appointments',
        'Got: ' . json_encode($res)
    );

    // 3. Skips email cleanly when no valid email is on file
    $sentEmails = [];
    $resNoEmail = $workflow->notifyStatusChange('permit', 'rejected', [
        'reference' => 'PRM-2026-020',
        'recipient_name' => 'Walk-in Applicant',
        'recipient_email' => 'not-an-email',
    ]);
    assert_true(
        'Skips email dispatch when recipient_email is invalid or missing',
        $resNoEmail['email_sent'] === false && count($sentEmails) === 0,
        'Got: ' . json_encode($resNoEmail)
    );

    // 4. Non-blocking failure isolation when email dispatcher throws
    $throwingMailer = static function (): bool {
        throw new RuntimeException('SMTP connection refused');
    };
    $resilientWorkflow = new WorkflowAutomationService($throwingMailer, $activityLogger);
    $resFailedMail = $resilientWorkflow->notifyStatusChange('service_request', 'scheduled', [
        'reference' => 'SR-2026-099',
        'recipient_name' => 'Carlos Cruz',
        'recipient_email' => 'carlos@example.com',
    ]);
    assert_true(
        'SMTP exception is caught gracefully without breaking workflow transition',
        $resFailedMail['email_sent'] === false && ($resFailedMail['ok'] ?? false) === true,
        'Got: ' . json_encode($resFailedMail)
    );
}

// 5. Controller/Service integration hooks
$hookTargets = [
    'app/Controllers/AppointmentController.php',
    'app/Controllers/PermitController.php',
    'app/Controllers/ServiceRequestController.php',
    'app/services/SurveillanceService.php',
];
foreach ($hookTargets as $rel) {
    $src = file_get_contents($rootDir . '/' . $rel) ?: '';
    assert_true(
        "{$rel} invokes WorkflowAutomationService on status transitions",
        str_contains($src, 'WorkflowAutomationService'),
        "Expected WorkflowAutomationService hook in {$rel}"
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
echo "All Workflow Automation Notification tests passed.\n";
