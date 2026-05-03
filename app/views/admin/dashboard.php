<?php $pageTitle = 'Dashboard Admin'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="page-head">
  <h2>Dashboard Admin</h2>
  <p class="muted">Kelola laporan kehilangan KTM mahasiswa</p>
</div>

<div class="grid-2 stat-row">
  <div class="stat-card">
    <div class="stat-label">Diproses</div>
    <div class="stat-value"><?= (int) $counts['Diproses'] ?></div>
  </div>
  <div class="stat-card stat-success">
    <div class="stat-label">Siap Diambil</div>
    <div class="stat-value"><?= (int) $counts['Siap Diambil'] ?></div>
  </div>
</div>

<div class="card mt-md">
  <div class="card-body">
    <form method="GET" action="" class="filter-bar" style="justify-content: center;">
      <input type="hidden" name="r" value="admin/dashboard">
      <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari NRP, Nama, atau ID Laporan...">
      <select name="status">
        <option value="all"                  <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
        <option value="Menunggu Proses"      <?= $statusFilter === 'Menunggu Proses' ? 'selected' : '' ?>>Menunggu Proses</option>
        <option value="Dalam Proses"         <?= $statusFilter === 'Dalam Proses' ? 'selected' : '' ?>>Dalam Proses</option>
        <option value="Selesai/Diambil"      <?= $statusFilter === 'Selesai/Diambil' ? 'selected' : '' ?>>Selesai/Diambil</option>
      </select>
      <select name="tipe">
        <option value="all"               <?= ($tipeFilter ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Tipe</option>
        <option value="hilang"            <?= ($tipeFilter ?? '') === 'hilang' ? 'selected' : '' ?>>Hilang</option>
        <option value="rusak"             <?= ($tipeFilter ?? '') === 'rusak' ? 'selected' : '' ?>>Rusak</option>
        <option value="belum_tercetak"<?= ($tipeFilter ?? '') === 'belum_tercetak' ? 'selected' : '' ?>>Belum Tercetak</option>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <div class="table-wrap mt-md">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>NRP</th>
            <th>Nama</th>
            <th>Program Studi</th>
            <th>Status KTM</th>
            <th>Tanggal Lapor</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($laporan)): ?>
            <tr><td colspan="8" class="center muted">Tidak ada laporan yang ditemukan.</td></tr>
          <?php else: foreach ($laporan as $lap): ?>
            <tr>
              <td><strong><?= e($lap['id']) ?></strong></td>
              <td><?= e($lap['nrp']) ?></td>
              <td><?= e($lap['nama']) ?></td>
              <td><?= e($lap['prodi']) ?></td>
              <td>
                <span class="badge-ktm <?= e($lap['status_ktm']) ?>">
                  <?= e(label_status_ktm($lap['status_ktm'])) ?>
                </span>
              </td>
              <td><?= e(date('d M Y', strtotime($lap['created_at']))) ?></td>
              <td>
                <span class="badge badge-<?= $lap['status'] === 'Siap Diambil' ? 'success' : 'info' ?>">
                  <?= e($lap['status']) ?>
                </span>
              </td>
              <td>
                <a href="<?= e(base_url('?r=admin/detail&id=' . urlencode($lap['id']))) ?>"
                   class="btn btn-outline btn-sm">Detail</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <p class="muted mt-sm">Menampilkan <?= count($laporan) ?> laporan.</p>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
