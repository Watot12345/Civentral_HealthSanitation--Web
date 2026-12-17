<?php
// app/services/TreasuryService.php
// Production client for the CIVENTRAL Revenue & Treasury API
// (https://revenue.civentral.tech/api-docs.php):
// - Online citizen payment checkout (PayMongo via /api/citizen/treasury/payments.php)
// - Payment status verification & reconciliation (GET /api/citizen/treasury/payments.php)
// - Department budget request submission (POST /api/treasury/budget.php)

declare(strict_types=1);

class TreasuryService
{
    public const DEFAULT_BASE_URL = 'https://revenue.civentral.tech';
    public const ALLOWED_PAYMENT_METHODS = [
        'GCash',
        'PayMaya',
        'Bank Transfer',
        'Debit/Credit Card',
    ];

    private string $baseUrl;

    /** @var callable|null */
    private $httpClient;

    public function __construct(?string $baseUrl = null, ?callable $httpClient = null)
    {
        if ($baseUrl !== null && trim($baseUrl) !== '') {
            $this->baseUrl = rtrim(trim($baseUrl), '/');
        } else {
            if (class_exists('Env')) {
                $envUrl = (string)\Env::get('TREASURY_API_URL', self::DEFAULT_BASE_URL);
            } else {
                $envUrl = self::DEFAULT_BASE_URL;
            }
            $this->baseUrl = rtrim($envUrl !== '' ? $envUrl : self::DEFAULT_BASE_URL, '/');
        }
        $this->httpClient = $httpClient;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Initiate a PayMongo checkout session via CIVENTRAL Treasury Payment API.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function initiateCitizenPayment(array $params): array
    {
        $taxpayerName = trim((string)($params['taxpayer_name'] ?? ''));
        $accountNumber = trim((string)($params['account_number'] ?? ''));
        $email = trim((string)($params['email'] ?? ''));
        $paymentType = trim((string)($params['payment_type'] ?? ''));
        $amount = (float)($params['amount'] ?? 0);
        $paymentMethod = trim((string)($params['payment_method'] ?? 'GCash'));
        $citizenUserId = (int)($params['citizen_user_id'] ?? 0);
        $sourceModule = trim((string)($params['source_module'] ?? 'health_sanitation'));
        $applicationId = trim((string)($params['application_id'] ?? $accountNumber));
        $notes = trim((string)($params['notes'] ?? ''));

        $errors = [];
        if ($taxpayerName === '') {
            $errors[] = 'taxpayer_name is required';
        }
        if ($accountNumber === '') {
            $errors[] = 'account_number is required';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'a valid email is required';
        }
        if ($paymentType === '') {
            $errors[] = 'payment_type is required';
        }
        if ($amount <= 0) {
            $errors[] = 'amount must be greater than zero';
        }
        if ($citizenUserId <= 0) {
            $errors[] = 'citizen_user_id must be a positive integer';
        }
        if (!in_array($paymentMethod, self::ALLOWED_PAYMENT_METHODS, true)) {
            $errors[] = 'payment_method must be one of: ' . implode(', ', self::ALLOWED_PAYMENT_METHODS);
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Validation failed: ' . implode('; ', $errors),
                'errors' => $errors,
            ];
        }

        $payload = [
            'taxpayer_name' => $taxpayerName,
            'account_number' => $accountNumber,
            'email' => $email,
            'payment_type' => $paymentType,
            'amount' => round($amount, 2),
            'payment_method' => $paymentMethod,
            'citizen_user_id' => $citizenUserId,
            'source_module' => $sourceModule !== '' ? $sourceModule : 'health_sanitation',
        ];
        if ($applicationId !== '') {
            $payload['application_id'] = $applicationId;
        }
        if ($notes !== '') {
            $payload['notes'] = $notes;
        }

        $url = $this->baseUrl . '/api/citizen/treasury/payments.php';
        $res = $this->request('POST', $url, $payload);

        if (!$res['ok']) {
            return [
                'success' => false,
                'message' => 'Treasury payment initiation failed: ' . ($res['error'] ?? ('HTTP ' . ($res['http_code'] ?? 0))),
                'http_code' => $res['http_code'] ?? 0,
            ];
        }

        $body = is_array($res['body']) ? $res['body'] : [];
        $status = strtolower((string)($body['status'] ?? ''));
        if ($status !== 'success') {
            return [
                'success' => false,
                'message' => (string)($body['message'] ?? 'Treasury rejected payment request.'),
                'raw' => $body,
            ];
        }

        $data = is_array($body['data'] ?? null) ? $body['data'] : $body;
        return [
            'success' => true,
            'message' => (string)($body['message'] ?? 'Treasury checkout session created.'),
            'checkout_url' => (string)($data['checkout_url'] ?? ''),
            'reference_no' => (string)($data['reference_no'] ?? $data['reference'] ?? ''),
            'payment_id' => $data['payment_id'] ?? $data['id'] ?? null,
            'amount' => $data['amount'] ?? round($amount, 2),
            'service_fee' => $data['service_fee'] ?? null,
            'total_amount' => $data['total_amount'] ?? null,
            'raw' => $body,
        ];
    }

