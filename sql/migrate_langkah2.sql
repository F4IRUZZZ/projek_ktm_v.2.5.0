-- ============================================================
-- Migrasi Langkah 2: Tambah kolom `role` di tabel `admin`
-- Jalankan SEKALI pada database yang sudah ada (bukan fresh install)
-- Untuk fresh install: gunakan schema.sql yang sudah include kolom ini
-- ============================================================

ALTER TABLE admin
  ADD COLUMN role ENUM('admin','super_admin') NOT NULL DEFAULT 'admin'
  AFTER password_hash;

-- Jadikan akun pertama sebagai super_admin
-- Ganti '000000000000000001' dengan NIP aktual di production
UPDATE admin SET role = 'super_admin' WHERE nip = '000000000000000001';
