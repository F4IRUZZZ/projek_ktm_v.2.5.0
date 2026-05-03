<?php $pageTitle = 'Login Admin'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="login-wrap">
  <div class="card login-card">
    <div class="card-body">
      <a href="<?= e(base_url('?r=home')) ?>" class="link-back">← Kembali ke Beranda</a>

      <div class="center mt-md">
        <div class="login-logo">👤</div>
        <h2>Login Admin</h2>
        <p class="muted">Khusus petugas akademik ITS</p>
      </div>

      <form method="POST" action="<?= e(base_url('?r=admin/login/submit')) ?>" class="mt-md">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>NIP
          <input type="text" name="nip" required placeholder="Masukkan NIP admin/superadmin"
                 maxlength="18" pattern="[0-9]{18}" inputmode="numeric">
        </label>
        <label>Password
          <input type="password" name="password" required placeholder="Masukkan password">
        </label>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
