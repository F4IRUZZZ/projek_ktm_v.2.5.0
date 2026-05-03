<?php $pageTitle = 'Kustomisasi Template KTM'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="page-head">
  <h2>Kustomisasi Template KTM Sementara</h2>
  <p class="muted">Atur tampilan kartu KTM Sementara yang akan dicetak mahasiswa.</p>
</div>

<?php $flash = get_flash(); if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="<?= e(base_url('?r=admin/ktm-template/save')) ?>"
            enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
          <label>Logo Institusi
            <input type="file" name="logo" accept=".jpg,.jpeg,.png">
          </label>
          <?php if (!empty($cfg['logo'])): ?>
            <p class="muted" style="margin-top:4px;">
              Logo saat ini:
              <img src="<?= e(base_url($cfg['logo'])) ?>" alt="logo"
                   style="height:32px;vertical-align:middle;margin-left:6px;">
            </p>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Nama Institusi
            <input type="text" name="nama_institusi" value="<?= e($cfg['nama_institusi']) ?>" required>
          </label>
        </div>

        <div class="form-group">
          <label>Nama Unit
            <input type="text" name="nama_unit" value="<?= e($cfg['nama_unit']) ?>" required>
          </label>
        </div>

        <div class="form-group">
          <label>Judul Kartu
            <input type="text" name="judul_kartu" value="<?= e($cfg['judul_kartu']) ?>" required>
          </label>
        </div>

        <div class="form-group">
          <label>Teks Keterangan
            <textarea name="teks_keterangan" rows="3"><?= e($cfg['teks_keterangan']) ?></textarea>
          </label>
        </div>

        <div class="form-group">
          <label>Teks Footer (Nama Kota)
            <input type="text" name="teks_footer" value="<?= e($cfg['teks_footer']) ?>" required>
          </label>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
          <div class="form-group">
            <label>Warna Header
              <input type="color" name="warna_header" value="<?= e($cfg['warna_header']) ?>">
            </label>
          </div>
          <div class="form-group">
            <label>Warna Teks Header
              <input type="color" name="warna_teks_header" value="<?= e($cfg['warna_teks_header']) ?>">
            </label>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">💾 Simpan Template</button>
          <a href="<?= e(base_url('?r=admin/dashboard')) ?>" class="btn btn-outline">Batal</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Preview -->
  <div>
    <p class="muted" style="margin-bottom:0.5rem;">Preview kartu (tampilan saat ini):</p>
    <div class="ktm-wrap" style="transform:scale(0.85);transform-origin:top left;width:117%;">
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
            <tr><td class="ktm-label">NRP</td><td class="ktm-sep">:</td><td class="ktm-value">5025211001</td></tr>
            <tr><td class="ktm-label">Nama</td><td class="ktm-sep">:</td><td class="ktm-value"><strong>Ahmad Rizki Pratama</strong></td></tr>
            <tr><td class="ktm-label">Program Studi</td><td class="ktm-sep">:</td><td class="ktm-value">Teknik Informatika</td></tr>
            <tr><td colspan="3" style="padding:4px 0;"></td></tr>
            <tr><td class="ktm-label">ID Laporan</td><td class="ktm-sep">:</td><td class="ktm-value">REP001</td></tr>
            <tr><td class="ktm-label">Tanggal Terbit</td><td class="ktm-sep">:</td><td class="ktm-value"><?= date('d F Y') ?></td></tr>
          </table>
        </div>
        <div class="ktm-footer">
          <div class="ktm-footer-left">
            <?php foreach (explode("\n", $cfg['teks_keterangan']) as $baris): ?>
              <p><?= e($baris) ?></p>
            <?php endforeach; ?>
          </div>
          <div class="ktm-footer-right">
            <p><?= e($cfg['teks_footer']) ?>, <?= date('Y') ?></p>
            <div class="ktm-stempel"><span>Stempel <br> Disini</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>