<?php
$pageTitle = 'Rekap Laporan Bulanan';
require __DIR__ . '/../layouts/header.php';

$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
               'Juli','Agustus','September','Oktober','November','Desember'];

$totalBiaya = 0;
foreach ($data as $row) {
    if ($row['status_ktm'] !== 'belum_tercetak') $totalBiaya += 50000;
}
?>

<div class="page-head">
  <h2>Rekap Laporan Layanan KTM</h2>
  <p class="muted">Rekapitulasi laporan berdasarkan bulan dan tahun</p>
</div>

<div class="card mb-md">
  <div class="card-body">
    <form method="GET" action="" class="filter-bar" style="justify-content:center;">
      <input type="hidden" name="r" value="admin/rekap">
      <select name="bulan">
        <?php for ($b = 1; $b <= 12; $b++): ?>
          <option value="<?= $b ?>" <?= $bulan === $b ? 'selected' : '' ?>>
            <?= $namaBulan[$b] ?>
          </option>
        <?php endfor; ?>
      </select>
      <select name="tahun">
        <?php for ($y = (int)date('Y'); $y >= 2024; $y--): ?>
          <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
      <button type="submit" class="btn btn-primary">Tampilkan</button>
      <?php if (!empty($data)): ?>
        <a href="<?= e(base_url('?r=admin/export-csv&bulan=' . $bulan . '&tahun=' . $tahun)) ?>"
           class="btn btn-outline">⬇ Export CSV</a>
        <a href="<?= e(base_url('?r=admin/export-xlsx&bulan=' . $bulan . '&tahun=' . $tahun)) ?>"
           class="btn btn-outline">⬇ Export XLSX</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <h3 style="margin-bottom:1rem;">
      Laporan Bulan <?= $namaBulan[$bulan] ?> <?= $tahun ?>
      <span class="muted" style="font-size:0.85rem;font-weight:400;">
        — <?= count($data) ?> laporan
      </span>
    </h3>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal Order</th>
            <th>NRP</th>
            <th>Nama Lengkap</th>
            <th>Program Studi</th>
            <th>Jenis Penggantian</th>
            <th>Harga</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <tr>
              <td colspan="7" class="center muted">
                Tidak ada laporan pada <?= $namaBulan[$bulan] ?> <?= $tahun ?>.
              </td>
            </tr>
          <?php else: foreach ($data as $i => $row): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
              <td><?= e($row['nrp']) ?></td>
              <td><?= e($row['nama']) ?></td>
              <td><?= e($row['prodi']) ?></td>
              <td>
                <span class="badge-ktm <?= e($row['status_ktm']) ?>">
                  <?= e(label_status_ktm($row['status_ktm'])) ?>
                </span>
              </td>
              <td>
                <?php if ($row['status_ktm'] === 'belum_tercetak'): ?>
                  <span class="muted">—</span>
                <?php else: ?>
                  <strong>Rp50.000</strong>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <?php if (!empty($data)): ?>
        <tfoot>
          <tr>
            <td colspan="6" style="text-align:right;font-weight:600;">Total Pendapatan:</td>
            <td><strong>Rp<?= number_format($totalBiaya, 0, ',', '.') ?></strong></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>