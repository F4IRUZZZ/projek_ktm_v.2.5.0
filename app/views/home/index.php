<?php $pageTitle = 'Beranda'; require __DIR__ . '/../layouts/header.php'; ?>

<section class="hero-single">
  <div class="badge-pill">🛡 Layanan Resmi Akademik ITS</div>

  <div class="card card-hover card-single mt-lg">
    <div class="card-body">
      <h3>Pengajuan KTM Pengganti</h3>
      <p class="muted">
        Ajukan laporan kehilangan atau kerusakan KTM.<br>
        Tidak perlu login — cukup masukkan NRP Anda.
      </p>
      <a href="<?= e(base_url('?r=lapor')) ?>" class="btn btn-primary btn-block btn-lg">
        Lapor KTM Sekarang →
      </a>
    </div>
  </div>

  <div class="home-info mt-md">
    <div class="info-box info-red">
      <h4>🔍 KTM Hilang</h4>
      <p>Dokumen yang perlu disiapkan:</p>
      <ul>
        <li>Surat Laporan Kehilangan dari kantor polisi</li>
        <li>Format: PDF / JPG / PNG (maks. 2MB)</li>
      </ul>
    </div>
    <div class="info-box info-orange">
      <h4>🔧 KTM Rusak</h4>
      <p>Dokumen yang perlu disiapkan:</p>
      <ul>
        <li>Foto KTM yang rusak sebagai bukti</li>
        <li>Format: JPG / PNG (maks. 2MB)</li>
      </ul>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>