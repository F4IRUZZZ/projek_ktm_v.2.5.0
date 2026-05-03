<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!function_exists('url')) {
    function url(string $r): string {
        return base_url('?r=' . $r);
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Sistem Pelaporan KTM ITS') ?></title>
  <!-- Fix #12: path CSS menggunakan base_url() — tidak hardcoded /projek_ktm/ -->
  <link rel="stylesheet" href="<?= base_url('public/css/style.css') ?>">
</head>
<body>
<header class="navbar">
  <div class="navbar-inner">
    <a href="<?= e(!empty($_SESSION['admin_id']) ? url('admin/dashboard') : url('home')) ?>" class="brand">
    <!-- Fix #12: path logo menggunakan base_url() -->
    <img src="<?= base_url('public/images/Logo_ITS.png') ?>" class="brand-icon" alt="Logo ITS">
      <div>
        <div class="brand-title">Layanan KTM Sementara</div>
        <div class="brand-sub">Institut Teknologi Sepuluh Nopember</div>
      </div>
    </a>
    <nav class="nav-links">
      <?php if (!empty($_SESSION['admin_id'])): ?>
        <span class="nav-user">👤 <?= e($_SESSION['admin_nama']) ?></span>
        <a href="<?= e(url('admin/dashboard')) ?>" class="nav-link">Dashboard</a>
        <a href="<?= e(url('admin/rekap')) ?>" class="nav-link">Rekap Laporan</a>
        <?php if (($_SESSION['admin_role'] ?? '') === 'super_admin'): ?>
          <a href="<?= e(url('admin/kelola-akun')) ?>" class="nav-link">Kelola Akun</a>
        <?php endif; ?>
        <a href="<?= e(url('admin/ktm-template')) ?>" class="nav-link">Template KTM</a>
        <a href="<?= e(url('admin/logout')) ?>" class="btn btn-outline-sm">Logout</a>
      <?php else: ?>
        <a href="<?= e(url('lapor')) ?>" class="nav-link">Lapor KTM</a>
        <a href="<?= e(url('cek-status')) ?>" class="nav-link">Cek Status</a>
        <a href="<?= e(url('admin/login')) ?>" class="btn btn-outline-sm">Login Admin</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container main-content">

<?php if ($flash): ?>
  <?php $cls = $flash['type'] === 'error' ? 'alert-error' : ($flash['type'] === 'success' ? 'alert-success' : 'alert-info'); ?>
  <div class="alert <?= e($cls) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
