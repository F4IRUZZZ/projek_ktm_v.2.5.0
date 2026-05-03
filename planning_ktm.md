> **Dokumen Planning Terpadu (v2.5.0)** — Single Source of Truth untuk implementasi v1.5. Seluruh keputusan teknis dan bisnis sudah final kecuali item bertanda TBD.
>
> **Catatan file:** Dokumen ini menggantikan `newest_markdown.md` (v1.5 lama) dan `planning_ktm(unfinished).md`. Hanya file ini yang dijadikan acuan.

---

# 📋 PLANNING TERPADU: Sistem Layanan KTM Pengganti (v1.9.5)

## 📜 Changelog

### v2.4.0 → v2.5.0 *(Langkah 4 & 5 — Prodi_Fakultas + Status 3-Tahap + Mahasiswa ENUM)*
> Langkah 4 dan 5 selesai: Tabel `prodi_fakultas` dibuat dengan mapping lengkap, status laporan diperluas ke 3 tahap (Menunggu Proses → Dalam Proses → Selesai/Diambil), mahasiswa `status_aktif` diperluas ke ENUM 4 nilai, 3 kolom baru ditambah untuk nomor telepon & fakultas.

- **[L4] `sql/schema.sql` — tabel `prodi_fakultas` baru:**
  Tabel konfigurasi mapping `prodi VARCHAR(100)` → `fakultas VARCHAR(150)` PRIMARY KEY. Seed 12 program studi ITS (Teknik Informatika, Sistem Informasi, Teknik Elektro, Teknik Komputer, Teknik Mesin, Teknik Kimia, Teknik Sipil, Arsitektur, Desain Produk Industri, Teknik Biomedis, Teknik Industri, Logistik). Tabel `mahasiswa` mendapat FK `CONSTRAINT fk_mhs_prodi FOREIGN KEY (prodi) REFERENCES prodi_fakultas(prodi)`.
- **[L4] `sql/schema.sql` — migrasi status laporan 2 → 3 tahap:**
  `laporan.status` ENUM berubah: `('Diproses', 'Siap Diambil')` → `('Menunggu Proses', 'Dalam Proses', 'Selesai/Diambil')`. Default tetap `'Menunggu Proses'`. `status_log.status` juga diupdate ENUM. Data migrate: Diproses → Menunggu Proses, Siap Diambil → Selesai/Diambil.
- **[L4] `sql/migrate_langkah4.sql` — file migrasi baru:**
  Script lengkap ALTER TABLE untuk existing DB: CREATE `prodi_fakultas`, UPDATE status 2-stage → 3-stage, UPDATE `belum_pernah_ambil` → `belum_tercetak`, UPDATE ID laporan BAP → BT (jika ada).
- **[L4] `app/models/Laporan.php` — update `hasActiveRequest()`:**
  Berubah dari `WHERE status = 'Diproses'` ke `WHERE status IN ('Menunggu Proses', 'Dalam Proses')`. Comment dokumentasi diperbarui.
- **[L4] Migrasi belum_pernah_ambil → belum_tercetak di seluruh kode:**
  `app/controllers/LaporanController.php` (form submit validation), `app/views/laporan/form.php` (radio button + JS), `app/views/admin/dashboard.php` (filter dropdown), `app/views/admin/rekap.php` (tabel & kalkulasi biaya), `app/controllers/AdminController.php` (CSV & XLSX export), `app/models/Laporan.php` (prefix mapping: `'belum_tercetak' => 'BT'`), `config/helpers.php` (label_status_ktm helper).
- **[L4] Update status 3-tahap di seluruh interface:**
  `app/controllers/AdminController.php::updateStatus()` validation, `app/views/admin/detail.php` (select options, badge color logic: success/warning/info), `app/views/admin/dashboard.php` (filter dropdown).
- **[L5] `sql/schema.sql` — ALTER mahasiswa.status_aktif BOOLEAN → ENUM:**
  `status_aktif` berubah dari `BOOLEAN NOT NULL DEFAULT TRUE` → `ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif'`. Migrate: TRUE → 'aktif', FALSE → 'lulus'.
- **[L5] `sql/schema.sql` — tambah 3 kolom mahasiswa:**
  `fakultas VARCHAR(150) NOT NULL DEFAULT ''` (auto-fill dari `prodi_fakultas`), `nomor_telepon VARCHAR(20) NULL` (nomor utama/orang tua), `nomor_aktif VARCHAR(20) NULL` (HP aktif mahasiswa untuk notifikasi WA). Seed data updated.
- **[L5] `sql/schema.sql` — tambah audit fields status_log:**
  `ip VARCHAR(45) NULL` (IP address admin saat ubah status), `user_agent TEXT NULL` (browser/client info). Default NULL untuk data lama.
- **[L5] `sql/migrate_langkah5.sql` — file migrasi baru:**
  Script lengkap untuk existing DB: ALTER `status_aktif` BOOLEAN → ENUM, add 3 kolom mahasiswa, add 2 audit fields status_log, auto-fill `fakultas` dari JOIN `prodi_fakultas`.
- **[SCHEMA] `sql/schema.sql` — struktur tabel updated:**
  Urutan CREATE TABLE: prodi_fakultas (0) → mahasiswa (1, FK ke prodi_fakultas) → admin (2) → laporan (3, 3-stage status + belum_tercetak) → status_log (4, 3-stage status + ip/user_agent).

### v2.3.0 → v2.4.0 *(Langkah 3 & 3b — Middleware Role + Manajemen Akun Admin)*
> Langkah 3 dan 3b selesai: `require_role()` diimplementasi, SuperAdminController dan seluruh views kelola akun dibangun.

- **[L3] `config/helpers.php` — tambah `require_role()` dan session timeout:**
  Fungsi `require_role(string $role)` baru: mendukung `'admin'` (izinkan admin+super_admin) dan `'super_admin'` (hanya super_admin). Session timeout 30 menit otomatis via konstanta `SESSION_TIMEOUT`. Fungsi `require_admin()` diperbarui dengan cek timeout. Fungsi `label_status_ktm()` diperbarui menambah `'belum_tercetak'`.
- **[L3] `app/middleware/Auth.php` — file dokumentasi middleware baru:**
  Mendokumentasikan titik masuk middleware dan penggunaan `require_role()`.
- **[L3b] `app/models/Admin.php` — tambah method manajemen akun:**
  `findAll()`, `findById()`, `create()`, `update()`, `resetPassword()`, `toggleAktif()`, `delete()`, `countActiveSuperAdmin()`, `nipExists()`, `findAllActive()`.
- **[L3b] `app/controllers/SuperAdminController.php` — controller baru:**
  `index()`, `tambah()`, `tambahSimpan()`, `edit()`, `editSimpan()`, `resetPassword()`, `resetPasswordSimpan()`, `toggleAktif()`, `hapus()`. Semua method dilindungi `require_role('super_admin')`. Proteksi self-delete, self-downgrade, dan min-1-super-admin aktif.
- **[L3b] `app/views/admin/kelola-akun/` — 4 views baru:**
  `index.php` (daftar akun + tombol aksi), `tambah.php` (form tambah akun), `edit.php` (form edit nama/role/status), `reset-password.php` (form reset password dengan konfirmasi).
- **[L3b] `index.php` — 10 route baru ditambahkan:**
  `admin/kelola-akun`, `*/tambah`, `*/tambah/simpan`, `*/edit`, `*/edit/simpan`, `*/reset-password`, `*/reset-password/simpan`, `*/toggle-aktif`, `*/hapus`. Autoloader diperluas ke folder `middleware`.
- **[L3b] `app/views/layouts/header.php` — link "Kelola Akun" di navbar:**
  Ditampilkan hanya jika `$_SESSION['admin_role'] === 'super_admin'`.

### v2.2.0 → v2.3.0 *(Bug #8 View Fix + Search Nama Cek Status + Dummy Data)*
> Perbaikan Bug #8 yang tersisa di view, pencarian nama di cek status, dan dummy data akun admin.

