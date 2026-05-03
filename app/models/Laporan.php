<?php
class Laporan
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function all(?string $statusFilter = null, string $search = '', string $tipeFilter = 'all'): array
    {
        $sql = "SELECT l.*, m.nama, m.prodi
                FROM laporan l
                JOIN mahasiswa m ON l.nrp = m.nrp
                WHERE 1=1";
        $params = [];

        if ($statusFilter && $statusFilter !== 'all') {
            $sql .= " AND l.status = ?";
            $params[] = $statusFilter;
        }
        if ($tipeFilter && $tipeFilter !== 'all') {
            $sql .= " AND l.status_ktm = ?";
            $params[] = $tipeFilter;
        }
        if ($search !== '') {
            $sql .= " AND (l.id LIKE ? OR l.nrp LIKE ? OR m.nama LIKE ?)";
            $q = '%' . $search . '%';
            $params[] = $q; $params[] = $q; $params[] = $q;
        }
        $sql .= " ORDER BY l.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(string $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.nama, m.prodi
             FROM laporan l
             JOIN mahasiswa m ON l.nrp = m.nrp
             WHERE l.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByNrp(string $nrp): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.nama, m.prodi
             FROM laporan l
             JOIN mahasiswa m ON l.nrp = m.nrp
             WHERE l.nrp = ?
             ORDER BY l.created_at DESC"
        );
        $stmt->execute([$nrp]);
        return $stmt->fetchAll();
    }

    // Fix #4 (planning): cek laporan aktif — status 'Menunggu Proses' atau 'Dalam Proses' (v1.5 schema)
    // Updated Langkah 4: menggunakan 3-stage status baru
    public function hasActiveRequest(string $nrp): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM laporan WHERE nrp = ? AND status IN ('Menunggu Proses', 'Dalam Proses')"
        );
        $stmt->execute([$nrp]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Fix #7: generate ID per tipe menggunakan SELECT ... FOR UPDATE dalam transaksi
     * Format: H001 (hilang), R001 (rusak), BT001 (belum_tercetak)
     */
    private function generateId(string $statusKtm): string
    {
        $prefix = match($statusKtm) {
            'hilang'             => 'H',
            'rusak'              => 'R',
            'belum_tercetak' => 'BT',
            default              => 'REP',
        };
        $pad = ($prefix === 'REP') ? 3 : 3;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT MAX(CAST(SUBSTRING(id, :off) AS UNSIGNED))
                 FROM laporan WHERE id LIKE :pat FOR UPDATE"
            );
            $stmt->execute([
                ':off' => strlen($prefix) + 1,
                ':pat' => $prefix . '%',
            ]);
            $max   = (int) ($stmt->fetchColumn() ?? 0);
            $newId = $prefix . str_pad((string)($max + 1), $pad, '0', STR_PAD_LEFT);

            return $newId; // transaksi dilanjut di create()
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function create(
        string $nrp,
        string $statusKtm,
        ?string $slpPath,
        int $biayaDisetujui = 0,
        string $email = '',
        string $telepon = ''
    ): string {
        // generateId() sudah membuka transaksi dan FOR UPDATE
        $id = $this->generateId($statusKtm);

        try {
            $hasSlp = ($slpPath !== null) ? 1 : 0;

            $stmt = $this->db->prepare(
                "INSERT INTO laporan (id, nrp, status_ktm, has_slp, slp_url, biaya_disetujui, email, telepon, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Diproses')"
            );
            $stmt->execute([
                $id, $nrp, $statusKtm, $hasSlp, $slpPath,
                $biayaDisetujui,
                $email   ?: null,
                $telepon ?: null,
            ]);

            (new StatusLog())->create($id, 'Diproses', null, null);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $id;
    }

    public function rekap(int $bulan, int $tahun): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.nama, m.prodi
             FROM laporan l
             JOIN mahasiswa m ON l.nrp = m.nrp
             WHERE MONTH(l.created_at) = ? AND YEAR(l.created_at) = ?
             ORDER BY l.created_at ASC"
        );
        $stmt->execute([$bulan, $tahun]);
        return $stmt->fetchAll();
    }

    public function updateStatus(
        string $id,
        string $status,
        ?string $catatan,
        int $adminId
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE laporan SET status = ?, catatan_admin = ? WHERE id = ?"
        );
        $ok = $stmt->execute([$status, $catatan, $id]);

        if ($ok) {
            (new StatusLog())->create($id, $status, $catatan, $adminId);
        }
        return $ok;
    }

    public function countByStatus(): array
    {
        $stmt = $this->db->query(
            "SELECT status, COUNT(*) AS total FROM laporan GROUP BY status"
        );
        $out = ['Diproses' => 0, 'Siap Diambil' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['status']] = (int) $row['total'];
        }
        return $out;
    }
}
