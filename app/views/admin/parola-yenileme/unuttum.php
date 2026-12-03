<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Parolamı unuttum']); ?>
<div class="auth-card hesap-kart">
  <h1>Parolamı unuttum</h1>
  <?php if (!empty($sonuc)): ?>
    <div class="alert alert-success" role="status">
      <?php if ($sonuc['yol'] === 'eposta'): ?>
        Bu adres kayıtlı bir yönetici hesabına aitse, parola yenileme bağlantısı <strong class="hesap-maske"><?= e($sonuc['maske']) ?></strong> adresine gönderildi.
      <?php elseif ($sonuc['maske'] !== null): ?>
        Parola yenileme bağlantısı hesabınızın kayıtlı e-posta adresine gönderildi: <strong class="hesap-maske"><?= e($sonuc['maske']) ?></strong>
      <?php else: ?>
        Bu kullanıcı adıyla kayıtlı ve e-posta adresi tanımlı bir hesap varsa, parola yenileme bağlantısı kayıtlı adrese gönderildi.
      <?php endif; ?>
    </div>
    <p class="muted">E-postada kullanıcı adınız da yazar. Bağlantı 30 dakika geçerlidir ve yalnız bir kez kullanılabilir. Birkaç dakika içinde gelmezse istenmeyen (spam) klasörüne bakın.</p>
    <p class="muted">Kayıtlı e-posta adresiniz yoksa ya da adrese erişemiyorsanız bir tam yöneticiden parolanızı sıfırlamasını isteyin.</p>
    <p><a class="btn btn-ghost btn-block" href="<?= e(admin_path('giris')) ?>">Giriş ekranına dön</a></p>
  <?php else: ?>
    <p class="muted">Kullanıcı adınızı ya da yönetici hesabınıza kayıtlı e-posta adresinizi yazın. Yenileme bağlantısı hesabın kayıtlı e-posta adresine gönderilir.</p>
    <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(admin_path('parola-unuttum')) ?>" autocomplete="on">
      <?= csrf_field() ?>
      <label class="fld"><span>Kullanıcı adı ya da e-posta</span>
        <input type="text" name="kimlik" required maxlength="190" autocomplete="username" autocapitalize="off" spellcheck="false" autofocus>
      </label>
      <button class="btn btn-primary btn-block" type="submit">Yenileme bağlantısı gönder</button>
    </form>
    <p class="hesap-alt"><a href="<?= e(admin_path('giris')) ?>">Giriş ekranına dön</a></p>
  <?php endif; ?>
</div>
