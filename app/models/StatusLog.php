<?php
class StatusLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function create(
        string $laporanId,
        string $status,
        ?string $catatan,
        ?int $adminId
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO status_log (laporan_id, status, catatan, admin_id)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$laporanId, $status, $catatan, $adminId]);
        return (int) $this->db->lastInsertId();
    }

    public function findByLaporan(string $laporanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT sl.*, a.nama AS admin_name
             FROM status_log sl
             LEFT JOIN admin a ON sl.admin_id = a.id
             WHERE sl.laporan_id = ?
             ORDER BY sl.created_at DESC"
        );
        $stmt->execute([$laporanId]);
        return $stmt->fetchAll();
    }
}
