-- =====================================================
-- MIGRATION LANGKAH 4: Step 4 Implementation
-- Buat tabel prodi_fakultas, migrate status 3-stage,
-- dan ubah belum_pernah_ambil → belum_tercetak
-- =====================================================

-- 1. Buat tabel prodi_fakultas (mapping prodi → fakultas)
-- =====================================================
CREATE TABLE IF NOT EXISTS prodi_fakultas (
  prodi    VARCHAR(100) NOT NULL PRIMARY KEY,
  fakultas VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- Seed data prodi_fakultas (contoh ITS)
INSERT INTO prodi_fakultas (prodi, fakultas) VALUES
  ('Teknik Informatika',                        'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Sistem Informasi',                          'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Elektro',                            'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Komputer',                           'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Mesin',                              'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Teknik Kimia',                              'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Teknik Sipil',                              'Fakultas Teknik Sipil, Perencanaan dan Geografi'),
  ('Arsitektur',                                'Fakultas Teknik Sipil, Perencanaan dan Geografi'),
  ('Desain Produk Industri',                    'Fakultas Desain Kreatif dan Bisnis Digital'),
  ('Teknik Biomedis',                           'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Industri',                           'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Logistik',                                  'Fakultas Teknologi Industri dan Rekayasa Sistem');

-- 2. Migrasi laporan.status ke 3-stage ENUM
-- =====================================================
-- Tambah nilai ENUM baru (opsional, karena MySQL bisa langsung UPDATE)
-- lalu ubah ENUM ke yang baru

-- Migrate data sebelum MODIFY:
-- 'Diproses'      → 'Menunggu Proses'
-- 'Siap Diambil'  → 'Selesai/Diambil'
UPDATE laporan SET status = 'Menunggu Proses' WHERE status = 'Diproses';
UPDATE laporan SET status = 'Selesai/Diambil' WHERE status = 'Siap Diambil';

-- Modify ENUM di tabel laporan
ALTER TABLE laporan
  MODIFY COLUMN status ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil')
  NOT NULL DEFAULT 'Menunggu Proses';

-- 3. Migrasi status_log.status ke 3-stage ENUM
-- =====================================================
UPDATE status_log SET status = 'Menunggu Proses' WHERE status = 'Diproses';
UPDATE status_log SET status = 'Selesai/Diambil' WHERE status = 'Siap Diambil';

ALTER TABLE status_log
  MODIFY COLUMN status ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil') NOT NULL;

-- 4. Migrasi laporan.status_ktm: belum_pernah_ambil → belum_tercetak
-- =====================================================
-- Perbarui data terlebih dahulu
UPDATE laporan SET status_ktm = 'belum_tercetak' WHERE status_ktm = 'belum_pernah_ambil';

-- Modify ENUM
ALTER TABLE laporan
  MODIFY COLUMN status_ktm ENUM('hilang','rusak','belum_tercetak') NOT NULL;

-- 5. Migrasi ID laporan: BAP → BT (jika ada)
-- =====================================================
-- Note: Seed data belum ada yang BAP, tapi script ini siap untuk produksi jika ada
-- UPDATE laporan SET id = CONCAT('BT', SUBSTRING(id, 4)) WHERE id LIKE 'BAP%';

-- =====================================================
-- SELESAI LANGKAH 4
-- =====================================================
