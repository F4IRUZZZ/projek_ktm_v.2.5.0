</main>
<footer class="footer">
  <div class="container">
    <p>© <?= date('Y') ?> Direktorat Pendidikan Sarjana dan Pascasarjana — Institut Teknologi Sepuluh Nopember</p>
    <p class="footer-sub">Sistem Pelaporan Kehilangan &amp; Kerusakan KTM</p>
  </div>
</footer>
<script src="/projek_ktm/public/js/app.js"></script>
<!-- Lightbox -->
<div id="lightbox" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:9999;align-items:center;justify-content:center;" onclick="closeLightbox()">
  <button onclick="closeLightbox()" style="position:absolute;top:16px;right:20px;background:none;border:none;color:#fff;font-size:2rem;cursor:pointer;line-height:1;">✕</button>
  <img id="lightbox-img" src="" style="max-width:90vw;max-height:88vh;border-radius:8px;box-shadow:0 8px 32px rgba(0,0,0,0.5);" onclick="event.stopPropagation()">
</div>
<script>
function openLightbox(src) {
  const ext = src.split('.').pop().toLowerCase();
  if (ext === 'pdf') {
    window.open(src, '_blank');
    return;
  }
  document.getElementById('lightbox-img').src = src;
  const lb = document.getElementById('lightbox');
  lb.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeLightbox() {
  document.getElementById('lightbox').style.display = 'none';
  document.getElementById('lightbox-img').src = '';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeLightbox();
});
</script>

</body>
</html>