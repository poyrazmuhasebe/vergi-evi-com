<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Kurulum']); ?>
<div class="auth-card">
  <h1>İlk yönetici hesabı</h1>
  <p class="muted">Bu ekran yalnızca hiç yönetici yokken açılır. Kurulum anahtarı <code>app/config/config.php</code> içindeki <code>install_key</code> değeridir.</p>
  <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(admin_path('kurulum')) ?>">
    <?= csrf_field() ?>
    <label class="fld"><span>Kurulum anahtarı</span><input type="password" name="install_key" required autocomplete="off"></label>
    <label class="fld"><span>Ad soyad</span><input type="text" name="name" maxlength="120" value="<?= e(old('name')) ?>"></label>
    <label class="fld"><span>E-posta</span><input type="email" name="email" maxlength="190" value="<?= e(old('email')) ?>"></label>
    <label class="fld"><span>Kullanıcı adı</span><input type="text" name="username" required pattern="[A-Za-z0-9._\-]{3,60}" autocomplete="username"></label>
    <label class="fld"><span>Parola</span><input type="password" name="password" required minlength="12" autocomplete="new-password"><small>En az 12 karakter; büyük harf, küçük harf ve rakam içermeli.</small></label>
    <label class="fld"><span>Parola (tekrar)</span><input type="password" name="password2" required minlength="12" autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Hesabı oluştur</button>
  </form>
</div>
