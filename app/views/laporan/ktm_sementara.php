<?php $pageTitle = 'KTM Sementara'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="no-print">
  <?php $flash = get_flash(); if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <div class="page-head">
    <h2>KTM Sementara</h2>
    <p class="muted">Cetak kartu ini dan bawa ke loket akademik untuk distempel basah.</p>
  </div>
  <div style="display:flex;gap:10px;margin-bottom:1.5rem;">
    <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak KTM Sementara</button>
    <a href="<?= e(base_url('?r=cek-status&nrp=' . urlencode($laporan['nrp']))) ?>"
       class="btn btn-outline">← Lihat Status Laporan</a>
  </div>
</div>

<div class="ktm-wrap">
  <div class="ktm-card">
    <div class="ktm-watermark">SEMENTARA</div>

    <div class="ktm-header" style="background:<?= e($cfg['warna_header']) ?>;color:<?= e($cfg['warna_teks_header']) ?>;">
      <div class="ktm-header-logo">
        <?php $logoSrc = !empty($cfg['logo']) ? base_url($cfg['logo']) : base_url('public/images/Badge_ITS.png'); ?>
        <img src="<?= e($logoSrc) ?>" alt="Logo" class="ktm-logo-img">
      </div>
      <div class="ktm-header-text">
        <div class="ktm-judul"><?= e($cfg['judul_kartu']) ?></div>
        <div class="ktm-institusi"><?= e($cfg['nama_institusi']) ?></div>
        <div class="ktm-unit"><?= e($cfg['nama_unit']) ?></div>
      </div>
    </div>

    <div class="ktm-body">
      <table class="ktm-data">
        <tr>
          <td class="ktm-label">NRP</td>
          <td class="ktm-sep">:</td>
          <td class="ktm-value"><?= e($laporan['nrp']) ?></td>
        </tr>
        <tr>
          <td class="ktm-label">Nama</td>
          <td class="ktm-sep">:</td>
          <td class="ktm-value"><strong><?= e($laporan['nama']) ?></strong></td>
        </tr>
        <tr>
          <td class="ktm-label">Program Studi</td>
          <td class="ktm-sep">:</td>
          <td class="ktm-value"><?= e($laporan['prodi']) ?></td>
        </tr>
        <tr><td colspan="3" style="padding:4px 0;"></td></tr>
        <tr>
          <td class="ktm-label">ID Laporan</td>
          <td class="ktm-sep">:</td>
          <td class="ktm-value"><?= e($laporan['id']) ?></td>
        </tr>
        <tr>
          <td class="ktm-label">Tanggal Terbit</td>
          <td class="ktm-sep">:</td>
          <td class="ktm-value"><?= e(format_tanggal($laporan['created_at'])) ?></td>
        </tr>
      </table>
    </div>

    <div class="ktm-footer">
      <div class="ktm-footer-left">
        <?php foreach (explode("\n", $cfg['teks_keterangan']) as $baris): ?>
          <p><?= e($baris) ?></p>
        <?php endforeach; ?>
      </div>
      <div class="ktm-footer-right">
        <p><?= e($cfg['teks_footer']) ?>, <?= e(date('d F Y', strtotime($laporan['created_at']))) ?></p>
        <div class="ktm-stempel"><span>Stempel <br> Disini</span></div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>