-- =====================================================
-- MIGRATION LANGKAH 5: Step 5 Implementation
-- ALTER status_aktif ke ENUM, tambah kolom fakultas,
-- nomor_telepon, nomor_aktif, dan tambah audit fields
-- =====================================================

-- 1. Migrasi mahasiswa.status_aktif: BOOLEAN → ENUM
-- =====================================================
-- Migrate data sebelum MODIFY:
-- TRUE  → 'aktif'
-- FALSE → 'lulus' (atau 'md' sesuai kebijakan)
UPDATE mahasiswa SET status_aktif = TRUE WHERE status_aktif = 1;
UPDATE mahasiswa SET status_aktif = FALSE WHERE status_aktif = 0;

-- Tambahkan kolom ENUM baru terlebih dahulu
ALTER TABLE mahasiswa
  ADD COLUMN status_aktif_new ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif';

-- Migrate dari boolean lama ke ENUM baru
UPDATE mahasiswa SET status_aktif_new = 'aktif' WHERE status_aktif = 1;
UPDATE mahasiswa SET status_aktif_new = 'lulus' WHERE status_aktif = 0;

-- Drop kolom lama dan rename yang baru
ALTER TABLE mahasiswa
  DROP COLUMN status_aktif,
  CHANGE COLUMN status_aktif_new status_aktif ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif';

-- 2. Tambah kolom fakultas di mahasiswa
-- =====================================================
ALTER TABLE mahasiswa
  ADD COLUMN fakultas VARCHAR(150) NOT NULL DEFAULT '' AFTER prodi;

-- Auto-fill fakultas dari tabel prodi_fakultas untuk data existing
UPDATE mahasiswa m
  JOIN prodi_fakultas pf ON m.prodi = pf.prodi
  SET m.fakultas = pf.fakultas;

-- 3. Tambah kolom nomor_telepon (nomor utama/orang tua)
-- =====================================================
ALTER TABLE mahasiswa
  ADD COLUMN nomor_telepon VARCHAR(20) NULL AFTER status_aktif;

-- 4. Tambah kolom nomor_aktif (HP mahasiswa untuk notifikasi)
-- =====================================================
ALTER TABLE mahasiswa
  ADD COLUMN nomor_aktif VARCHAR(20) NULL AFTER nomor_telepon;

-- 5. Tambah audit fields di status_log (ip + user_agent)
-- =====================================================
ALTER TABLE status_log
  ADD COLUMN ip VARCHAR(45) NULL AFTER admin_id,
  ADD COLUMN user_agent TEXT NULL AFTER ip;

-- =====================================================
-- SELESAI LANGKAH 5
-- =====================================================
