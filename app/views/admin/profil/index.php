<?php
/** @var App\Core\View $this */
$this->layout('layouts/admin', ['title' => 'Profilim ve güvenlik', 'active' => 'profil']);
$tarih = static fn (?string $d): string => $d ? date('d.m.Y H:i', (int) strtotime($d)) : '—';
/** Tarayıcı bilgisinden kısa ad (yalnız gösterim) */
$tarayici = static function (string $ua): string {
    $b = match (true) {
        str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'Firefox/') => 'Firefox',
        str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari', default => 'Tarayıcı',
    };
    $o = match (true) {
        str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
        str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => '',
    };
    return $b . ($o !== '' ? ' · ' . $o : '');
};
?>
<div class="page-head"><h1>Profilim ve güvenlik</h1><a class="btn btn-ghost" href="<?= e(admin_path('parola')) ?>"><?= icon('lock') ?> Parola değiştir</a></div>

<section class="card guv-kart" aria-labelledby="guv-hesap">
  <h2 id="guv-hesap">Hesap</h2>
  <dl class="guv-dl">
    <dt>Kullanıcı adı</dt><dd><?= e($u['username']) ?></dd>
    <dt>E-posta</dt><dd><?= (string) $u['email'] !== '' ? e($u['email']) : '<span class="muted">Tanımlı değil — "Parolamı unuttum" kullanılamaz</span>' ?></dd>
    <dt>Rol</dt><dd><?= e($rolAdi) ?></dd>
    <dt>Yetkiler</dt><dd><?= $izinler ? e(implode(', ', $izinler)) : '—' ?></dd>
    <dt>Bu girişiniz</dt><dd><?= e($tarih($u['last_login_at'])) ?><?= $u['last_login_ip'] ? ' · IP ' . e($u['last_login_ip']) : '' ?></dd>
    <dt>Bir önceki girişiniz</dt><dd><?= e($tarih($u['prev_login_at'])) ?><?= $u['prev_login_ip'] ? ' · IP ' . e($u['prev_login_ip']) : '' ?></dd>
  </dl>
  <p class="muted">Bir önceki girişi siz yapmadıysanız parolanızı hemen değiştirin ve aşağıdan diğer oturumları kapatın.</p>
</section>

<section class="card guv-kart hesap-eposta" id="guv-eposta" aria-labelledby="guv-eposta-b">
  <h2 id="guv-eposta-b">E-posta adresi</h2>
  <p class="muted">Parola yenileme bağlantıları bu adrese gönderilir. Değişiklik için onay bağlantısı <strong>mevcut adresinize</strong>,
  doğrulama bağlantısı <strong>yeni adrese</strong> gider; adres ancak ikisi de onaylanınca değişir (24 saat). Böylece oturumunuz ele
  geçirilse bile adresiniz sizin onayınız olmadan değiştirilemez.</p>
  <?php if (!empty($epostaBekleyen)): $eb = $epostaBekleyen; ?>
    <div class="alert alert-warning hesap-bekleyen">
      Bekleyen değişiklik: <strong class="hesap-maske"><?= e(App\Core\HesapKurtarma::maskEmail((string) $eb['new_email'])) ?></strong>
      · mevcut adres onayı: <?= $eb['old_token_hash'] === null ? 'gerekmiyor' : ($eb['old_confirmed_at'] ? 'verildi' : 'bekleniyor') ?>
      · yeni adres doğrulaması: <?= $eb['new_confirmed_at'] ? 'verildi' : 'bekleniyor' ?>
      · son geçerlilik: <?= e($tarih((string) $eb['expires_at'])) ?>
    </div>
    <form method="post" action="<?= e(admin_path('profil/eposta/iptal')) ?>"><?= csrf_field() ?>
      <button class="btn btn-ghost" type="submit">Bekleyen isteği iptal et</button></form>
  <?php endif; ?>
  <?php if ((string) $u['email'] === '' && $u['role'] !== 'admin'): ?>
    <p>Kayıtlı bir e-posta adresiniz olmadığı için değişiklik onayı gönderilemiyor. Adresinizi bir tam yönetici <em>Yöneticiler</em> ekranından ekleyebilir.</p>
  <?php else: ?>
    <form method="post" action="<?= e(admin_path('profil/eposta')) ?>" class="hesap-form" autocomplete="off">
      <?= csrf_field() ?>
      <label class="fld"><span>Yeni e-posta adresi</span><input type="email" name="yeni_eposta" required maxlength="190" autocomplete="email"></label>
      <label class="fld"><span>Mevcut parolanız</span><input type="password" name="parola" required autocomplete="current-password"></label>
      <?php if ($totpOn): ?>
        <label class="fld"><span>Doğrulama ya da kurtarma kodu</span><input type="text" name="kod" required autocomplete="one-time-code" maxlength="20"></label>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= (string) $u['email'] === '' ? 'Doğrulama bağlantısı gönder' : 'Onay bağlantılarını gönder' ?></button>
    </form>
  <?php endif; ?>