- **[FIX #8] `app/views/laporan/form.php`** — kondisi modal diperketat `!$mhs && empty($kandidat)`. Ditambah tabel kandidat `.table-wrap` + `.data-table` dengan tombol Pilih → `?r=lapor&nrp=...`.
- **[FITUR] `app/views/laporan/cek_status.php`** — form `grid-2` (NRP + Nama), tabel kandidat, tombol Pilih → `?r=cek-status&nrp=...`. Subtitle diupdate.
- **[DATA] `sql/schema.sql`** — dummy data 2 akun: `Yuli Purwanto` (NIP `199003152015041001`, `super_admin`) dan `Siti Rahayu` (NIP `198507202010012002`, `admin`). Password keduanya `password123`.

### v2.1.0 → v2.2.0 *(Langkah 2 — Kolom Role + Home Page Revamp)*
> Langkah 2 selesai: kolom `role` ditambahkan ke tabel `admin`. Home page direvamp agar muat satu layar — hanya satu card centered, tanpa section bawah.

- **[L2] `sql/schema.sql` — tambah kolom `role`:** `ENUM('admin','super_admin') NOT NULL DEFAULT 'admin'` ditambahkan setelah `password_hash`. Seed INSERT diupdate ke 4 kolom: `(nip, nama, role, password_hash)`, akun pertama seeded sebagai `'super_admin'`.
- **[L2] `sql/migrate_langkah2.sql` — file migrasi baru:** `ALTER TABLE admin ADD COLUMN role ...` + `UPDATE admin SET role = 'super_admin' WHERE nip = '...'`. Dijalankan sekali untuk DB yang sudah ada.
- **[UX] `app/views/home/index.php` — revamp halaman beranda:** Hapus h1 hero, hapus hero-sub, hapus icon-box, hapus card Admin Akademik, hapus section "Alur Pelaporan" dan section info-box. Satu card centered `.card-single` dengan tombol lapor. Seluruh konten muat dalam satu layar tanpa scroll.
- **[CSS] `public/css/style.css` — tambah `.hero-single`, `.card-single`, `.btn-lg`:** `.hero-single` pakai `min-height: calc(100vh - 72px)` + flexbox center. `.card-single` max-width 460px, padding ditingkatkan.

### v2.0.0 → v2.1.0 *(Langkah 1 — Login NIP)*
> Langkah 1 selesai: seluruh referensi `username` diganti ke `nip CHAR(18)`.

- **[L1] `sql/schema.sql`** — `username VARCHAR(50)` → `nip CHAR(18) NOT NULL UNIQUE`. Seed diupdate.
- **[L1] `app/models/Admin.php`** — `findByUsername()` → `findByNip()`, query diupdate.
- **[L1] `app/controllers/AuthController.php`** — `$_POST['nip']`, validasi `preg_match('/^[0-9]{18}$/')`, `$_SESSION['admin_nip']` ditambahkan.
- **[L1] `app/views/admin/login.php`** — Label → NIP, `name="nip"`, placeholder `"Masukkan NIP admin/superadmin"`, `maxlength="18"`, `pattern="[0-9]{18}"`, `inputmode="numeric"`.

### v2.1.0 → v2.2.0 *(Langkah 2 — Kolom Role + Home Page Revamp)*
> Langkah 2 selesai: kolom `role` ditambahkan ke tabel `admin`. Home page direvamp agar muat satu layar.

- **[L2] `sql/schema.sql`** — `role ENUM('admin','super_admin') NOT NULL DEFAULT 'admin'` ditambahkan setelah `password_hash`. Seed diupdate ke 4 kolom, akun pertama seeded sebagai `'super_admin'`.
- **[L2] `sql/migrate_langkah2.sql`** — file migrasi baru: `ALTER TABLE` + `UPDATE SET role = 'super_admin'`. Untuk DB yang sudah ada.
- **[UX] `app/views/home/index.php`** — hapus h1/subtitle/ikon/Admin card/section bawah. Satu card `.card-single` centered, muat satu layar penuh.
- **[CSS] `public/css/style.css`** — tambah `.hero-single` (`min-height: calc(100vh - 72px)`, flexbox center), `.card-single` (max-width 460px), `.btn-lg`.

### v2.0.0 → v2.1.0 *(Langkah 1 — Login NIP)*
> Langkah 1 selesai: seluruh referensi `username` diganti ke `nip CHAR(18)`.

- **[L1] `sql/schema.sql`** — `username VARCHAR(50)` → `nip CHAR(18) NOT NULL UNIQUE`.
- **[L1] `app/models/Admin.php`** — `findByUsername()` → `findByNip()`.
- **[L1] `app/controllers/AuthController.php`** — `$_POST['nip']`, validasi regex, `$_SESSION['admin_nip']`.
- **[L1] `app/views/admin/login.php`** — label NIP, `name="nip"`, placeholder, maxlength/pattern/inputmode.

### v1.9.5 → v2.0.0 *(Bug Fix Release)*
> Semua 13 bug wajib + 2 bug tambahan (#14*, #8b) selesai diimplementasi. Kode siap untuk Langkah 1 implementasi v1.5.

- **[FIX #2] `config/database.php` — kredensial dipindah ke `.env`:** Hapus semua `const HOST/USER/PASS`. Baca via `parse_ini_file(__DIR__ . '/.env')`. Tambah `config/.env` (git-ignored) dan `config/.env.example` (template kosong, di-commit).
- **[FIX #3] `config/database.php` — hapus `die()` yang expose error DB:** Ganti `die(... $e->getMessage())` dengan `error_log()` ke server + `exit()` dengan pesan generik.
- **[FIX #4] `index.php` — session hardening aktif:** Tambah `session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>true])` + `ini_set('session.use_strict_mode','1')` sebelum `session_start()`.
- **[FIX #5] `AuthController::logout()` — cookie PHPSESSID dihapus saat logout:** Tambah `setcookie(session_name(), '', time()-3600, ...)` sebelum `session_destroy()`.
- **[FIX #6] `sql/schema.sql` — seed hash admin diganti ke prefix `$2y$`:** Hash `$2b$10$...` (Node.js) diganti ke `$2y$10$...` (PHP native). Ditambahkan catatan wajib untuk regenerate hash di server produksi.
- **[FIX #7] `app/models/Laporan.php` — LOCK TABLES diganti `SELECT ... FOR UPDATE`:** Implementasi `generateId()` private method dengan `beginTransaction()` + `FOR UPDATE` + `commit()/rollBack()`. Format ID per tipe: H/R/REP (siap migrasi ke BT di Langkah 12).
- **[FIX #8] `app/models/Mahasiswa.php` — `findByNama()` tanpa `LIMIT 1`:** Rename ke `findAllByNama()`, kembalikan semua hasil. `LaporanController::form()` diupdate: 0 hasil → warning, 1 → autofill, >1 → `$kandidat` dikirim ke view.
- **[FIX #8b] `app/models/Mahasiswa.php` — `lookup()` tanpa fallback NRP → nama:** Jika NRP diisi tapi tidak ditemukan → langsung `return null`, tidak ada pencarian nama.
- **[FIX #9] `AuthController::login()` — tambah `session_regenerate_id(true)`:** Dipanggil setelah `verifyLogin()` berhasil, sebelum set `$_SESSION`. Cegah session fixation attack.
- **[FIX #10] `LaporanController::submit()` — validasi format email:** Tambah `filter_var($email, FILTER_VALIDATE_EMAIL)` setelah trim. Email tidak valid → flash error + redirect.
- **[FIX #12] `app/views/layouts/header.php` — path CSS & logo pakai `base_url()`:** Ganti `/projek_ktm/public/css/style.css` → `<?= base_url('public/css/style.css') ?>` dan sama untuk logo ITS.
- **[FIX #13] `app/views/laporan/form.php` — label telepon terasosiasi dengan input:** Tambah `id="telepon"` pada input, `for="telepon"` pada label.
- **[FIX #14*] `.htaccess` — security headers & blokir direktori sensitif:** Tambah `RewriteRule` untuk blokir `config/`, `app/`, `sql/`, ekstensi `.env/.sql/.md/.log`. Tambah `mod_headers` dengan `X-Content-Type-Options`, `X-Frame-Options`, `X-XSS-Protection`, `Referrer-Policy`, `Permissions-Policy`.
- **[BARU] `public/uploads/.htaccess`:** File baru — `Deny from all` memblokir akses langsung ke folder uploads.
- **[UPDATE] Langkah 0 selesai:** Semua 15 item bug fix (13 wajib + #8b + #14*) sudah diimplementasi. Tim dapat lanjut ke Langkah 1 (ganti `username` → `nip CHAR(18)`).


### v1.9.4 → v1.9.5
- **[BUG #11] `htaccess` bukan `.htaccess`:** File `.htaccess` di root proyek bernama `htaccess` (tanpa titik). Apache tidak membacanya — routing `?r=` tidak berjalan, semua proteksi direktori tidak aktif. Harus di-rename sebelum apapun dijalankan.
- **[BUG #12] `header.php` — path CSS dan logo hardcoded `/projek_ktm/`:** `href="/projek_ktm/public/css/style.css"` dan `src="/projek_ktm/public/images/Badge_ITS.png"` akan broken jika project dipindah folder atau di-deploy di root. Ganti ke `base_url()`.
- **[BUG #13] `form.php` — label `Nomor Telepon Aktif` tidak membungkus input:** `<label>` dan `<input type="tel">` terpisah, tidak terasosiasi. Klik label tidak fokus ke field. Ganti ke label yang membungkus input atau tambahkan atribut `for`/`id`.
- **[UPDATE] Kriteria Production-Ready:** Ditambahkan 3 item baru (#11, #12, #13).
- **[UPDATE] Bug Fixes Wajib:** Total dari 10 menjadi 13 item.

### v1.9.3 → v1.9.4
- **[RENAME] `belum_pernah_ambil` → `belum_tercetak`:** Perubahan terminologi di seluruh dokumen — ENUM schema, label UI, kode, alur bisnis, kriteria. Ditambahkan Migration Note H.
- **[RENAME] `BAP`/`BAP001` → `BT`/`BT001`:** Format ID laporan tipe `belum_tercetak` diubah dari `BAP` menjadi `BT`.
- **[REVISI] KTM Sementara — redesign sebagai Surat Keterangan A4:** Keputusan final: kartu landscape dibatalkan, diganti "Surat Keterangan KTM Pengganti Sementara" format A4 portrait HTML+CSS. Dicetak oleh Admin dari panel (`?r=admin/ktm-sementara&id=`). Petugas dipilih manual dari dropdown. Role akses diubah dari Publik → Admin + Super Admin.
- **[KOREKSI] Changelog v1.9.3:** Entry "[HAPUS] Surat Keterangan KTM Pengganti Sementara" dikoreksi — yang dihapus adalah versi FPDI/PDF (terlalu rumit). Versi HTML+CSS A4 kini diadopsi sebagai redesign KTM Sementara.

### v1.9.2 → v1.9.3
- **[FINAL] Bukti Order Layanan KTM:** Dipindah dari TBD ke spesifikasi final. Dua keputusan terkonfirmasi: (1) dicetak saat mahasiswa submit — status `Menunggu Proses`, (2) berlaku untuk ke-3 tipe termasuk `Belum Tercetak` tanpa keterangan biaya. Ditambahkan ke Alur Bisnis, Fitur, Schema (`bukti_order`), Implementation Steps, dan Kriteria Production-Ready.
- **[HAPUS] Surat Keterangan KTM versi FPDI/PDF:** Dihapus dari planning — terlalu rumit karena butuh library berat. *(Catatan: versi HTML+CSS A4 diadopsi di v1.9.4 sebagai redesign KTM Sementara.)*

### v1.9.1 → v1.9.2
- **[TBD BARU] Bukti Order Layanan KTM:** Ditambahkan ke Item TBD. Keputusan final yang sudah dicatat: ID format `PO-KTM-XXXX` terpisah dari ID laporan, layout dua kolom (Mahasiswa + Petugas) dalam satu halaman cetak, wajib dibawa saat ambil KTM baru, Petugas dipilih manual dari dropdown. Masih menunggu keputusan: kapan dokumen bisa dicetak, dan apakah berlaku untuk tipe `Belum Pernah Ambil`.

### v1.9 → v1.9.1
- **[BUG #8] `findByNama()` — nama duplikat:** Metode `LIMIT 1` akan selalu mengembalikan mahasiswa pertama di DB, bukan yang dimaksud. Fix: kembalikan semua hasil, UI menampilkan daftar pilihan. Tambah keputusan desain UX di Alur Bisnis.
- **[BUG #8b] `lookup()` fallback NRP → nama:** Jika NRP diisi tapi tidak ditemukan, sistem fall-through ke pencarian nama — bisa mengembalikan mahasiswa lain. Fix: jika NRP diisi tapi tidak ditemukan, langsung tampilkan modal warning tanpa fallback ke nama.
- **[BUG #9] `session_regenerate_id()` tidak dipanggil saat login:** Disebutkan di tabel keamanan & kriteria, tetapi tidak ada di daftar Bug Fixes dan tidak ada di kode aktual `AuthController::login()`. Ditambahkan ke Bug Fixes sebagai item eksplisit.
- **[BUG #10] Tidak ada validasi format email saat submit laporan:** `$_POST['email']` hanya di-trim, tidak divalidasi. Email tidak valid masuk DB dan akan menyebabkan notifikasi gagal di v1.5. Ditambahkan ke Bug Fixes.
- **[KEPUTUSAN] Status transition guard:** Ditambahkan aturan eksplisit — transisi status hanya boleh maju, tidak boleh mundur. Admin tidak dapat menurunkan status kecuali Super Admin dengan alasan yang dicatat.
- **[UPDATE] Urutan Implementasi Step 0:** Diperbarui dari #1–7 menjadi #1–10.
- **[UPDATE] Kriteria Production-Ready:** Ditambahkan 4 item baru.

### v1.8 → v1.9
- **[BARU] Data Mahasiswa diperluas:** Tambah kolom `fakultas VARCHAR(100)`, `nomor_telepon VARCHAR(20)` (nomor utama/orang tua), `nomor_aktif VARCHAR(20)` (nomor HP aktif mahasiswa)
- **[BARU] Tabel `prodi_fakultas`:** Config pemetaan prodi → fakultas untuk autocomplete & validasi saat import CSV. Kolom `fakultas` di `mahasiswa` tetap disimpan langsung (bukan JOIN) untuk kemudahan query
- **[BARU] Retensi Laporan Keuangan:** Data per batch **hanya dihapus 1 tahun setelah di-export**. Jika belum pernah di-export, data tidak boleh dihapus sama sekali. Ditambahkan kolom `exported_at` dan `export_count` di tabel `batches`
- **[BARU] Manajemen Akun Admin (Super Admin only):** Lihat daftar, tambah, edit (nama/role/status), reset password, nonaktifkan/aktifkan, hapus (dengan proteksi FK)
- **[REVISI] Konvensi route Super Admin:** Semua route Super Admin menggunakan namespace `?r=admin/*` yang dilindungi `require_role('super_admin')` di dalam controller — tidak ada namespace `superadmin/*` terpisah
- **[REVISI] "Kelola akun admin"** dipindah ke Super Admin only di tabel fitur
- **[FIX] Penutup dokumen:** Diperbaiki dari "v1.8" menjadi "v1.9"
- **[FIX] Konsolidasi:** Dokumen ini menggantikan `newest_markdown.md` lama (v1.5) dan `planning_ktm(unfinished).md`

### v1.7 → v1.8
- Login Admin/Super Admin via NIP 18 digit numerik
- Format ID laporan per tipe: H001 / R001 / BAP001
- Bug #7: LOCK TABLES diganti `SELECT ... FOR UPDATE` dalam transaksi
- Biaya cetak 4 tier (Rp40k/50k/60k/75k), Super Admin pilih per batch
- Laporan keuangan: pemasukan = Rp50k tetap, pengeluaran = biaya produksi + BBM, margin bisa negatif
- Dua jenis export dibedakan: Rekap Laporan vs Laporan Keuangan

### v1.6 → v1.7
- Role Admin direvisi (akses penuh kecuali laporan keuangan)
- Laporan keuangan periodik lengkap + margin
- `status_aktif` mahasiswa → ENUM 4 nilai
- `.env`, file serving, `.htaccess`, brute force Required

### v1.5 → v1.6
- Nama kolom diselaraskan dengan kode aktual
- Bug Fixes Wajib (7 item), migration notes eksplisit
- KTM Sementara untuk semua 3 tipe

---

## 🎯 Tujuan & Lingkup

Sistem pelaporan dan pelacakan penggantian KTM berbasis web untuk mahasiswa kampus ITS. Fokus pada: validasi NRP tanpa login mahasiswa, pemilihan tipe penggantian, batch processing biaya internal, tracking status 3 tahap, laporan keuangan periodik, dan standar production-ready deployment.

**Judul Webapp:** `Sistem Layanan KTM Pengganti`
**Stack:** PHP 8 + MySQL/MariaDB (PDO) + Vanilla JS — tanpa framework
**Pola:** MVC native, front controller `?r=` routing
**Standar:** Production-ready deployment

---

## 👥 Peran Pengguna & Akses

| Role | Login | Akses |
|------|-------|-------|
| **Mahasiswa (Publik)** | Tanpa login | Input NRP → auto-fill → pilih tipe → upload/setujui biaya → submit → akses KTM Sementara → tracking status |
| **Admin** | NIP + Password | Semua fitur operasional: dashboard, verifikasi, update status, batch processing, rekap laporan (export CSV/XLSX), import CSV mahasiswa. **Tidak dapat** mengakses laporan keuangan atau manajemen akun |
| **Super Admin** | NIP + Password | Semua akses Admin **ditambah**: laporan keuangan (periodik, margin, export), menentukan tier biaya cetak per batch, **manajemen akun admin** (tambah/edit/reset password/nonaktifkan/hapus) |

> **Catatan implementasi:** Kode aktual v1.4 menggunakan `username`. Kolom ini diganti `nip CHAR(18)`. `$_SESSION['admin_id']` dipertahankan, tambahkan `$_SESSION['admin_nip']` untuk display UI.

---

## 🔄 Alur Bisnis & Status (Final)

```
1. Mahasiswa input NRP (atau Nama sebagai alternatif)
   └─ Jika input NRP:
      ✅ Ditemukan → lanjut ke validasi status
      ❌ Tidak ditemukan → tampilkan modal warning. STOP. Tidak ada fallback ke pencarian nama.
   └─ Jika input Nama (NRP kosong):
      → Sistem cari semua mahasiswa yang namanya cocok (LIKE, tanpa LIMIT 1)
      → Jika 1 hasil → auto-fill langsung
      → Jika >1 hasil → tampilkan daftar pilihan (NRP + Nama + Prodi), mahasiswa pilih satu
      → Jika 0 hasil → modal warning "Nama tidak ditemukan"
   └─ Validasi status setelah mahasiswa teridentifikasi:
      ✅ aktif & cuti → boleh lanjut
      ❌ lulus & md   → ditolak, tampilkan pesan informatif

2. Auto-fill: Nama, Prodi, Fakultas, Status
   └─ NRP tidak ditemukan → modal warning

3. Pilih jenis penggantian:
   🟦 Hilang        → ID: H001, H002, ...
                      Wajib upload SLP (.jpg/.png/.pdf, max 2MB)
                      + Setuju biaya pengganti Rp50.000
   🟥 Rusak         → ID: R001, R002, ...
                      Wajib upload Foto Kerusakan (.jpg/.png, max 2MB)
                      + Setuju biaya pengganti Rp50.000
   🟨 Belum Tercetak → ID: BT001, BT002, ...
                       Tanpa upload, tanpa biaya

4. Submit → Status awal: [Menunggu Proses]
   └─ 1 NRP hanya boleh punya 1 request aktif
      (status 'Menunggu Proses' ATAU 'Dalam Proses')
   └─ Admin dapat mencetak **Bukti Order** (`PO-KTM-XXXX`) langsung dari halaman detail laporan
      - Berlaku untuk ke-3 tipe
      - Tipe Hilang/Rusak → tampilkan biaya Rp50.000
      - Tipe Belum Tercetak → tanpa keterangan biaya
      - Petugas dipilih manual dari dropdown daftar admin/super_admin aktif
      - Mahasiswa **wajib membawa Bukti Order** saat ambil KTM baru di loket

5. Admin mencetak **Surat Keterangan KTM Pengganti Sementara** dari panel (berlaku ke-3 tipe)
   └─ Format: A4 portrait, HTML+CSS + @media print, dicetak admin dari `?r=admin/ktm-sementara&id=`
   └─ Petugas dipilih manual dari dropdown daftar admin/super_admin aktif
   └─ Konten surat:
      - Judul: "SURAT KETERANGAN KTM PENGGANTI SEMENTARA"
      - Identitas: Nama, NRP, Prodi mahasiswa (auto-fill dari data laporan)
      - Kalimat jenis: "...karena KTM sebelumnya hilang / rusak / belum tercetak"
        (menyesuaikan jenis penggantian laporan)
      - Kalimat penutup standar
      - Kota, tanggal cetak, nama & NIP petugas terpilih

6. Admin/Super Admin → Batch Processing:
   ├─ Filter laporan [Menunggu Proses] berdasarkan tgl_selesai_produksi
   ├─ [Super Admin] Pilih tier biaya cetak: Rp40.000 / Rp50.000 / Rp60.000 / Rp75.000
   │  └─ Default: Rp50.000
   ├─ Input: biaya_produksi (total biaya cetak batch ini, Rp)
   ├─ Input: BBM berangkat (Rp), BBM pulang (Rp)
   ├─ Upload: bukti produksi (.jpg/.png/.pdf, wajib)
   ├─ Upload: struk BBM berangkat (.jpg/.png, wajib jika > Rp50.000)
   ├─ Upload: struk BBM pulang (.jpg/.png, wajib jika > Rp50.000)
   └─ Klik "Proses Batch"
      → Status semua laporan dalam batch: [Dalam Proses]
      → Trigger notifikasi Email/WA ke mahasiswa

7. KTM fisik selesai → Admin/Super Admin update status: [Selesai/Diambil]
   └─ **Aturan transisi status (berlaku untuk semua role):**
      - Transisi hanya boleh MAJU: Menunggu Proses → Dalam Proses → Selesai/Diambil
      - Admin TIDAK DAPAT menurunkan status (misal: Dalam Proses → Menunggu Proses)
      - Super Admin DAPAT menurunkan status satu tahap jika ada kesalahan, dengan catatan wajib diisi
      - Setiap perubahan status (naik maupun turun) dicatat di `status_log` dengan `ip` + `user_agent`

8. Mahasiswa ambil KTM di loket → Alur selesai
```

---

## 💰 Struktur Laporan Keuangan (Super Admin Only)

### Komponen per Batch

| Item | Kategori | Sumber Data | Keterangan |
|------|----------|-------------|------------|
| Biaya Persetujuan | **Pemasukan** | `COUNT(laporan WHERE biaya_disetujui=1) × Rp50.000` | Dibayar mahasiswa tipe hilang/rusak. Nominal tetap Rp50.000 |
| Biaya Produksi | **Pengeluaran** | `batches.biaya_produksi` | Total biaya cetak KTM untuk batch ini |
| BBM Berangkat | **Pengeluaran** | `batches.bbm_pergi` | Biaya transportasi ke tempat produksi |
| BBM Pulang | **Pengeluaran** | `batches.bbm_pulang` | Biaya transportasi kembali |
| **Margin** | **Hasil** | `Pemasukan − (Biaya Produksi + BBM Berangkat + BBM Pulang)` | Nilai negatif = rugi |

> **Catatan tier biaya cetak:** Tier dipilih Super Admin sebagai acuan. Pemasukan mahasiswa tetap **selalu Rp50.000** tidak terpengaruh tier.

### Periode Laporan

| Periode | Isi |
|---------|-----|
| **Bulanan** | Total pemasukan, total pengeluaran, margin, saldo akhir bulan |
| **Semester** | Akumulasi 6 bulan — saldo awal + total margin = saldo akhir semester |
| **Tahunan** | Akumulasi 12 bulan — saldo awal + total margin = saldo akhir tahun |

### Kebijakan Retensi Data Laporan Keuangan

- Data batch (beserta file bukti produksi dan struk BBM) **tidak boleh dihapus** sebelum pernah di-export
- Data batch **baru boleh dihapus 1 tahun setelah tanggal export pertama** (`exported_at + 1 tahun`)
- Jika batch di-export lebih dari sekali, hitungan 1 tahun tetap dari **export pertama**
- Implementasi: kolom `exported_at DATETIME NULL` dan `export_count TINYINT DEFAULT 0` di tabel `batches`. Tombol "Hapus" di UI hanya aktif jika `exported_at IS NOT NULL AND exported_at < NOW() - INTERVAL 1 YEAR`

---

## 👤 Manajemen Akun Admin (Super Admin Only)

Route: `?r=admin/kelola-akun` — dilindungi `require_role('super_admin')`.

### Operasi yang Tersedia

| Operasi | Route | Keterangan |
|---------|-------|------------|
| Lihat daftar | `?r=admin/kelola-akun` | Tabel: NIP, nama, role, status aktif, last_login_at |
| Tambah akun | `?r=admin/kelola-akun/tambah` | Input: NIP (18 digit), nama, role, password |
| Edit akun | `?r=admin/kelola-akun/edit&id=` | Ubah: nama, role, is_active. **NIP tidak bisa diubah** |
| Reset password | `?r=admin/kelola-akun/reset-password&id=` | Input + konfirmasi password baru, di-hash sebelum simpan |
| Toggle aktif | `?r=admin/kelola-akun/toggle-aktif&id=` | Soft delete — ubah `is_active` tanpa hapus data |
| Hapus | `?r=admin/kelola-akun/hapus&id=` | Hard delete — gagal dengan pesan jika masih punya `batches` atau `bukti_order` (`ON DELETE RESTRICT`). Arahkan ke nonaktifkan sebagai alternatif |

### Aturan Keamanan

- Super Admin **tidak bisa hapus, nonaktifkan, atau downgrade role akunnya sendiri** — cek `$_SESSION['admin_id'] !== $targetId`
- Harus ada **minimal 1 Super Admin aktif** sepanjang waktu — validasi sebelum setiap operasi yang mengurangi jumlah Super Admin aktif
- Hapus akun dengan batch atau bukti_order → **gagal, arahkan ke nonaktifkan** sebagai alternatif
- Password tidak pernah ditampilkan, hanya bisa di-reset
- Semua operasi dicatat di `status_log` dengan `catatan` berisi keterangan aksi

### Validasi Form

| Field | Aturan |
|-------|--------|
| NIP | 18 digit numerik, `REGEXP '^[0-9]{18}$'`, cek duplikasi sebelum INSERT |
| Nama | Tidak kosong, max 100 karakter |
| Role | Harus `admin` atau `super_admin` |
| Password (tambah) | Min 8 karakter, di-hash via `password_hash()` |
| Password (reset) | Min 8 karakter, wajib konfirmasi ulang |

---

## 🗄️ Database Schema

> **Legenda notasi:**
> - `[+]` = kolom **baru**, belum ada → perlu `ALTER TABLE ... ADD COLUMN`
> - `[~]` = kolom **sudah ada**, perlu diubah → perlu `ALTER TABLE ... MODIFY COLUMN`
> - *(tanpa notasi)* = sudah ada di kode aktual, tidak perlu disentuh

```sql
-- ============================================================
-- prodi_fakultas (baru — mapping prodi → fakultas untuk ITS)
-- ============================================================
-- Tabel konfigurasi, tidak berelasi FK ke mahasiswa.
-- Digunakan untuk: autocomplete input prodi, validasi saat
-- import CSV, dan lookup tampilan di UI.
-- Jika prodi pindah fakultas, update tabel ini saja.
prodi           VARCHAR(100)    PRIMARY KEY
fakultas        VARCHAR(150)    NOT NULL

-- Contoh seed:
-- ('Teknik Informatika',      'Fakultas Teknologi Elektro dan Informatika Cerdas'),
-- ('Sistem Informasi',        'Fakultas Teknologi Elektro dan Informatika Cerdas'),
-- ('Teknik Elektro',          'Fakultas Teknologi Elektro dan Informatika Cerdas'),
-- ('Teknik Komputer',         'Fakultas Teknologi Elektro dan Informatika Cerdas'),
-- ('Teknik Mesin',            'Fakultas Teknologi Industri dan Rekayasa Sistem'),
-- ('Teknik Kimia',            'Fakultas Teknologi Industri dan Rekayasa Sistem'),
-- ('Teknik Sipil',            'Fakultas Teknik Sipil, Perencanaan dan Geo'),
-- ('Arsitektur',              'Fakultas Teknik Sipil, Perencanaan dan Geo'),
-- ('Desain Produk Industri',  'Fakultas Desain Kreatif dan Bisnis Digital'),
-- ... (lengkapi saat implementasi)

-- ============================================================
-- mahasiswa (ALTER: ubah status_aktif ke ENUM, tambah kolom baru)
-- ============================================================
nrp             VARCHAR(10)     PRIMARY KEY
nama            VARCHAR(100)    NOT NULL
prodi           VARCHAR(100)    NOT NULL    -- nilai harus ada di prodi_fakultas.prodi
[+] fakultas    VARCHAR(150)    NOT NULL    -- disimpan langsung (bukan JOIN) untuk kemudahan query
                                            -- diisi otomatis dari prodi_fakultas saat import CSV,
                                            -- atau input manual saat tambah satu per satu
[+] nomor_telepon VARCHAR(20)   NULL        -- nomor utama / nomor orang tua
[+] nomor_aktif   VARCHAR(20)   NULL        -- nomor HP aktif mahasiswa (untuk notifikasi WA)
[~] status_aktif  ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif'
                  -- aktif & cuti → boleh menggunakan layanan
                  -- lulus & md   → ditolak di halaman awal
created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP

-- ============================================================
-- admin (ALTER: ganti username → nip, tambah role)
-- ============================================================
id              INT             AUTO_INCREMENT PRIMARY KEY
[~] nip         CHAR(18)        NOT NULL UNIQUE
                -- Sebelumnya: username VARCHAR(50)
                -- NIP pegawai ITS, 18 digit numerik
                -- Validasi REGEXP '^[0-9]{18}$' di PHP sebelum INSERT/query
nama            VARCHAR(100)    NOT NULL
password_hash   VARCHAR(255)    NOT NULL    -- password_hash() PHP → prefix $2y$
is_active       BOOLEAN         NOT NULL DEFAULT TRUE
[+] role        ENUM('admin','super_admin') NOT NULL DEFAULT 'admin'
created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
last_login_at   TIMESTAMP       NULL

-- ============================================================
-- laporan (ALTER: tambah email/telepon, ubah status ENUM)
-- ============================================================
id              VARCHAR(10)     NOT NULL PRIMARY KEY
                -- Format per tipe:
                -- Hilang        → H001, H002, ... H999
                -- Rusak         → R001, R002, ... R999
                -- Belum Tercetak → BT001, BT002, ... BT999
                -- Generate via SELECT MAX() FOR UPDATE dalam transaksi (lihat Bug #7)
nrp             VARCHAR(10)     NOT NULL REFERENCES mahasiswa(nrp)
status_ktm      ENUM('hilang','rusak','belum_tercetak') NOT NULL
has_slp         BOOLEAN         NOT NULL DEFAULT FALSE
slp_url         VARCHAR(255)    NULL        -- path: uploads/{slp|ktm}/filename
biaya_disetujui TINYINT(1)      NOT NULL DEFAULT 0
                -- 1 = setuju Rp50.000 (nominal tetap)
                -- 0 = tidak berlaku (tipe belum_tercetak)
[+] email       VARCHAR(255)    NULL        -- WAJIB: kode sudah INSERT, schema belum ada
[+] telepon     VARCHAR(20)     NULL        -- WAJIB: kode sudah INSERT, schema belum ada
[~] status      ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil')
                NOT NULL DEFAULT 'Menunggu Proses'
catatan_admin   TEXT            NULL
created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

-- ============================================================
-- status_log (ALTER: sesuaikan ENUM, tambah ip/user_agent)
-- ============================================================
id              INT             AUTO_INCREMENT PRIMARY KEY
laporan_id      VARCHAR(10)     NOT NULL REFERENCES laporan(id)
[~] status      ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil') NOT NULL
catatan         TEXT            NULL
admin_id        INT             NULL REFERENCES admin(id) ON DELETE SET NULL
                -- SET NULL: jika akun admin dihapus, log tetap ada
[+] ip          VARCHAR(45)     NULL    -- audit trail
[+] user_agent  TEXT            NULL    -- audit trail
created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP

-- ============================================================
-- batches (baru)
-- ============================================================
id                    INT           AUTO_INCREMENT PRIMARY KEY
tgl_selesai_produksi  DATE          NOT NULL
biaya_cetak_per_ktm   ENUM('40000','50000','60000','75000') NOT NULL DEFAULT '50000'
                      -- Tier dipilih Super Admin; untuk audit
biaya_produksi        DECIMAL(10,2) NOT NULL DEFAULT 0.00
bbm_pergi             DECIMAL(10,2) NOT NULL DEFAULT 0.00
bbm_pulang            DECIMAL(10,2) NOT NULL DEFAULT 0.00
bukti_produksi_path   VARCHAR(255)  NOT NULL
struk_bbm_pergi_path  VARCHAR(255)  NULL    -- wajib jika bbm_pergi > 50000
struk_bbm_pulang_path VARCHAR(255)  NULL    -- wajib jika bbm_pulang > 50000
exported_at           DATETIME      NULL    -- NULL = belum pernah di-export
                      -- Data boleh dihapus hanya jika:
                      -- exported_at IS NOT NULL AND exported_at < NOW() - INTERVAL 1 YEAR
export_count          TINYINT       NOT NULL DEFAULT 0  -- jumlah kali di-export
created_by            INT           NOT NULL REFERENCES admin(id) ON DELETE RESTRICT
                      -- RESTRICT: admin tidak bisa dihapus jika masih punya batch
created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP

-- ============================================================
-- batch_reports (baru — pivot)
-- ============================================================
batch_id        INT           NOT NULL REFERENCES batches(id)
laporan_id      VARCHAR(10)   NOT NULL REFERENCES laporan(id)
PRIMARY KEY (batch_id, laporan_id)

-- ============================================================
-- notifications_queue (baru)
-- ============================================================
id              INT           AUTO_INCREMENT PRIMARY KEY
laporan_id      VARCHAR(10)   NOT NULL REFERENCES laporan(id)
channel         ENUM('email','whatsapp') NOT NULL
payload         JSON          NOT NULL
status          ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending'
retry_count     INT           NOT NULL DEFAULT 0
last_attempt    DATETIME      NULL
created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP

-- ============================================================
-- bukti_order (baru)
-- ============================================================
-- Satu laporan dapat memiliki banyak Bukti Order (bisa dicetak ulang
-- dengan petugas berbeda). Yang ditampilkan adalah yang terbaru.
id              VARCHAR(12)   NOT NULL PRIMARY KEY
                -- Format: PO-KTM-XXXX (XXXX = auto increment 4 digit)
                -- Generate via SELECT MAX() FOR UPDATE dalam transaksi
laporan_id      VARCHAR(10)   NOT NULL REFERENCES laporan(id)
petugas_id      INT           NOT NULL REFERENCES admin(id) ON DELETE RESTRICT
                -- RESTRICT: akun admin tidak bisa dihapus jika punya bukti order
created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
INDEX idx_laporan_id (laporan_id)
```

---

### Migration Notes

**A. Status 3-stage (breaking change)**
```sql
ALTER TABLE laporan
  MODIFY COLUMN status ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil')
  NOT NULL DEFAULT 'Menunggu Proses';
ALTER TABLE status_log
  MODIFY COLUMN status ENUM('Menunggu Proses','Dalam Proses','Selesai/Diambil') NOT NULL;

UPDATE laporan    SET status = 'Menunggu Proses' WHERE status = 'Diproses';
UPDATE laporan    SET status = 'Selesai/Diambil' WHERE status = 'Siap Diambil';
UPDATE status_log SET status = 'Menunggu Proses' WHERE status = 'Diproses';
UPDATE status_log SET status = 'Selesai/Diambil' WHERE status = 'Siap Diambil';
```
Setelah migrasi: perbarui semua hardcoded string status di controller, view, helper, dan seed data.

**B. `hasActiveRequest` — update ke 3-stage (kode PHP)**
```php
// Sebelum (v1.4):
WHERE status = 'Diproses'
// Sesudah (v1.5):
WHERE status IN ('Menunggu Proses', 'Dalam Proses')
```

**C. NIP — ganti kolom `username` (breaking change)**
```sql
ALTER TABLE admin CHANGE COLUMN username nip CHAR(18) NOT NULL;
UPDATE admin SET nip = '000000000000000001' WHERE id = 1;
-- Ganti dengan NIP aktual tiap pegawai
```
Perbarui semua referensi `username` di `AuthController`, `Admin.php`, form login view, dan session.

**D. Seed migration kolom `role`**
```sql
ALTER TABLE admin ADD COLUMN role ENUM('admin','super_admin') NOT NULL DEFAULT 'admin';
UPDATE admin SET role = 'super_admin' WHERE nip = '000000000000000001';
-- Ganti dengan NIP akun utama
```

**E. `status_aktif` mahasiswa (breaking change)**
```sql
ALTER TABLE mahasiswa
  MODIFY COLUMN status_aktif ENUM('aktif','cuti','lulus','md') NOT NULL DEFAULT 'aktif';
UPDATE mahasiswa SET status_aktif = 'aktif' WHERE status_aktif = 1;
UPDATE mahasiswa SET status_aktif = 'md'    WHERE status_aktif = 0;
```
Perbarui semua `WHERE status_aktif = 1` di kode menjadi `WHERE status_aktif IN ('aktif', 'cuti')`.

**F. Kolom baru mahasiswa**
```sql
ALTER TABLE mahasiswa
  ADD COLUMN fakultas       VARCHAR(150) NOT NULL DEFAULT '' AFTER prodi,
  ADD COLUMN nomor_telepon  VARCHAR(20)  NULL AFTER status_aktif,
  ADD COLUMN nomor_aktif    VARCHAR(20)  NULL AFTER nomor_telepon;
-- Setelah ALTER: isi fakultas dari tabel prodi_fakultas untuk data existing
UPDATE mahasiswa m
  JOIN prodi_fakultas pf ON m.prodi = pf.prodi
  SET m.fakultas = pf.fakultas;
```

**G. Import CSV Mahasiswa — kolom yang diharapkan**
CSV harus memuat kolom: `nrp, nama, prodi, fakultas, status_aktif, nomor_telepon, nomor_aktif`.
`CsvImporter` akan memvalidasi: NRP format, prodi ada di `prodi_fakultas`, status_aktif valid ENUM, nomor format `^[0-9+\-\s()]{8,20}$`.

**H. Rename `belum_pernah_ambil` → `belum_tercetak` + ID `BAP` → `BT` (breaking change)**
```sql
-- 1. Tambah nilai baru dulu (MySQL tidak bisa langsung rename ENUM value)
ALTER TABLE laporan
  MODIFY COLUMN status_ktm ENUM('hilang','rusak','belum_pernah_ambil','belum_tercetak') NOT NULL;

-- 2. Migrasi data existing
UPDATE laporan SET status_ktm = 'belum_tercetak' WHERE status_ktm = 'belum_pernah_ambil';

-- 3. Hapus nilai lama
ALTER TABLE laporan
  MODIFY COLUMN status_ktm ENUM('hilang','rusak','belum_tercetak') NOT NULL;

-- 4. Migrasi ID laporan (BAP → BT)
UPDATE laporan SET id = CONCAT('BT', SUBSTRING(id, 4)) WHERE id LIKE 'BAP%';
-- Contoh: BAP001 → BT001, BAP002 → BT002
-- Pastikan tidak ada FK violation sebelum jalankan
```
Setelah migrasi: perbarui semua hardcoded string `'belum_pernah_ambil'`, `'BAP'`, `'BAP%'` di seluruh controller, model, view, helper, dan seed data.

---

## 📁 Struktur Folder & MVC Mapping

```
/
├── index.php                   # Front controller (?r= routing) + session hardening
├── .htaccess                   # Routing + proteksi direktori + security headers
├── config/
│   ├── database.php            # PDO loader — baca dari .env
│   ├── helpers.php             # e(), csrf_token(), csrf_verify(), url(),
│   │                           # redirect(), view(), require_role()
│   ├── ktm_template.json       # Konfigurasi layout KTM Sementara
│   ├── .env                    # Git-ignored: DB, SMTP, WA API key, APP_ENV
│   └── .env.example            # Template kosong untuk onboarding
│
│   CATATAN: config/app.php tidak digunakan di kode aktual dan tidak perlu dibuat.
│
├── app/
│   ├── models/
│   │   ├── Mahasiswa.php       # + fakultas, nomor_telepon, nomor_aktif
│   │   │                       # + filter status ENUM (aktif/cuti)
│   │   ├── Laporan.php         # + generate ID per tipe (H/R/BT)
│   │   │                       # + hasActiveRequest update ke 3-stage
│   │   ├── Admin.php           # + login via nip (ganti findByUsername → findByNip)
│   │   ├── StatusLog.php       # + insert ip & user_agent
│   │   ├── Batch.php           # [baru] create batch, relasi ke laporan,
│   │   │                       #         update exported_at & export_count
│   │   └── Notification.php    # [baru] insert/update queue
│   ├── controllers/
│   │   ├── HomeController.php
│   │   ├── AuthController.php  # + login field: nip, session regenerate,
│   │   │                       #   cookie clear saat logout
│   │   ├── LaporanController.php  # + hapus gate belum_tercetak
│   │   ├── AdminController.php    # + file serving (?r=file/serve)
│   │   │                          # + rekap laporan export
│   │   │                          # + buktiOrder(): generate PO-KTM-XXXX,
│   │   │                          #   simpan ke bukti_order, render view cetak
│   │   │                          # + ktmSementara(): render surat A4,
│   │   │                          #   petugas dari dropdown, route ?r=admin/ktm-sementara&id=
│   │   └── SuperAdminController.php  # [baru]
│   │       # Laporan keuangan + export periodik
│   │       # Tier biaya cetak
│   │       # Manajemen akun (?r=admin/kelola-akun/*)
│   │       # Semua route dilindungi require_role('super_admin')
│   ├── views/
│   │   ├── layouts/
│   │   ├── home/
│   │   ├── laporan/
│   │   ├── admin/
│   │   │   ├── dashboard.php
│   │   │   ├── detail.php          # + tombol cetak Bukti Order + tombol cetak KTM Sementara
│   │   │   ├── rekap.php
│   │   │   ├── bukti_order.php     # [baru] view cetak dua kolom + @media print
│   │   │   ├── ktm_sementara.php   # [revamp] surat A4 portrait + @media print
│   │   │   │                       # (sebelumnya: kartu landscape dari config/ktm_template.json)
│   │   │   ├── batch/          # form + daftar batch
│   │   │   ├── import/         # form import CSV
│   │   │   ├── keuangan/       # [baru, Super Admin only]
│   │   │   └── kelola-akun/    # [baru, Super Admin only]
│   │   │       # index.php, tambah.php, edit.php, reset-password.php
│   │   └── errors/
│   ├── middleware/             # [baru]
│   │   └── Auth.php            # require_role(), session timeout (30 menit)
│   └── services/              # [baru]
│       ├── MailerService.php
│       ├── WAService.php
│       ├── NativeXlsxExporter.php
│       └── CsvImporter.php     # + validasi kolom mahasiswa baru
│                               # + lookup prodi_fakultas untuk auto-fill & validasi
├── public/
│   ├── css/style.css
│   ├── js/app.js
│   └── uploads/                # Tidak boleh diakses langsung
│       ├── slp/
│       ├── ktm/
│       └── batch/
└── sql/
    └── schema.sql              # Full DDL + migration scripts + seed data
```

---

## 🔧 Konfigurasi

### File `.env`
```ini
; Database
DB_HOST=localhost
DB_NAME=sistem_kehilangan_ktm_its
DB_USER=root
DB_PASS=

; SMTP Email
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=noreply@its.ac.id
SMTP_PASS=
SMTP_FROM_NAME=Sistem KTM ITS

; WhatsApp Gateway
WA_BASE_URL=https://api.provider-wa.com
WA_API_KEY=

; App
APP_ENV=production
APP_DEBUG=false
```
Baca di PHP: `$cfg = parse_ini_file(__DIR__ . '/.env');`
Wajib di `.gitignore`. Hanya `.env.example` (semua value kosong) yang di-commit.

### File Serving (Upload)

Route: `?r=file/serve&id=H001&type=slp`

Logika di `AdminController::fileServe()`:
1. Cek session — hanya admin/super_admin, atau mahasiswa dengan NRP yang cocok
2. Ambil path dari DB berdasarkan `id` dan `type` (`slp` atau `batch`)
3. Validasi `realpath($path)` dimulai dengan `realpath('public/uploads/')` — cegah path traversal
4. Set header `Content-Type` (dari MIME) + `Content-Disposition: inline`
5. `readfile($absolutePath)` — jangan `echo` konten binary

---

## 🔒 Keamanan & Kebijakan Data

| Risiko | Mitigasi | Status |
|--------|----------|--------|
| SQL Injection | PDO Prepared Statements di semua query | Required |
| XSS | `e()` / `htmlspecialchars(ENT_QUOTES\|ENT_HTML5)` di seluruh output | Required |
| CSRF | Token per session, regenerate setelah verifikasi | Required |
| Auth | `password_hash()` PHP (prefix `$2y$`) + `password_verify()` | Required |
| NIP Validation | REGEXP `^[0-9]{18}$` di PHP sebelum query login | Required |
| Session | `httponly`, `samesite=Strict`, `secure=true`, `use_strict_mode`, regenerate saat login, timeout 30 menit | Required |
| Logout | `setcookie(session_name(), '', time()-3600, '/', '', true, true)` + `session_destroy()` | Required |
| File Upload | `finfo_file()` MIME check, max 2MB, whitelist ekstensi, rename acak, akses via PHP only | Required |
| Path Traversal | Validasi `realpath()` dalam file serving | Required |
| Role Access | `require_role('super_admin')` untuk laporan keuangan & kelola akun | Required |
| Self-protect | Super Admin tidak bisa hapus/nonaktifkan/downgrade dirinya sendiri | Required |
| Min Super Admin | Selalu ada minimal 1 Super Admin aktif | Required |
| Privasi Mahasiswa | Query laporan selalu `WHERE nrp = :nrp` dari session | Required |
| Kredensial | Wajib di `.env` yang di-gitignore | Required |
| Error Handling | `error_log()` ke server, pesan generik ke user | Required |
| Brute Force | Lockout 15 menit setelah 5× gagal | Required |
| Direktori Sensitif | `.htaccess` blokir `config/`, `app/`, `sql/`, `uploads/` | Required |
| Security Headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` | Required |
| Retensi Batch | Hapus hanya jika `exported_at IS NOT NULL AND exported_at < NOW() - INTERVAL 1 YEAR` | Required |

### `.htaccess` (Final)
```apache
Options -Indexes
RewriteEngine On

# Blokir direktori sensitif
RewriteRule ^(config|app|sql)(/.*)?$ - [F,L]

# Blokir file sensitif berdasarkan ekstensi
# (.json tidak diblokir — config/ sudah diproteksi di atas)
RewriteRule \.(env|md|sql|log)$ - [F,L]

# Security Headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "DENY"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
</IfModule>

# Front Controller
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```
Tambahkan `public/uploads/.htaccess`:
```apache
Deny from all
```

---

## 🐛 Bug Fixes Wajib (Langkah 0)

| # | File | Bug | Fix |
|---|------|-----|-----|
| 1 ✅ | `schema.sql` | ~~Kolom `email` dan `telepon` tidak ada di schema~~, tapi `Laporan::create()` sudah INSERT keduanya | `ALTER TABLE laporan ADD COLUMN email VARCHAR(255) NULL, ADD COLUMN telepon VARCHAR(20) NULL` |
| 2 ✅ | `config/database.php` | ~~Kredensial DB hardcoded~~ | Pindah ke `.env`, baca via `parse_ini_file()` |
| 3 ✅ | `config/database.php` | ~~`die(... $e->getMessage())` expose stack trace ke browser~~ | Ganti: `error_log(...)` + tampilkan halaman error generik |
| 4 ✅ | `index.php` | ~~`session_start()` tanpa opsi hardening~~ | Tambah `session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>true])` + `ini_set('session.use_strict_mode', 1)` |
| 5 ✅ | `AuthController::logout()` | ~~`session_destroy()` tidak hapus cookie PHPSESSID~~ | Tambah `setcookie(session_name(), '', time()-3600, '/', '', true, true)` sebelum destroy |
| 6 ✅ | `sql/schema.sql` (seed) | ~~Hash bcrypt prefix `$2b$`~~ — PHP native generate `$2y$` | Regenerate: `echo password_hash('password', PASSWORD_BCRYPT)` |
| 7 ✅ | `app/models/Laporan.php` | ~~`LOCK TABLES laporan WRITE` berisiko deadlock~~ | Ganti ke `SELECT MAX() ... FOR UPDATE` dalam transaksi PDO (contoh di bawah) |
| 8 ✅ | `app/models/Mahasiswa.php` | ~~`findByNama()` menggunakan `LIMIT 1`~~ — jika ada 2 mahasiswa bernama sama, selalu mengembalikan baris pertama di DB. Mahasiswa kedua ter-autofill dengan data orang lain | Ganti ke query tanpa `LIMIT`, kembalikan array semua hasil. Controller cek jumlah hasil: 1 → autofill, >1 → tampilkan daftar pilihan di UI |
| 8b ✅ | `app/models/Mahasiswa.php` | ~~`lookup()` fall-through~~: jika NRP diisi tapi tidak ditemukan, sistem lanjut ke pencarian nama — bisa mengembalikan mahasiswa berbeda | Hapus fallback: jika NRP diisi tapi tidak ditemukan, langsung return `null`. Pencarian nama hanya aktif jika kolom NRP benar-benar kosong |
| 9 ✅ | `app/controllers/AuthController.php` | ~~`login()` tidak memanggil `session_regenerate_id(true)`~~ setelah autentikasi berhasil — celah session fixation | Tambah `session_regenerate_id(true)` setelah `csrf_verify()` berhasil dan sebelum `$_SESSION['admin_id'] = ...` |
| 10 ✅ | `app/controllers/LaporanController.php` | ~~`$email = trim($_POST['email'] ?? '')`~~ — tidak ada validasi format. Email tidak valid masuk DB dan menyebabkan notifikasi gagal | Tambah: `if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { set_flash('error', ...); redirect('?r=lapor'); }` |
| 11 ✅ | Root proyek | ~~File `htaccess` bernama tanpa titik~~ di depan — Apache tidak membacanya. Routing `?r=` tidak jalan, semua proteksi direktori tidak aktif | Rename: `htaccess` → `.htaccess` |
| 12 ✅ | `app/views/layouts/header.php` | ~~Path CSS dan logo hardcoded~~: `href="/projek_ktm/public/css/style.css"` dan `src="/projek_ktm/public/images/Badge_ITS.png"` — broken jika project dipindah folder atau di-deploy di root | Ganti ke `<?= base_url('public/css/style.css') ?>` dan `<?= base_url('public/images/Badge_ITS.png') ?>` |
| 13 ✅ | `app/views/laporan/form.php` | ~~Label `Nomor Telepon Aktif` tidak membungkus input~~ — `<label>` dan `<input type="tel">` terpisah, tidak terasosiasi. Klik label tidak fokus ke field | Ganti ke `<label>Nomor Telepon Aktif <input type="tel" name="telepon" ...></label>` atau tambah atribut `for`/`id` |

**Fix Bug #7 — generate ID per tipe:**
```php
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING(id, :offset) AS UNSIGNED))
         FROM laporan WHERE id LIKE :pattern FOR UPDATE"
    );
    $stmt->execute([':offset' => strlen($prefix) + 1, ':pattern' => $prefix . '%']);
    $max   = (int)($stmt->fetchColumn() ?? 0);
    $newId = $prefix . str_pad($max + 1, $padLength, '0', STR_PAD_LEFT);
    // ... INSERT laporan dengan $newId ...
    $pdo->commit();
    return $newId;
} catch (\Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
// Hilang        → generateId('H',  3) → H001
// Rusak         → generateId('R',  3) → R001
// Belum Tercetak → generateId('BT', 3) → BT001
```

**Fix Bug #8 — `findAllByNama()` tanpa LIMIT + `lookup()` tanpa fallback NRP → nama:**
```php
// Mahasiswa.php
public function findAllByNama(string $nama): array
{
    $stmt = $this->db->prepare(
        "SELECT * FROM mahasiswa WHERE nama LIKE ? ORDER BY nama ASC"
    );
    $stmt->execute(['%' . trim($nama) . '%']);
    return $stmt->fetchAll(); // kembalikan SEMUA hasil
}

public function lookup(string $nrp, string $nama = ''): mixed
{
    if ($nrp !== '') {
        // Jika NRP diisi → hanya cari NRP, TIDAK ada fallback ke nama
        return $this->findByNrp($nrp); // null jika tidak ditemukan
    }
    if ($nama !== '') {
        return $this->findAllByNama($nama); // array, bisa 0 / 1 / >1 hasil
    }
    return null;
}
```
Di `LaporanController::form()`: periksa tipe hasil — array >1 elemen → kirim sebagai `$kandidat` ke view, tampilkan daftar pilihan (NRP + Nama + Prodi). Array 1 elemen → autofill langsung. Array kosong / null → modal warning.

**Fix Bug #9 — `session_regenerate_id(true)` saat login:**
```php
// AuthController::login() — setelah csrf_verify() & password_verify() berhasil:
session_regenerate_id(true); // ← wajib ada sebelum set session
$_SESSION['admin_id']   = (int) $admin['id'];
$_SESSION['admin_nip']  = $admin['nip'];
$_SESSION['admin_nama'] = $admin['nama'];
$_SESSION['admin_role'] = $admin['role'];
```

**Fix Bug #10 — validasi format email sebelum INSERT:**
```php
// LaporanController::submit() — segera setelah membaca $email dari POST:
$email = trim($_POST['email'] ?? '');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Format email tidak valid.');
    redirect('?r=lapor');
}
```

---

## 📊 Fitur Lengkap v1.5

| Fitur | Role |
|-------|------|
| Lookup NRP + Auto-fill (nama, prodi, fakultas, status) + validasi status | Publik |
| Form dinamis 3 tipe + upload kondisional + persetujuan biaya | Publik |
| **Surat Keterangan KTM Pengganti Sementara** — A4 portrait HTML+CSS, petugas dipilih dari dropdown, dicetak admin, berlaku ke-3 tipe | Admin + Super Admin |
| **Bukti Order** (`PO-KTM-XXXX`) — dua kolom (Mahasiswa + Petugas), dicetak admin saat submit, wajib dibawa saat ambil KTM | Admin + Super Admin |
| Tracking status real-time | Publik |
| Login via NIP 18 digit + password | Admin + Super Admin |
| Dashboard: filter tipe & status, verifikasi dokumen | Admin + Super Admin |
| Update status laporan | Admin + Super Admin |
| Batch Processing + tier biaya cetak + trigger notifikasi | Admin + Super Admin |
| **Rekap Laporan** — data per laporan (NRP, nama, prodi, fakultas, tipe, status, tanggal), export CSV & XLSX | Admin + Super Admin |
| Import CSV Mahasiswa (NRP, nama, prodi, fakultas, status, nomor_telepon, nomor_aktif) | Admin + Super Admin |
| File serving upload via PHP (`?r=file/serve`) | Admin + Super Admin |
| Audit trail (ip + user_agent) di setiap perubahan status | Admin + Super Admin |
| **Laporan Keuangan** — per batch + periodik bulanan/semester/tahunan, margin, export CSV & XLSX | **Super Admin only** |
| **Pilih tier biaya cetak** (Rp40k/50k/60k/75k, default Rp50k) per batch | **Super Admin only** |
| **Manajemen Akun Admin** — lihat, tambah, edit, reset password, toggle aktif, hapus | **Super Admin only** |
| Session hardening + logout eksplisit | Semua |
| Notifikasi Email & WhatsApp via queue (trigger otomatis saat batch diproses) | Sistem |

---

## ⏳ Item TBD

| Kategori | Item | Catatan |
|----------|------|---------|
| **Seed `prodi_fakultas`** | Daftar lengkap prodi & fakultas ITS | Isi saat implementasi berdasarkan data resmi ITS |
| **Desain KTM Sementara** | Konten detail surat: kop institusi, teks pembuka, teks penutup, area tanda tangan | Format & struktur sudah final (A4, HTML+CSS, admin cetak). Konten teks kop & paragraf disesuaikan saat implementasi |
| **Email Provider** | SMTP host, port, user, pass | `MailerService` siap swap via `.env` |
| **WhatsApp Gateway** | Provider, Base URL, API key, format pesan | `WAService` siap, queue sudah menampung payload |
| **Template Notifikasi** | Teks Email & WA: `{nama}`, `{nrp}`, `{status}`, `{link}` | Simpan di `config/templates/` atau tabel DB |
| **Retry Notifikasi** | Sync vs async cron, maks 3× retry | Default: sync + fallback queue |
| **Mapping Kolom XLSX** | Header, freeze pane, grand total — rekap laporan & laporan keuangan | Sesuaikan `NativeXlsxExporter` |

---

## 🗺️ Urutan Implementasi v1.5

| Langkah | Scope | Keterangan |
|---------|-------|------------|
| **0** ✅ | Bug fixes #1–13 + #8b + #14* + `.env` + session hardening + `uploads/.htaccess` | **SELESAI v2.0.0** |
| **1** ✅ | Ganti `username` → `nip CHAR(18)` + update `Admin.php`, `AuthController`, form login | **SELESAI v2.1.0** |
| **2** ✅ | ALTER: tambah `role ENUM('admin','super_admin')` di `admin` + `migrate_langkah2.sql` | **SELESAI v2.2.0** |
| **3** ✅ | Implementasi `require_role()` di middleware | **SELESAI v2.3.0** |
| **3b** ✅ | Bangun Manajemen Akun Admin (`SuperAdminController` + views) | **SELESAI v2.3.0** |
| **4** ✅ | Buat tabel `prodi_fakultas` + seed + migrasi ENUM status (3-stage) + update `hasActiveRequest` | **SELESAI v2.5.0** |
| **5** ✅ | ALTER: `status_aktif` mahasiswa → ENUM + tambah `fakultas`, `nomor_telepon`, `nomor_aktif` + update logika validasi NRP | **SELESAI v2.5.0** |
| **6** | ALTER: tambah `email`, `telepon` di `laporan` + `ip`, `user_agent` di `status_log` | |
| **6b** | Bangun file serving `?r=file/serve` + blokir akses langsung `uploads/` | Wajib sebelum batch |
| **7** | Buat tabel `batches` (dengan `exported_at`, `export_count`), `batch_reports`, `notifications_queue` | |
| **8** | Bangun UI + logika Batch Processing (tier biaya cetak untuk Super Admin) | |
| **9** | Bangun UI + logika Import CSV Mahasiswa (validasi `prodi_fakultas`) | |
| **10** | Bangun Notification Queue (MailerService + WAService) | Provider TBD |
| **11** | Bangun Laporan Keuangan + export periodik + logika hapus (1 tahun post-export) | |
| **12** | Update format ID laporan: `REP` → `H/R/BT` + ganti ke `SELECT FOR UPDATE` |  |
| **13** | Revamp KTM Sementara: hapus gate `belum_tercetak`, ganti view dari kartu ke surat A4, tambah route `?r=admin/ktm-sementara&id=`, dropdown petugas | Desain konten TBD |
| **13b** | Bangun Bukti Order: tabel `bukti_order`, generate `PO-KTM-XXXX`, `AdminController::buktiOrder()`, view cetak dua kolom + `@media print`, route `?r=admin/bukti-order&id=` |
| **14** | QA akhir: test semua role, audit CSRF/XSS, cek `.env` tidak ter-expose, validasi NIP | Sebelum deploy |

---

## ✅ Kriteria Production-Ready

- [x] Semua 13 bug wajib terselesaikan (+ #8b + #14*) — **SELESAI v2.0.0** (termasuk #11 rename htaccess, #12 path hardcoded, #13 label telepon)
- [x] Login menggunakan NIP 18 digit, tidak ada referensi `username` yang tersisa — **SELESAI v2.1.0**
- [ ] Format ID laporan: H/R/BT, generate via `SELECT FOR UPDATE` (tidak ada LOCK TABLES)
- [x] Tidak ada kredensial hardcoded — **SELESAI v2.0.0** (semua di `.env`, di-gitignore)
- [x] Session hardening aktif — **SELESAI v2.0.0** (`httponly`, `samesite`, `strict_mode`, timeout 30 menit, regenerate saat login)
- [x] Logout menghapus cookie PHPSESSID — **SELESAI v2.0.0** + destroy session
- [ ] Brute force protection aktif (lockout 15 menit setelah 5× gagal)
- [x] `Options -Indexes` aktif, direktori sensitif tidak dapat diakses via URL — **SELESAI v2.0.0**
- [ ] `uploads/` tidak dapat diakses langsung, hanya via `?r=file/serve`
- [x] Error tidak pernah di-expose ke browser — **SELESAI v2.0.0**
- [x] Security headers aktif via `.htaccess` — **SELESAI v2.0.0**
- [x] Role access: laporan keuangan, tier biaya, kelola akun — hanya Super Admin — **SELESAI v2.4.0** (`require_role('super_admin')` di SuperAdminController)
- [ ] Rekap laporan & batch processing — Admin + Super Admin
- [x] Minimal 1 Super Admin aktif terjaga sepanjang waktu — **SELESAI v2.4.0** (`countActiveSuperAdmin()` dicek sebelum toggle/hapus/downgrade)
- [x] Super Admin tidak bisa hapus/nonaktifkan/downgrade dirinya sendiri — **SELESAI v2.4.0** (cek `$id === $selfId` di semua operasi)
- [ ] Surat Keterangan KTM Pengganti Sementara dapat dicetak admin untuk ke-3 tipe laporan (gate `belum_tercetak` dihapus, format A4 HTML+CSS)
- [ ] Bukti Order (`PO-KTM-XXXX`) dapat dicetak admin dari detail laporan untuk ke-3 tipe — Hilang/Rusak tampilkan biaya Rp50.000, Belum Tercetak tanpa keterangan biaya
- [ ] Data batch tidak bisa dihapus kecuali sudah di-export lebih dari 1 tahun yang lalu
- [ ] Notifikasi masuk queue (`failed` jika gagal, bukan error fatal)
- [ ] `APP_DEBUG=false` di `.env` production
- [ ] Mahasiswa `lulus`/`md` tidak bisa submit laporan baru
- [x] Tipe laporan `belum_tercetak` (ID: BT001, dst) dikenali di semua query, label UI, dan filter dashboard — **SELESAI v2.5.0**
- [x] Pencarian nama mengembalikan semua hasil (tidak LIMIT 1) — **SELESAI v2.0.0** (tidak LIMIT 1) — jika >1 hasil, mahasiswa memilih dari daftar
- [x] Pencarian via NRP tidak ada fallback ke nama — **SELESAI v2.0.0** jika NRP tidak ditemukan
- [x] File `.htaccess` di root proyek bernama dengan titik — **SELESAI v2.0.0** (bukan `htaccess`)
- [x] Path CSS dan aset di `header.php` menggunakan `base_url()` — **SELESAI v2.0.0**, tidak hardcoded `/projek_ktm/`
- [x] Label form `Nomor Telepon` terasosiasi dengan input — **SELESAI v2.0.0** (membungkus atau pakai `for`/`id`)
- [x] `session_regenerate_id(true)` dipanggil setelah login berhasil — **SELESAI v2.0.0** (sebelum set session)
- [x] Email divalidasi format (`FILTER_VALIDATE_EMAIL`) sebelum disimpan ke DB — **SELESAI v2.0.0**
- [ ] Status laporan hanya bisa maju; mundur hanya Super Admin dengan catatan wajib

---

## 📝 Penutup

Dokumen v1.9.5 adalah blueprint final dan mencakup:
- Login via NIP 18 digit numerik
- Data mahasiswa diperluas: `fakultas`, `nomor_telepon` (utama/orang tua), `nomor_aktif` (HP mahasiswa)
- Tabel `prodi_fakultas` untuk mapping & validasi, kolom `fakultas` disimpan langsung di `mahasiswa`
- Format ID laporan per tipe: `H001` / `R001` / `BT001`
- Generate ID aman via `SELECT ... FOR UPDATE` dalam transaksi
- Biaya cetak 4 tier, dipilih Super Admin per batch
- Laporan keuangan periodik + margin (negatif = rugi), retensi data 1 tahun post-export
- Manajemen akun Admin oleh Super Admin dengan proteksi self-delete dan min-superadmin
- Semua route Super Admin via namespace `admin/*` dilindungi `require_role('super_admin')`
- Bukti Order (`PO-KTM-XXXX`) dua kolom, dicetak admin saat submit, berlaku ke-3 tipe
- KTM Sementara direvamp: kartu landscape → Surat Keterangan A4 HTML+CSS, admin cetak, petugas dropdown
- Tipe `belum_pernah_ambil` diganti `belum_tercetak`, ID `BAP` diganti `BT`
- Penanganan nama duplikat: `findAllByNama()` tanpa LIMIT, UI daftar pilihan, `lookup()` tanpa fallback NRP → nama
- `session_regenerate_id(true)` eksplisit di bug fixes dan implementasi
- Validasi format email sebelum INSERT laporan
- Aturan transisi status: hanya maju; mundur hanya Super Admin dengan catatan
- Dokumen ini menggantikan `newest_markdown.md` (v1.5 lama) dan `planning_ktm(unfinished).md`