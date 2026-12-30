<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = 'MobilProf — Geliştirici Araçları ve API Platformu';
$pageDescription = 'Mobil uygulamalarınızı, API servislerinizi ve geliştirici araçlarınızı tek merkezden yönetin.';
$pageCanonical = MOBILPROF_BASE_URL . '/';
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080b12">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <link rel="canonical" href="<?= e($pageCanonical) ?>">
  <title><?= e($pageTitle) ?></title>
  <style>
    :root{color-scheme:dark;--bg:#080b12;--panel:#101625;--line:rgba(160,177,211,.14);--text:#f4f6fb;--muted:#98a4ba;--purple:#9b8cff;--cyan:#66e0d2}
    *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:radial-gradient(ellipse at 80% 5%,rgba(105,85,220,.19),transparent 34%),radial-gradient(ellipse at 10% 45%,rgba(48,174,177,.09),transparent 30%),var(--bg);color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;min-height:100vh}
    a{color:inherit;text-decoration:none}.wrap{width:min(1120px,calc(100% - 40px));margin:auto}
    header{height:82px;border-bottom:1px solid var(--line);display:flex;align-items:center}.nav{display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:1.2rem;letter-spacing:-.04em}.mark{width:37px;height:37px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,#a899ff,#6555d9);color:white;box-shadow:0 8px 30px #7565df55}.brand span:last-child span{color:var(--purple)}
    .navlinks{display:flex;align-items:center;gap:26px;color:var(--muted);font-size:.9rem}.navlinks a:hover,.text-link:hover{color:white}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:12px 18px;border:1px solid var(--line);border-radius:12px;font-weight:700;font-size:.9rem;transition:.2s}.btn:hover{transform:translateY(-2px);border-color:#8e80ee}.primary{background:linear-gradient(135deg,#9b8cff,#7060df);border-color:transparent;color:white;box-shadow:0 10px 30px #7666df38}.quiet{background:#ffffff08}
    .hero{padding:100px 0 82px;display:grid;grid-template-columns:1.12fr .88fr;align-items:center;gap:65px}.eyebrow{display:inline-flex;align-items:center;gap:9px;padding:8px 12px;border:1px solid #9b8cff44;background:#9b8cff12;border-radius:999px;color:#c6bdff;font-size:.78rem;font-weight:700;letter-spacing:.04em}.pulse{width:7px;height:7px;border-radius:50%;background:#68e2c7;box-shadow:0 0 12px #68e2c7}
    h1{font-size:clamp(2.8rem,6vw,5.25rem);line-height:1.03;letter-spacing:-.065em;margin:23px 0 20px;max-width:680px}h1 em{font-style:normal;color:var(--purple)}.lead{color:var(--muted);font-size:1.08rem;line-height:1.8;max-width:590px}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:30px}.subnote{margin-top:22px;color:#77839a;font-size:.82rem}
    .terminal{border:1px solid #a89cff35;background:linear-gradient(145deg,#151b2c,#0d1220);border-radius:20px;box-shadow:0 28px 90px #0008;overflow:hidden;transform:rotate(1deg)}.terminal-top{height:48px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:7px;padding:0 17px;color:#8390a8;font-size:.75rem}.dot{width:8px;height:8px;border-radius:50%;background:#59647a}.terminal-title{margin-left:auto}.terminal-body{padding:23px 22px 27px;font: .83rem/2.05 ui-monospace,SFMono-Regular,Consolas,monospace;color:#b7c3d8}.code-muted{color:#71809c}.code-purple{color:#b5aaff}.code-green{color:#7ce2c7}.code-cyan{color:#7ad8ee}.response{margin-top:17px;padding:13px 15px;border-radius:11px;background:#080d17;border:1px solid var(--line);color:#83dfc4}
    .section{padding:55px 0 90px}.section-head{text-align:center;max-width:650px;margin:0 auto 35px}.section-head h2{font-size:clamp(1.8rem,4vw,2.6rem);letter-spacing:-.045em;margin:0 0 12px}.section-head p{color:var(--muted);line-height:1.7;margin:0}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.card{padding:25px;border:1px solid var(--line);border-radius:17px;background:linear-gradient(145deg,#ffffff08,#ffffff03)}.icon{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:#9b8cff18;color:#b8adff;font-size:1.2rem}.card h3{margin:19px 0 9px;font-size:1.05rem}.card p{margin:0;color:var(--muted);font-size:.91rem;line-height:1.7}
    .cta{margin:0 auto 80px;padding:34px;border:1px solid #9b8cff35;border-radius:20px;background:linear-gradient(110deg,#8c7cff1b,#5ad9ca0b);display:flex;align-items:center;justify-content:space-between;gap:25px}.cta h2{margin:0 0 8px;font-size:1.55rem;letter-spacing:-.04em}.cta p{margin:0;color:var(--muted);line-height:1.6}
    footer{border-top:1px solid var(--line);padding:25px 0;color:#77839a;font-size:.82rem}.foot{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}.footlinks{display:flex;gap:20px}
    @media(max-width:820px){.hero{grid-template-columns:1fr;gap:42px;padding:70px 0 60px}.terminal{max-width:600px;width:100%;transform:none}.grid{grid-template-columns:1fr 1fr}.navlinks{gap:14px}.navlinks .hide-mobile{display:none}}
    @media(max-width:560px){.wrap{width:min(100% - 30px,1120px)}header{height:70px}.navlinks{gap:9px}.navlinks .btn{padding:10px 12px;font-size:.8rem}.hero{padding-top:58px}h1{font-size:2.8rem}.lead{font-size:1rem}.grid{grid-template-columns:1fr}.cta{align-items:flex-start;flex-direction:column;padding:25px}.terminal-body{font-size:.73rem;padding:17px}}
  </style>
</head>
<body>
<header><div class="wrap nav">
  <a class="brand" href="/" aria-label="MobilProf ana sayfa"><span class="mark">M</span><span>Mobil<span>Prof</span></span></a>
  <nav class="navlinks" aria-label="Ana menü"><a class="hide-mobile" href="#ozellikler">Özellikler</a><a class="hide-mobile" href="/docs">Dokümantasyon</a><a class="btn quiet" href="/admin/">Admin girişi</a></nav>
</div></header>
<main>
  <section class="wrap hero">
    <div>
      <span class="eyebrow"><span class="pulse"></span> GELİŞTİRİCİ PLATFORMU</span>
      <h1>Fikirlerini <em>çalışan</em> ürünlere dönüştür.</h1>
      <p class="lead">MobilProf; mobil uygulama yönetimi, geliştirici araçları ve SuperFreeAPI altyapısını tek merkezde buluşturur. Projelerini yönet, servislerini takip et ve geliştirmeye odaklan.</p>
      <div class="actions"><a class="btn primary" href="/admin/">Yönetim paneline git <span aria-hidden="true">→</span></a><a class="btn quiet" href="/docs">API dokümantasyonu</a></div>
      <p class="subnote">Güvenli yönetici girişi · Mobil uyumlu kontrol paneli · API odaklı altyapı</p>
    </div>
    <div class="terminal" aria-label="SuperFreeAPI örnek yanıtı">
      <div class="terminal-top"><span class="dot"></span><span class="dot"></span><span class="dot"></span><span class="terminal-title">SuperFreeAPI / response</span></div>
      <div class="terminal-body">
        <div class="code-muted">GET /health</div>
        <div><span class="code-purple">HTTP/1.1</span> <span class="code-green">200 OK</span></div>
        <div>{</div>
        <div>&nbsp;&nbsp;<span class="code-cyan">"status"</span>: <span class="code-green">"ok"</span>,</div>
        <div>&nbsp;&nbsp;<span class="code-cyan">"service"</span>: <span class="code-green">"SuperFreeAPI"</span>,</div>
        <div>&nbsp;&nbsp;<span class="code-cyan">"database"</span>: <span class="code-green">"connected"</span></div>
        <div>}</div>
        <div class="response">✓ Servis hazır · Veritabanı bağlantısı aktif</div>
      </div>
    </div>
  </section>
  <section class="section" id="ozellikler"><div class="wrap">
    <div class="section-head"><h2>Projelerin için tek kontrol merkezi</h2><p>Geliştirme ve yönetim süreçlerini sadeleştiren araçlar, ihtiyacın olan yerde.</p></div>
    <div class="grid">
      <article class="card"><span class="icon" aria-hidden="true">⌘</span><h3>SuperFreeAPI</h3><p>OpenAI uyumlu API uç noktaları, model listesi ve sağlayıcı yönlendirmesi.</p></article>
      <article class="card"><span class="icon" aria-hidden="true">▦</span><h3>Uygulama yönetimi</h3><p>Uygulama bilgilerini, sürümlerini ve API kimlik bilgilerini tek panelden düzenle.</p></article>
      <article class="card"><span class="icon" aria-hidden="true">◈</span><h3>Güvenli yönetim</h3><p>Oturum koruması, CSRF doğrulaması ve başarısız giriş denemelerine karşı sınırlandırma.</p></article>
    </div>
  </div></section>
  <section class="wrap cta"><div><h2>Yönetim paneline hazır mısın?</h2><p>Yönetici hesabınla giriş yap veya ilk kurulumda yönetici kaydını oluştur.</p></div><a class="btn primary" href="/admin/">Panele giriş yap <span aria-hidden="true">→</span></a></section>
</main>
<footer><div class="wrap foot"><span>© <?= date('Y') ?> MobilProf. Tüm hakları saklıdır.</span><div class="footlinks"><a href="/docs">Dokümantasyon</a><a href="/health">Sistem durumu</a><a href="/admin/">Yönetim</a></div></div></footer>
</body>
</html>
