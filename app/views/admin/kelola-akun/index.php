<?php $pageTitle = 'Kelola Akun Admin'; require __DIR__ . '/../../layouts/header.php'; ?>

<div class="page-head">
  <h2>Kelola Akun Admin</h2>
  <p class="muted">Manajemen akun Admin dan Super Admin sistem</p>
</div>

<div style="display:flex; justify-content:flex-end; margin-bottom:1rem;">
  <a href="<?= e(url('admin/kelola-akun/tambah')) ?>" class="btn btn-primary">+ Tambah Akun</a>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>NIP</th>
            <th>Nama</th>
            <th>Role</th>
            <th>Status</th>
            <th>Login Terakhir</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($akuns)): ?>
            <tr><td colspan="6" class="center muted">Tidak ada akun ditemukan.</td></tr>
          <?php else: foreach ($akuns as $akun): ?>
            <?php
              $isSelf    = (int)$akun['id'] === (int)$_SESSION['admin_id'];
              $isActive  = (bool)$akun['is_active'];
              $isSA      = $akun['role'] === 'super_admin';
            ?>
            <tr>
              <td><code><?= e($akun['nip']) ?></code></td>
              <td>
                <?= e($akun['nama']) ?>
                <?php if ($isSelf): ?>
                  <span class="badge badge-info" style="font-size:.7rem;">Anda</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= $isSA ? 'badge-success' : 'badge-info' ?>">
                  <?= $isSA ? 'Super Admin' : 'Admin' ?>
                </span>
              </td>
              <td>
                <?php if ($isActive): ?>
                  <span class="badge badge-success">Aktif</span>
                <?php else: ?>
                  <span class="badge" style="background:#6c757d;color:#fff;">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="muted" style="font-size:.85rem;">
                <?= $akun['last_login_at'] ? e(format_tanggal($akun['last_login_at'])) : '-' ?>
              </td>
              <td>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                  <a href="<?= e(url('admin/kelola-akun/edit&id=' . $akun['id'])) ?>"
                     class="btn btn-outline btn-sm">Edit</a>

                  <a href="<?= e(url('admin/kelola-akun/reset-password&id=' . $akun['id'])) ?>"
                     class="btn btn-outline btn-sm">Reset PW</a>

                  <?php if (!$isSelf): ?>
                    <!-- Toggle Aktif -->
                    <form method="POST" action="<?= e(url('admin/kelola-akun/toggle-aktif')) ?>"
                          onsubmit="return confirm('<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= e(addslashes($akun['nama'])) ?>?')">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= (int)$akun['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm"
                              style="color:<?= $isActive ? '#dc3545' : '#28a745' ?>;">
                        <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                      </button>
                    </form>

                    <!-- Hapus -->
                    <form method="POST" action="<?= e(url('admin/kelola-akun/hapus')) ?>"
                          onsubmit="return confirm('HAPUS PERMANEN akun <?= e(addslashes($akun['nama'])) ?>? Tindakan ini tidak dapat dibatalkan.')">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= (int)$akun['id'] ?>">
                      <button type="submit" class="btn btn-sm"
                              style="background:#dc3545;color:#fff;border:none;">Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <p class="muted mt-sm"><?= count($akuns) ?> akun terdaftar.</p>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
