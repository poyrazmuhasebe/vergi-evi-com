<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'İki adımlı doğrulama']); ?>
<div class="auth-card">
  <h1>İki adımlı doğrulama</h1>
  <p class="muted">Doğrulayıcı uygulamanızdaki (Google Authenticator, Microsoft Authenticator, Aegis vb.) 6 haneli kodu girin.</p>
  <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(admin_path('giris/dogrulama')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <label class="fld"><span>Doğrulama kodu</span>
      <input type="text" name="kod" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" autofocus required class="guv-kod">
    </label>
    <button class="btn btn-primary btn-block" type="submit">Doğrula ve giriş yap</button>
  </form>
  <details class="guv-kurtarma">
    <summary>Telefonuma erişemiyorum — kurtarma kodu kullan</summary>
    <form method="post" action="<?= e(admin_path('giris/dogrulama')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <label class="fld"><span>Kurtarma kodu</span>
        <input type="text" name="kurtarma" maxlength="20" autocapitalize="off" spellcheck="false" placeholder="xxxxx-xxxxx" required>
        <small>Her kurtarma kodu yalnız bir kez kullanılabilir.</small>
      </label>
      <button class="btn btn-ghost btn-block" type="submit">Kurtarma koduyla giriş yap</button>
    </form>
  </details>
  <form method="post" action="<?= e(admin_path('cikis')) ?>" class="guv-vazgec"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Vazgeç, giriş ekranına dön</button></form>
</div>
