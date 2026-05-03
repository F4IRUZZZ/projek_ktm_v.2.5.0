<?php $pageTitle = 'Cek Status Laporan'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="page-head">
  <a href="<?= e(base_url('?r=home')) ?>" class="link-back">← Beranda</a>
  <h2>Cek Status Laporan</h2>
  <p class="muted">Masukkan NRP atau nama untuk melihat riwayat & status laporan Anda.</p>
</div>

<div class="card">
  <div class="card-body">
    <form method="GET" action="" class="lookup-box">
      <input type="hidden" name="r" value="cek-status">
      <div class="grid-2">
        <label>NRP
          <input type="text" name="nrp" value="<?= e($nrp) ?>" placeholder="Contoh: 5025211001">
        </label>
        <label>Nama
          <input type="text" name="nama" value="<?= e($nama) ?>" placeholder="Contoh: Ahmad">
        </label>
      </div>
      <button type="submit" class="btn btn-primary">🔍 Cek Status</button>

      <?php if (($nrp !== '' || $nama !== '') && !$mhs && empty($kandidat)): ?>
        <p class="text-danger mt-sm"><?= e($error) ?></p>
      <?php endif; ?>

      <?php if (!empty($kandidat)): ?>
        <div class="mt-md">
          <p class="found-title">⚠️ Ditemukan <?= count($kandidat) ?> mahasiswa dengan nama serupa. Pilih data yang sesuai:</p>
          <div class="table-wrap mt-sm">
            <table class="data-table">
              <thead>
                <tr>
                  <th>NRP</th>
                  <th>Nama</th>
                  <th>Program Studi</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($kandidat as $k): ?>
                <tr>
                  <td><?= e($k['nrp']) ?></td>
                  <td><?= e($k['nama']) ?></td>
                  <td><?= e($k['prodi']) ?></td>
                  <td>
                    <span class="<?= $k['status_aktif'] ? 'text-success' : 'text-danger' ?>">
                      <?= $k['status_aktif'] ? 'Aktif' : 'Tidak Aktif' ?>
                    </span>
                  </td>
                  <td>
                    <a href="<?= e(base_url('?r=cek-status&nrp=' . urlencode($k['nrp']))) ?>"
                       class="btn btn-sm btn-primary">Pilih</a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($mhs): ?>
        <div class="found-card mt-sm">
          ✓ Menampilkan laporan untuk <strong><?= e($mhs['nama']) ?></strong>
          (<?= e($mhs['nrp']) ?>)
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if ($mhs && empty($laporan)): ?>
  <div class="card mt-md">
    <div class="card-body center muted">
      <p>📄 Belum ada laporan untuk NRP ini.</p>
      <a href="<?= e(base_url('?r=lapor')) ?>" class="btn btn-primary">Buat Laporan Baru</a>
    </div>
  </div>
<?php endif; ?>

<?php foreach ($laporan as $lap): ?>
  <div class="card mt-md">
    <div class="card-body">
      <div class="flex-between">
        <div>
          <h3>
            Laporan #<?= e($lap['id']) ?>
            <span class="badge badge-<?= $lap['status'] === 'Siap Diambil' ? 'success' : 'info' ?>">
              <?= e($lap['status']) ?>
            </span>
          </h3>
          <p class="muted">Dibuat: <?= e(format_tanggal($lap['created_at'])) ?></p>
        </div>
      </div>

      <p class="mt-md"><strong>Status KTM:</strong>
        <span class="badge-ktm <?= e($lap['status_ktm']) ?>">
          <?= e(label_status_ktm($lap['status_ktm'])) ?>
        </span>
      </p>

      <?php if (!empty($lap['slp_url'])): ?>
        <p><strong>Dokumen:</strong>
          <a href="<?= e(base_url($lap['slp_url'])) ?>" class="btn btn-outline btn-sm"
             onclick="openLightbox(this.href); return false;">
            📄 Lihat <?= $lap['status_ktm'] === 'hilang' ? 'SLP' : 'Foto KTM' ?>
          </a>
        </p>
      <?php endif; ?>
            
      <?php if (in_array($lap['status_ktm'], ['hilang', 'rusak'], true)): ?>
        <p>
          <a href="<?= e(base_url('?r=ktm-sementara&id=' . urlencode($lap['id']))) ?>"
             class="btn btn-outline btn-sm">
            🪪 Cetak KTM Sementara
          </a>
        </p>
      <?php endif; ?>

      <?php if (!empty($lap['catatan_admin'])): ?>
        <div class="note-box">
          <strong>Catatan Admin:</strong>
          <p><?= nl2br(e($lap['catatan_admin'])) ?></p>
        </div>
      <?php endif; ?>

      <hr>
      <p><strong>Timeline Status</strong></p>
      <ul class="timeline">
        <?php foreach ($lap['logs'] as $i => $log): ?>
          <li class="<?= $i === 0 ? 'current' : '' ?>">
            <span class="badge badge-<?= $log['status'] === 'Siap Diambil' ? 'success' : 'info' ?>">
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
<?php endforeach; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
