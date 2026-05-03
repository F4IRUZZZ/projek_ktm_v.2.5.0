<?php $pageTitle = 'Form Pelaporan'; require __DIR__ . '/../layouts/header.php'; ?>

<div class="page-head">
  <a href="<?= e(base_url('?r=home')) ?>" class="link-back">← Beranda</a>
  <h2>Form Pelaporan KTM</h2>
  <p class="muted">Lengkapi formulir untuk melaporkan kehilangan atau kerusakan KTM.</p>
</div>

<div class="card">
  <div class="card-body">

    <!-- Langkah 1: Lookup mahasiswa -->
    <form method="GET" action="" class="lookup-box">
      <input type="hidden" name="r" value="lapor">
      <h3>1. Cari Data Mahasiswa</h3>
      <div class="grid-2">
        <label>NRP
          <input type="text" name="nrp" value="<?= e($nrp) ?>" placeholder="Contoh: 5025211001">
        </label>
        <label>Nama
          <input type="text" name="nama" value="<?= e($nama) ?>" placeholder="Contoh: Ahmad">
        </label>
      </div>
      <button type="submit" class="btn btn-primary">Cari Data</button>

      <?php if (($nrp !== '' || $nama !== '') && !$mhs && empty($kandidat)): ?>
        <div id="modalNrp" class="modal-overlay" onclick="if(event.target===this)window.location.href='<?= e(base_url('?r=lapor')) ?>'">
          <div class="modal-box">
            <div class="modal-icon">⚠️</div>
            <h3>Data Tidak Ditemukan</h3>
            <p class="muted">NRP atau nama yang kamu masukkan tidak terdaftar di database mahasiswa. Pastikan data yang dimasukkan sudah benar.</p>
            <a href="<?= e(base_url('?r=lapor')) ?>" class="btn btn-primary">Coba Lagi</a>
          </div>
        </div>
        <script>document.getElementById('modalNrp').style.display='flex';</script>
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
                    <a href="<?= e(base_url('?r=lapor&nrp=' . urlencode($k['nrp']))) ?>"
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
        <div class="found-card">
          <p class="found-title">✓ Data ditemukan:</p>
          <dl>
            <dt>NRP</dt><dd><?= e($mhs['nrp']) ?></dd>
            <dt>Nama</dt><dd><?= e($mhs['nama']) ?></dd>
            <dt>Program Studi</dt><dd><?= e($mhs['prodi']) ?></dd>
            <dt>Status</dt>
            <dd class="<?= $mhs['status_aktif'] ? 'text-success' : 'text-danger' ?>">
              <?= $mhs['status_aktif'] ? 'Aktif' : 'Tidak Aktif' ?>
            </dd>
          </dl>
        </div>
      <?php endif; ?>
    </form>

    <!-- Langkah 2: Form submit laporan -->
    <?php if ($mhs): ?>
      <form method="POST"
            action="<?= e(base_url('?r=lapor/submit')) ?>"
            enctype="multipart/form-data"
            class="mt-lg">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="nrp" value="<?= e($mhs['nrp']) ?>">

        <div class="step-block">
          <h3>2. Data Kontak</h3>
          <label>Alamat Email (Pribadi)
            <input type="email" name="email" placeholder="Contoh: nama@student.its.ac.id" required>
          </label>
          <!-- Fix #13: label terasosiasi dengan input via for/id -->
          <label for="telepon">Nomor Telepon Aktif</label>
          <input type="tel" id="telepon" name="telepon" placeholder="Contoh: 08123456789" required>
        </div>

        <div class="step-block">
          <h3>3. Jenis Penggantian KTM</h3>
          <div class="radio-group">
            <label><input type="radio" name="status_ktm" value="hilang" id="r-hilang" checked> 🔍 Hilang</label>
            <label><input type="radio" name="status_ktm" value="rusak" id="r-rusak"> 🔧 Rusak</label>
            <label><input type="radio" name="status_ktm" value="belum_tercetak" id="r-bt"> 📦 Belum Tercetak</label>
          </div>
        </div>

        <div class="step-block bg-amber" id="uploadBlock">
          <h3>4. Upload Dokumen</h3>
          <div id="uploadHilang">
            <label>Upload Surat Laporan Polisi (PDF/JPG/PNG, max 2MB)
              <input type="file" name="dokumen" id="fileHilang" accept=".pdf,.jpg,.jpeg,.png">
            </label>
            <p class="muted">Silakan upload SLP yang sudah dibuat di kantor polisi.</p>
          </div>
          <div id="uploadRusak" hidden>
            <label>Upload Foto KTM Rusak (JPG/PNG, max 2MB)
              <input type="file" name="dokumen" id="fileRusak" accept=".jpg,.jpeg,.png" disabled>
            </label>
            <p class="muted">Silakan upload foto KTM yang rusak sebagai bukti.</p>
          </div>
        </div>

        <div class="step-block bg-amber" id="biayaBlock">
          <h3>5. Persetujuan Biaya</h3>
          <p class="muted">Penggantian KTM dikenakan biaya <strong>Rp50.000</strong> yang dibayarkan secara tunai di loket akademik.</p>
          <label class="checkbox-label">
            <input type="checkbox" name="biaya_disetujui" id="chkBiaya" value="1">
            Saya menyetujui biaya penggantian KTM sebesar Rp50.000 (dibayar tunai)
          </label>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Submit Laporan</button>
          <a href="<?= e(base_url('?r=lapor')) ?>" class="btn btn-outline">Reset Form</a>
        </div>
      </form>

      <script>
        const radios   = document.querySelectorAll('input[name="status_ktm"]');
        const upBlock  = document.getElementById('uploadBlock');
        const upHilang = document.getElementById('uploadHilang');
        const upRusak  = document.getElementById('uploadRusak');
        const fileH    = document.getElementById('fileHilang');
        const fileR    = document.getElementById('fileRusak');
        const biayaBlk = document.getElementById('biayaBlock');
        const chkBiaya = document.getElementById('chkBiaya');

        function updateForm() {
          const val = document.querySelector('input[name="status_ktm"]:checked').value;

          if (val === 'belum_tercetak') {
            upBlock.hidden  = true;
            biayaBlk.hidden = true;
            fileH.disabled  = true;
            fileR.disabled  = true;
            chkBiaya.required = false;
          } else {
            upBlock.hidden  = false;
            biayaBlk.hidden = false;
            chkBiaya.required = true;

            if (val === 'hilang') {
              upHilang.hidden = false; fileH.disabled = false;
              upRusak.hidden  = true;  fileR.disabled = true;
            } else {
              upHilang.hidden = true;  fileH.disabled = true;
              upRusak.hidden  = false; fileR.disabled = false;
            }
          }
        }

        radios.forEach(r => r.addEventListener('change', updateForm));
        updateForm();
      </script>
    <?php endif; ?>

  </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