</section>

<section class="card guv-kart" aria-labelledby="guv-2fa">
  <h2 id="guv-2fa">İki adımlı doğrulama <?= $totpOn ? '<span class="badge badge-ok">Açık</span>' : '<span class="badge">Kapalı</span>' ?></h2>
  <?php if (!$totpOn): ?>
    <p>Açıldığında girişte parolanızdan sonra telefonunuzdaki doğrulayıcı uygulamanın ürettiği 6 haneli kod da istenir. Parolanız
    ele geçirilse bile hesabınıza girilemez. İsteğe bağlıdır; dilediğiniz zaman kapatabilirsiniz.</p>
    <a class="btn btn-primary" href="<?= e(admin_path('profil/iki-adimli')) ?>"><?= icon('shield') ?> İki adımlı doğrulamayı aç</a>
  <?php else: ?>
    <p>Girişte doğrulayıcı uygulama kodu isteniyor. Kullanılmamış kurtarma kodu: <strong><?= (int) $kalanKod ?></strong> / <?= App\Core\Totp::RECOVERY_COUNT ?>.</p>
    <?php if ($kalanKod <= 3): ?><div class="alert alert-warning">Kurtarma kodunuz azaldı. Yeni kodlar oluşturun.</div><?php endif; ?>
    <div class="guv-islemler">
      <form method="post" action="<?= e(admin_path('profil/iki-adimli/kodlar')) ?>" class="card guv-onay" autocomplete="off">
        <?= csrf_field() ?>
        <h3>Yeni kurtarma kodları</h3>
        <p class="muted">Eski kodların tümü geçersiz olur.</p>
        <label class="fld"><span>Parola</span><input type="password" name="parola" required autocomplete="current-password"></label>
        <label class="fld"><span>Doğrulama kodu</span><input type="text" name="kod" required inputmode="numeric" autocomplete="one-time-code" maxlength="20"></label>
        <button class="btn btn-ghost" type="submit">Yeni kodlar oluştur</button>
      </form>
      <form method="post" action="<?= e(admin_path('profil/iki-adimli/kapat')) ?>" class="card guv-onay" autocomplete="off">
        <?= csrf_field() ?>
        <h3>İki adımlı doğrulamayı kapat</h3>
        <p class="muted">Girişte yalnız parola istenir.</p>
        <label class="fld"><span>Parola</span><input type="password" name="parola" required autocomplete="current-password"></label>
        <label class="fld"><span>Doğrulama ya da kurtarma kodu</span><input type="text" name="kod" required autocomplete="one-time-code" maxlength="20"></label>
        <button class="btn btn-danger" type="submit" data-confirm="İki adımlı doğrulama kapatılsın mı?">Kapat</button>
      </form>
    </div>
  <?php endif; ?>
</section>

<section class="card guv-kart" aria-labelledby="guv-oturum">
  <h2 id="guv-oturum">Açık oturumlar</h2>
  <p class="muted">Yönetim paneline giriş yapılmış tarayıcılar. Tanımadığınız bir oturum varsa kapatın ve parolanızı değiştirin.</p>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Tarayıcı</th><th>IP</th><th>Giriş</th><th>Son etkinlik</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($oturumlar as $o): $bu = (int) $o['id'] === (int) $buOturum; ?>
      <tr>
        <td><?= e($tarayici((string) $o['user_agent'])) ?><?= $bu ? ' <span class="badge badge-ok">Bu oturum</span>' : '' ?></td>
        <td><?= e($o['ip']) ?></td>
        <td class="nowrap"><?= e($tarih($o['created_at'])) ?></td>
        <td class="nowrap"><?= e($tarih($o['last_seen_at'])) ?></td>
        <td class="actions"><?php if (!$bu): ?><form method="post" action="<?= e(admin_path('profil/oturumlar/' . (int) $o['id'] . '/kapat')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Kapat</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (count($oturumlar) > 1): ?>
  <form method="post" action="<?= e(admin_path('profil/oturumlar/digerleri')) ?>"><?= csrf_field() ?>
    <button class="btn btn-ghost" type="submit" data-confirm="Bu tarayıcı dışındaki tüm oturumlarınız kapatılsın mı?">Diğer oturumların tümünü kapat</button></form>
  <?php endif; ?>
</section>
