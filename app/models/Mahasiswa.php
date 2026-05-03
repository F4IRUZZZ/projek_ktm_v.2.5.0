<?php
class Mahasiswa
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function findByNrp(string $nrp): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM mahasiswa WHERE nrp = ?");
        $stmt->execute([trim($nrp)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Fix #8: hapus LIMIT 1 — kembalikan SEMUA mahasiswa yang namanya cocok.
     * Controller wajib memeriksa jumlah hasil:
     *   count === 0 → modal warning "tidak ditemukan"
     *   count === 1 → autofill langsung
     *   count  >  1 → tampilkan daftar pilihan (NRP + Nama + Prodi)
     */
    public function findAllByNama(string $nama): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM mahasiswa WHERE nama LIKE ? ORDER BY nama ASC"
        );
        $stmt->execute(['%' . trim($nama) . '%']);
        return $stmt->fetchAll();
    }

    /**
     * Fix #8b: hapus fallback NRP → nama.
     * - Jika NRP diisi: cari NRP saja. Jika tidak ditemukan → return null (STOP).
     * - Jika NRP kosong dan nama diisi: cari nama, kembalikan array semua hasil.
     * - Keduanya kosong: return null.
     *
     * @return array|null  array (hasil pencarian nama) atau single-row array (NRP) atau null
     */
    public function lookup(string $nrp, string $nama = ''): array|null
    {
        if ($nrp !== '') {
            // Pencarian NRP: tidak ada fallback ke nama meski tidak ditemukan
            return $this->findByNrp($nrp);
        }
        if ($nama !== '') {
            return $this->findAllByNama($nama);
        }
        return null;
    }

    public static function isValidNrp(string $nrp): bool
    {
        return (bool) preg_match('/^\d{10}$/', trim($nrp));
    }
}
