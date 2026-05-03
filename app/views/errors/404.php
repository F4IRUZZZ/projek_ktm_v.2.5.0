<?php $pageTitle = '404 Not Found'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="center" style="padding: 80px 0;">
  <h1 style="font-size: 72px; margin: 0;">404</h1>
  <p class="muted">Halaman yang Anda cari tidak ditemukan.</p>
  <a href="<?= e(base_url('?r=home')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
