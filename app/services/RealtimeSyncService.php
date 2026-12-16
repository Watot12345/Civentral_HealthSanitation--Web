<?php
// app/services/RealtimeSyncService.php
// Authenticated delta-sync service across all 5 Civentral ERP core modules.
// Detects changes from both staff ERP actions and CitizenApp-HealthSanitation
// Edge Function writes (bypassing anon RLS via authenticated server-side queries).

declare(strict_types=1);

class RealtimeSyncService
{
    /** @var object|null */
    private $db;

    /** @var callable|null */
    private $tableFetcher;

    public function __construct($db = null, ?callable $tableFetcher = null)
    {
        $this->db = $db;
        $this->tableFetcher = $tableFetcher;
    }

    /**
     * Authoritative manifest of the 12 core tables across all 5 ERP departments.
     *
     * @return array<string, array{table: string, department: string, label: string, citizen_linkable: bool}>
     */
    public static function getModuleManifest(): array
    {
        return [
            'appointments' => [
                'table' => 'appointments',
                'department' => 'health_center',
                'label' => 'Appointments',
                'citizen_linkable' => true,
            ],
            'patients' => [
                'table' => 'patients',
                'department' => 'health_center',
                'label' => 'Patients',
                'citizen_linkable' => true,
            ],
            'triage' => [
                'table' => 'triage_assessments',
                'department' => 'health_center',
                'label' => 'Triage Queue',
                'citizen_linkable' => false,
            ],
            'consultations' => [
                'table' => 'consultations',
                'department' => 'health_center',
                'label' => 'Consultations',
                'citizen_linkable' => false,
            ],
            'prescriptions' => [
                'table' => 'prescriptions',
                'department' => 'health_center',
                'label' => 'Prescriptions',
                'citizen_linkable' => false,
            ],
            'immunizations' => [
                'table' => 'immunizations',
                'department' => 'immunization',
                'label' => 'Immunizations',
                'citizen_linkable' => true,
            ],
            'permits' => [
                'table' => 'permits',
                'department' => 'sanitation',
                'label' => 'Sanitary Permits',
                'citizen_linkable' => true,
            ],
            'inspections' => [
                'table' => 'inspections',
                'department' => 'sanitation',
                'label' => 'Inspections',
                'citizen_linkable' => false,
            ],
            'service_requests' => [
                'table' => 'service_requests',
                'department' => 'wastewater',
                'label' => 'Service Requests',
                'citizen_linkable' => true,
            ],
            'maintenance_records' => [
                'table' => 'maintenance_records',
                'department' => 'wastewater',
                'label' => 'Maintenance Records',
                'citizen_linkable' => false,
            ],
            'surveillance_cases' => [
                'table' => 'surveillance_cases',
                'department' => 'surveillance',
                'label' => 'Surveillance Cases',
                'citizen_linkable' => true,
            ],
            'surveillance_alerts' => [
                'table' => 'surveillance_alerts',
                'department' => 'surveillance',
                'label' => 'Surveillance Alerts',
                'citizen_linkable' => false,
            ],
        ];
    }

    /**
     * Resolve which manifest departments the given role/department may observe.
     *
     * @return string[]
     */
    public static function allowedDepartmentsFor(string $role, string $department = ''): array
    {
        $r = strtolower(trim($role));
        $d = strtolower(trim($department));
        $all = ['health_center', 'immunization', 'sanitation', 'wastewater', 'surveillance'];

        if (
            $r === ''
            || str_contains($r, 'admin')
            || str_contains($r, 'director')
            || str_contains($r, 'super')
            || str_contains($r, 'city health officer')
            || str_contains($r, 'executive')
        ) {
            return $all;
        }

        $allowed = [];
        $haystack = $r . ' ' . $d;

        if (preg_match('/health\s*center|doctor|physician|nurse|triage|pharmac|clinic|medical|midwife/', $haystack)) {
            $allowed[] = 'health_center';
        }
        if (preg_match('/immuniz|vaccin|nutrit|maternal|child/', $haystack)) {
            $allowed[] = 'immunization';
        }
        if (preg_match('/sanit|permit|inspect/', $haystack)) {
            $allowed[] = 'sanitation';
        }
        if (preg_match('/wastewater|septic|service\s*provider|desludg|maintenance/', $haystack)) {
            $allowed[] = 'wastewater';
        }
        if (preg_match('/surveill|epidemi|outbreak|disease/', $haystack)) {
            $allowed[] = 'surveillance';
        }

        return empty($allowed) ? $all : array_values(array_unique($allowed));
    }

    /**
     * Return changes strictly newer than `$sinceIso` scoped to the caller's role/department.
     *
     * @param string[]|null $requestedModules
     * @return array<string, mixed>
     */
    public function getDeltaSince(
        string $sinceIso,
        string $role = 'System Administrator',
        string $department = '',
        ?array $requestedModules = null
    ): array {
        $sinceTs = strtotime($sinceIso);
        if ($sinceTs === false) {
            $sinceTs = time() - 60;
        }

        $manifest = self::getModuleManifest();
        $allowedDepts = self::allowedDepartmentsFor($role, $department);
        $changes = [];
        $totalChanges = 0;

        foreach ($manifest as $moduleKey => $meta) {
            if (!in_array($meta['department'], $allowedDepts, true)) {
                continue;
            }
            if ($requestedModules !== null && !empty($requestedModules) && !in_array($moduleKey, $requestedModules, true)) {
                continue;
            }

            $rows = $this->fetchRows($meta['table']);
            $changedCount = 0;
            $citizenAppCount = 0;
            $latestAt = null;

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rowTs = $this->extractRowTimestamp($row);
                if ($rowTs === null || $rowTs <= $sinceTs) {
                    continue;
                }

                $changedCount++;
                if (!empty($row['citizen_user_id'])) {
                    $citizenAppCount++;
                }
                if ($latestAt === null || $rowTs > $latestAt) {
                    $latestAt = $rowTs;
                }
            }

            if ($changedCount > 0) {
                $changes[$moduleKey] = [
                    'module' => $moduleKey,
                    'label' => $meta['label'],
                    'department' => $meta['department'],
                    'count' => $changedCount,
                    'citizen_app_count' => $citizenAppCount,
                    'latest_at' => date('c', (int)$latestAt),
                ];
                $totalChanges += $changedCount;
            }
        }

        return [
            'success' => true,
            'server_time' => date('c'),
            'since' => date('c', $sinceTs),
            'total_changes' => $totalChanges,
            'changes' => $changes,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchRows(string $table): array
    {
        if ($this->tableFetcher !== null) {
            $rows = ($this->tableFetcher)($table);
            return is_array($rows) ? $rows : [];
        }

        try {
            $db = $this->db;
            if ($db === null) {
                if (!class_exists('Database')) {
                    require_once __DIR__ . '/../../config/database.php';
                }
                $db = \Database::getInstance();
            }
            $rows = $db->select($table, [], '*', ['limit' => 50, 'order' => 'id.desc']);
            return is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            error_log("RealtimeSyncService: Failed querying {$table}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractRowTimestamp(array $row): ?int
    {
        $candidates = [
            $row['updated_at'] ?? null,
            $row['created_at'] ?? null,
            $row['date_administered'] ?? null,
        ];
        $maxTs = null;
        foreach ($candidates as $val) {
            if (!is_string($val) || trim($val) === '') {
                continue;
            }
            $ts = strtotime($val);
            if ($ts !== false && ($maxTs === null || $ts > $maxTs)) {
                $maxTs = $ts;
            }
        }
        return $maxTs;
    }
}
