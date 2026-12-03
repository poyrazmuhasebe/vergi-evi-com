<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Giriş']); ?>
<div class="auth-card">
  <?php
  // Koyu temada koyu logo (site başlığıyla aynı kural: 'logo_koyu' kaydı varsa ve yönetici yalnız açık logoyu değiştirmediyse).
  $lAcik = App\Core\Media::find('logo'); $lKoyu = App\Core\Media::find('logo_koyu');
  $koyuVar = $lKoyu && (empty($lAcik['file_path']) || !empty($lKoyu['file_path']));
  $logoAlt = setting('site_name', 'Site Adı');
  ?>
  <img src="<?= e(media_url('logo')) ?>" alt="<?= e($logoAlt) ?>" class="auth-logo<?= $koyuVar ? ' logo-acik' : '' ?>" width="180" height="40">
  <?php if ($koyuVar): ?><img src="<?= e(media_url('logo_koyu')) ?>" alt="<?= e($logoAlt) ?>" class="auth-logo logo-koyu" width="180" height="40" loading="lazy"><?php endif; ?>
  <h1>Yönetim paneli girişi</h1>
  <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(admin_path('giris')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <label class="fld"><span>Kullanıcı adı</span>
      <input type="text" name="username" required autocomplete="username" autofocus maxlength="60">
    </label>
    <label class="fld"><span>Parola</span>
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn btn-primary btn-block" type="submit">Giriş yap</button>
  </form>
  <p class="hesap-alt"><a href="<?= e(admin_path('parola-unuttum')) ?>">Parolamı unuttum</a></p>
</div>
