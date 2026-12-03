<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'İki adımlı doğrulamayı aç', 'active' => 'profil']); ?>
<div class="page-head"><h1>İki adımlı doğrulamayı aç</h1><a class="btn btn-ghost" href="<?= e(admin_path('profil')) ?>">Vazgeç</a></div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="guv-kurulum">
  <section class="card guv-kart" aria-labelledby="guv-adim1">
    <h2 id="guv-adim1">1. Uygulamaya ekleyin</h2>
    <p>Telefonunuzda bir doğrulayıcı uygulama açın (Google Authenticator, Microsoft Authenticator, Aegis, 2FAS, 1Password…) ve
    “hesap ekle / QR kod tara” ile bu kodu taratın.</p>
    <div class="guv-qr"><?= $qr /* App\Core\QrKod::svg: sunucuda üretilmiş, kaçışlanmış SVG */ ?></div>
    <details class="guv-elle">
      <summary>QR kod taratamıyorum — anahtarı elle gireceğim</summary>
      <dl class="guv-dl">
        <dt>Hesap</dt><dd><?= e($issuer) ?> (<?= e($hesap) ?>)</dd>
        <dt>Anahtar</dt><dd><code class="guv-anahtar"><?= e($anahtar) ?></code></dd>
        <dt>Tür</dt><dd>Zamana dayalı (TOTP), 6 hane, 30 saniye</dd>
      </dl>
    </details>
    <p class="muted">Bu anahtar yalnız bu sayfada gösterilir ve kimseyle paylaşılmamalıdır.</p>
    <form method="post" action="<?= e(admin_path('profil/iki-adimli/yeni')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Yeni anahtar üret</button></form>
  </section>
  <section class="card guv-kart" aria-labelledby="guv-adim2">
    <h2 id="guv-adim2">2. Kodu doğrulayın</h2>
    <form method="post" action="<?= e(admin_path('profil/iki-adimli/ac')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <label class="fld"><span>Uygulamadaki 6 haneli kod</span><input type="text" name="kod" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" class="guv-kod"></label>
      <label class="fld"><span>Mevcut parolanız</span><input type="password" name="parola" required autocomplete="current-password"></label>
      <button class="btn btn-primary" type="submit">Doğrula ve aç</button>
    </form>
    <p class="muted">Açıldıktan sonra 10 adet tek kullanımlık kurtarma kodu bir kez gösterilecek; telefonunuzu kaybederseniz bunlarla giriş yaparsınız.</p>
  </section>
</div>
