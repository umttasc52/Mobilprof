<?php
declare(strict_types=1);
$isRegister = route_path() === '/register';
$errors = $errors ?? [];
?>
<section class="form-card card">
  <span class="eyebrow"><?= $isRegister ? 'Hesap oluştur' : 'Tekrar hoş geldin' ?></span>
  <h1 style="font-size:32px"><?= $isRegister ? 'Başlayın' : 'Giriş yapın' ?></h1>
  <p class="muted small"><?= $isRegister ? 'İlk kayıt yapan kullanıcı yönetici olur ve katalogu tanımlayabilir.' : 'Birleşik API anahtarınıza ve sağlayıcı kasanıza erişin.' ?></p>

  <?php foreach ($errors as $err): ?>
    <div class="notice notice-key" role="alert"><?= h((string)$err) ?></div>
  <?php endforeach; ?>

  <form method="post" action="<?= h($base . ($isRegister ? '/register' : '/login')) ?>">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $isRegister ? 'register' : 'login' ?>">
    <label for="username">Kullanıcı adı</label>
    <input id="username" name="username" type="text" required minlength="3" maxlength="60" autocomplete="username" placeholder="ornek_kullanici">
    <label for="password">Parola</label>
    <input id="password" name="password" type="password" required minlength="<?= $isRegister ? 12 : 1 ?>" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" placeholder="<?= $isRegister ? 'En az 12 karakter' : 'Parolanız' ?>">
    <div class="form-actions">
      <button type="submit" class="btn"><?= $isRegister ? 'Hesap oluştur' : 'Giriş yap' ?></button>
      <a class="btn btn-ghost" href="<?= h($base . ($isRegister ? '/login' : '/register')) ?>"><?= $isRegister ? 'Zaten hesabım var' : 'Yeni hesap' ?></a>
    </div>
  </form>
</section>
