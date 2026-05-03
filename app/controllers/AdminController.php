<?php
class AdminController
{
    public function dashboard(): void
    {
        require_admin();

        $statusFilter = $_GET['status'] ?? 'all';
        $tipeFilter   = $_GET['tipe']   ?? 'all';
        $search       = trim($_GET['q'] ?? '');

        $laporan = (new Laporan())->all($statusFilter, $search, $tipeFilter);
        $counts  = (new Laporan())->countByStatus();

        view('admin/dashboard', [
            'laporan'      => $laporan,
            'statusFilter' => $statusFilter,
            'tipeFilter'   => $tipeFilter,
            'search'       => $search,
            'counts'       => $counts,
        ]);
    }

    public function detail(): void
    {
        require_admin();

        $id      = $_GET['id'] ?? '';
        $laporan = (new Laporan())->findById($id);
        if (!$laporan) {
            set_flash('error', 'Laporan tidak ditemukan.');
            redirect('?r=admin/dashboard');
        }
        $logs = (new StatusLog())->findByLaporan($id);

        view('admin/detail', ['laporan' => $laporan, 'logs' => $logs]);
    }

    public function rekap(): void
    {
        require_admin();

        $bulan = (int) ($_GET['bulan'] ?? date('n'));
        $tahun = (int) ($_GET['tahun'] ?? date('Y'));
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min((int) date('Y') + 1, $tahun));

        $data = (new Laporan())->rekap($bulan, $tahun);

