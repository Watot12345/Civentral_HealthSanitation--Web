<?php
// app/services/WorkflowAutomationService.php
// Centralizes automated workflow status notifications across core ERP modules:
// - Builds clean, emoji-free notification messages for status transitions
// - Logs staff-facing workflow events and returns realtime broadcast payloads
// - Dispatches non-blocking email alerts to citizens/applicants when a valid email exists

declare(strict_types=1);

class WorkflowAutomationService
{
    /** @var callable|null */
    private $emailDispatcher;

    /** @var callable|null */
    private $activityLogger;

    public function __construct(?callable $emailDispatcher = null, ?callable $activityLogger = null)
    {
        $this->emailDispatcher = $emailDispatcher;
        $this->activityLogger = $activityLogger;
    }

    /**
     * Map workflow domain to its realtime sync module key and default LGU department.
     *
     * @return array{module: string, department: string, title: string}
     */
    private static function domainConfig(string $domain): array
    {
        return match (strtolower(trim($domain))) {
            'appointment' => [
                'module' => 'appointments',
                'department' => 'Health Center',
                'title' => 'Health Appointment',
            ],
            'permit' => [
                'module' => 'permits',
                'department' => 'Sanitation',
                'title' => 'Sanitary Permit',
            ],
            'service_request' => [
                'module' => 'service_requests',
                'department' => 'Wastewater Services',
                'title' => 'Wastewater Service Request',
            ],
            'surveillance_alert' => [
                'module' => 'surveillance_alerts',
                'department' => 'Surveillance',
                'title' => 'Disease Surveillance Alert',
            ],
            default => [
                'module' => strtolower(trim($domain)) ?: 'general',
                'department' => 'Health & Sanitation',
                'title' => 'Workflow Update',
            ],
        };
    }

    /**
     * Build clean, emoji-free subject and body text for a workflow status change.
     *
     * @param array<string, mixed> $context
     * @return array{subject: string, body: string}
     */
    public static function buildStatusMessage(string $domain, string $status, array $context = []): array
    {
        $cfg = self::domainConfig($domain);
        $cleanStatus = ucwords(str_replace('_', ' ', strtolower(trim($status))));
        $reference = trim((string)($context['reference'] ?? 'Record'));
        $recipient = trim((string)($context['recipient_name'] ?? 'Citizen'));
        $date = trim((string)($context['date'] ?? ''));
        $reason = trim((string)($context['reason'] ?? ''));

        $subject = "{$cfg['title']} Status Update: {$cleanStatus}";
        $body = "Hello {$recipient}, your {$cfg['title']} ({$reference}) status has been updated to {$cleanStatus}.";

        if ($date !== '') {
            $body .= " Scheduled date: {$date}.";
        }
        if ($reason !== '') {
            $body .= " Note: {$reason}";
        }

        if (strtolower(trim($domain)) === 'surveillance_alert') {
            $subject = "Surveillance Alert ({$cleanStatus}): {$reference}";
            $body = "Automated surveillance alert ({$cleanStatus}) triggered for {$reference}. Please review in the Outbreak Command Center.";
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    /**
     * Trigger dual-channel workflow automation:
     * 1) Record staff activity / realtime event payload
     * 2) Send non-blocking email update to citizen/applicant when a valid email is on file
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function notifyStatusChange(string $domain, string $status, array $context = []): array
    {
        $cfg = self::domainConfig($domain);
        $msg = self::buildStatusMessage($domain, $status, $context);
        $department = trim((string)($context['department'] ?? $cfg['department']));
        $reference = trim((string)($context['reference'] ?? ''));
        $recipientName = trim((string)($context['recipient_name'] ?? 'Citizen'));
        $recipientEmail = trim((string)($context['recipient_email'] ?? ''));

        // 1. Log staff-facing workflow event (non-blocking)
        try {
            $actionText = "{$cfg['title']} marked {$status}";
            $meta = [
                'module' => $department,
                'details' => $msg['body'],
                'status' => 'Success',
                'reference' => $reference,
            ];

            if ($this->activityLogger !== null) {
                ($this->activityLogger)($actionText, $meta);
            } elseif (class_exists('ActivityLog')) {
                $logModel = new \ActivityLog();
                $logModel->log($actionText, $meta);
            }
        } catch (\Throwable $e) {
            error_log('WorkflowAutomationService activity log warning: ' . $e->getMessage());
        }

        // 2. Dispatch non-blocking citizen email if valid email is available
        $emailSent = false;
        $emailError = null;
        if ($recipientEmail !== '' && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                if ($this->emailDispatcher !== null) {
                    $emailSent = (bool)($this->emailDispatcher)(
                        $recipientEmail,
                        $recipientName,
                        $msg['subject'],
                        $msg['body']
                    );
                } else {
                    if (!class_exists('NotificationService')) {
                        require_once __DIR__ . '/NotificationService.php';
                    }
                    $notifService = new \NotificationService();
                    $emailSent = $notifService->dispatchEmailAlert(
                        $recipientEmail,
                        $recipientName,
                        $msg['subject'],
                        $msg['body']
                    );
                }
            } catch (\Throwable $e) {
                $emailSent = false;
                $emailError = $e->getMessage();
                error_log("WorkflowAutomationService email dispatch warning ({$domain}/{$status}): " . $emailError);
            }
        }

        return [
            'ok' => true,
            'domain' => $domain,
            'status' => $status,
            'email_sent' => $emailSent,
            'email_error' => $emailError,
            'realtime_event' => [
                'module' => $cfg['module'],
                'department' => $department,
                'status' => $status,
                'reference' => $reference,
                'message' => $msg['body'],
                'timestamp' => date('c'),
            ],
        ];
    }
}
