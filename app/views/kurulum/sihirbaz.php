<?php
/**
 * Web kurulum sihirbazı (KurulumController). Bağımsız sayfa: düzen şablonu, oturum ve ayar kullanmaz.
 * Hata metinleri denetleyicide HTML güvenli üretilir (kullanıcı girdileri e() ile kaçışlanmıştır).
 *
 * @var list<array{id: string, label: string, status: string, value: string, help: string}> $checks
 * @var bool $blocking
 * @var string $action
 * @var string $csrf
 * @var list<string> $errors
 * @var bool $existing
 * @var array<string, mixed>|null $done
 * @var array<string, mixed> $v
 */
$base = App\Core\Request::basePath();
$st = ['ok' => ['Tamam', 'k-ok'], 'warn' => ['Uyarı', 'k-warn'], 'fail' => ['Eksik', 'k-fail'], 'js' => ['Denetleniyor', 'k-js']];
$asset = static function (string $f) use ($base): string {
    $full = ROOT_PATH . '/assets/' . $f;
    return $base . '/assets/' . $f . '?v=' . (is_file($full) ? filemtime($full) : '1');
};
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= $done ? 'Kurulum tamamlandı' : 'Kurulum' ?> · Site Adı</title>
<link rel="stylesheet" href="<?= e($asset('css/main.css')) ?>">
<link rel="stylesheet" href="<?= e($asset('css/kurulum.css')) ?>">
<script src="<?= e($asset('js/kurulum.js')) ?>" defer></script>
</head>
<body class="kurulum" data-base="<?= e($base) ?>">
<main class="k-wrap">
  <header class="k-head">
    <h1><?= $done ? 'Kurulum tamamlandı' : 'Site Adı — kurulum' ?></h1>
    <?php if (!$done): ?><p class="muted">Üç adım: ön kontrol, bilgiler, kur. İşlem bir iki dakika sürer; bu sayfa yalnızca site kurulana kadar açıktır.</p><?php endif; ?>
  </header>

<?php if ($done): ?>
  <section class="card">
    <?php if ($done['written']): ?>
      <div class="alert alert-success" role="status">Site kuruldu<?= $done['mode'] === 'existing' ? ' (mevcut veritabanı kullanıldı)' : '' ?>. Kurulum sihirbazı kalıcı olarak kapandı.</div>
    <?php else: ?>
      <div class="alert alert-warning" role="alert"><b>Son bir adım:</b> veritabanı hazır, ancak sunucu <code>app/config/config.php</code> dosyasını yazmaya izin vermedi.
        cPanel → Dosya Yöneticisi → <code>public_html/app/config</code> klasöründe <b>+ Dosya</b> ile <code>config.php</code> adlı bir dosya oluşturun,
        sağ tıklayıp <b>Düzenle</b> deyin, aşağıdaki metnin tamamını yapıştırıp kaydedin. Ardından <code>app/config/install.lock.php</code> dosyasını silin.</div>
      <label class="fld"><span>config.php içeriği (veritabanı parolası içerir; başka yerde saklamayın)</span>
        <textarea class="k-config" readonly rows="14" spellcheck="false"><?= e($done['config']) ?></textarea></label>
    <?php endif; ?>
    <?php if ($done['import']): ?>
      <p class="muted"><?= (int) $done['import']['tables'] ?> tablo oluşturuldu, <?= (int) $done['import']['inserts'] ?> kayıt içe aktarıldı<?= $done['migrations'] ? '; veritabanı güncellemeleri: ' . e(implode(', ', $done['migrations'])) : '' ?>.</p>
    <?php elseif ($done['migrations']): ?>
      <p class="muted">Uygulanan veritabanı güncellemeleri: <?= e(implode(', ', $done['migrations'])) ?>.</p>
    <?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-warning" role="alert"><?= implode('<br>', $errors) ?></div><?php endif; ?>

    <h2>Bağlantılar</h2>
    <ul class="k-links">
      <li>Site: <a href="<?= e($done['site']) ?>/"><?= e($done['site']) ?></a></li>
      <li>Yönetim paneli: <a href="<?= e($done['admin_url']) ?>"><?= e($done['admin_url']) ?></a> — kullanıcı adı <b><?= e($done['admin_user']) ?></b>
        <?= $done['admin'] === 'kept' ? '(bu kullanıcı zaten vardı; parolası değiştirilmedi)' : '' ?>. Bu adresi yer imlerine ekleyin.</li>
    </ul>

    <h2>Sıradaki adımlar</h2>
    <ol class="k-steps">
      <li><b>Zamanlanmış bakım (cron):</b> cPanel → <b>Cron İşleri</b> → "Yeni Cron İşi Ekle". "Ortak Ayarlar" listesinden <b>Saatte bir (0 * * * *)</b>'i seçin,
        <b>Komut</b> kutusuna şunu yapıştırın:
        <code class="k-cmd"><?= e($done['cron']) ?></code>
        <small class="muted">Bu, sunucudaki PHP yolunun tahminidir. İlk çalıştırmadan sonra gelen e-postada "oturum: … silindi" satırlarını görmelisiniz; boş e-posta ya da
          "No input file" görürseniz PHP yolunu hosting desteğine sorun (çoğunlukla <code>/usr/local/bin/php</code> veya <code>/opt/cpanel/ea-php83/root/usr/bin/php</code>).</small></li>
      <li><b>Yönetim → Site Ayarları:</b> logo, iletişim bilgileri ve KVKK için veri sorumlusu bilgilerini tamamlayın. <b>Yönetim → Özet</b>'teki "Kurulum kontrolleri" kutusu boş olmalı.</li>
      <li><b>Yedek:</b> cPanel → <b>Yedekleme Sihirbazı</b> ile düzenli yedek alın; <code>app/config/config.php</code> ve <code>uploads/</code> yedeğe dahil olmalı.</li>
      <li><b>Güncelleme:</b> yeni sürüm zip'ini aynı şekilde yükleyip açın (config.php, yüklenen görseller ve kayıtlar korunur), ardından
        Yönetim → <b>Kod ile eşitle</b> → <b>Veritabanını güncelle</b>.</li>
    </ol>
    <?php if ($done['http']): ?><p class="alert alert-warning">Site adresi http:// ile kaydedildi (yerel deneme). Canlı sitede https:// kullanın.</p><?php endif; ?>
    <p class="muted">Kurulum anahtarı dosyasını silmenize gerek yok: sihirbaz kapandı, <code>/kurulum</code> adresi artık "sayfa bulunamadı" döner.</p>
  </section>
