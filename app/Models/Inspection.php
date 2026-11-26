<?php
// app/Models/Inspection.php

require_once __DIR__ . '/../../config/database.php';

class Inspection
{
    private Database $db;
    private string $table = 'inspections';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all(array $options = []): array
    {
        if (empty($options['order'])) {
            $options['order'] = 'created_at.desc';
        }
        try {
            return $this->db->select($this->table, [], $options);
        } catch (Throwable $e) {
            error_log('Inspection Model Error (all): ' . $e->getMessage());
            return [];
        }
    }

    public function find(string|int $id): ?array
    {
        try {
            $result = $this->db->select($this->table, ['id' => $id]);
            return !empty($result) ? $result[0] : null;
        } catch (Throwable $e) {
            error_log('Inspection Model Error (find): ' . $e->getMessage());
            return null;
        }
    }

    /**
     * True when the permit already has an inspection in the 'scheduled' state.
     * Used by InspectionPolicy::canSchedule() to prevent double-booking.
     */
    public function hasOpenForPermit(int $permitId): bool
    {
        try {
            $rows = $this->db->select($this->table, ['permit_id' => $permitId, 'status' => 'scheduled']);
            return !empty($rows);
        } catch (Throwable $e) {
            error_log('Inspection Model Error (hasOpenForPermit): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Returns true if the permit has at least one completed inspection marked compliant.
     */
    public function hasPassedInspection(int $permitId): bool
    {
        try {
            $rows = $this->db->select($this->table, ['permit_id' => $permitId]);
            foreach ($rows as $r) {
                $st = strtolower(trim((string)($r['status'] ?? '')));
                $outcome = strtolower(trim((string)($r['overall_status'] ?? '')));
                if ($st === 'completed' && $outcome === 'compliant') {
                    return true;
                }
            }
            return false;
        } catch (Throwable $e) {
            error_log('Inspection Model Error (hasPassedInspection): ' . $e->getMessage());
            return false;
        }
    }

    public function create(array $data): array
    {
        if (empty($data['inspection_id'])) {
            $data['inspection_id'] = $this->generateInspectionId();
        }
        if (empty($data['status'])) {
            $data['status'] = 'scheduled';
        }
        return $this->db->insert($this->table, $data);
    }

    public function updateById(string|int $id, array $data): array
    {
        return $this->db->update($this->table, $data, ['id' => $id]);
    }

    public function deleteById(string|int $id): bool
    {
        try {
            $this->db->delete($this->table, ['id' => $id]);
            return true;
        } catch (Throwable $e) {
            error_log('Inspection Model Error (delete): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate a unique inspection ID
     */
    public function generateInspectionId(): string
    {
        return 'INS-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
    }
}
