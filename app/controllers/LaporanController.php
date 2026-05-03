<?php
class LaporanController
{
    public function form(): void
    {
        $mhs       = null;
        $kandidat  = [];   // Fix #8: daftar mahasiswa jika nama duplikat
        $nrp       = trim($_GET['nrp']  ?? '');
        $nama      = trim($_GET['nama'] ?? '');

        if ($nrp !== '' || $nama !== '') {
            $result = (new Mahasiswa())->lookup($nrp, $nama);

            if ($nrp !== '') {
                // Fix #8b: NRP diisi → result adalah single row atau null, tidak ada fallback
                if (!$result) {
                    set_flash('error', 'NRP tidak ditemukan dalam database. Pastikan NRP benar.');
                }
                $mhs = $result;
            } else {
                // Pencarian nama → result adalah array
                $result = $result ?? [];
                if (count($result) === 0) {
                    set_flash('error', 'Nama mahasiswa tidak ditemukan.');
                } elseif (count($result) === 1) {
                    $mhs = $result[0];
                } else {
                    // Fix #8: >1 hasil → tampilkan daftar pilihan di view
                    $kandidat = $result;
                }
            }
        }

        view('laporan/form', [
            'mhs'      => $mhs,
            'kandidat' => $kandidat,
            'nrp'      => $nrp,
            'nama'     => $nama,
        ]);
    }

    public function submit(): void
    {
        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=lapor');
        }

        $nrp            = trim($_POST['nrp'] ?? '');
        $statusKtm      = $_POST['status_ktm'] ?? '';
        $biayaDisetujui = isset($_POST['biaya_disetujui']) ? 1 : 0;
        $email          = trim($_POST['email']   ?? '');
        $telepon        = trim($_POST['telepon'] ?? '');

        if (!Mahasiswa::isValidNrp($nrp)) {
            set_flash('error', 'Format NRP tidak valid (harus 10 digit).');
            redirect('?r=lapor');
        }
        if (!in_array($statusKtm, ['hilang', 'rusak', 'belum_tercetak'], true)) {
            set_flash('error', 'Jenis penggantian KTM tidak valid.');
            redirect('?r=lapor');
        }

