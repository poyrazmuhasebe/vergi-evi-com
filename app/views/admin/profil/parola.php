<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Parola', 'active' => 'parola']);
$min = App\Core\Auth::PASSWORD_MIN; ?>
<div class="page-head"><h1>Parola değiştir</h1><a class="btn btn-ghost" href="<?= e(admin_path('profil')) ?>">Profilim ve güvenlik</a></div>
<?php if (!empty($admin['must_change_password'])): ?><div class="alert alert-warning">Devam etmeden önce parolanızı değiştirmeniz gerekiyor.</div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card form-narrow">
  <?= csrf_field() ?>
  <label class="fld"><span>Mevcut parola</span><input type="password" name="current" required autocomplete="current-password"></label>
  <label class="fld"><span>Yeni parola</span><input type="password" name="password" required minlength="<?= $min ?>" maxlength="72" autocomplete="new-password"><small>En az <?= $min ?> karakter; büyük harf, küçük harf ve rakam. Uzun bir parola cümlesi (ör. dört-beş sözcük) hem güçlü hem akılda kalıcıdır.</small></label>
  <label class="fld"><span>Yeni parola (tekrar)</span><input type="password" name="password2" required minlength="<?= $min ?>" maxlength="72" autocomplete="new-password"></label>
  <p class="muted">Parolanız değişince bu tarayıcı dışındaki açık oturumlarınız kapatılır.</p>
  <button class="btn btn-primary" type="submit">Kaydet</button>
</form>
