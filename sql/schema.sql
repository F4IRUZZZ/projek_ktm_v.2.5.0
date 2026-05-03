-- =============================================
-- DATABASE: sistem_kehilangan_ktm_its
-- Sistem Pelaporan KTM ITS
-- =============================================
CREATE DATABASE IF NOT EXISTS sistem_kehilangan_ktm_its
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sistem_kehilangan_ktm_its;

-- Drop tables (untuk reset)
DROP TABLE IF EXISTS status_log;
DROP TABLE IF EXISTS laporan;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS prodi_fakultas;

-- ---------------------------------------------
-- 0. PRODI_FAKULTAS (Konfigurasi mapping prodi → fakultas)
-- ---------------------------------------------
CREATE TABLE prodi_fakultas (
  prodi    VARCHAR(100)  NOT NULL PRIMARY KEY,
  fakultas VARCHAR(150)  NOT NULL
) ENGINE=InnoDB;

-- Seed: mapping prodi ke fakultas ITS
INSERT INTO prodi_fakultas (prodi, fakultas) VALUES
  ('Teknik Informatika',                       'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Sistem Informasi',                         'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Elektro',                           'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Komputer',                          'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Mesin',                             'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Teknik Kimia',                             'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Teknik Sipil',                             'Fakultas Teknik Sipil, Perencanaan dan Geografi'),
  ('Arsitektur',                               'Fakultas Teknik Sipil, Perencanaan dan Geografi'),
  ('Desain Produk Industri',                   'Fakultas Desain Kreatif dan Bisnis Digital'),
  ('Teknik Biomedis',                          'Fakultas Teknologi Elektro dan Informatika Cerdas'),
  ('Teknik Industri',                          'Fakultas Teknologi Industri dan Rekayasa Sistem'),
  ('Logistik',                                 'Fakultas Teknologi Industri dan Rekayasa Sistem');

-- ---------------------------------------------
-- 1. MAHASISWA
-- ---------------------------------------------
CREATE TABLE mahasiswa (
  nrp            VARCHAR(10)  NOT NULL PRIMARY KEY,
  nama           VARCHAR(100) NOT NULL,
  prodi          VARCHAR(100) NOT NULL,
  fakultas       VARCHAR(150) NOT NULL DEFAULT '',
  status_aktif   ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif',
  nomor_telepon  VARCHAR(20)  NULL,
  nomor_aktif    VARCHAR(20)  NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mhs_prodi FOREIGN KEY (prodi)
    REFERENCES prodi_fakultas(prodi) ON UPDATE CASCADE,
  INDEX idx_nama (nama)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- 2. ADMIN
-- ---------------------------------------------
CREATE TABLE admin (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nip           CHAR(18)     NOT NULL UNIQUE,  -- NIP pegawai ITS, 18 digit numerik
  nama          VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','super_admin') NOT NULL DEFAULT 'admin',
  is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMP    NULL
) ENGINE=InnoDB;

-- ---------------------------------------------
-- 3. LAPORAN
-- ---------------------------------------------
CREATE TABLE laporan (
  id              VARCHAR(10)  NOT NULL PRIMARY KEY,
  nrp             VARCHAR(10)  NOT NULL,
  status_ktm      ENUM('hilang','rusak','belum_tercetak') NOT NULL,
  has_slp         BOOLEAN      NOT NULL DEFAULT FALSE,
  slp_url         VARCHAR(255) NULL,
  biaya_disetujui TINYINT(1)   NOT NULL DEFAULT 0,
  email           VARCHAR(255) NULL,
  telepon         VARCHAR(20)  NULL,
  status          ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil') NOT NULL DEFAULT 'Menunggu Proses',
  catatan_admin   TEXT         NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_laporan_mhs FOREIGN KEY (nrp)
    REFERENCES mahasiswa(nrp) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_status (status),
  INDEX idx_nrp (nrp),
  INDEX idx_status_ktm (status_ktm)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- 4. STATUS_LOG (audit trail)
-- ---------------------------------------------
CREATE TABLE status_log (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id VARCHAR(10)  NOT NULL,
  status     ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil') NOT NULL,
  catatan    TEXT         NULL,
  admin_id   INT          NULL,
  ip         VARCHAR(45)  NULL,
  user_agent TEXT         NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_laporan FOREIGN KEY (laporan_id)
    REFERENCES laporan(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id)
    REFERENCES admin(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_laporan_id (laporan_id),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- =============================================
-- SEED DATA
-- =============================================

-- Mahasiswa (updated untuk step 4-5)
INSERT INTO mahasiswa (nrp, nama, prodi, fakultas, status_aktif, nomor_telepon, nomor_aktif) VALUES
 ('5025211001', 'Ahmad Rizki Pratama',   'Teknik Informatika', 'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '081234567890', '081234567890'),
 ('5025211002', 'Siti Nurhaliza',        'Sistem Informasi',   'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '082345678901', '082345678901'),
 ('5025211003', 'Budi Santoso',          'Teknik Elektro',     'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '083456789012', '083456789012'),
 ('5025211004', 'Dewi Lestari',          'Teknik Komputer',    'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '084567890123', '084567890123'),
 ('5025211005', 'Eko Prasetyo',          'Teknik Informatika', 'Fakultas Teknologi Elektro dan Informatika Cerdas', 'lulus', '085678901234', '085678901234'),
 ('5025211006', 'Fitri Handayani',       'Sistem Informasi',   'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '086789012345', '086789012345'),
 ('5025211007', 'Gilang Ramadhan',       'Teknik Informatika', 'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '087890123456', '087890123456'),
 ('5025211008', 'Hana Permata',          'Teknik Elektro',     'Fakultas Teknologi Elektro dan Informatika Cerdas', 'aktif', '088901234567', '088901234567');

-- Admin — Dummy Data (development only)
-- Password semua akun: password123
-- Hash: bcrypt $2y$10$ (PHP native) — Fix #6
-- PENTING: Ganti NIP dan hash sebelum deploy ke production
INSERT INTO admin (nip, nama, role, password_hash) VALUES
 -- Super Admin
 ('199003152015041001', 'Yuli Purwanto',   'super_admin',
  '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm'),
 -- Admin biasa
 ('198507202010012002', 'Siti Rahayu',     'admin',
  '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm');

-- Contoh laporan (updated untuk step 4-5)
INSERT INTO laporan (id, nrp, status_ktm, has_slp, slp_url, biaya_disetujui, status) VALUES
 ('H001', '5025211001', 'hilang',         TRUE,  'public/uploads/slp/sample-001.pdf', 1, 'Selesai/Diambil'),
 ('R001', '5025211002', 'rusak',          FALSE, 'public/uploads/ktm/sample-002.jpg',  1, 'Dalam Proses'),
 ('BT001', '5025211004', 'belum_tercetak', FALSE,  NULL,                                0, 'Menunggu Proses');

UPDATE laporan SET catatan_admin =
 'KTM baru sudah selesai dicetak dan siap diambil di Kantor Akademik Gedung Rektorat lt.2'
 WHERE id = 'H001';

INSERT INTO status_log (laporan_id, status, catatan, admin_id, ip, user_agent) VALUES
 ('H001', 'Menunggu Proses', NULL, NULL, NULL, NULL),
 ('H001', 'Selesai/Diambil', 'KTM baru sudah selesai dicetak dan siap diambil di Kantor Akademik Gedung Rektorat lt.2', 1, '127.0.0.1', 'Mozilla/5.0'),
 ('R001', 'Menunggu Proses', NULL, NULL, NULL, NULL),
 ('BT001', 'Menunggu Proses', NULL, NULL, NULL, NULL);