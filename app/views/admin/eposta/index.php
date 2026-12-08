<?php
/** @var App\Core\View $this */
$this->layout('layouts/admin', ['title' => 'E-posta ayarları ve test', 'active' => 'eposta']);
$durum = ['ok' => ['badge-ok', 'Uygun'], 'warn' => ['badge-warn', 'Eksik'], 'fail' => ['badge-err', 'Hatalı']];
?>
<div class="page-head"><h1>E-posta ayarları ve test</h1></div>

<p class="muted">Site, parola sıfırlama ve e-posta onayı gibi işlem e-postalarını bu sunucudaki posta sunucusu (Postfix + DKIM imzası) üzerinden gönderir. Dışarıdan gelen posta kabul edilmez. DNS kayıtları tamamlanmadan gönderilen e-postalar alıcıda reddedilebilir ya da istenmeyen klasörüne düşebilir.</p>

<section class="card">
  <h2>Mevcut durum</h2>
  <dl class="eposta-dl">
    <dt>Gönderim yolu</dt>
    <dd><?php if ($transport === 'file'): ?><span class="badge badge-info">Dosyaya yazma (geliştirme)</span> <code><?= e($fileDir) ?></code><?php else: ?>SMTP <code><?= e($host) ?>:<?= (int) $port ?></code><?php endif; ?></dd>
    <?php if ($probe !== null): ?>
    <dt>Posta sunucusu bağlantısı</dt>
    <dd><?php if ($probe['ok']): ?><span class="badge badge-ok">Bağlantı var</span> <small class="muted"><?= e($probe['banner']) ?></small><?php else: ?><span class="badge badge-err">Bağlanılamadı</span> <small><?= e($probe['error']) ?></small><?php endif; ?></dd>
    <?php endif; ?>
    <dt>Gönderici</dt>
    <dd><?= e($fromName) ?> &lt;<?= e($from) ?>&gt;</dd>
  </dl>
</section>

<section class="card">
  <h2>Gönderici</h2>
  <form method="post" action="<?= e(admin_path('eposta/ayarlar')) ?>" class="eposta-form">
    <?= csrf_field() ?>
    <label class="fld"><span>Gönderici adı</span><input type="text" name="mail_from_name" value="<?= e($fromName) ?>" maxlength="80" required></label>
    <label class="fld"><span>Gönderici adresi</span><input type="email" name="mail_from" value="<?= e($from) ?>" maxlength="190" required>
      <small>Yalnız <code>@<?= e($domain) ?></code> adresleri (SPF ve DKIM bu alan adı için kurulu). Bu adrese gelen yanıtlar okunmaz; geri dönen iletiler sunucudaki yerel kutuya düşer.</small></label>
    <button class="btn btn-primary" type="submit"><?= icon('check') ?> Kaydet</button>
  </form>
</section>

<section class="card">
  <h2>DNS denetimi <small class="muted">(canlı sorgu)</small></h2>
  <p class="muted">Kayıtlar alan adının DNS sağlayıcısındaki yönetim ekranından eklenir; eklenecek değerler aşağıdaki “Beklenen” sütununda, sunucu tarafı kurulum <code>docs/KURULUM.md</code> içinde (“E-posta” adımı). Değişikliklerin yayılması birkaç dakika ile birkaç saat sürebilir; sayfayı yenileyerek yeniden denetleyin.</p>
  <div class="table-wrap"><table class="tbl eposta-dns">
    <thead><tr><th>Kayıt</th><th>Durum</th><th>Bulunan</th><th>Beklenen</th></tr></thead>
    <tbody>
    <?php foreach ($checks as $c): [$cls, $txt] = $durum[$c['status']] ?? ['badge-info', '?']; ?>
      <tr>
        <td><strong><?= e($c['label']) ?></strong></td>
        <td><span class="badge <?= e($cls) ?>"><?= e($txt) ?></span><br><small><?= e($c['note']) ?></small></td>
        <td><code><?= e($c['found']) ?></code></td>
        <td><small class="muted"><?= e($c['type']) ?> · <?= e($c['host']) ?></small><br><code><?= e($c['expected']) ?></code></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<section class="card">
  <h2>Test e-postası gönder</h2>
  <?php if ($myEmail === ''): ?>
  <p class="muted">Hesabınızda kayıtlı e-posta adresi yok. Test iletisi yalnız oturum açan yöneticinin kendi adresine gönderilebilir.</p>
  <?php else: ?>
  <p class="muted">Test iletisi yalnız sizin kayıtlı adresinize (<strong><?= e($myEmailMasked) ?></strong>) gönderilir. 10 dakikada en çok 3 deneme.</p>
  <form method="post" action="<?= e(admin_path('eposta/test')) ?>">
    <?= csrf_field() ?>
    <button class="btn" type="submit"><?= icon('inbox') ?> Kendime test e-postası gönder</button>
  </form>
  <?php endif; ?>
</section>
