<?php
// app/Controllers/InspectionController.php

require_once __DIR__ . '/../../Core/BaseController.php';
require_once __DIR__ . '/../Constants/Permissions.php';
require_once __DIR__ . '/../Policies/InspectionPolicy.php';
require_once __DIR__ . '/../Models/Inspection.php';
require_once __DIR__ . '/../Models/Permit.php';
require_once __DIR__ . '/../Models/Employee.php';
require_once __DIR__ . '/../helpers/HealthPolicy.php';

use App\Constants\Permissions;
use App\Policies\InspectionPolicy;

class InspectionController extends BaseController
{
    private Inspection $inspectionModel;
    private Permit $permitModel;
    private Employee $employeeModel;

    public function __construct()
    {
        $this->inspectionModel = new Inspection();
        $this->permitModel = new Permit();
        $this->employeeModel = new Employee();
    }

    public function index(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_VIEW);

        $this->handle(function() {
            $allRaw = $this->inspectionModel->all(['order' => 'created_at.desc']);
            $sanitaryOrderCounts = self::countSanitaryOrdersByPermit($allRaw);
            $rawInspections = $this->visibleInspections($allRaw);
            $permitsMap = $this->getPermitsMap();
            $employeesMap = $this->getEmployeesMap();

            $inspections = array_map(function ($i) use ($permitsMap, $employeesMap, $sanitaryOrderCounts) {
                return $this->enrichInspection($i, $permitsMap, $employeesMap, $sanitaryOrderCounts);
            }, $rawInspections);

            return [
                'success' => true,
                'data' => $inspections,
                'total' => count($inspections)
            ];
        });
    }

    public function paginated(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_VIEW);

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        $search = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $result = trim($_GET['result'] ?? '');
        $inspector = trim($_GET['inspector'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');

        $this->handle(function() use ($page, $limit, $offset, $search, $status, $result, $inspector, $dateFrom, $dateTo) {
            $allRaw = $this->inspectionModel->all(['order' => 'created_at.desc']);
            $sanitaryOrderCounts = self::countSanitaryOrdersByPermit($allRaw);
            $allInspections = $this->visibleInspections($allRaw);
            $filtered = [];

            // Pre-fetch permits and employees maps to eliminate N+1 database queries
            $permitsMap = $this->getPermitsMap();
            $employeesMap = $this->getEmployeesMap();

            foreach ($allInspections as $i) {
                $permit = $permitsMap[$i['permit_id'] ?? 0] ?? null;
                $inspectorId = (int)($i['inspector_id'] ?? 0);
                $inspectorName = $employeesMap[$inspectorId] ?? ($inspectorId > 0 ? 'Inspector #' . $inspectorId : 'Unassigned');

                $passesStatus = empty($status) || ($i['status'] ?? '') === $status;
                $passesResult = empty($result) || ($i['overall_status'] ?? '') === $result;
                $inspectionDate = substr((string)($i['scheduled_date'] ?? ''), 0, 10);
                $passesDateFrom = empty($dateFrom) || $inspectionDate >= $dateFrom;
                $passesDateTo = empty($dateTo) || $inspectionDate <= $dateTo;

                // Inspector filter
                $passesInspector = true;
                if (!empty($inspector)) {
                    $passesInspector = stripos($inspectorName, $inspector) !== false;
                }

                $passesSearch = true;
                if (!empty($search)) {
                    $needle = strtolower($search);
                    $applicant = $permit ? strtolower($permit['applicant'] ?? '') : '';
                    $permitNumber = $permit ? strtolower($permit['permit_id'] ?? '') : '';
                    $businessType = $permit ? strtolower($permit['business_type'] ?? '') : '';
                    $address = $permit ? strtolower($permit['address'] ?? '') : '';
                    $haystack = $applicant . ' ' .
                        strtolower($i['inspection_id'] ?? '') . ' ' .
                        $permitNumber . ' ' .
                        $businessType . ' ' .
                        $address . ' ' .
                        strtolower($i['scheduled_date'] ?? '') . ' ' .
                        strtolower($inspectorName);
                    $passesSearch = str_contains($haystack, $needle);
                }

                if ($passesStatus && $passesResult && $passesInspector && $passesSearch && $passesDateFrom && $passesDateTo) {
                    $filtered[] = $i;
                }
            }

            $total = count($filtered);
            $paginated = array_slice($filtered, $offset, $limit);

            $inspections = array_map(function ($i) use ($permitsMap, $employeesMap, $sanitaryOrderCounts) {
                return $this->enrichInspection($i, $permitsMap, $employeesMap, $sanitaryOrderCounts);
            }, $paginated);

            return [
                'success' => true,
                'data' => $inspections,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => max(1, ceil($total / $limit))
            ];
        });
    }

    public function show(string $id): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_VIEW);

        $this->handle(function() use ($id) {
            $inspection = $this->inspectionModel->find($id);

            if (!$inspection) {
                return [
                    'success' => false,
                    'message' => 'Inspection not found',
                    'code' => 404
                ];
            }

            if (!$this->canAccessInspection($inspection)) {
                return [
                    'success' => false,
                    'message' => 'You can only view inspections assigned to you',
                    'code' => 403
                ];
            }

            return [
                'success' => true,
                'data' => $this->enrichInspection($inspection)
            ];
        });
    }

    public function store(): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_CONDUCT);

        $data = $this->input();

        $this->handle(function() use ($data) {
            // Validate required fields
            $required = ['permit_id', 'inspector_id', 'scheduled_date', 'scheduled_time'];
            $missing = [];
            foreach ($required as $field) {
                if (empty($data[$field]) && $data[$field] !== '0') {
                    $missing[] = $field;
                }
            }
            if (!empty($missing)) {
                return [
                    'success' => false,
                    'message' => 'Missing required fields: ' . implode(', ', $missing),
                    'code' => 400
                ];
            }

            // Policy: management only, permit exists and is paid, valid future date, no open duplicate
            $permit = $this->permitModel->find($data['permit_id']);
            $decision = InspectionPolicy::canSchedule(
                $this->actor(),
                $permit,
                $permit ? $this->inspectionModel->hasOpenForPermit((int)$permit['id']) : false,
                (string)$data['scheduled_date'],
                date('Y-m-d')
            );
            if ($decision->denied()) {
                return $decision->toResponse();
            }

            $dbData = $this->prepareDbData($data);

            if (empty($dbData['inspection_id'])) {
                $dbData['inspection_id'] = $this->inspectionModel->generateInspectionId();
            }

            $result = $this->inspectionModel->create($dbData);

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $inspCode = $dbData['inspection_id'] ?? ($result['inspection_id'] ?? 'INSP');
                    $permitCode = $data['permit_id'] ?? 'Permit';
                    $logger->log("Scheduled Sanitary Inspection ({$inspCode})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Permit: {$permitCode} | Date: " . ($dbData['scheduled_date'] ?? date('Y-m-d')),
                        'status'  => 'Success'
                    ]);
                } catch (Throwable $e) {}
            }

            $resultRow = is_array($result) && isset($result[0]) && is_array($result[0]) ? $result[0] : (is_array($result) ? $result : []);
            $merged = array_merge($dbData, $resultRow);
            if (!empty($resultRow['id'])) {
                $merged['id'] = $resultRow['id'];
            }
            $enriched = $this->enrichInspection($merged);

            return [
                'success' => true,
                'message' => 'Inspection scheduled successfully',
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'create',
                'id'      => $enriched['id'] ?? null,
                'code'    => 201
            ];
        });
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_CONDUCT);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $inspection = $this->inspectionModel->find($id);
            if (!$inspection) {
                return [
                    'success' => false,
                    'message' => 'Inspection not found',
                    'code' => 404
                ];
            }

            $decision = InspectionPolicy::canUpdate($this->actor(), $inspection);
            if ($decision->denied()) {
                return $decision->toResponse();
            }

            $dbData = $this->prepareDbData($data, true);
            $result = $this->inspectionModel->updateById($id, $dbData);

            $updated = $this->inspectionModel->find($id);
            $enriched = $this->enrichInspection($updated ?: array_merge($inspection, $dbData));

            return [
                'success' => true,
                'message' => 'Inspection updated successfully',
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'update',
                'id'      => $id
            ];
        });
    }

    public function conduct(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_CONDUCT);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $inspection = $this->inspectionModel->find($id);
            if (!$inspection) {
                return [
                    'success' => false,
                    'message' => 'Inspection not found',
                    'code' => 404
                ];
            }

            $decision = InspectionPolicy::canConduct($this->actor(), $inspection);
            if ($decision->denied()) {
                return $decision->toResponse();
            }

            $report = InspectionPolicy::validateReport($data, date('Y-m-d'));
            if ($report->denied()) {
                return $report->toResponse();
            }

            $updateData = [
                'status' => 'completed',
                'completed_at' => date('Y-m-d H:i:sP'),
                'conducted_date' => date('Y-m-d H:i:sP'),
                'updated_at' => date('Y-m-d H:i:sP')
            ];

            // Set findings as JSON array
            if (isset($data['findings'])) {
                $updateData['findings'] = json_encode($data['findings']);
            }

            // Outcome is guaranteed valid by InspectionPolicy::validateReport()
            $overall = strtolower(trim($data['overall_status']));
            $updateData['overall_status'] = $overall;

            if (isset($data['recommendations'])) {
                $updateData['recommendations'] = trim($data['recommendations']);
            }

            if (isset($data['attachments'])) {
                $updateData['attachments'] = json_encode($data['attachments']);
            }

            if (isset($data['notes'])) {
                $updateData['notes'] = trim($data['notes']);
            }

            if (isset($data['follow_up_date'])) {
                $updateData['follow_up_date'] = !empty($data['follow_up_date']) ? $data['follow_up_date'] : null;
            }

            if (($updateData['overall_status'] ?? '') === 'non_compliant') {
                $updateData['follow_up_date'] = null;
            }

            $result = $this->inspectionModel->updateById($id, $updateData);

            // Sync associated permit status in real-time
            $permitId = (int)($inspection['permit_id'] ?? 0);
            if ($permitId > 0) {
                try {
                    $permitUpdate = [
                        'status' => InspectionPolicy::permitStatusFor($overall),
                        'updated_at' => date('Y-m-d H:i:sP'),
                        'inspection_date' => date('Y-m-d')
                    ];

                    if ($overall === InspectionPolicy::OUTCOME_COMPLIANT) {
                        $permitUpdate['approved_date'] = date('Y-m-d');
                        $permitUpdate['rejection_reason'] = null;

                        // Auto-generate official Sanitary Permit document into documents container
                        try {
                            require_once __DIR__ . '/../Models/PermitDocument.php';
                            $docModel = new PermitDocument(Database::getInstance());
                            $permitObj = $this->permitModel->find($permitId);
                            if ($permitObj) {
                                $mergedPermit = array_merge($permitObj, $permitUpdate);
                                $docModel->autoGenerateForPermit($mergedPermit);
                            }
                        } catch (\Throwable $de) {
                            error_log('Permit document auto-generation error on inspection approval: ' . $de->getMessage());
                        }
                    } elseif ($overall === InspectionPolicy::OUTCOME_NON_COMPLIANT) {
                        if (!empty($updateData['recommendations'])) {
                            $permitUpdate['rejection_reason'] = $updateData['recommendations'];
                        }
                    }

                    $this->permitModel->updateById($permitId, $permitUpdate);
                } catch (\Throwable $pe) {
                    error_log('Failed to sync permit status on inspection conduct: ' . $pe->getMessage());
                }
            }

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $inspCode = $inspection['inspection_id'] ?? 'INSP';
                    $statusLabel = match($updateData['overall_status'] ?? '') {
                        'compliant' => 'Compliant (Passed)',
                        'non_compliant' => 'Non-Compliant (Failed)',
                        'partially_compliant' => 'Partially Compliant (Conditional)',
                        default => 'Completed'
                    };
                    $logger->log("Conducted Sanitation Inspection ({$inspCode})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Outcome: {$statusLabel}",
                        'status'  => 'Success'
                    ]);
                } catch (Throwable $e) {}
            }

            $updated = $this->inspectionModel->find($id);
            $enriched = $this->enrichInspection($updated ?: array_merge($inspection, $updateData));

            return [
                'success' => true,
                'message' => 'Inspection #' . $inspection['inspection_id'] . ' completed successfully',
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'update',
                'id'      => $id
            ];
        });
    }

    public function updateStatus(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_CONDUCT);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $inspection = $this->inspectionModel->find($id);
            if (!$inspection) {
                return [
                    'success' => false,
                    'message' => 'Inspection not found',
                    'code' => 404
                ];
            }

            $status = strtolower(trim($data['status'] ?? ''));
            $decision = InspectionPolicy::canChangeStatus($this->actor(), $inspection, $status);
            if ($decision->denied()) {
                return $decision->toResponse();
            }

            $updateData = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:sP')
            ];

            if ($status === 'cancelled' && isset($data['notes'])) {
                $updateData['notes'] = trim($data['notes']);
            }

            $result = $this->inspectionModel->updateById($id, $updateData);

            $updated = $this->inspectionModel->find($id);
            $enriched = $this->enrichInspection($updated ?: array_merge($inspection, $updateData));

            return [
                'success' => true,
                'message' => 'Inspection status updated to ' . ucfirst($status),
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'update',
                'id'      => $id
            ];
        });
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_CONDUCT);

        $this->handle(function() use ($id) {
            $inspection = $this->inspectionModel->find($id);
            if (!$inspection) {
                return [
                    'success' => false,
                    'message' => 'Inspection not found',
                    'code' => 404
                ];
            }

            $decision = InspectionPolicy::canDelete($this->actor(), $inspection);
            if ($decision->denied()) {
                return $decision->toResponse();
            }

            $success = $this->inspectionModel->deleteById($id);

            return [
                'success' => $success,
                'message' => $success ? 'Inspection deleted successfully' : 'Failed to delete inspection',
                'action'  => 'delete',
                'id'      => $id
            ];
        });
    }

    public function search(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_VIEW);

        $query = strtolower($_GET['q'] ?? '');

        $this->handle(function() use ($query) {
            if (empty($query)) {
                return [
                    'success' => false,
                    'message' => 'Search query is required',
                    'code' => 400
                ];
            }

            $rawInspections = $this->visibleInspections($this->inspectionModel->all());
            $permitsMap = $this->getPermitsMap();

            $results = array_values(array_filter($rawInspections, function($i) use ($query, $permitsMap) {
                $permit = $permitsMap[$i['permit_id'] ?? 0] ?? null;
                $inspectorName = strtolower($this->getInspectorName($i['inspector_id'] ?? null));
                $permitNumber = $permit ? strtolower($permit['permit_id'] ?? '') : '';
                $applicant = $permit ? strtolower($permit['applicant'] ?? '') : '';
                $businessType = $permit ? strtolower($permit['business_type'] ?? '') : '';
                $address = $permit ? strtolower($permit['address'] ?? '') : '';

                return str_contains(strtolower($i['inspection_id'] ?? ''), $query) ||
                       str_contains($permitNumber, $query) ||
                       str_contains($applicant, $query) ||
                       str_contains($businessType, $query) ||
                       str_contains($address, $query) ||
                       str_contains(strtolower($i['scheduled_date'] ?? ''), $query) ||
                       str_contains($inspectorName, $query);
            }));

            $results = array_map(function ($i) {
                return $this->enrichInspection($i);
            }, $results);

            return [
                'success' => true,
                'data' => $results,
                'total' => count($results)
            ];
        });
    }

    public function stats(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::INSPECTIONS_VIEW);

        $this->handle(function() {
            $rawInspections = $this->visibleInspections($this->inspectionModel->all());

            $total = count($rawInspections);
            $scheduled = count(array_filter($rawInspections, fn($i) => ($i['status'] ?? '') === 'scheduled'));
            $completed = count(array_filter($rawInspections, fn($i) => ($i['status'] ?? '') === 'completed'));
            $cancelled = count(array_filter($rawInspections, fn($i) => ($i['status'] ?? '') === 'cancelled'));
            $compliant = count(array_filter($rawInspections, fn($i) => ($i['overall_status'] ?? '') === 'compliant'));
            $partialCompliant = count(array_filter($rawInspections, fn($i) => ($i['overall_status'] ?? '') === 'partially_compliant'));
            $nonCompliant = count(array_filter($rawInspections, fn($i) => ($i['overall_status'] ?? '') === 'non_compliant'));

            // Follow-ups are only for conditional inspections. Non-compliant inspections reject the permit,
            // so the next step is re-application instead of re-inspection on the same record.
            $followUps = count(array_filter($rawInspections, function($i) {
                return ($i['overall_status'] ?? '') === 'partially_compliant';
            }));

            return [
                'success' => true,
                'data' => [
                    'total' => $total,
                    'scheduled' => $scheduled,
                    'completed' => $completed,
                    'cancelled' => $cancelled,
                    'follow_ups' => $followUps,
                    'compliant' => $compliant,
                    'partial_compliant' => $partialCompliant,
                    'non_compliant' => $nonCompliant
                ]
            ];
        });
    }

    private function prepareDbData(array $data, bool $isUpdate = false): array
    {
        $dbData = [];

        if (isset($data['inspection_id'])) {
            $dbData['inspection_id'] = trim($data['inspection_id']);
        }

        if (isset($data['permit_id'])) {
            $dbData['permit_id'] = (int)$data['permit_id'];
        } elseif (!$isUpdate) {
            $dbData['permit_id'] = 0;
        }

        if (isset($data['inspector_id'])) {
            $dbData['inspector_id'] = (int)$data['inspector_id'];
        }

        if (isset($data['scheduled_date'])) {
            $dbData['scheduled_date'] = $data['scheduled_date'];
        }

        if (isset($data['scheduled_time'])) {
            $dbData['scheduled_time'] = $data['scheduled_time'];
        }

        if (isset($data['conducted_date'])) {
            $dbData['conducted_date'] = $data['conducted_date'];
        }

        if (isset($data['findings'])) {
            $dbData['findings'] = is_string($data['findings']) ? $data['findings'] : json_encode($data['findings']);
        }

        if (isset($data['overall_status'])) {
            $status = strtolower(trim($data['overall_status']));
            $validStatuses = ['compliant', 'partially_compliant', 'non_compliant'];
            $dbData['overall_status'] = in_array($status, $validStatuses) ? $status : 'partially_compliant';
        }

        if (isset($data['recommendations'])) {
            $dbData['recommendations'] = trim($data['recommendations']);
        }

        if (isset($data['attachments'])) {
            $dbData['attachments'] = is_string($data['attachments']) ? $data['attachments'] : json_encode($data['attachments']);
        }

        if (isset($data['status'])) {
            $status = strtolower(trim($data['status']));
            $validStatuses = ['scheduled', 'completed', 'cancelled'];
            $dbData['status'] = in_array($status, $validStatuses) ? $status : 'scheduled';
        } elseif (!$isUpdate) {
            $dbData['status'] = 'scheduled';
        }

        if (isset($data['notes'])) {
            $dbData['notes'] = trim($data['notes']);
        }

        $dbData['updated_at'] = date('Y-m-d H:i:sP');

        return $dbData;
    }

    /**
     * Count failed/non-compliant inspections (Sanitary Orders) grouped by permit_id.
     *
     * @return array<int, int>
     */
    public static function countSanitaryOrdersByPermit(array $inspections): array
    {
        $counts = [];
        foreach ($inspections as $row) {
            if (!is_array($row)) {
                continue;
            }
            $permitId = (int)($row['permit_id'] ?? 0);
            if ($permitId <= 0) {
                continue;
            }
            if (strtolower(trim((string)($row['overall_status'] ?? ''))) === 'non_compliant') {
                $counts[$permitId] = ($counts[$permitId] ?? 0) + 1;
            }
        }
        return $counts;
    }

    /**
     * Evaluate whether a permit has reached the configured max_sanitary_orders threshold
     * and should be flagged with a permit-revocation recommendation (no auto-revocation).
     */
    public static function evaluateRevocationRecommendation(int $sanitaryOrderCount, ?int $maxSanitaryOrders = null): array
    {
        $threshold = max(1, $maxSanitaryOrders ?? HealthPolicy::maxSanitaryOrders());
        $recommend = $sanitaryOrderCount >= $threshold;
        return [
            'sanitary_order_count' => $sanitaryOrderCount,
            'max_sanitary_orders'  => $threshold,
            'recommend_revocation' => $recommend,
            'revocation_notice'    => $recommend
                ? "Recommend permit revocation ({$sanitaryOrderCount} of {$threshold} Sanitary Orders reached per PD 856 R16)"
                : null,
        ];
    }

    /**
     * Compute the "Serve Sanitary Order By" deadline (+N hours, Asia/Manila) for failed
     * (non_compliant) inspections using existing conducted_date / completed_at timestamps.
     */
    public static function computeSanitaryOrderServeBy(
        ?string $conductedAt,
        ?string $overallStatus,
        ?int $serviceHours = null,
        ?string $now = null
    ): array {
        $hours = max(1, $serviceHours ?? HealthPolicy::sanitaryOrderServiceHours());
        $empty = [
            'sanitary_order_service_hours'    => $hours,
            'sanitary_order_serve_by'         => null,
            'sanitary_order_serve_by_display' => null,
            'sanitary_order_service_overdue'  => false,
        ];

        if (strtolower(trim((string)$overallStatus)) !== 'non_compliant' || empty($conductedAt)) {
            return $empty;
        }

        try {
            $tz = new \DateTimeZone('Asia/Manila');
            $baseDt = (new \DateTimeImmutable($conductedAt, $tz))->setTimezone($tz);
            $serveByDt = $baseDt->modify("+{$hours} hours");
            $nowDt = $now !== null
                ? (new \DateTimeImmutable($now, $tz))->setTimezone($tz)
                : new \DateTimeImmutable('now', $tz);

            return [
                'sanitary_order_service_hours'    => $hours,
                'sanitary_order_serve_by'         => $serveByDt->format('Y-m-d\TH:i:sP'),
                'sanitary_order_serve_by_display' => $serveByDt->format('M d, Y h:i A'),
                'sanitary_order_service_overdue'  => $nowDt > $serveByDt,
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    private function enrichInspection(array $i, array $permitsMap = [], array $employeesMap = [], ?array $sanitaryOrderCounts = null): array
    {
        // Get permit data from pre-fetched map or fallback
        $permitId = (int)($i['permit_id'] ?? 0);
        $permit = $permitsMap[$permitId] ?? null;
        if (!$permit && $permitId > 0) {
            try {
                $permit = $this->permitModel->find($permitId);
            } catch (\Throwable $e) {}
        }

        // Get inspector name from pre-fetched map or fallback
        $inspectorId = (int)($i['inspector_id'] ?? 0);
        $inspectorName = $employeesMap[$inspectorId] ?? ($inspectorId > 0 ? 'Inspector #' . $inspectorId : 'Unassigned');

        // Decode findings JSON
        $findings = [];
        if (!empty($i['findings'])) {
            $decoded = is_string($i['findings']) ? json_decode($i['findings'], true) : $i['findings'];
            $findings = is_array($decoded) ? $decoded : [];
        }

        // Build address from permit if available
        $address = $permit['address'] ?? '';

        // Compute Sanitary Order count & revocation recommendation (R16)
        $orderCount = 0;
        if ($permitId > 0) {
            if (is_array($sanitaryOrderCounts)) {
                $orderCount = (int)($sanitaryOrderCounts[$permitId] ?? 0);
            } else {
                try {
                    $permitInspections = $this->inspectionModel->all(['permit_id' => $permitId]);
                    $counts = self::countSanitaryOrdersByPermit($permitInspections);
                    $orderCount = (int)($counts[$permitId] ?? 0);
                } catch (\Throwable $e) {
                    $orderCount = 0;
                }
            }
        }
        $revocation = self::evaluateRevocationRecommendation($orderCount);
        $serveBy = self::computeSanitaryOrderServeBy(
            $i['conducted_date'] ?? ($i['completed_at'] ?? null),
            $i['overall_status'] ?? null
        );

        return array_merge([
            'id' => (int)($i['id'] ?? 0),
            'inspection_id' => $i['inspection_id'] ?? '',
            'permit_id' => (int)($permitId),
            'permit_number' => $permit['permit_id'] ?? '',
            'applicant' => $permit['applicant'] ?? 'Unknown',
            'business_type' => $permit['business_type'] ?? '',
            'address' => $address,
            'inspector_id' => $inspectorId,
            'inspector_name' => $inspectorName,
            'scheduled_date' => $i['scheduled_date'] ?? '',
            'scheduled_time' => $i['scheduled_time'] ?? '',
            'conducted_date' => $i['conducted_date'] ?? null,
            'findings' => $findings,
            'overall_status' => $i['overall_status'] ?? null,
            'recommendations' => $i['recommendations'] ?? '',
            'attachments' => !empty($i['attachments']) ? (is_string($i['attachments']) ? json_decode($i['attachments'], true) : $i['attachments']) : [],
            'status' => strtolower($i['status'] ?? 'scheduled'),
            'completed_at' => $i['completed_at'] ?? null,
            'follow_up_date' => $i['follow_up_date'] ?? null,
            'notes' => $i['notes'] ?? '',
            'created_at' => $i['created_at'] ?? '',
            'updated_at' => $i['updated_at'] ?? ''
        ], $revocation, $serveBy);
    }

    private function getInspectorName($inspectorId): string
    {
        if (!$inspectorId) return 'Unassigned';
        try {
            $employee = $this->employeeModel->find($inspectorId);
            return $employee ? ($employee['full_name'] ?? 'Inspector #' . $inspectorId) : 'Inspector #' . $inspectorId;
        } catch (\Exception $e) {
            return 'Inspector #' . $inspectorId;
        }
    }

    private function getEmployeesMap(): array
    {
        try {
            $allEmps = $this->employeeModel->all();
            $map = [];
            foreach ($allEmps as $emp) {
                if (!empty($emp['id'])) {
                    $map[(int)$emp['id']] = $emp['full_name'] ?? ($emp['name'] ?? ('Inspector #' . $emp['id']));
                }
            }
            return $map;
        } catch (\Exception $e) {
            return [];
        }
    }

    private function currentEmployeeId(): int
    {
        $this->startSession();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $userEmail = strtolower(trim($_SESSION['email'] ?? ''));

        if (!empty($userEmail)) {
            try {
                $allEmps = $this->employeeModel->all();
                foreach ($allEmps as $emp) {
                    if (!empty($emp['email']) && strtolower(trim($emp['email'])) === $userEmail) {
                        return (int)$emp['id'];
                    }
                }
            } catch (\Throwable $e) {}
        }

        return $userId;
    }

    /** Session-derived identity handed to InspectionPolicy (the policy itself never reads $_SESSION). */
    private function actor(): array
    {
        return [
            'role_text'   => $this->currentRoleText(),
            'user_id'     => $this->currentUserId(),
            'employee_id' => $this->currentEmployeeId(),
        ];
    }

    private function visibleInspections(array $inspections): array
    {
        $actor = $this->actor();

        return array_values(array_filter($inspections, function ($inspection) use ($actor) {
            return InspectionPolicy::canAccess($actor, $inspection);
        }));
    }

    private function canAccessInspection(array $inspection): bool
    {
        return InspectionPolicy::canAccess($this->actor(), $inspection);
    }

    private function canViewAllInspections(): bool
    {
        return InspectionPolicy::canViewAll(['role_text' => $this->currentRoleText()]);
    }

    private function isInspectorUser(): bool
    {
        return InspectionPolicy::isInspector(['role_text' => $this->currentRoleText()]);
    }

    private function currentRoleText(): string
    {
        $this->startSession();
        return strtolower(trim(($_SESSION['role_description'] ?? '') . ' ' . ($_SESSION['role'] ?? '')));
    }

    private function currentUserId(): int
    {
        $this->startSession();
        return (int)($_SESSION['user_id'] ?? 0);
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
    }

    private function getPermitsMap(): array
    {
        try {
            $allPermits = $this->permitModel->all();
            $map = [];
            foreach ($allPermits as $p) {
                $map[$p['id']] = $p;
            }
            return $map;
        } catch (\Exception $e) {
            return [];
        }
    }
}