        view('admin/rekap', [
            'data'  => $data,
            'bulan' => $bulan,
            'tahun' => $tahun,
        ]);
    }

    public function exportCsv(): void
    {
        require_admin();

        $bulan = max(1, min(12, (int) ($_GET['bulan'] ?? date('n'))));
        $tahun = (int) ($_GET['tahun'] ?? date('Y'));

        $data      = (new Laporan())->rekap($bulan, $tahun);
        $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                       'Juli','Agustus','September','Oktober','November','Desember'];
        $filename  = 'rekap_ktm_' . $namaBulan[$bulan] . '_' . $tahun . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, ['No', 'Tanggal Order', 'NRP', 'Nama Lengkap', 'Program Studi', 'Jenis Penggantian', 'Harga']);

        foreach ($data as $i => $row) {
            fputcsv($out, [
                $i + 1,
                date('d/m/Y', strtotime($row['created_at'])),
                $row['nrp'],
                $row['nama'],
                $row['prodi'],
                label_status_ktm($row['status_ktm']),
                $row['status_ktm'] === 'belum_tercetak' ? '-' : 'Rp50.000',
            ]);
        }
        fclose($out);
        exit;
    }

    public function exportXlsx(): void
    {
        // Fix #14: require_admin() sebelum cek ZipArchive
        require_admin();

        if (!class_exists('ZipArchive')) {
            set_flash('error', 'Fitur export XLSX tidak tersedia. Aktifkan extension=zip di php.ini.');
            redirect('?r=admin/rekap');
        }

        $bulan = max(1, min(12, (int) ($_GET['bulan'] ?? date('n'))));
        $tahun = (int) ($_GET['tahun'] ?? date('Y'));

        $data      = (new Laporan())->rekap($bulan, $tahun);
        $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                       'Juli','Agustus','September','Oktober','November','Desember'];
        $filename  = 'rekap_ktm_' . $namaBulan[$bulan] . '_' . $tahun . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo $this->buildXlsx($data, $namaBulan[$bulan] . ' ' . $tahun);
        exit;
    }

    private function buildXlsx(array $rows, string $judul): string
    {
        $headers = ['No', 'Tanggal Order', 'NRP', 'Nama Lengkap', 'Program Studi', 'Jenis Penggantian', 'Harga'];

        $sheetRows  = '';
        $sheetRows .= '<row r="1"><c r="A1" t="inlineStr"><is><t>Rekap Laporan KTM — ' . htmlspecialchars($judul) . '</t></is></c></row>';
        $sheetRows .= '<row r="2">';
        foreach ($headers as $ci => $h) {
            $col        = chr(65 + $ci);
            $sheetRows .= '<c r="' . $col . '2" t="inlineStr"><is><t>' . htmlspecialchars($h) . '</t></is></c>';
        }
        $sheetRows .= '</row>';

        foreach ($rows as $ri => $row) {
            $r    = $ri + 3;
            $cols = [
                $ri + 1,
                date('d/m/Y', strtotime($row['created_at'])),
                $row['nrp'],
                $row['nama'],
                $row['prodi'],
                label_status_ktm($row['status_ktm']),
                $row['status_ktm'] === 'belum_tercetak' ? '-' : 'Rp50.000',
            ];
            $sheetRows .= '<row r="' . $r . '">';
            foreach ($cols as $ci => $val) {
                $col        = chr(65 + $ci);
                $sheetRows .= '<c r="' . $col . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $val) . '</t></is></c>';
            }
            $sheetRows .= '</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetData>' . $sheetRows . '</sheetData></worksheet>';

        $wb = '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Rekap" sheetId="1" r:id="rId1"/></sheets></workbook>';

        $wbRel = '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1"
  Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"
  Target="worksheets/sheet1.xml"/>
</Relationships>';

        $ct = '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml"  ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml"
  ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml"
  ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>';

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml',        $ct);
        $zip->addFromString('_rels/.rels',                '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml',            $wb);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRel);
        $zip->addFromString('xl/worksheets/sheet1.xml',   $sheet);
        $zip->close();

        $content = file_get_contents($tmp);
        unlink($tmp);
        return $content;
    }

    public function updateStatus(): void
    {
        require_admin();
        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/dashboard');
        }

        $id      = $_POST['id'] ?? '';
        $status  = $_POST['status'] ?? '';
        $catatan = trim($_POST['catatan'] ?? '');

        if (!in_array($status, ['Menunggu Proses', 'Dalam Proses', 'Selesai/Diambil'], true)) {
            set_flash('error', 'Status tidak valid.');
            redirect('?r=admin/detail&id=' . urlencode($id));
        }

        (new Laporan())->updateStatus(
            $id,
            $status,
            $catatan !== '' ? $catatan : null,
            (int) $_SESSION['admin_id']
        );

        set_flash('success', 'Status laporan berhasil diperbarui.');
        redirect('?r=admin/detail&id=' . urlencode($id));
    }

    public function ktmTemplate(): void
    {
        require_admin();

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

        view('admin/ktm_template', ['cfg' => $cfg]);
    }

    public function ktmTemplateSave(): void
    {
        require_admin();

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/ktm-template');
        }

        $configFile = __DIR__ . '/../../config/ktm_template.json';
        $existing   = file_exists($configFile)
            ? json_decode(file_get_contents($configFile), true)
            : [];

        $cfg = [
            'logo'              => $existing['logo'] ?? '',
            'nama_institusi'    => trim($_POST['nama_institusi'] ?? ''),
            'nama_unit'         => trim($_POST['nama_unit'] ?? ''),
            'judul_kartu'       => trim($_POST['judul_kartu'] ?? ''),
            'teks_keterangan'   => trim($_POST['teks_keterangan'] ?? ''),
            'teks_footer'       => trim($_POST['teks_footer'] ?? ''),
            'warna_header'      => trim($_POST['warna_header'] ?? '#0f1d3a'),
            'warna_teks_header' => trim($_POST['warna_teks_header'] ?? '#ffffff'),
        ];

        if (!empty($_FILES['logo']['name'])) {
            $file    = $_FILES['logo'];
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file['error'] === UPLOAD_ERR_OK
                && in_array($ext, $allowed, true)
                && $file['size'] <= 1 * 1024 * 1024
            ) {
                $dir = __DIR__ . '/../../public/uploads/logo/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);

                if (!empty($existing['logo'])) {
                    $oldFile = __DIR__ . '/../../' . $existing['logo'];
                    if (file_exists($oldFile)) unlink($oldFile);
                }

                $newName     = 'logo_ktm_' . time() . '.' . $ext;
                move_uploaded_file($file['tmp_name'], $dir . $newName);
                $cfg['logo'] = 'public/uploads/logo/' . $newName;
            } else {
                set_flash('error', 'Logo gagal diupload. Pastikan format JPG/PNG dan ukuran maks 1MB.');
                redirect('?r=admin/ktm-template');
            }
        }

        file_put_contents($configFile, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        set_flash('success', 'Template KTM Sementara berhasil disimpan.');
        redirect('?r=admin/ktm-template');
    }
}
