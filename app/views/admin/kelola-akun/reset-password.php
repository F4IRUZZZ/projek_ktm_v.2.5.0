<?php $pageTitle = 'Reset Password'; require __DIR__ . '/../../layouts/header.php'; ?>

<div class="page-head">
  <h2>Reset Password</h2>
  <p class="muted">Setel password baru untuk akun <strong><?= e($akun['nama']) ?></strong></p>
</div>

<div class="card" style="max-width:480px;margin:0 auto;">
  <div class="card-body">

    <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:6px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.9rem;">
      ⚠️ Password lama akan langsung tidak bisa digunakan setelah reset ini.
      Informasikan password baru kepada pemilik akun secara aman.
    </div>

    <form method="POST" action="<?= e(url('admin/kelola-akun/reset-password/simpan')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int)$akun['id'] ?>">

      <div class="form-group">
        <label>Akun</label>
        <input type="text" value="<?= e($akun['nama']) ?> (<?= e($akun['nip']) ?>)"
               disabled style="background:#f5f5f5;">
      </div>

      <div class="form-group">
        <label for="password">Password Baru <span style="color:#dc3545;">*</span></label>
        <input type="password" id="password" name="password"
               placeholder="Minimal 8 karakter"
               minlength="8" required>
      </div>

      <div class="form-group">
        <label for="password_confirm">Konfirmasi Password <span style="color:#dc3545;">*</span></label>
        <input type="password" id="password_confirm" name="password_confirm"
               placeholder="Ulangi password baru"
               minlength="8" required>
      </div>

      <div style="display:flex;gap:.75rem;margin-top:1.5rem;">
        <button type="submit" class="btn btn-primary">Reset Password</button>
        <a href="<?= e(url('admin/kelola-akun')) ?>" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
