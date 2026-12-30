<?php
declare(strict_types=1);
$path = route_path();
$isAdminLogin = $path === '/admin/login';
$isRegister = $path === '/register';
$errors = $errors ?? [];
$formAction = $isAdminLogin ? '/admin/login' : ($isRegister ? '/register' : '/login');
?>
<section class="form-card panel" style="padding:24px">
  <span class="eyebrow"><svg class="icon icon-sm" aria-hidden="true"><use href="<?= $isAdminLogin ? '#i-shield' : '#i-lock' ?>"/></svg><?= $isAdminLogin ? 'Yönetici tarafı' : ($isRegister ? 'Kullanıcı kaydı' : 'Kullanıcı tarafı') ?></span>
  <h1 style="font-size:30px"><?= $isAdminLogin ? 'Yönetici girişi' : ($isRegister ? 'Hesap oluştur' : 'Giriş yapın') ?></h1>
  <p class="muted small"><?= $isAdminLogin ? 'Katalog yönetimi için yönetici hesabınızla giriş yapın.' : ($isRegister ? 'Normal kullanıcı hesabı oluşturun; yönetici yetkisi bu sayfadan verilmez.' : 'Birleşik API anahtarınıza ve sağlayıcılarınıza erişin.') ?></p>

  <?php foreach ($errors as $err): ?>
    <div class="notice notice-key" role="alert"><?= h((string)$err) ?></div>
  <?php endforeach; ?>

  <form method="post" action="<?= h($base . $formAction) ?>" style="margin-top:14px">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $isRegister ? 'register' : 'login' ?>">
    <label for="username">Kullanıcı adı</label>
    <input id="username" name="username" type="text" required minlength="3" maxlength="60" autocomplete="username" placeholder="ornek_kullanici">
    <label for="password">Parola</label>
    <input id="password" name="password" type="password" required minlength="<?= $isRegister ? 12 : 1 ?>" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" placeholder="<?= $isRegister ? 'En az 12 karakter' : 'Parolanız' ?>">
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isRegister ? 'Hesap oluştur' : 'Giriş yap' ?></button>
      <?php if (!$isAdminLogin): ?>
        <a class="btn btn-ghost" href="<?= h($base . ($isRegister ? '/login' : '/register')) ?>"><?= $isRegister ? 'Zaten hesabım var' : 'Yeni hesap' ?></a>
      <?php endif; ?>
    </div>
  </form>
</section>
