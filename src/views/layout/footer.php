<?php defined('MOBILPROF_ROOT') || exit; ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand" href="/" aria-label="MobilProf ana sayfa">
        <span class="brand-mark" aria-hidden="true">M</span>
        <span class="brand-text">Mobil<span>Prof</span></span>
      </a>
      <p>Uygulama ve oyun bilgilerini tek link ve JSON API ile yayınlayın; hata raporlarını, AdMob ayarlarını ve politikaları tek panelden yönetin.</p>
      <a class="status-pill" href="/health">
        <span class="status-dot" aria-hidden="true"></span>
        Servis durumu
      </a>
    </div>
    <div class="footer-col">
      <h3>Ürün</h3>
      <a href="/docs">API dokümantasyonu</a>
      <a href="/#features">Özellikler</a>
      <a href="/#quickstart">Hızlı başlangıç</a>
      <a href="/admin/">Yönetim paneli</a>
    </div>
    <div class="footer-col">
      <h3>Geliştiriciler</h3>
      <a href="/docs#bilgi-linki">Bilgi linki ve JSON</a>
      <a href="/docs#hatalar">Hata raporlama</a>
      <a href="/docs#anahtar">API anahtarı</a>
      <a href="https://github.com/umttasc52/Mobilprof" target="_blank" rel="noopener">GitHub <span aria-hidden="true">↗</span></a>
    </div>
    <div class="footer-col">
      <h3>Servis</h3>
      <a href="/health">Sağlık kontrolü</a>
      <a href="/docs#kodlar">HTTP hata kodları</a>
      <a href="/docs#politika">Politikalar</a>
      <a href="/app-ads.txt">app-ads.txt</a>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> MobilProf</span>
    <span class="footer-tagline">Uygulamanızın bilgileri, tek linkte.</span>
  </div>
</footer>
<script src="<?= e(asset_url('assets/js/site.js')) ?>" defer></script>
</body>
</html>
