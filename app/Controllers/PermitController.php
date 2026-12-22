<?php
// app/Controllers/PermitController.php

require_once __DIR__ . '/../../Core/BaseController.php';
require_once __DIR__ . '/../Constants/Permissions.php';
require_once __DIR__ . '/../Models/Permit.php';
require_once __DIR__ . '/../Helpers/CitizenOwnershipHelper.php';

use App\Constants\Permissions;

class PermitController extends BaseController
{
    private Permit $permitModel;

    public function __construct()
    {
        $this->permitModel = new Permit();
    }

    public function index(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_VIEW);

        $this->handle(function() {
            $rawPermits = $this->permitModel->all(['order' => 'created_at.desc']);

            $permits = array_map(function ($p) {
                return $this->enrichPermit($p);
            }, $rawPermits);

            return [
                'success' => true,
                'data' => $permits,
                'total' => count($permits)
            ];
        });
    }

    public function paginated(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_VIEW);

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        $search = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $barangay = trim($_GET['barangay'] ?? '');

        $this->handle(function() use ($page, $limit, $offset, $search, $status, $type, $dateFrom, $dateTo, $barangay) {
            $filters = [];
            $options = [
                'order' => 'created_at.desc',
                'limit' => $limit,
                'offset' => $offset
            ];

            // Apply database-level filters
            if (!empty($status)) {
                if (str_contains($status, ',')) {
                    $filters['status'] = array_map('trim', explode(',', $status));
                } else {
                    $filters['status'] = $status;
                }
            }
            if (!empty($type)) {
                $filters['business_type'] = $type;
            }
            if (!empty($barangay)) {
                $filters['barangay'] = $barangay;
            }
            if (!empty($dateFrom) && !empty($dateTo)) {
                $filters['created_at'] = ['gte' => $dateFrom . 'T00:00:00Z', 'lte' => $dateTo . 'T23:59:59Z'];
            } elseif (!empty($dateFrom)) {
                $filters['created_at'] = 'gte.' . $dateFrom . 'T00:00:00Z';
            } elseif (!empty($dateTo)) {
                $filters['created_at'] = 'lte.' . $dateTo . 'T23:59:59Z';
            }

            if (!empty($search)) {
                $encodedSearch = str_replace(['(', ')', ','], '', $search);
                $options['or'] = "(applicant.ilike.*{$encodedSearch}*,permit_id.ilike.*{$encodedSearch}*,business_name.ilike.*{$encodedSearch}*,address.ilike.*{$encodedSearch}*,owner_name.ilike.*{$encodedSearch}*)";
            }

            $result = $this->permitModel->getPaginated($filters, $options);
            $total = (int)($result['total'] ?? 0);
            $paginated = $result['data'] ?? [];

            $permits = array_map(function ($p) {
                return $this->enrichPermit($p);
            }, $paginated);

            return [
                'success' => true,
                'data' => $permits,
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
        $this->requireCapability(Permissions::PERMITS_VIEW);

        $this->handle(function() use ($id) {
            $permit = $this->permitModel->find($id);

            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            return [
                'success' => true,
                'data' => $this->enrichPermit($permit)
            ];
        });
    }

    public function store(): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_CREATE);

        $data = $this->input();

        $this->handle(function() use ($data) {
            // Check if online applications are enabled
            $onlineAppsEnabled = class_exists('Settings') ? (bool)Settings::get('modules.sanitation.enable_online_applications', true) : true;
            if (!$onlineAppsEnabled) {
                return [
                    'success' => false,
                    'message' => 'Online permit applications are temporarily disabled by the administrator.',
                    'code' => 403
                ];
            }

            // Validate required fields
            $required = ['applicant', 'business_type', 'address', 'owner_name', 'contact', 'fee'];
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

            $contact = preg_replace('/\D+/', '', (string)$data['contact']);
            if (!preg_match('/^(09\d{9}|639\d{9})$/', $contact)) {
                return ['success' => false, 'message' => 'Contact number must be a valid Philippine mobile number (e.g. 09171234567 or 639171234567)', 'code' => 422];
            }
            $data['contact'] = $contact;

            $dbData = $this->prepareDbData($data);

            if (empty($dbData['permit_id'])) {
                $dbData['permit_id'] = $this->permitModel->generatePermitId();
            }

            $result = $this->permitModel->create($dbData);

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $pCode = $dbData['permit_id'] ?? ($result['permit_id'] ?? 'Permit');
                    $biz = $dbData['applicant'] ?? ($dbData['business_name'] ?? 'Establishment');
                    $logger->log("Submitted Sanitary Permit Application ({$pCode})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Business: {$biz} | Type: " . ($dbData['business_type'] ?? 'General'),
                        'status'  => 'Success'
                    ]);
                } catch (Throwable $e) {}
            }

            $resultRow = is_array($result) && isset($result[0]) && is_array($result[0]) ? $result[0] : (is_array($result) ? $result : []);
            $merged = array_merge($dbData, $resultRow);
            if (!empty($resultRow['id'])) {
                $merged['id'] = $resultRow['id'];
            }
            $enriched = $this->enrichPermit($merged);

            return [
                'success' => true,
                'message' => 'Permit application submitted successfully',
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
        $this->requireCapability(Permissions::PERMITS_EDIT);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $permit = $this->permitModel->find($id);
            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            if (isset($data['contact'])) {
                $contact = preg_replace('/\D+/', '', (string)$data['contact']);
                if (!preg_match('/^(09\d{9}|639\d{9})$/', $contact)) {
                    return ['success' => false, 'message' => 'Contact number must be a valid Philippine mobile number (e.g. 09171234567 or 639171234567)', 'code' => 422];
                }
                $data['contact'] = $contact;
            }

            $dbData = $this->prepareDbData($data, true);
            $result = $this->permitModel->updateById($id, $dbData);
            $row = is_array($result) && isset($result[0]) && is_array($result[0]) ? $result[0] : (is_array($result) ? $result : []);
            $enriched = $this->enrichPermit(!empty($row['id']) ? $row : array_merge($permit, $dbData));

            return [
                'success' => true,
                'message' => 'Permit updated successfully',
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
        $this->requireCapability(Permissions::PERMITS_APPROVE);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $permit = $this->permitModel->find($id);
            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            $status = strtolower(trim($data['status'] ?? ''));
            $validStatuses = ['pending', 'under_review', 'approved', 'completed', 'rejected', 'expired'];
            if (!in_array($status, $validStatuses)) {
                return [
                    'success' => false,
                    'message' => 'Invalid status value. Valid: ' . implode(', ', $validStatuses),
                    'code' => 400
                ];
            }

            $updateData = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:sP')
            ];

            // Set dates based on status
            if ($status === 'under_review' && empty($permit['inspection_date'])) {
                $updateData['inspection_date'] = date('Y-m-d');
            }
            if ($status === 'approved' || $status === 'completed') {
                require_once __DIR__ . '/../Models/Payment.php';
                $paymentModel = new Payment();
                $permitDbId = (int)($permit['id'] ?? $id);
                $payments = $paymentModel->getByPermitId($permitDbId);
                
                $hasPaid = !empty($permit['paid']);
                foreach ($payments as $p) {
                    $pStatus = strtolower(trim($p['status'] ?? ''));
                    if ($pStatus === 'paid' || $pStatus === 'completed') {
                        $hasPaid = true;
                        break;
                    }
                }
                
                $hasOverride = !empty($data['bypass_payment_verification']) || !empty($data['fee_waived']);
                $isPaidForGate = $hasPaid || $hasOverride;

                require_once __DIR__ . '/../Models/Inspection.php';
                require_once __DIR__ . '/PermitRecordsController.php';
                $inspectionModel = new \App\Models\Inspection();
                $hasPassedInspection = $inspectionModel->hasPassedInspection($permitDbId);
                $gate = PermitRecordsController::evaluateApprovalGate($isPaidForGate, $hasPassedInspection);

                if (!$gate['allowed']) {
                    return [
                        'success' => false,
                        'message' => $gate['message'],
                        'code'    => 422
                    ];
                }

                $updateData['approved_date'] = date('Y-m-d');
                $validityDays = class_exists('Settings') ? (int)Settings::get('modules.sanitation.permit_validity_days', 365) : 365;
                $updateData['expiry_date'] = date('Y-m-d', strtotime("+{$validityDays} days"));
            }

            // Set inspector if provided
            if (!empty($data['inspector_id'])) {
                $updateData['inspector_id'] = (int)$data['inspector_id'];
            }

            // Set notes if provided
            if (isset($data['notes'])) {
                $updateData['notes'] = trim($data['notes']);
            }

            // Save rejection reason if provided
            if (isset($data['rejection_reason'])) {
                $updateData['rejection_reason'] = trim($data['rejection_reason']);
            }

            $result = $this->permitModel->updateById($id, $updateData);

            try {
                require_once __DIR__ . '/../services/WorkflowAutomationService.php';
                $automation = new \WorkflowAutomationService();
                $automation->notifyStatusChange('permit', $status, [
                    'reference' => (string)($permit['permit_id'] ?? $permit['permit_number'] ?? $permit['application_number'] ?? $id),
                    'recipient_name' => (string)($permit['owner_name'] ?? $permit['business_name'] ?? 'Applicant'),
                    'recipient_email' => (string)($permit['email'] ?? $permit['owner_email'] ?? ''),
                    'reason' => (string)($updateData['rejection_reason'] ?? ''),
                    'department' => 'Sanitation',
                ]);
            } catch (\Throwable $we) {
                error_log('PermitController workflow automation warning: ' . $we->getMessage());
            }

            if ($status === 'approved' || $status === 'completed') {
                try {
                    require_once __DIR__ . '/../Models/PermitDocument.php';
                    $docModel = new PermitDocument(Database::getInstance());
                    $mergedPermit = array_merge($permit, $updateData);
                    $docModel->autoGenerateForPermit($mergedPermit);
                } catch (\Throwable $de) {
                    error_log('Permit document auto-generation notice in PermitController: ' . $de->getMessage());
                }
            }

            // Auto-schedule inspection in real time when status becomes under_review
            if ($status === 'under_review') {
                $this->ensureInspectionScheduled(
                    $id,
                    $updateData['inspector_id'] ?? ($permit['inspector_id'] ?? null),
                    $updateData['notes'] ?? ''
                );
            }

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $pCode = $permit['permit_id'] ?? 'Permit';
                    $statusLabel = ucwords(str_replace('_', ' ', $status));
                    $applicant = $permit['applicant'] ?? 'Establishment';
                    $logger->log("Updated Sanitary Permit Status: {$statusLabel} ({$pCode})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Establishment: {$applicant} | New Status: {$statusLabel}",
                        'status'  => 'Success'
                    ]);
                } catch (Throwable $e) {}
            }

            $updated = $this->permitModel->find($id);
            $enriched = $this->enrichPermit($updated ?: array_merge($permit, $updateData));

            return [
                'success' => true,
                'message' => 'Permit status updated to ' . ucfirst(str_replace('_', ' ', $status)),
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'update',
                'id'      => $id
            ];
        });
    }

    public function review(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_APPROVE);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $permit = $this->permitModel->find($id);
            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            $status = strtolower(trim($data['status'] ?? $permit['status']));
            $validStatuses = ['pending', 'under_review', 'approved', 'completed', 'rejected', 'expired'];
            if (!in_array($status, $validStatuses)) {
                return [
                    'success' => false,
                    'message' => 'Invalid status value',
                    'code' => 400
                ];
            }

            $updateData = [
                'status' => $status,
                'notes' => trim($data['notes'] ?? $permit['notes'] ?? ''),
                'inspector_id' => !empty($data['inspector_id']) ? (int)$data['inspector_id'] : ($permit['inspector_id'] ?? null),
                'updated_at' => date('Y-m-d H:i:sP')
            ];

            // CRITICAL: Save rejection reason when rejecting
            if ($status === 'rejected' && isset($data['rejection_reason'])) {
                $updateData['rejection_reason'] = trim($data['rejection_reason']);
            } elseif ($status !== 'rejected') {
                // Clear rejection reason if not rejected
                $updateData['rejection_reason'] = null;
            }

            if ($status === 'approved' || $status === 'completed') {
                require_once __DIR__ . '/../Models/Payment.php';
                $paymentModel = new Payment();
                $permitDbId = (int)($permit['id'] ?? $id);
                $payments = $paymentModel->getByPermitId($permitDbId);
                
                $hasPaid = !empty($permit['paid']);
                foreach ($payments as $p) {
                    $pStatus = strtolower(trim($p['status'] ?? ''));
                    if ($pStatus === 'paid' || $pStatus === 'completed') {
                        $hasPaid = true;
                        break;
                    }
                }
                
                $hasOverride = !empty($data['bypass_payment_verification']) || !empty($data['fee_waived']);
                require_once __DIR__ . '/../Models/Inspection.php';
                require_once __DIR__ . '/PermitRecordsController.php';
                $inspectionModel = new \App\Models\Inspection();
                $hasPassedInspection = $inspectionModel->hasPassedInspection($permitDbId);
                $gate = PermitRecordsController::evaluateApprovalGate($hasPaid || $hasOverride, $hasPassedInspection);
                if (!$gate['allowed']) {
                    return [
                        'success' => false,
                        'message' => $gate['message'],
                        'code'    => 422
                    ];
                }

                $updateData['approved_date'] = date('Y-m-d');
                $validityDays = class_exists('Settings') ? (int)Settings::get('modules.sanitation.permit_validity_days', 365) : 365;
                $updateData['expiry_date'] = date('Y-m-d', strtotime("+{$validityDays} days"));
            }

            $result = $this->permitModel->updateById($id, $updateData);

            // Auto-schedule inspection in real time when status is under_review
            if ($status === 'under_review') {
                $this->ensureInspectionScheduled(
                    $id,
                    $updateData['inspector_id'] ?? ($permit['inspector_id'] ?? null),
                    $updateData['notes'] ?? ''
                );
            }

            $updated = $this->permitModel->find($id);
            $enriched = $this->enrichPermit($updated ?: array_merge($permit, $updateData));

            return [
                'success' => true,
                'message' => 'Permit #' . $permit['permit_id'] . ' reviewed successfully' . ($status === 'under_review' ? ' and inspection scheduled in Inspections module' : ''),
                'data'    => $enriched,
                'record'  => $enriched,
                'action'  => 'update',
                'id'      => $id
            ];
        });
    }

    public function assignInspector(string $id): void
    {
        $this->validateCsrf();
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_APPROVE);

        $data = $this->input();

        $this->handle(function() use ($id, $data) {
            $permit = $this->permitModel->find($id);
            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            if (empty($data['inspector_id'])) {
                return [
                    'success' => false,
                    'message' => 'Please select an inspector',
                    'code' => 400
                ];
            }

            // Block inspection assignment if recorded required documents are still Missing or To Follow
            $docReadiness = self::evaluateDocumentReadiness((string)($permit['notes'] ?? ''));
            if (!$docReadiness['ready']) {
                $incomplete = array_merge($docReadiness['missing'], $docReadiness['to_follow']);
                return [
                    'success' => false,
                    'message' => 'Cannot assign inspector: required documents are incomplete (' . implode(', ', $incomplete) . '). Mark documents as Received or Verified first.',
                    'code' => 422
                ];
            }

            $inspectorId = (int)$data['inspector_id'];
            $scheduledDate = !empty($data['scheduled_date']) ? trim($data['scheduled_date']) : date('Y-m-d');
            $scheduledTime = !empty($data['scheduled_time']) ? trim($data['scheduled_time']) : '09:00:00';
            if (strlen($scheduledTime) === 5) {
                $scheduledTime .= ':00';
            }
            $notes = isset($data['notes']) ? trim($data['notes']) : ($permit['notes'] ?? '');

            $updateData = [
                'status' => 'under_review',
                'inspector_id' => $inspectorId,
                'inspection_date' => $scheduledDate,
                'notes' => $notes,
                'updated_at' => date('Y-m-d H:i:sP')
            ];

            $result = $this->permitModel->updateById($id, $updateData);

            // Create or update inspection in Inspections module
            $inspection = $this->ensureInspectionScheduled(
                $id,
                $inspectorId,
                $notes,
                $scheduledDate,
                $scheduledTime
            );

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $pCode = $permit['permit_id'] ?? 'Permit';
                    $applicant = $permit['applicant'] ?? 'Establishment';
                    $logger->log("Assigned Inspector to Permit ({$pCode})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Establishment: {$applicant} | Inspector ID: #{$inspectorId} | Date: {$scheduledDate}",
                        'status'  => 'Success'
                    ]);
                } catch (Throwable $e) {}
            }

            $updated = $this->permitModel->find($id);
            $enriched = $this->enrichPermit($updated ?: array_merge($permit, $updateData));

            return [
                'success' => true,
                'message' => 'Inspector assigned successfully! Inspection scheduled in Inspections module.',
                'data'    => [
                    'permit'     => $enriched,
                    'inspection' => $inspection
                ],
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
        $this->requireCapability(Permissions::PERMITS_APPROVE);

        $this->handle(function() use ($id) {
            $permit = $this->permitModel->find($id);
            if (!$permit) {
                return [
                    'success' => false,
                    'message' => 'Permit not found',
                    'code' => 404
                ];
            }

            $success = $this->permitModel->deleteById($id);

            return [
                'success' => $success,
                'message' => $success ? 'Permit application cancelled successfully' : 'Failed to cancel permit application',
                'action'  => 'delete',
                'id'      => $id
            ];
        });
    }

    public function search(): void
    {
        $this->requireDepartment('sanitation');
        $this->requireCapability(Permissions::PERMITS_VIEW);

        $query = strtolower($_GET['q'] ?? '');

        $this->handle(function() use ($query) {
            if (empty($query)) {
                return [
                    'success' => false,
                    'message' => 'Search query is required',
                    'code' => 400
                ];
            }

            $rawPermits = $this->permitModel->all();

            $results = array_values(array_filter($rawPermits, function($p) use ($query) {
                return str_contains(strtolower($p['permit_id'] ?? ''), $query) ||
                       str_contains(strtolower($p['applicant'] ?? ''), $query) ||
                       str_contains(strtolower($p['business_type'] ?? ''), $query) ||
                       str_contains(strtolower($p['owner_name'] ?? ''), $query) ||
                       str_contains(strtolower($p['address'] ?? ''), $query);
            }));

            $results = array_map(function ($p) {
                return $this->enrichPermit($p);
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
        $this->requireCapability(Permissions::PERMITS_VIEW);

        $this->handle(function() {
            $stats = $this->permitModel->getStatsSummary();

            return [
                'success' => true,
                'data' => $stats
            ];
        });
    }

    private function prepareDbData(array $data, bool $isUpdate = false): array
    {
        $dbData = [];

        if (isset($data['permit_id'])) {
            $dbData['permit_id'] = trim($data['permit_id']);
        }

        if (isset($data['applicant'])) {
            $dbData['applicant'] = trim($data['applicant']);
        }

        if (isset($data['business_name'])) {
            $dbData['business_name'] = trim($data['business_name']);
        }

        if (isset($data['business_type'])) {
            $dbData['business_type'] = trim($data['business_type']);
        } elseif (!$isUpdate) {
            $dbData['business_type'] = 'Food & Water Establishment';
        }

        if (isset($data['address'])) {
            $dbData['address'] = trim($data['address']);
        }

        if (isset($data['owner_name'])) {
            $dbData['owner_name'] = trim($data['owner_name']);
        }

        if (isset($data['contact'])) {
            $dbData['contact'] = trim($data['contact']);
        }

        if (isset($data['email'])) {
            $dbData['email'] = trim($data['email']);
        }

        if (isset($data['fee'])) {
            $dbData['fee'] = (float)$data['fee'];
        } elseif (!$isUpdate) {
            $dbData['fee'] = 0.00;
        }

        if (isset($data['paid'])) {
            $dbData['paid'] = (bool)$data['paid'];
        }

        if (isset($data['payment_method'])) {
            $dbData['payment_method'] = trim($data['payment_method']);
        }

        if (isset($data['payment_reference'])) {
            $dbData['payment_reference'] = trim($data['payment_reference']);
        }

        if (isset($data['status'])) {
            $status = strtolower(trim($data['status']));
            $validStatuses = ['pending', 'under_review', 'approved', 'completed', 'rejected', 'expired'];
            $dbData['status'] = in_array($status, $validStatuses) ? $status : 'pending';
        } elseif (!$isUpdate) {
            $dbData['status'] = 'pending';
        }

        if (isset($data['inspector_id'])) {
            $dbData['inspector_id'] = (int)$data['inspector_id'];
        }

        if (isset($data['inspection_date'])) {
            $dbData['inspection_date'] = $data['inspection_date'];
        }

        if (isset($data['approved_date'])) {
            $dbData['approved_date'] = $data['approved_date'];
        }

        if (isset($data['expiry_date'])) {
            $dbData['expiry_date'] = $data['expiry_date'];
        }

        if (isset($data['notes'])) {
            $dbData['notes'] = trim($data['notes']);
        }

        // CRITICAL: Add rejection_reason to database array
        if (isset($data['rejection_reason'])) {
            $dbData['rejection_reason'] = trim($data['rejection_reason']);
        }

        $dbData['updated_at'] = date('Y-m-d H:i:sP');

        return CitizenOwnershipHelper::propagateCitizenUserId($dbData, null, $isUpdate);
    }

    private function enrichPermit(array $p): array
    {
        return CitizenOwnershipHelper::attachVerifiedCitizenFlags([
            'id' => (int)($p['id'] ?? 0),
            'permit_id' => $p['permit_id'] ?? '',
            'applicant' => $p['applicant'] ?? '',
            'business_name' => $p['business_name'] ?? '',
            'business_type' => $p['business_type'] ?? '',
            'address' => $p['address'] ?? '',
            'owner_name' => $p['owner_name'] ?? '',
            'contact' => $p['contact'] ?? '',
            'email' => $p['email'] ?? '',
            'fee' => (float)($p['fee'] ?? 0),
            'paid' => (bool)($p['paid'] ?? false),
            'payment_method' => $p['payment_method'] ?? '',
            'payment_reference' => $p['payment_reference'] ?? '',
            'status' => strtolower($p['status'] ?? 'pending'),
            'inspector_id' => (int)($p['inspector_id'] ?? 0),
            'inspection_date' => $p['inspection_date'] ?? null,
            'approved_date' => $p['approved_date'] ?? null,
            'expiry_date' => $p['expiry_date'] ?? null,
            'notes' => $p['notes'] ?? '',
            'rejection_reason' => $p['rejection_reason'] ?? null, // CRITICAL: Include in response
            'created_at' => $p['created_at'] ?? '',
            'updated_at' => $p['updated_at'] ?? ''
        ], $p);
    }

    /**
     * Parse [DOCUMENT REQUIREMENTS RECORD] from permit notes and evaluate readiness.
     * Supports Missing, Received, Verified, and To Follow (plus legacy Pending/Submitted).
     */
    public static function evaluateDocumentReadiness(string $notes): array
    {
        $missing = [];
        $toFollow = [];
        $received = [];
        $verified = [];

        if ($notes !== '' && str_contains($notes, '[DOCUMENT REQUIREMENTS RECORD]')) {
            $lines = preg_split('/\r\n|\r|\n/', $notes) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (preg_match('/^•?\s*\[(MISSING|TO_FOLLOW|TO FOLLOW|PENDING|RECEIVED|VERIFIED|SUBMITTED)\]\s*(.+?)(?::\s*Ref#|$)/i', $trimmed, $m)) {
                    $state = strtoupper(str_replace(' ', '_', trim($m[1])));
                    $docTitle = trim($m[2]);
                    if ($state === 'MISSING') {
                        $missing[] = $docTitle;
                    } elseif ($state === 'TO_FOLLOW' || $state === 'PENDING') {
                        $toFollow[] = $docTitle;
                    } elseif ($state === 'VERIFIED') {
                        $verified[] = $docTitle;
                    } else {
                        $received[] = $docTitle;
                    }
                }
            }
        }

        $ready = empty($missing) && empty($toFollow);

        return [
            'ready'     => $ready,
            'missing'   => $missing,
            'to_follow' => $toFollow,
            'received'  => $received,
            'verified'  => $verified,
        ];
    }

    /**
     * Auto-schedules or updates an inspection in real-time when inspector is assigned or permit moves to Under Review
     */
    private function ensureInspectionScheduled(
        int|string $permitId,
        ?int $inspectorId = null,
        string $notes = '',
        ?string $scheduledDate = null,
        ?string $scheduledTime = null
    ): ?array {
        try {
            require_once __DIR__ . '/../Models/Inspection.php';
            require_once __DIR__ . '/../Models/Employee.php';

            $inspectionModel = new Inspection();
            $allInspections = $inspectionModel->all();

            // Determine inspector ID if not provided based on role_description = 'Inspector'
            if (!$inspectorId) {
                $employeeModel = new Employee();
                $allEmps = $employeeModel->all();
                $sanitationInspectors = array_filter($allEmps, function($e) {
                    $roleDesc = strtolower(trim($e['role_description'] ?? ''));
                    $status = strtolower(trim($e['status'] ?? 'active'));
                    return str_contains($roleDesc, 'inspector') && ($status === '' || $status === 'active');
                });
                $inspectorId = !empty($sanitationInspectors) ? (int)(reset($sanitationInspectors)['id'] ?? 10) : 10;
            }

            if (empty($scheduledDate)) {
                $scheduledDate = date('Y-m-d');
                if ((int)date('H') >= 17) {
                    $scheduledDate = date('Y-m-d', strtotime('+1 day'));
                }
            }

            if (empty($scheduledTime)) {
                $scheduledTime = '09:00:00';
            }

            // Check if there is already an active/scheduled inspection for this permit
            $existing = array_filter($allInspections, function($i) use ($permitId) {
                return (int)($i['permit_id'] ?? 0) === (int)$permitId && ($i['status'] ?? '') === 'scheduled';
            });

            if (!empty($existing)) {
                $target = reset($existing);
                $updateFields = [
                    'inspector_id'   => $inspectorId,
                    'scheduled_date' => $scheduledDate,
                    'scheduled_time' => $scheduledTime,
                    'updated_at'     => date('Y-m-d H:i:sP')
                ];
                if (!empty($notes)) {
                    $updateFields['notes'] = $notes;
                }
                $updated = $inspectionModel->updateById($target['id'], $updateFields);
                return $updated;
            }

            $inspData = [
                'inspection_id' => $inspectionModel->generateInspectionId(),
                'permit_id'     => (int)$permitId,
                'inspector_id'  => (int)$inspectorId,
                'scheduled_date'=> $scheduledDate,
                'scheduled_time'=> $scheduledTime,
                'status'        => 'scheduled',
                'notes'         => !empty($notes) ? $notes : 'Scheduled inspection assigned from permit application.'
            ];

            $created = $inspectionModel->create($inspData);

            if (file_exists(__DIR__ . '/../Models/ActivityLog.php')) {
                require_once __DIR__ . '/../Models/ActivityLog.php';
                try {
                    $logger = new ActivityLog();
                    $code = $inspData['inspection_id'];
                    $logger->log("Scheduled Sanitation Inspection ({$code})", [
                        'module'  => 'Sanitation Permits',
                        'details' => "Permit ID: #{$permitId} | Inspector ID: #{$inspectorId} | Date: {$scheduledDate}",
                        'status'  => 'Success'
                    ]);
                } catch (\Throwable $e) {}
            }

            return $created;
        } catch (\Throwable $e) {
            error_log('Failed to schedule inspection: ' . $e->getMessage());
            return null;
        }
    }
}