        // Fix #10: validasi format email sebelum masuk DB
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Format email tidak valid. Contoh: nama@domain.com');
            redirect('?r=lapor');
        }

        $mhs = (new Mahasiswa())->findByNrp($nrp);
        if (!$mhs) {
            set_flash('error', 'NRP tidak terdaftar di database mahasiswa.');
            redirect('?r=lapor');
        }

        if ((new Laporan())->hasActiveRequest($nrp)) {
            set_flash('error', 'Kamu masih memiliki laporan aktif yang sedang diproses. Selesaikan atau tunggu hingga statusnya berubah sebelum mengajukan yang baru.');
            redirect('?r=cek-status&nrp=' . urlencode($nrp));
        }

        // Validasi biaya untuk hilang/rusak
        if (in_array($statusKtm, ['hilang', 'rusak'], true) && !$biayaDisetujui) {
            set_flash('error', 'Wajib menyetujui biaya penggantian Rp50.000.');
            redirect('?r=lapor');
        }

        // Handle upload file
        $slpPath = null;
        if ($statusKtm !== 'belum_tercetak') {
            if (!empty($_FILES['dokumen']['name'])) {
                $slpPath = $this->handleUpload($_FILES['dokumen'], $statusKtm);
                if ($slpPath === null) {
                    redirect('?r=lapor');
                }
            } elseif ($statusKtm === 'hilang') {
                set_flash('error', 'Wajib mengunggah Surat Laporan Polisi untuk KTM hilang.');
                redirect('?r=lapor');
            } elseif ($statusKtm === 'rusak') {
                set_flash('error', 'Wajib mengunggah foto KTM rusak.');
                redirect('?r=lapor');
            }
        }

        $id = (new Laporan())->create($nrp, $statusKtm, $slpPath, $biayaDisetujui, $email, $telepon);
        set_flash('success', "Laporan berhasil dibuat dengan ID #$id.");

        if (in_array($statusKtm, ['hilang', 'rusak'], true)) {
            redirect('?r=ktm-sementara&id=' . urlencode($id));
        } else {
            redirect('?r=cek-status&nrp=' . urlencode($nrp));
        }
    }

    public function cekStatus(): void
    {
        $nrp     = trim($_GET['nrp'] ?? '');
        $mhs     = null;
        $laporan = [];
        $error   = null;

        if ($nrp !== '') {
            $mhs = (new Mahasiswa())->findByNrp($nrp);
            if (!$mhs) {
                $error = 'NRP tidak ditemukan.';
            } else {
                $laporan  = (new Laporan())->findByNrp($nrp);
                $logModel = new StatusLog();
                foreach ($laporan as &$lap) {
                    $lap['logs'] = $logModel->findByLaporan($lap['id']);
                }
                unset($lap);
            }
        }

        view('laporan/cek_status', [
            'nrp'     => $nrp,
            'mhs'     => $mhs,
            'laporan' => $laporan,
            'error'   => $error,
        ]);
    }

    public function ktmSementara(): void
    {
        $id      = trim($_GET['id'] ?? '');
        $laporan = (new Laporan())->findById($id);

        if (!$laporan) {
            set_flash('error', 'Laporan tidak ditemukan.');
            redirect('?r=cek-status');
        }

        if (!in_array($laporan['status_ktm'], ['hilang', 'rusak'], true)) {
            redirect('?r=cek-status&nrp=' . urlencode($laporan['nrp']));
        }

        $configFile = __DIR__ . '/../../config/ktm_template.json';
        $cfg = file_exists($configFile)
            ? json_decode(file_get_contents($configFile), true)
            : [];

        $defaults = [
            'logo'              => '',
            'nama_institusi'    => 'Institut Teknologi Sepuluh Nopember',
            'nama_unit'         => 'Direktorat Pendidikan Sarjana dan Pascasarjana ITS',
            'judul_kartu'       => 'KARTU TANDA MAHASISWA SEMENTARA',
            'teks_keterangan'   => "Kartu ini berlaku selama proses penggantian KTM.\nWajib distempel basah operator di loket akademik.",
            'teks_footer'       => 'Surabaya',
            'warna_header'      => '#0f1d3a',
            'warna_teks_header' => '#ffffff',
        ];
        $cfg = array_merge($defaults, $cfg ?? []);

        view('laporan/ktm_sementara', [
            'laporan' => $laporan,
            'cfg'     => $cfg,
        ]);
    }

    private function handleUpload(array $file, string $statusKtm): ?string
    {
        $maxSize = 2 * 1024 * 1024;
        $allowed = $statusKtm === 'hilang'
            ? ['pdf', 'jpg', 'jpeg', 'png']
            : ['jpg', 'jpeg', 'png'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            set_flash('error', 'Gagal mengunggah file.');
            return null;
        }
        if ($file['size'] > $maxSize) {
            set_flash('error', 'Ukuran file maksimal 2MB.');
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            set_flash('error', 'Format file tidak diizinkan.');
            return null;
        }

        // Fix #7 (planning): validasi MIME type selain ekstensi
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMime = ['image/jpeg', 'image/png'];
        if ($statusKtm === 'hilang') {
            $allowedMime[] = 'application/pdf';
        }
        if (!in_array($mimeType, $allowedMime, true)) {
            set_flash('error', 'Tipe file tidak diizinkan (MIME type tidak valid).');
            return null;
        }

        $subdir    = $statusKtm === 'hilang' ? 'slp' : 'ktm';
        $uploadDir = __DIR__ . '/../../public/uploads/' . $subdir . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = uniqid($subdir . '_', true) . '.' . $ext;
        $target  = $uploadDir . $newName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            set_flash('error', 'Gagal menyimpan file ke server.');
            return null;
        }

        // Fix #13 (planning): konsisten tanpa leading slash
        return 'public/uploads/' . $subdir . '/' . $newName;
    }
}
