<?php $pageTitle = 'Edit Akun Admin'; require __DIR__ . '/../../layouts/header.php'; ?>

<div class="page-head">
  <h2>Edit Akun Admin</h2>
  <p class="muted">Ubah nama, role, atau status akun</p>
</div>

<div class="card" style="max-width:560px;margin:0 auto;">
  <div class="card-body">
    <form method="POST" action="<?= e(url('admin/kelola-akun/edit/simpan')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int)$akun['id'] ?>">

      <div class="form-group">
        <label>NIP</label>
        <input type="text" value="<?= e($akun['nip']) ?>" disabled
               style="background:#f5f5f5;cursor:not-allowed;">
        <small class="muted">NIP tidak dapat diubah.</small>
      </div>

      <div class="form-group">
        <label for="nama">Nama Lengkap <span style="color:#dc3545;">*</span></label>
        <input type="text" id="nama" name="nama"
               value="<?= e($_POST['nama'] ?? $akun['nama']) ?>"
               maxlength="100" required>
      </div>

      <div class="form-group">
        <label for="role">Role <span style="color:#dc3545;">*</span></label>
        <?php $currentRole = $_POST['role'] ?? $akun['role']; ?>
        <?php $isSelf = (int)$akun['id'] === (int)$_SESSION['admin_id']; ?>
        <select id="role" name="role" <?= $isSelf ? 'disabled' : '' ?> required>
          <option value="admin"       <?= $currentRole === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="super_admin" <?= $currentRole === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
        </select>
        <?php if ($isSelf): ?>
          <input type="hidden" name="role" value="super_admin">
          <small class="muted">Anda tidak dapat mengubah role akun sendiri.</small>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
          <input type="checkbox" name="is_active" value="1"
                 <?= ($akun['is_active'] ?? 1) ? 'checked' : '' ?>
                 <?= $isSelf ? 'disabled' : '' ?>>
          Akun Aktif
        </label>
        <?php if ($isSelf): ?>
          <input type="hidden" name="is_active" value="1">
          <small class="muted">Anda tidak dapat menonaktifkan akun sendiri.</small>
        <?php endif; ?>
      </div>

      <div style="display:flex;gap:.75rem;margin-top:1.5rem;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="<?= e(url('admin/kelola-akun')) ?>" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
