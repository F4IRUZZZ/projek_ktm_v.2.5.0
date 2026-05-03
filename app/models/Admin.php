<?php
class Admin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // ─── Auth ────────────────────────────────────────────────────────────────

    public function findByNip(string $nip): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM admin WHERE nip = ? AND is_active = 1"
        );
        $stmt->execute([$nip]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function verifyLogin(string $nip, string $password): ?array
    {
        $admin = $this->findByNip($nip);
        if (!$admin) return null;

        $ok = password_verify($password, $admin['password_hash']);
        if (!$ok) return null;

        $this->touchLogin((int) $admin['id']);
        return $admin;
    }

    private function touchLogin(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE admin SET last_login_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    // ─── Kelola Akun (Langkah 3b) ────────────────────────────────────────────

    /**
     * Ambil semua akun admin, urutkan super_admin dulu lalu nama.
     */
    public function findAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nip, nama, role, is_active, last_login_at, created_at
             FROM admin
             ORDER BY
               CASE role WHEN 'super_admin' THEN 0 ELSE 1 END,
               nama ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Cari admin by ID (untuk edit/detail).
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, nip, nama, role, is_active, last_login_at, created_at
             FROM admin WHERE id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Buat akun admin baru.
     * @throws PDOException jika NIP duplikat (UNIQUE constraint)
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO admin (nip, nama, role, password_hash, is_active, created_at)
             VALUES (:nip, :nama, :role, :password_hash, 1, NOW())"
        );
        $stmt->execute([
            ':nip'           => $data['nip'],
            ':nama'          => $data['nama'],
            ':role'          => $data['role'],
            ':password_hash' => $data['password_hash'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update nama, role, dan is_active akun admin.
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE admin
             SET nama = :nama, role = :role, is_active = :is_active
             WHERE id = :id"
        );
        $stmt->execute([
            ':nama'      => $data['nama'],
            ':role'      => $data['role'],
            ':is_active' => $data['is_active'],
            ':id'        => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Reset password akun admin (hash sudah disiapkan controller).
     */
    public function resetPassword(int $id, string $hash): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE admin SET password_hash = ? WHERE id = ?"
        );
        $stmt->execute([$hash, $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Toggle is_active (soft-delete).
     */
    public function toggleAktif(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE admin SET is_active = NOT is_active WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Hard-delete akun.
     * Akan gagal (PDOException) jika akun punya FK constraint di batches/bukti_order.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM admin WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Hitung jumlah Super Admin yang aktif.
     * Digunakan untuk proteksi min-1-super-admin.
     */
    public function countActiveSuperAdmin(): int
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) FROM admin WHERE role = 'super_admin' AND is_active = 1"
        );
        return (int) $stmt->fetchColumn();
    }

    /**
     * Cek apakah NIP sudah dipakai akun lain.
     */
    public function nipExists(string $nip, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM admin WHERE nip = ? AND id != ?"
            );
            $stmt->execute([$nip, $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM admin WHERE nip = ?"
            );
            $stmt->execute([$nip]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Ambil daftar admin+super_admin aktif untuk dropdown petugas.
     */
    public function findAllActive(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nip, nama, role FROM admin WHERE is_active = 1 ORDER BY nama ASC"
        );
        return $stmt->fetchAll();
    }
}
