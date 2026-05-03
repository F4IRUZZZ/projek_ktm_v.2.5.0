<?php $pageTitle = 'Tambah Akun Admin'; require __DIR__ . '/../../layouts/header.php'; ?>

<div class="page-head">
  <h2>Tambah Akun Admin</h2>
  <p class="muted">Buat akun baru untuk Admin atau Super Admin</p>
</div>

<div class="card" style="max-width:560px;margin:0 auto;">
  <div class="card-body">
    <form method="POST" action="<?= e(url('admin/kelola-akun/tambah/simpan')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-group">
        <label for="nip">NIP <span style="color:#dc3545;">*</span></label>
        <input type="text" id="nip" name="nip"
               value="<?= e($_POST['nip'] ?? '') ?>"
               placeholder="18 digit numerik"
               maxlength="18" pattern="[0-9]{18}"
               inputmode="numeric" required>
        <small class="muted">Contoh: 199003152015041001</small>
      </div>

      <div class="form-group">
        <label for="nama">Nama Lengkap <span style="color:#dc3545;">*</span></label>
        <input type="text" id="nama" name="nama"
               value="<?= e($_POST['nama'] ?? '') ?>"
               placeholder="Nama lengkap sesuai identitas"
               maxlength="100" required>
      </div>

      <div class="form-group">
        <label for="role">Role <span style="color:#dc3545;">*</span></label>
        <select id="role" name="role" required>
          <option value="admin"       <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="super_admin" <?= ($_POST['role'] ?? '') === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
        </select>
      </div>

      <div class="form-group">
        <label for="password">Password <span style="color:#dc3545;">*</span></label>
        <input type="password" id="password" name="password"
               placeholder="Minimal 8 karakter"
               minlength="8" required>
      </div>

      <div class="form-group">
        <label for="password_confirm">Konfirmasi Password <span style="color:#dc3545;">*</span></label>
        <input type="password" id="password_confirm" name="password_confirm"
               placeholder="Ulangi password"
               minlength="8" required>
      </div>

      <div style="display:flex;gap:.75rem;margin-top:1.5rem;">
        <button type="submit" class="btn btn-primary">Simpan Akun</button>
        <a href="<?= e(url('admin/kelola-akun')) ?>" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