    /**
     * Fetch payment history for a verified citizen from CIVENTRAL Treasury.
     *
     * @return array<string, mixed>
     */
    public function getCitizenPayments(int $citizenUserId): array
    {
        if ($citizenUserId <= 0) {
            return [
                'success' => false,
                'message' => 'citizen_user_id must be a positive integer.',
                'payments' => [],
            ];
        }

        $url = $this->baseUrl . '/api/citizen/treasury/payments.php?citizen_id=' . urlencode((string)$citizenUserId);
        $res = $this->request('GET', $url);

        if (!$res['ok']) {
            return [
                'success' => false,
                'message' => 'Unable to query Treasury payments: ' . ($res['error'] ?? ('HTTP ' . ($res['http_code'] ?? 0))),
                'payments' => [],
            ];
        }

        $body = is_array($res['body']) ? $res['body'] : [];
        if (strtolower((string)($body['status'] ?? '')) !== 'success') {
            return [
                'success' => false,
                'message' => (string)($body['message'] ?? 'Treasury returned an error.'),
                'payments' => [],
            ];
        }

        $rows = $body['data'] ?? $body['payments'] ?? [];
        return [
            'success' => true,
            'payments' => is_array($rows) ? $rows : [],
        ];
    }

    /**
     * Find a confirmed paid Treasury transaction matching a specific application or account reference.
     *
     * @return array<string, mixed>|null
     */
    public function findPaidTransaction(int $citizenUserId, string $reference): ?array
    {
        $needle = strtolower(trim($reference));
        if ($citizenUserId <= 0 || $needle === '') {
            return null;
        }

        $history = $this->getCitizenPayments($citizenUserId);
        if (empty($history['success'])) {
            return null;
        }

        $paidStatuses = ['paid', 'completed', 'succeeded', 'verified', 'settled'];
        foreach ($history['payments'] as $tx) {
            if (!is_array($tx)) {
                continue;
            }
            $txStatus = strtolower(trim((string)($tx['status'] ?? $tx['payment_status'] ?? '')));
            if (!in_array($txStatus, $paidStatuses, true)) {
                continue;
            }

            $candidates = [
                strtolower(trim((string)($tx['application_id'] ?? ''))),
                strtolower(trim((string)($tx['account_number'] ?? ''))),
                strtolower(trim((string)($tx['reference_no'] ?? ''))),
            ];
            if (in_array($needle, $candidates, true)) {
                return $tx;
            }
        }

        return null;
    }

    /**
     * Submit a Health & Sanitation department budget request to CIVENTRAL Treasury.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function submitBudgetRequest(array $params): array
    {
        $deptName = trim((string)($params['department_name'] ?? 'City Health Department'));
        $deptCode = trim((string)($params['department_code'] ?? 'HEALTH'));
        $projectTitle = trim((string)($params['project_title'] ?? ''));
        $requestedAmount = (float)($params['requested_amount'] ?? 0);

        if ($deptName === '' || $projectTitle === '' || $requestedAmount <= 0) {
            return [
                'success' => false,
                'message' => 'department_name, project_title, and positive requested_amount are required.',
            ];
        }

        $payload = [
            'department_name' => $deptName,
            'department_code' => $deptCode !== '' ? $deptCode : 'HEALTH',
            'project_title' => $projectTitle,
            'requested_amount' => round($requestedAmount, 2),
            'budget_type' => (string)($params['budget_type'] ?? 'operational'),
            'description' => (string)($params['description'] ?? ''),
            'justification' => (string)($params['justification'] ?? ''),
            'requested_by' => (string)($params['requested_by'] ?? 'City Health Department'),
            'fiscal_year' => (int)($params['fiscal_year'] ?? date('Y')),
        ];
        if (!empty($params['callback_url'])) {
            $payload['callback_url'] = (string)$params['callback_url'];
        }

        $url = $this->baseUrl . '/api/treasury/budget.php';
        $res = $this->request('POST', $url, $payload);

        if (!$res['ok']) {
            return [
                'success' => false,
                'message' => 'Treasury budget submission failed: ' . ($res['error'] ?? ('HTTP ' . ($res['http_code'] ?? 0))),
            ];
        }

        $body = is_array($res['body']) ? $res['body'] : [];
        if (strtolower((string)($body['status'] ?? '')) !== 'success') {
            return [
                'success' => false,
                'message' => (string)($body['message'] ?? 'Treasury rejected budget request.'),
                'raw' => $body,
            ];
        }

        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        return [
            'success' => true,
            'id' => $data['id'] ?? null,
            'request_no' => (string)($data['request_no'] ?? ''),
            'status' => (string)($data['status'] ?? 'pending'),
            'raw' => $body,
        ];
    }

    /**
     * Execute an outbound HTTP JSON request with strict timeouts and SSL verification.
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, http_code: int, body: mixed, error?: string}
     */
    private function request(string $method, string $url, array $payload = []): array
    {
        if ($this->httpClient !== null) {
            return ($this->httpClient)($method, $url, $payload);
        }

        if (!function_exists('curl_init')) {
            return [
                'ok' => false,
                'http_code' => 0,
                'body' => null,
                'error' => 'cURL extension is not available.',
            ];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'ok' => false,
                'http_code' => 0,
                'body' => null,
                'error' => 'Failed to initialize HTTP client.',
            ];
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
        ]);

        if (strtoupper($method) !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'body' => null,
                'error' => $curlErr !== '' ? $curlErr : 'Network error contacting Treasury API.',
            ];
        }

        $decoded = json_decode((string)$raw, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = is_array($decoded) && !empty($decoded['message'])
                ? (string)$decoded['message']
                : "HTTP {$httpCode}";
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'body' => $decoded,
                'error' => $msg,
            ];
        }

        return [
            'ok' => true,
            'http_code' => $httpCode,
            'body' => is_array($decoded) ? $decoded : null,
        ];
    }
}
