<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Parola yenileme']); ?>
<div class="auth-card hesap-kart">
  <h1>Yeni parola belirleyin</h1>
  <?php if ($row === null): ?>
    <div class="alert alert-error" role="alert">Bağlantı geçersiz, kullanılmış ya da süresi dolmuş (bağlantılar 30 dakika geçerlidir ve yalnız bir kez kullanılabilir; yeni istek eski bağlantıyı geçersiz kılar).</div>
    <p><a class="btn btn-primary btn-block" href="<?= e(admin_path('parola-unuttum')) ?>">Yeni bağlantı iste</a></p>
    <p class="hesap-alt"><a href="<?= e(admin_path('giris')) ?>">Giriş ekranına dön</a></p>
  <?php else: ?>
    <p>Kullanıcı adı: <strong><?= e($row['username']) ?></strong></p>
    <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(admin_path('parola-yenile')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <input type="text" name="username" value="<?= e($row['username']) ?>" autocomplete="username" hidden readonly>
      <label class="fld"><span>Yeni parola</span>
        <input type="password" name="password" required minlength="<?= App\Core\Auth::PASSWORD_MIN ?>" autocomplete="new-password" autofocus>
        <small>En az <?= App\Core\Auth::PASSWORD_MIN ?> karakter; büyük harf, küçük harf ve rakam içermeli.</small>
      </label>
      <label class="fld"><span>Yeni parola (tekrar)</span>
        <input type="password" name="password2" required minlength="<?= App\Core\Auth::PASSWORD_MIN ?>" autocomplete="new-password">
      </label>
      <button class="btn btn-primary btn-block" type="submit">Parolamı yenile</button>
    </form>
    <p class="muted hesap-alt">Parola yenilenince açık oturumlarınızın tümü kapatılır. İki adımlı doğrulama açıksa girişte kod yine istenir.</p>
  <?php endif; ?>
</div>
