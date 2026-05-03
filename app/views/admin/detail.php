<?php $pageTitle = 'Detail Laporan'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="page-head">
  <a href="<?= e(base_url('?r=admin/dashboard')) ?>" class="link-back">← Kembali ke Dashboard</a>
  <h2>Detail Laporan #<?= e($laporan['id']) ?>
    <span class="badge badge-<?= $laporan['status'] === 'Selesai/Diambil' ? 'success' : ($laporan['status'] === 'Dalam Proses' ? 'warning' : 'info') ?>">
      <?= e($laporan['status']) ?>
    </span>
  </h2>
</div>

<div class="card">
  <div class="card-body">
    <h3>Data Mahasiswa</h3>
    <dl class="data-list">
      <dt>NRP</dt><dd><?= e($laporan['nrp']) ?></dd>
      <dt>Nama</dt><dd><?= e($laporan['nama']) ?></dd>
      <dt>Program Studi</dt><dd><?= e($laporan['prodi']) ?></dd>
      <dt>Tanggal Lapor</dt><dd><?= e(format_tanggal($laporan['created_at'])) ?></dd>
    </dl>

    <hr>

    <h3>Status KTM</h3>
    <p>
      <span class="badge-ktm <?= e($laporan['status_ktm']) ?>">
        <?= e(label_status_ktm($laporan['status_ktm'])) ?>
      </span>
    </p>

    <hr>

    <h3>Dokumen</h3>
    <?php if (!empty($laporan['slp_url'])): ?>
      <a href="<?= e(base_url($laporan['slp_url'])) ?>" class="btn btn-outline btn-sm" onclick="openLightbox(this.href); return false;">
        📄 Lihat <?= $laporan['status_ktm'] === 'hilang' ? 'Surat Laporan Polisi' : 'Foto KTM Rusak' ?>
      </a>
    <?php else: ?>
      <p class="muted">Belum ada dokumen yang diunggah.</p>
    <?php endif; ?>

    <hr>

    <form method="POST" action="<?= e(base_url('?r=admin/update')) ?>" class="update-form">
      <h3>Update Status Laporan</h3>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= e($laporan['id']) ?>">
      <label>Status Baru
        <select name="status" required>
          <option value="Menunggu Proses" <?= $laporan['status'] === 'Menunggu Proses' ? 'selected' : '' ?>>Menunggu Proses</option>
          <option value="Dalam Proses" <?= $laporan['status'] === 'Dalam Proses' ? 'selected' : '' ?>>Dalam Proses</option>
          <option value="Selesai/Diambil" <?= $laporan['status'] === 'Selesai/Diambil' ? 'selected' : '' ?>>Selesai/Diambil</option>
        </select>
      </label>
      <label>Catatan Admin
        <textarea name="catatan" rows="3" placeholder="Tambahkan catatan untuk mahasiswa..."><?= e($laporan['catatan_admin'] ?? '') ?></textarea>
      </label>
      <button type="submit" class="btn btn-primary">Update Status</button>
    </form>

    <hr>

    <h3>Riwayat Status</h3>
    <ul class="timeline">
      <?php foreach ($logs as $i => $log): ?>
        <li class="<?= $i === 0 ? 'current' : '' ?>">
          <span class="badge badge-<?= $log['status'] === 'Selesai/Diambil' ? 'success' : ($log['status'] === 'Dalam Proses' ? 'warning' : 'info') ?>">
            <?= e($log['status']) ?>
          </span>
          <span class="muted"><?= e(format_tanggal($log['created_at'])) ?></span>
          <?php if (!empty($log['catatan'])): ?>
            <p><?= nl2br(e($log['catatan'])) ?></p>
          <?php endif; ?>
          <?php if (!empty($log['admin_name'])): ?>
            <small class="muted">oleh <?= e($log['admin_name']) ?></small>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
