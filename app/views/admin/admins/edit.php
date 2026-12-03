<?php
/** @var App\Core\View $this */
use App\Core\Yetki;

$r = $row ?? [];
$isNew = empty($r['id']);
$secili = Yetki::rol($r['role'] ?? '') ?: 'icerik';
$min = App\Core\Auth::PASSWORD_MIN;
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni yönetici' : $r['username'], 'active' => 'yoneticiler']);
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni yönetici' : e($r['username']) ?></h1><a class="btn btn-ghost" href="<?= e(admin_path('yoneticiler')) ?>">Listeye dön</a></div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card form-narrow" autocomplete="off">
  <?= csrf_field() ?>
  <label class="fld"><span>Kullanıcı adı</span><input type="text" name="username" required pattern="[A-Za-z0-9._\-]{3,60}" value="<?= e($r['username'] ?? '') ?>"></label>
  <label class="fld"><span>Ad soyad</span><input type="text" name="name" maxlength="120" value="<?= e($r['name'] ?? '') ?>"></label>
  <?php if (!empty($isSelf)): ?>
  <label class="fld"><span>E-posta</span><input type="email" maxlength="190" value="<?= e($r['email'] ?? '') ?>" readonly aria-describedby="eposta-kendi">
    <small id="eposta-kendi">Kendi adresinizi <a href="<?= e(admin_path('profil')) ?>#guv-eposta">Profilim</a> ekranından (mevcut ve yeni adres onayıyla) değiştirin.</small></label>
  <?php else: ?>
  <label class="fld"><span>E-posta</span><input type="email" name="email" maxlength="190" value="<?= e($r['email'] ?? '') ?>">
    <?php if (!empty($r['id'])): ?><small>Değiştirirseniz eski adrese bildirim gider; hesabın bekleyen parola yenileme bağlantıları iptal edilir.</small><?php endif; ?></label>
  <?php endif; ?>
  <label class="fld"><span><?= $isNew ? 'Parola' : 'Yeni parola (değiştirmeyecekseniz boş bırakın)' ?></span><input type="password" name="password" <?= $isNew ? 'required' : '' ?> minlength="<?= $min ?>" maxlength="72" autocomplete="new-password"><small>En az <?= $min ?> karakter; büyük harf, küçük harf ve rakam. Başka biri için belirlenen parola ilk girişte değiştirilmek zorundadır.</small></label>
  <?php if (empty($isSelf)): ?>
  <fieldset class="guv-rol">
    <legend>Rol</legend>
    <?php foreach (Yetki::ROLLER as $k => $ad): ?>
      <label class="check"><input type="radio" name="role" value="<?= e($k) ?>"<?= $secili === $k ? ' checked' : '' ?>> <span><strong><?= e($ad) ?></strong> <small class="muted"><?= e(Yetki::ROL_ACIKLAMA[$k]) ?></small></span></label>
    <?php endforeach; ?>
  </fieldset>
  <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) ($r['is_active'] ?? 1) ? 'checked' : '' ?>> Aktif</label>
  <?php if (!$isNew): ?>
    <?php if ((int) ($r['totp_enabled'] ?? 0) === 1): ?>
    <label class="check"><input type="checkbox" name="totp_sifirla" value="1"> İki adımlı doğrulamayı sıfırla <small class="muted">(telefonunu ve kurtarma kodlarını kaybeden yönetici için; sonraki girişte yalnız parola istenir, kendisi yeniden açabilir)</small></label>
    <?php endif; ?>
    <label class="check"><input type="checkbox" name="oturumlari_kapat" value="1"> Bu yöneticinin açık oturumlarını kapat</label>
    <p class="muted">Parola, rol ya da iki adımlı doğrulama değişirse veya hesap pasifleşirse açık oturumları kendiliğinden kapatılır.</p>
  <?php endif; ?>
  <?php else: ?>
  <p class="muted">Kendi rolünüzü ve durumunuzu değiştiremezsiniz. İki adımlı doğrulama ve oturumlarınız için <a href="<?= e(admin_path('profil')) ?>">Profilim</a>.</p>
  <?php endif; ?>
  <button class="btn btn-primary" type="submit">Kaydet</button>
</form>