<?php else: ?>

  <section class="card" aria-labelledby="k-on">
    <h2 id="k-on">1. Ön kontrol</h2>
    <ul class="k-checks">
      <?php foreach ($checks as $c): [$lbl, $cls] = $st[$c['status']]; ?>
        <li class="k-check <?= e($cls) ?>" data-check="<?= e($c['id']) ?>">
          <span class="k-badge"><?= e($lbl) ?></span>
          <span class="k-label"><?= e($c['label']) ?> <small class="k-value"><?= e($c['value']) ?></small></span>
          <?php if ($c['help'] !== ''): ?><p class="k-help"<?= in_array($c['status'], ['ok', 'js'], true) ? ' hidden' : '' ?>><?= e($c['help']) ?></p><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($blocking): ?>
      <div class="alert alert-error" role="alert">Kırmızı işaretli eksikler giderilmeden kurulum yapılamaz. Düzelttikten sonra sayfayı yenileyin.</div>
    <?php endif; ?>
  </section>

  <form class="card k-form" method="post" action="<?= e($action) ?>" autocomplete="off" novalidate data-kurulum-form>
    <input type="hidden" name="_kurulum" value="<?= e($csrf) ?>">
    <h2>2. Bilgiler</h2>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert" id="k-hata" tabindex="-1"><?= implode('<br>', $errors) ?></div>
    <?php endif; ?>

    <fieldset>
      <legend>Kurulum anahtarı</legend>
      <label class="fld"><span>Kurulum anahtarı</span>
        <input type="text" name="install_key" required maxlength="40" value="<?= e($v['install_key']) ?>" placeholder="ABCD-EFGH-JKMN-PQRS" spellcheck="false" autocapitalize="characters">
        <small>Paketle birlikte verilen <code>KURULUM-ANAHTARI.txt</code> dosyasındaki 16 karakter. Siteyi sizden önce başkasının kurmasını engeller.</small></label>
    </fieldset>

    <fieldset>
      <legend>Veritabanı (cPanel → MySQL Veritabanı Sihirbazı'nda oluşturduğunuz)</legend>
      <p class="muted k-note">cPanel, veritabanı ve kullanıcı adlarının başına hesap adınızı ve alt çizgi ekler. Örneğin hesap adınız <code>ahmet</code> ise
        veritabanı <code>ahmet_muhasebe</code>, kullanıcı <code>ahmet_dbkul</code> olur. Adları cPanel'deki listeden aynen kopyalayın.</p>
      <div class="fld-row">
        <label class="fld"><span>Veritabanı adı</span><input type="text" name="db_name" required maxlength="64" value="<?= e($v['db_name']) ?>" placeholder="hesapadi_muhasebe" spellcheck="false"></label>
        <label class="fld"><span>Veritabanı kullanıcısı</span><input type="text" name="db_user" required maxlength="80" value="<?= e($v['db_user']) ?>" placeholder="hesapadi_dbkul" spellcheck="false"></label>
      </div>
      <label class="fld"><span>Veritabanı kullanıcısının parolası</span><input type="password" name="db_pass" maxlength="190" value="<?= e($v['db_pass']) ?>" autocomplete="new-password"></label>
      <div class="fld-row">
        <label class="fld"><span>Sunucu</span><input type="text" name="db_host" maxlength="190" value="<?= e($v['db_host']) ?>" spellcheck="false"><small>cPanel'de neredeyse her zaman <code>localhost</code>.</small></label>
        <label class="fld"><span>Bağlantı noktası</span><input type="number" name="db_port" min="1" max="65535" value="<?= (int) $v['db_port'] ?>"></label>
      </div>
      <?php if ($existing): ?>
        <label class="k-chk k-chk-warn"><input type="checkbox" name="use_existing" value="1"> <span><b>Mevcut veritabanını kullan:</b> içe aktarma yapılmaz, veriler korunur;
          yalnız yapılandırma dosyası yazılır ve bekleyen veritabanı güncellemeleri uygulanır.</span></label>
      <?php endif; ?>
    </fieldset>

    <fieldset>
      <legend>Site</legend>
      <label class="fld"><span>Site adresi</span><input type="url" name="base_url" required maxlength="300" value="<?= e($v['base_url']) ?>" spellcheck="false">
        <small>Otomatik algılandı. www'lu ya da www'suz, ziyaretçilerin kullanacağı adres olmalı; sonuna / koymayın.</small></label>
      <label class="k-chk"><input type="checkbox" name="trust_proxy" value="1"<?= $v['trust_proxy'] ? ' checked' : '' ?>> <span><b>Site Cloudflare arkasında</b>
        (alan adınızın DNS'i Cloudflare'de ve turuncu bulut açık). Ziyaretçi IP'si yalnız Cloudflare'in IP aralıklarından gelen bağlantılarda
        başlıktan okunur. Emin değilseniz boş bırakın.</span></label>
      <div class="fld-row">
        <label class="fld"><span>Site adı</span><input type="text" name="site_name" required maxlength="120" value="<?= e($v['site_name']) ?>"></label>
        <label class="fld"><span>İletişim e-postası</span><input type="email" name="contact_email" required maxlength="190" value="<?= e($v['contact_email']) ?>" placeholder="iletisim@alanadiniz.com"></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Yönetici hesabı</legend>
      <div class="fld-row">
        <label class="fld"><span>Kullanıcı adı</span><input type="text" name="admin_user" required maxlength="60" pattern="[A-Za-z0-9._\-]{3,60}" value="<?= e($v['admin_user']) ?>" autocomplete="username" spellcheck="false"></label>
        <label class="fld"><span>Yönetim paneli adresi</span><input type="text" name="admin_path" required maxlength="40" pattern="[a-z0-9][a-z0-9\-]{2,39}" value="<?= e($v['admin_path']) ?>" spellcheck="false">
          <small>Panel <code><?= e(rtrim((string) $v['base_url'], '/')) ?>/<span data-admin-path><?= e($v['admin_path']) ?></span></code> adresinde açılır. Tahmin edilmesi zor bir ad seçebilirsiniz.</small></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Parola</span><input type="password" name="admin_pass" required minlength="12" maxlength="72" autocomplete="new-password">
          <small>En az 12 karakter; büyük harf, küçük harf ve rakam içermeli.</small></label>
        <label class="fld"><span>Parola (tekrar)</span><input type="password" name="admin_pass2" required minlength="12" maxlength="72" autocomplete="new-password">
          <small class="k-match" aria-live="polite"></small></label>
      </div>
    </fieldset>

    <h2>3. Kur</h2>
    <p class="muted">Veritabanı tabloları oluşturulur, başlangıç içeriği aktarılır, yapılandırma dosyası yazılır ve yönetici hesabı açılır.</p>
    <button class="btn btn-primary" type="submit"<?= $blocking ? ' disabled' : '' ?> data-busy-text="Kuruluyor, lütfen bekleyin…">Kurulumu başlat</button>
  </form>
<?php endif; ?>
</main>
</body>
</html>
