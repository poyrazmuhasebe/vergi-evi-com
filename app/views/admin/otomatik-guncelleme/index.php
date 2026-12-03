<?php
/**
 * Yönetim paneli: Otomatik güncelleme (iş "OG"). Kaynak listesi, ayar, cron yardımı, onay bekleyen öneriler, geçmiş.
 * Sorgulama istemci güdümlüdür: assets/js/admin-guncelleme.js seçili kaynakları tek tek POST eder (…/sorgula).
 * JS kapalıyken: sayfa, ayar formları, öneri onay/ret ve geri al çalışır; sorgu düğmeleri gizlidir ("JS gerekir" notu).
 * Süzme (q/kategori/siklik/durum/mod) burada yapılır (params.php kalıbı); JS açıkken admin-liste.js tarayıcıda süzer.
 *
 * @var App\Core\View $this
 */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Otomatik güncelleme', 'active' => 'otomatik-guncelleme']);

// Sözleşme: ozel-gelistirme-paketi/otomatik-guncelleme/altyapi/GORUNUM-VERILERI.md
$ayar = isset($ayar) && is_array($ayar) ? $ayar : [];
$aktif = !empty($ayar['aktif']);
$tablolarHazir = !array_key_exists('tablolar_hazir', $ayar) || !empty($ayar['tablolar_hazir']);
$sonCalismaGun = !empty($ayar['son_calisma']) ? (string) $ayar['son_calisma'] : null;
$cron = isset($cron) && is_array($cron) ? $cron : [];
$yollar = isset($yollar) && is_array($yollar) ? $yollar : [];
$yol = static fn (string $k, string $alt): string => isset($yollar[$k]) && $yollar[$k] !== '' ? rtrim((string) $yollar[$k], '/') : admin_path('otomatik-guncelleme' . $alt);
$kaynaklar = isset($kaynaklar) && is_array($kaynaklar) ? array_values($kaynaklar) : [];
$oneriler = isset($bekleyenler) && is_array($bekleyenler) ? array_values($bekleyenler) : [];
$gecmisRows = isset($sonGecmis) && is_array($sonGecmis) ? array_values($sonGecmis) : [];
$bildirimler = isset($bildirimler) && is_array($bildirimler) ? array_values($bildirimler) : [];
$evds = isset($evds) && is_array($evds) ? $evds : ['kayitli' => false, 'bozuk' => false];
// Genel aç/kapat ve EVDS anahtarı 'ayar' izni ister (controller genelYetki verir; verilmezse gösterilir — sunucu yine denetler)
$genelYetki = !isset($genelYetki) || !empty($genelYetki);

// Son çalışma: cron'un son geçmiş kaydının zamanı + o çalışmanın özeti (aynı gün, tetik=cron)
$sonCron = null;
foreach ($gecmisRows as $__g) {
    if (($__g['tetik'] ?? '') === 'cron') { $sonCron = $__g; break; }
}
$sonCalismaZaman = $sonCron['zaman'] ?? null;
$sonCalismaSonuc = '';
if ($sonCron !== null) {
    $__gun = substr((string) $sonCron['zaman'], 0, 10);
    $__say = ['guncel' => 0, 'guncellendi' => 0, 'bekliyor' => 0, 'hata' => 0];
    $__n = 0;
    foreach ($gecmisRows as $__g) {
        if (($__g['tetik'] ?? '') !== 'cron' || substr((string) ($__g['zaman'] ?? ''), 0, 10) !== $__gun) { continue; }
        $__n++;
        $__t = ($__g['durum'] ?? '') === 'hata' ? 'hata' : (!empty($__g['uygulandi']) ? 'guncellendi' : (($__g['onay_durumu'] ?? '') === 'bekliyor' ? 'bekliyor' : 'guncel'));
        $__say[$__t]++;
    }
    $__p = [];
    foreach (['guncel' => 'güncel', 'guncellendi' => 'güncellendi', 'bekliyor' => 'onay bekliyor', 'hata' => 'hata'] as $__k => $__e) {
        if ($__say[$__k]) { $__p[] = $__say[$__k] . ' ' . $__e; }
    }
    $sonCalismaSonuc = $__n . ' kaynak' . ($__p ? ': ' . implode(', ', $__p) : '') . ($__n >= 20 ? ' (son kayıtlara göre)' : '');
}
if (!empty($ayar['son_calisma_zaman'])) {
    $sonCalismaZaman = (string) $ayar['son_calisma_zaman'];
}
if (!empty($ayar['son_calisma_sonuc'])) {
    $sonCalismaSonuc = (string) $ayar['son_calisma_sonuc'];
}
if (!empty($ayar['son_calisma_ozet'])) {
    $sonCalismaSonuc = (string) $ayar['son_calisma_ozet'];
}

// Cron komutları (controller verir; yoksa betik yolundan kurulur)
$cronZamanP = isset($cron['cpanel_zaman']) && is_array($cron['cpanel_zaman']) ? $cron['cpanel_zaman'] : [];
$cronZaman = implode(' ', [$cronZamanP['dakika'] ?? '0', $cronZamanP['saat'] ?? '*', $cronZamanP['gun'] ?? '*', $cronZamanP['ay'] ?? '*', $cronZamanP['haftanin_gunu'] ?? '*']);
// Linux crontab satırı (linux_komut: gerçek PHP yolu) ile cPanel komutu ayrıdır; ikisi de controller'ın bulduğu PHP yolunu kullanır.
$cronPhp = (string) ($cron['php'] ?? 'php');
$cronBetik = escapeshellarg((string) ($cron['betik'] ?? ROOT_PATH . '/app/cli/guncelle.php'));
$cronSadeKomut = (string) ($cron['cpanel'] ?? $cronPhp . ' ' . $cronBetik . ' >/dev/null 2>&1');
$cronKomut = (string) ($cron['linux_komut'] ?? $cronZaman . ' ' . $cronPhp . ' ' . $cronBetik . ' >/dev/null 2>&1');
$cronD = (string) ($cron['linux'] ?? $cronZaman . ' KULLANICI ' . $cronPhp . ' ' . $cronBetik . ' >/dev/null 2>&1');
$cronDosya = (string) ($cron['linux_dosya'] ?? '/etc/cron.d/vergievi-guncelleme');
$cronKullanici = (string) ($cron['linux_kullanici'] ?? 'www-data');
$cronElle = (string) ($cron['elle'] ?? 'sudo -u ' . $cronKullanici . ' ' . $cronPhp . ' ' . $cronBetik . ' --zorla');
$cronElleCpanel = (string) ($cron['elle_cpanel'] ?? $cronPhp . ' ' . $cronBetik . ' --zorla');
$kilitSorunlari = isset($ayar['kilit_sorunlari']) && is_array($ayar['kilit_sorunlari']) ? array_values(array_filter($ayar['kilit_sorunlari'], 'is_string')) : [];
$cronGunluk = (string) ($cron['gunluk'] ?? 'storage/logs/guncelleme.log');

// Süzgeç: controller verirse onu, vermezse sorgu dizgisinden (izinli değerlerle) kur
$f = isset($f) && is_array($f) ? $f : [];
foreach (['q', 'kategori', 'siklik', 'durum', 'mod'] as $__k) {
    $f[$__k] = isset($f[$__k]) ? (string) $f[$__k] : (isset($_GET[$__k]) && is_string($_GET[$__k]) ? mb_substr(trim($_GET[$__k]), 0, L::MAX_Q) : '');
}
$f = array_intersect_key($f, array_flip(['q', 'kategori', 'siklik', 'durum', 'mod']));

$durumlar = ['guncel' => 'Güncel', 'guncelleme_var' => 'Güncelleme var', 'hata' => 'Hata', 'bekliyor' => 'Onay bekliyor', 'yok' => 'Henüz sorgulanmadı'];
$modlar = ['otomatik' => 'Otomatik uygula', 'oneri' => 'Yalnız öner'];
$siklikEtiket = ['gunluk' => 'Günlük', 'haftalik' => 'Haftalık', 'aylik' => 'Aylık', '3aylik' => '3 aylık', '6aylik' => '6 aylık', '6_aylik' => '6 aylık', 'yillik' => 'Yıllık'];
$etiket = static fn (string $v, array $harita): string => $harita[$v] ?? ($v === '' ? '—' : (preg_match('/^\d/', $v) ? $v : mb_strtoupper(mb_substr($v, 0, 1)) . mb_substr($v, 1)));
// Controller'ın izin listesinde olmayan panel değerleri (durum=bekliyor vb.) sorgu dizgisinden alınır
foreach (['durum' => $durumlar, 'mod' => $modlar] as $__k => $__izin) {
    if ($f[$__k] === '' && isset($_GET[$__k]) && is_string($_GET[$__k]) && isset($__izin[$_GET[$__k]])) {
        $f[$__k] = $_GET[$__k];
    }
}
if (!isset($f['durum'], $durumlar[$f['durum']])) {
    $f['durum'] = '';
}
if (!isset($modlar[$f['mod']])) {
    $f['mod'] = '';
}

$zaman = static fn (?string $t): string => $t ? (($ts = strtotime($t)) !== false ? date('d.m.Y H:i', $ts) : $t) : '';
/** Araç listesi: slug dizisi ya da [{slug, ad}] */
$aracAdlari = static function ($araclar): array {
    $out = [];
    foreach ((array) $araclar as $a) {
        $out[] = is_array($a) ? ['ad' => (string) ($a['ad'] ?? $a['slug'] ?? ''), 'url' => (string) ($a['url'] ?? '')] : ['ad' => (string) $a, 'url' => ''];
    }
    return array_values(array_filter($out, static fn ($x) => $x['ad'] !== ''));
};
/** Değer gösterimi: kısa ise kod, uzun/JSON ise kısaltılmış + tamamı */
$deger = static function ($v): string {
    if ($v === null || $v === '') {
        return '<em class="muted">(yok)</em>';
    }
    $v = is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if (mb_strlen($v) <= 48 && !str_contains($v, "\n")) {
        return '<code>' . e($v) . '</code>';
    }
    return '<code>' . e(mb_substr(preg_replace('/\s+/u', ' ', $v) ?? '', 0, 48)) . '…</code><details class="ayar-tam"><summary>tamamını gör</summary><pre>' . e($v) . '</pre></details>';
};
/** Değişiklik listesi (geçmiş/öneri): JSON dizgi ya da dizi */
$degisiklikler = static function ($d): array {
    if (is_string($d)) {
        $d = json_decode($d, true);
    }
    return is_array($d) ? array_values(array_filter($d, 'is_array')) : [];
};
$aracLink = static fn (array $a): string => $a['url'] !== '' ? '<a href="' . e($a['url']) . '" target="_blank" rel="noopener">' . e($a['ad']) . '<span class="sr-only"> (yeni sekmede açılır)</span></a>' : e($a['ad']);
$kaynakAdi = [];
foreach ($kaynaklar as $__k) {
    $kaynakAdi[(string) ($__k['kod'] ?? '')] = (string) ($__k['ad'] ?? $__k['kod'] ?? '');
}

// Kaynak satırlarını hazırla + görünümde süz (JS kapalıyken de çalışsın)
$kategoriler = [];
$sikliklar = [];
$satirlar = [];
foreach ($kaynaklar as $k) {
    $kod = (string) ($k['kod'] ?? '');
    if ($kod === '') {
        continue;
    }
    $kat = (string) ($k['kategori'] ?? '');
    $sik = (string) ($k['siklik'] ?? '');
    if ($kat !== '') {
        $kategoriler[$kat] = $kat;
    }
    if ($sik !== '') {
        $sikliklar[$sik] = $etiket($sik, $siklikEtiket);
    }
    $bekleyen = (int) ($k['bekleyen'] ?? 0);
    $sonDurum = (string) ($k['son_durum'] ?? '');
    $durum = $bekleyen > 0 ? 'bekliyor' : (isset($durumlar[$sonDurum]) ? $sonDurum : 'yok');
    $uygun = !array_key_exists('otomatik_uygun', $k) || !empty($k['otomatik_uygun']);
    $mod = $uygun && !empty($k['otomatik_uygula']) ? 'otomatik' : 'oneri';
    $izleme = !empty($k['izleme']);
    $incelenecek = (int) ($k['incelenecek'] ?? 0);
    $araclarK = $aracAdlari($k['araclar'] ?? []);
    $paramlar = [];
    foreach ((array) ($k['parametreler'] ?? []) as $__p) {
        $paramlar[] = is_array($__p) ? ['skey' => (string) ($__p['skey'] ?? ''), 'label' => (string) ($__p['label'] ?? $__p['skey'] ?? '')] : ['skey' => (string) $__p, 'label' => (string) $__p];
    }
    $__araMetin = implode(' ', array_column($araclarK, 'ad')) . ' ' . implode(' ', array_column($araclarK, 'url')) . ' '
        . implode(' ', array_column($paramlar, 'skey')) . ' ' . implode(' ', array_column($paramlar, 'label'));
    $alanlar = [(string) ($k['ad'] ?? ''), $kod, $__araMetin, $kat];
    $ara = L::metin(...$alanlar);
    $gorunur = ($f['kategori'] === '' || $f['kategori'] === $kat) && ($f['siklik'] === '' || $f['siklik'] === $sik)
        && ($f['durum'] === '' || $f['durum'] === $durum) && ($f['mod'] === '' || $f['mod'] === $mod);
    $satirlar[] = compact('k', 'kod', 'kat', 'sik', 'bekleyen', 'durum', 'uygun', 'mod', 'araclarK', 'paramlar', 'ara', 'alanlar', 'gorunur', 'izleme', 'incelenecek');
}
// Metin araması (ortak akıllı arama, AdminListe::suz) diğer süzgeçlere uyan satırlar üzerinde
$__esle = array_flip(L::suz(array_keys(array_filter($satirlar, static fn ($s) => $s['gorunur'])), $f['q'], static fn ($i) => $satirlar[$i]['alanlar']));
foreach ($satirlar as $__i => $__s) {
    $satirlar[$__i]['gorunur'] = isset($__esle[$__i]);
}
$gorunen = count($__esle);
ksort($kategoriler);
$suzgec = L::etkin($f);


// Cron sağlığı: açıkken beklenen son çalışma günü = bugün (saat 05:00 sonrası) ya da dün; daha eskiyse uyarı
$beklenenGun = (int) date('G') >= 5 ? date('Y-m-d') : date('Y-m-d', strtotime('-1 day'));
$cronUyari = $tablolarHazir && $aktif && ($sonCalismaGun === null || $sonCalismaGun < $beklenenGun);
$durumRozet = static function (string $durum, int $bekleyen): string {
    return match ($durum) {
        'bekliyor' => '<span class="badge badge-warn">Onay bekliyor' . ($bekleyen > 1 ? ' (' . $bekleyen . ')' : '') . '</span>',
        'guncel' => '<span class="badge badge-ok">Güncel</span>',
        'guncelleme_var' => '<span class="badge badge-info">Güncelleme var</span>',
        'hata' => '<span class="badge badge-err">Hata</span>',
        default => '<span class="badge">Sorgulanmadı</span>',
    };
};
?>
<div class="page-head"><h1>Otomatik güncelleme</h1></div>
<p class="muted">Araçların kullandığı oran ve endeksler (ör. kira artış oranı, TÜFE, Yİ-ÜFE) <strong>resmî kaynaklardan</strong> sorgulanır.
Yapılandırılmış veriden gelen ve doğrulamadan geçen yeni dönem değerleri <strong>otomatik uygulanır</strong>; eski değeri değiştiren, aralık dışı ya da
belirsiz her sonuç <strong>onay bekleyen öneri</strong> olur. Tahmini değer hiçbir zaman yazılmaz; hata olursa hiçbir şey değişmez. Her uygulama
<a href="#gecmis">geçmişte</a> görünür ve geri alınabilir.</p>
<?php if (!$tablolarHazir): ?><div class="alert alert-error" role="alert"><strong>Veritabanı güncellemesi gerekli.</strong> Otomatik güncelleme tabloları henüz kurulmamış;
  sorgulama ve ayarlar kullanılamaz. Bekleyen veritabanı güncellemesini (migration) uygulayın.</div><?php endif; ?>
<noscript><div class="alert alert-warning" role="note">Sorgulama düğmeleri için tarayıcınızda JavaScript açık olmalıdır (sorgu sırası ve durdurma tarayıcıda yürür). Ayarlar, öneri onayı ve geri alma JavaScript olmadan da çalışır.</div></noscript>

<section class="card og-ayar" id="ayar" aria-labelledby="og-ayar-baslik">
  <h2 id="og-ayar-baslik">Ayar</h2>
  <div class="og-ayar-ic">
    <?php if ($genelYetki): ?>
    <form method="post" action="<?= e($yol('ayar', '/ayar')) ?>" class="og-genel">
      <?= csrf_field() ?>
      <input type="hidden" name="islem" value="genel">
      <input type="hidden" name="aktif" value="0">
      <label class="og-anahtar">
        <input type="checkbox" name="aktif" value="1" role="switch"<?= $aktif ? ' checked' : '' ?> data-og-genel>
        <span class="og-anahtar-iz" aria-hidden="true"></span>
        <span class="og-anahtar-metin"><strong>Otomatik güncelleme</strong> <span class="muted">(her gün 03:00, Türkiye saati)</span></span>
      </label>
      <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
    </form>
    <?php else: ?>
    <p class="og-genel muted"><strong>Otomatik güncelleme</strong> (her gün 03:00, Türkiye saati): genel aç/kapat ve EVDS anahtarı yalnız
      Site ayarları yetkisi olan yönetici tarafından değiştirilebilir. Kaynak ayarları ve sorgu bu sayfada kullanılabilir.</p>
    <?php endif; ?>
    <dl class="og-son">
      <div><dt>Durum</dt><dd><?= $aktif ? '<span class="badge badge-ok">Açık</span>' : '<span class="badge">Kapalı</span>' ?></dd></div>
      <div><dt>Son çalışma</dt><dd><?php if ($sonCalismaZaman !== null): ?><?= e($zaman((string) $sonCalismaZaman)) ?><?php elseif ($sonCalismaGun !== null): ?><?= e(tr_date($sonCalismaGun)) ?><?php else: ?><span class="muted">Henüz çalışmadı</span><?php endif; ?></dd></div>
      <div><dt>Sonuç</dt><dd><?= $sonCalismaSonuc !== '' ? e($sonCalismaSonuc) : '<span class="muted">—</span>' ?></dd></div>
    </dl>
  </div>
  <?php if ($kilitSorunlari): ?>
  <div class="alert alert-error og-kilit-uyari" role="alert"><strong>Kilit/günlük dosyası yazılamıyor — sahibini/iznini düzeltin.</strong>
    Otomatik güncelleme bu durumda çalışmaz (cron her saat "kilit dosyası yazılamıyor" nedeniyle çıkar). Dosyalar büyük olasılıkla komut root ile
    çalıştırıldığı için root'a ait: <?php foreach ($kilitSorunlari as $__i => $__ks): ?><?= $__i ? ', ' : '' ?><code><?= e($__ks) ?></code><?php endforeach; ?>.
    Sahibini web kullanıcısı yapın (ör. <code>chown <?= e($cronKullanici) ?> …</code>) ya da dosyaları silin; yeniden oluşturulurlar.</div>
  <?php endif; ?>
  <?php if ($cronUyari): ?>
  <div class="alert alert-warning og-cron-uyari" role="status">Otomatik güncelleme açık, ancak <?= $sonCalismaGun !== null ? 'son çalışma günü ' . e(tr_date($sonCalismaGun)) : 'betik hiç çalışmamış' ?>.
    Sunucuda cron tanımlı olmayabilir; aşağıdaki "Cron nasıl eklenir?" adımlarını kontrol edin.</div>
  <?php endif; ?>

  <details class="og-cron"<?= $cronUyari ? ' open' : '' ?>>
    <summary>Cron nasıl eklenir?</summary>
    <p>Otomatik güncellemenin çalışması için sunucuda <strong>saatte bir</strong> çalışan bir cron görevi gerekir. Bu sayfadaki anahtar yalnız izin verir;
      zamanlamayı sunucunun cron'u yapar.</p>
    <p class="og-komut-etiket" id="og-komut-baslik">Linux crontab satırı (zaman + komut; PHP yolu bu sunucuda bulunan yoldur):</p>
    <div class="og-komut"><code id="og-cron-satir"><?= e($cronKomut) ?></code>
      <button type="button" class="btn btn-ghost btn-sm og-js" hidden data-og-kopyala="og-cron-satir" aria-describedby="og-komut-baslik">Kopyala</button></div>
    <h3>Neden saatte bir?</h3>
    <p>Sunucu saati çoğu zaman Türkiye saati değildir (ör. UTC). Bu yüzden betik her saat başı çalışır ve <strong>Türkiye saatine göre 03:00'ü
      kendisi seçer</strong>: saat 03:00'ü geçmişse ve o gün henüz çalışmadıysa sorgular, diğer saatlerde hemen çıkar. Sunucu 03:00'te kapalıysa
      sonraki ilk saatte telafi eder. Ayar kapalıyken hiçbir şey yapmaz; aynı anda iki kez çalışmaz.</p>
    <h3>Linux sunucu</h3>
    <ol class="og-adimlar">
      <li><strong>crontab ile:</strong> sitenin dosyalarının sahibi olan kullanıcıyla (<code><?= e($cronKullanici) ?></code>) <code>crontab -e</code> komutunu çalıştırın
        (ör. <code>sudo crontab -u <?= e($cronKullanici) ?> -e</code>), yukarıdaki satırı en alta yapıştırıp kaydedin. <code>crontab -l</code> ile eklendiğini görebilirsiniz.
        <strong>root</strong>'un crontab'ına eklemeyin: root'un oluşturduğu kilit ve günlük dosyalarını web kullanıcısı yazamaz.</li>
      <li><strong>ya da /etc/cron.d ile:</strong> <code><?= e($cronDosya) ?></code> adlı bir dosya oluşturup aşağıdaki satırı yazın. Bu biçimde zaman ile
        komut arasında <strong>kullanıcı adı</strong> bulunur; site dosyalarının sahibi olan kullanıcı olmalıdır (gerekirse değiştirin, ör. <code>www-data</code>):
        <div class="og-komut"><code id="og-cron-d"><?= e($cronD) ?></code>
          <button type="button" class="btn btn-ghost btn-sm og-js" hidden data-og-kopyala="og-cron-d" aria-label="cron.d satırını kopyala">Kopyala</button></div>
        Dosyanın sonunda boş bir satır olmalı ve dosya izinleri <code>644</code> olmalıdır.</li>
      <li>Satırdaki PHP yolu (<code><?= e($cronPhp) ?></code>) sunucuda yoksa <code>command -v php</code> ile doğru yolu öğrenip onu yazın.</li>
    </ol>
    <h3>cPanel</h3>
    <ol class="og-adimlar">
      <li>cPanel'de <strong>Gelişmiş → Cron İşleri</strong> (Advanced → Cron Jobs) sayfasını açın.</li>
      <li>"Ortak Ayarlar" (Common Settings) listesinden <strong>Saatte bir kez</strong> (Once Per Hour, <code>0 * * * *</code>) seçin.</li>
      <li>"Komut" (Command) alanına şunu yapıştırın (zaman alanları cPanel'de ayrı seçildiği için yalnız komut):
        <div class="og-komut"><code id="og-cron-komut"><?= e($cronSadeKomut) ?></code>
          <button type="button" class="btn btn-ghost btn-sm og-js" hidden data-og-kopyala="og-cron-komut" aria-label="cPanel komutunu kopyala">Kopyala</button></div>
        PHP yolu hosting firmasına göre değişebilir; çalışmazsa cPanel Terminal'de <code>command -v php</code> ile öğrendiğiniz yolu yazın.</li>
      <li><strong>Yeni Cron İşi Ekle</strong> (Add New Cron Job) düğmesine basın.</li>
    </ol>
    <h3>Cron çalışıyor mu?</h3>
    <p>Yukarıdaki <strong>Son çalışma</strong> zamanına bakın: anahtar açıkken her gün 03:00'ten sonraki ilk saat başında güncellenmelidir.
      Bir günden uzun süre değişmiyorsa cron tanımlı değildir ya da hata veriyordur; sunucudaki <code><?= e($cronGunluk) ?></code> dosyasına bakın.
      Elle denemek için sunucuda şu komutu bir kez çalıştırabilirsiniz (saat ve "bugün çalıştı mı" denetimini atlar). Komutu <strong>cron'u çalıştıran
      kullanıcıyla</strong> çalıştırın; root ile çalıştırılırsa kilit ve günlük dosyaları root'a ait olur ve sonraki cron koşuları "kilit dosyası yazılamıyor"
      nedeniyle durur:</p>
    <div class="og-komut"><code id="og-cron-elle"><?= e($cronElle) ?></code>
      <button type="button" class="btn btn-ghost btn-sm og-js" hidden data-og-kopyala="og-cron-elle" aria-label="Elle deneme komutunu kopyala">Kopyala</button></div>
    <p class="muted">cPanel'de (Terminal ya da SSH zaten site kullanıcısıyla açılır) <code><?= e($cronElleCpanel) ?></code> yeterlidir.</p>
  </details>

  <?php if ($genelYetki): ?>
  <form method="post" action="<?= e($yol('ayar', '/ayar')) ?>" class="og-evds" id="evds" autocomplete="off" aria-labelledby="og-evds-baslik">
    <?= csrf_field() ?>
    <input type="hidden" name="islem" value="evds">
    <h3 id="og-evds-baslik">TCMB EVDS API anahtarı</h3>
    <p class="muted">TÜFE ve Yİ-ÜFE endeks tablolarının otomatik güncellenmesi için gerekir. Anahtar şifreli saklanır; bu sayfada, günlükte ve işlem kaydında
      hiçbir zaman açık gösterilmez. Durum:
      <?php if (!empty($evds['bozuk'])): ?><span class="badge badge-err">Kayıtlı ama çözülemiyor</span> <small>(sunucu anahtarı değişmiş olabilir; yeniden girin)</small>
      <?php elseif (!empty($evds['kayitli'])): ?><span class="badge badge-ok">Kayıtlı</span> <code aria-label="gizli değer">••••••••••</code>
      <?php else: ?><span class="badge">Kayıtlı değil</span><?php endif; ?></p>
    <div class="og-evds-alan">
      <label class="fld"><span><?= !empty($evds['kayitli']) ? 'Yeni anahtar (değiştirmek için)' : 'API anahtarı' ?></span>
        <input type="password" name="evds_api_anahtari" value="" maxlength="64" autocomplete="new-password" spellcheck="false" inputmode="text"
          pattern="[A-Za-z0-9]{6,64}" aria-describedby="og-evds-not" placeholder="<?= !empty($evds['kayitli']) ? '••••••••••' : 'ör. 10 karakterlik anahtar' ?>"></label>
      <?php if (!empty($evds['kayitli'])): ?>
      <label class="check"><input type="checkbox" name="evds_sil" value="1"> <span>Kayıtlı anahtarı sil</span></label>
      <?php endif; ?>
      <button class="btn btn-primary btn-sm" type="submit">Anahtarı kaydet</button>
    </div>
    <p class="muted" id="og-evds-not"><small>Boş gönderilirse kayıtlı anahtar korunur. Yalnız harf ve rakam (6–64 karakter).</small></p>
    <details class="og-cron">
      <summary>EVDS anahtarı nasıl alınır?</summary>
      <ol class="og-adimlar">
        <li><a href="https://evds3.tcmb.gov.tr/" target="_blank" rel="noopener noreferrer">evds3.tcmb.gov.tr<span class="sr-only"> (yeni sekmede açılır)</span></a> adresinde
          <strong>Giriş Yap → Üye Ol</strong> ile ücretsiz üyelik oluşturun ve e-postanıza gelen bağlantıyla hesabı doğrulayın.</li>
        <li>Giriş yaptıktan sonra sağ üstteki kullanıcı adınızdan <strong>Profil</strong> sayfasını açın.</li>
        <li><strong>API Anahtarı</strong> düğmesine basın; görünen anahtarı kopyalayıp yukarıdaki alana yapıştırın ve kaydedin.</li>
      </ol>
      <p class="muted">Anahtar kişiseldir; başkasıyla paylaşmayın. Anahtarı yenilerseniz yenisini buraya girin.</p>
    </details>
  </form>
  <?php else: ?>
  <p class="og-evds muted" id="evds">TCMB EVDS API anahtarı: <?= !empty($evds['bozuk']) ? '<span class="badge badge-err">Kayıtlı ama çözülemiyor</span>' : (!empty($evds['kayitli']) ? '<span class="badge badge-ok">Kayıtlı</span>' : '<span class="badge">Kayıtlı değil</span>') ?>
    (yalnız Site ayarları yetkisi olan yönetici değiştirebilir).</p>
  <?php endif; ?>
</section>

<section class="card og-kaynaklar" id="kaynaklar" aria-labelledby="og-kaynak-baslik">
  <h2 id="og-kaynak-baslik">Kaynaklar ve araçlar</h2>
  <?php if (!$satirlar): ?>
    <p class="muted">Henüz tanımlı kaynak yok.</p>
  <?php else: ?>
  <form method="get" action="<?= e(admin_path('otomatik-guncelleme')) ?>#kaynaklar" class="liste-suzgec og-suzgec" role="search" aria-label="Kaynakları süz" data-liste="yerel"<?= $suzgec ? ' data-liste-sunucu' : '' ?>>
    <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Kaynak, araç ya da parametre" autocomplete="off" maxlength="80"></label>
    <label class="fld"><span>Kategori</span><select name="kategori"><option value="">Tümü</option>
      <?php foreach ($kategoriler as $v): ?><option value="<?= e($v) ?>"<?= $f['kategori'] === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Sıklık</span><select name="siklik"><option value="">Tümü</option>
      <?php foreach ($sikliklar as $v => $t): ?><option value="<?= e((string) $v) ?>"<?= $f['siklik'] === (string) $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
      <?php foreach ($durumlar as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['durum'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Mod</span><select name="mod"><option value="">Tümü</option>
      <?php foreach ($modlar as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['mod'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <div class="fld liste-suzgec-dugme og-suzgec-dugme"><span class="og-dugme-cift">
      <button class="btn btn-ghost" type="submit">Filtrele</button>
      <a class="btn btn-ghost" href="<?= e(admin_path('otomatik-guncelleme')) ?>#kaynaklar" data-liste-temizle>Temizle</a></span></div>
  </form>

  <div class="og-arac-cubugu og-js" hidden data-og-cubuk>
    <span class="og-secim-sayi" role="status" aria-live="polite" data-og-secim-sayi>Seçili kaynak yok</span>
    <span class="og-dugme-cift">
      <button type="button" class="btn btn-ghost btn-sm" data-og-coklu="0" disabled>Seçilenleri sorgula</button>
      <button type="button" class="btn btn-primary btn-sm" data-og-coklu="1" disabled>Seçilenleri sorgula ve güncelle</button>
    </span>
  </div>
  <noscript><p class="muted og-js-not">Sorgu düğmeleri JavaScript gerektirir.</p></noscript>

  <div data-liste-sonuc>
    <?= L::ozet('otomatik-guncelleme', $f, $gorunen, count($satirlar), 1, 1, 'kaynak') ?>
    <?php if ($suzgec && !$gorunen): ?><?= L::bos('otomatik-guncelleme', $f) ?><?php endif; ?>
    <form method="post" action="<?= e($yol('ayar', '/ayar')) ?>" data-og-kaynak-form>
      <?= csrf_field() ?>
      <input type="hidden" name="islem" value="kaynaklar">
      <div class="table-wrap"><table class="tbl og-tablo">
        <thead><tr>
          <th scope="col" class="og-sec"><span class="og-js" hidden><input type="checkbox" data-og-tumu aria-label="Görünen tüm kaynakları seç"></span><span class="sr-only">Seç</span></th>
          <th scope="col">Kaynak</th><th scope="col">Kategori · sıklık</th><th scope="col">Etkilenen araçlar</th>
          <th scope="col">Mod ve aktiflik</th><th scope="col">Son sorgu · durum</th><th scope="col"><span class="sr-only">İşlem</span></th>
        </tr></thead>
        <tbody>
        <?php foreach ($satirlar as $s): $k = $s['k']; $kod = $s['kod']; $ad = (string) ($k['ad'] ?? $kod); $id = 'og-' . preg_replace('/[^a-z0-9_-]/i', '-', $kod); ?>
          <tr data-ara="<?= e($s['ara']) ?>" data-f-kategori="<?= e($s['kat']) ?>" data-f-siklik="<?= e($s['sik']) ?>" data-f-durum="<?= e($s['durum']) ?>" data-f-mod="<?= e($s['mod']) ?>"
              data-og-kod="<?= e($kod) ?>" data-og-ad="<?= e($ad) ?>"<?= $s['gorunur'] ? '' : ' hidden' ?>>
            <td class="og-sec" data-etiket="Seç"><span class="og-js" hidden><input type="checkbox" data-og-sec value="<?= e($kod) ?>" aria-label="Seç: <?= e($ad) ?>"></span></td>
            <td data-etiket="Kaynak"><strong id="<?= e($id) ?>-ad" data-vurgu><?= L::vurgu($ad, $f['q']) ?></strong>
              <?php if (!empty($k['aciklama'])): ?><br><small class="muted"><?= e((string) $k['aciklama']) ?></small><?php endif; ?>
              <br><small class="muted"><code><?= e($kod) ?></code><?php if (!empty($k['kaynak_url'])): ?> · <a href="<?= e((string) $k['kaynak_url']) ?>" target="_blank" rel="noopener noreferrer">kaynak<span class="sr-only"> (yeni sekmede açılır)</span></a><?php endif; ?></small>
              <?php if ($s['paramlar']): ?><details class="og-param"><summary><?= count($s['paramlar']) ?> parametre</summary><ul><?php foreach ($s['paramlar'] as $p): ?><li><?= e($p['label']) ?><?php if ($p['label'] !== $p['skey']): ?> <code><?= e($p['skey']) ?></code><?php endif; ?></li><?php endforeach; ?></ul></details><?php endif; ?></td>
            <td data-etiket="Kategori · sıklık"><?= e($s['kat'] !== '' ? $s['kat'] : '—') ?><br><small class="muted"><?= e($etiket($s['sik'], $siklikEtiket)) ?></small></td>
            <td data-etiket="Etkilenen araçlar"><?php if ($s['araclarK']): ?><ul class="og-araclar"><?php foreach (array_slice($s['araclarK'], 0, 4) as $a): ?><li><?= $aracLink($a) ?></li><?php endforeach; ?></ul>
              <?php if (count($s['araclarK']) > 4): ?><details class="og-param"><summary>+<?= count($s['araclarK']) - 4 ?> araç daha</summary><ul class="og-araclar"><?php foreach (array_slice($s['araclarK'], 4) as $a): ?><li><?= $aracLink($a) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
              <?php else: ?><span class="muted">—</span><?php endif; ?></td>
            <td data-etiket="Mod ve aktiflik" class="og-ayar-hucre">
              <select name="kaynak[<?= e($kod) ?>][otomatik_uygula]" aria-labelledby="<?= e($id) ?>-ad <?= e($id) ?>-mod" data-og-ayar="mod"<?= $s['uygun'] ? '' : ' disabled' ?>>
                <option value="1"<?= $s['mod'] === 'otomatik' ? ' selected' : '' ?>>Otomatik uygula</option>
                <option value="0"<?= $s['mod'] === 'oneri' ? ' selected' : '' ?>>Yalnız öner</option>
              </select><span id="<?= e($id) ?>-mod" class="sr-only">güncelleme modu</span>
              <?php if ($s['izleme']): ?><small class="muted og-blok">Yalnız bildirim üretir; hiçbir değeri değiştirmez.</small>
              <?php elseif (!$s['uygun']): ?><small class="muted og-blok">Yapılandırılmış veri yok; yalnız öneri.</small><?php endif; ?>
              <input type="hidden" name="kaynak[<?= e($kod) ?>][aktif]" value="0">
              <label class="check og-aktif"><input type="checkbox" name="kaynak[<?= e($kod) ?>][aktif]" value="1" data-og-ayar="aktif"<?= !array_key_exists('aktif', $k) || !empty($k['aktif']) ? ' checked' : '' ?>>
                <span>Aktif<span class="sr-only">: <?= e($ad) ?></span></span></label>
              <span class="og-satir-durum" role="status" aria-live="polite" data-og-ayar-durum></span></td>
            <td data-etiket="Son sorgu · durum" data-og-durum><?= $durumRozet($s['durum'], $s['bekleyen']) ?>
              <?php if ($s['incelenecek'] > 0): ?><a class="badge badge-warn" href="#bildirimler"><?= (int) $s['incelenecek'] ?> incelenecek</a><?php endif; ?>
              <?php if (!empty($k['son_sorgu'])): ?><small class="muted og-blok nowrap"><?= e($zaman((string) $k['son_sorgu'])) ?></small><?php endif; ?>
              <?php if (!empty($k['son_mesaj'])): ?><small class="muted og-mesaj og-blok"><?= e(mb_strimwidth((string) $k['son_mesaj'], 0, 140, '…')) ?></small><?php endif; ?></td>
            <td class="actions og-islem" data-etiket="İşlem"><span class="og-js og-dugme-cift" hidden>
              <button type="button" class="btn btn-ghost btn-sm" data-og-tek="0" aria-label="Sorgula: <?= e($ad) ?>">Sorgula</button>
              <button type="button" class="btn btn-ghost btn-sm" data-og-tek="1" aria-label="Sorgula ve güncelle: <?= e($ad) ?>">Sorgula ve güncelle</button></span>
              <noscript><small class="muted">JS gerekir</small></noscript></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="og-kaynak-kaydet" data-og-kaydet-alan><button class="btn btn-primary" type="submit">Kaynak ayarlarını kaydet</button>
        <small class="muted">Aktif olmayan kaynak her gün otomatik sorgulanmaz; panelden elle sorgulanabilir.</small></p>
    </form>
  </div>
  <?php endif; ?>
</section>

<section class="card og-oneriler" id="oneriler" aria-labelledby="og-oneri-baslik">
  <h2 id="og-oneri-baslik">Onay bekleyen öneriler <?php if ($oneriler): ?><span class="badge badge-warn"><?= count($oneriler) ?></span><?php endif; ?></h2>
  <?php if (!$oneriler): ?>
    <p class="muted">Onay bekleyen öneri yok.</p>
  <?php else: ?>
    <p class="muted">Bu değişiklikler otomatik uygulanmadı (kaynak "yalnız öner" modunda, eski bir değer değişiyor, değer olağan aralık dışında ya da veri
      yapılandırılmış değil). Resmî kaynakla karşılaştırıp onaylayın ya da reddedin.</p>
    <?php foreach ($oneriler as $o): $oid = (int) ($o['id'] ?? 0); $kodO = (string) ($o['kod'] ?? ''); $degO = $degisiklikler($o['degisiklikler'] ?? []); ?>
    <article class="og-oneri" aria-labelledby="og-oneri-<?= $oid ?>">
      <header class="og-oneri-bas">
        <h3 id="og-oneri-<?= $oid ?>"><?= e((string) ($o['kaynak_ad'] ?? ($kaynakAdi[$kodO] ?? $kodO))) ?></h3>
        <small class="muted"><?= e($zaman((string) ($o['zaman'] ?? ''))) ?><?php if (!empty($o['mesaj'])): ?> · <?= e((string) $o['mesaj']) ?><?php endif; ?></small>
      </header>
      <div class="table-wrap"><table class="tbl og-fark">
        <thead><tr><th scope="col">Parametre</th><th scope="col">Dönem / yürürlük</th><th scope="col">Eski değer</th><th scope="col">Yeni değer</th><th scope="col">Açıklama</th></tr></thead>
        <tbody>
        <?php foreach ($degO as $d): ?>
          <tr>
            <td data-etiket="Parametre"><strong><?= e((string) ($d['param_adi'] ?? $d['param'] ?? '')) ?></strong><br><small class="muted"><code><?= e((string) ($d['param'] ?? '')) ?></code></small>
              <?php if (array_key_exists('guvenli', $d) && !$d['guvenli']): ?><br><span class="badge badge-warn">denetim gerekli</span><?php endif; ?></td>
            <td data-etiket="Dönem / yürürlük" class="nowrap"><?= !empty($d['anahtar']) ? e((string) $d['anahtar']) . ' <small class="muted">(yeni satır)</small>' : (!empty($d['valid_from']) ? e(tr_date((string) $d['valid_from'])) : '—') ?></td>
            <td data-etiket="Eski değer" class="og-eski"><?= $deger($d['eski'] ?? null) ?></td>
            <td data-etiket="Yeni değer" class="og-yeni"><?= $deger($d['yeni'] ?? null) ?></td>
            <td data-etiket="Açıklama"><?= e((string) ($d['aciklama'] ?? '')) ?><?php if (!empty($d['neden'])): ?><br><small class="og-neden">Neden onay gerekiyor: <?= e((string) $d['neden']) ?></small><?php endif; ?>
              <?php if (!empty($d['not'])): ?><br><small class="muted og-not"><?= e((string) $d['not']) ?></small><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$degO): ?><tr><td colspan="5" class="muted">Değişiklik ayrıntısı yok.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
      <div class="og-oneri-islem">
        <form method="post" action="<?= e($yol('oneri', '/oneri') . '/' . $oid . '/onayla') ?>" data-confirm="Bu öneri uygulansın mı? Değerler araçlarda hemen kullanılmaya başlar."><?= csrf_field() ?>
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Onayla ve uygula</button></form>
        <form method="post" action="<?= e($yol('oneri', '/oneri') . '/' . $oid . '/reddet') ?>" data-confirm="Bu öneri reddedilsin mi?"><?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('ban') ?> Reddet</button></form>
      </div>
    </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<section class="card og-bildirimler" id="bildirimler" aria-labelledby="og-bildirim-baslik">
  <h2 id="og-bildirim-baslik">İncelenmesi gereken düzenlemeler <?php if ($bildirimler): ?><span class="badge badge-warn"><?= count($bildirimler) ?></span><?php endif; ?></h2>
  <?php if (!$bildirimler): ?>
    <p class="muted">İncelenecek düzenleme yok. Resmî Gazete değişiklik izleme kaynağı, elle güncellenen oran ve tutarları etkileyebilecek yeni düzenlemeleri burada listeler.</p>
  <?php else: ?>
    <p class="muted">Bu düzenlemeler elle güncellenen parametreleri etkileyebilir; <strong>hiçbir değer değiştirilmedi</strong>. Metni okuyun, gerekiyorsa
      <a href="<?= e(admin_path('parametreler')) ?>">Parametre dönemleri</a> ekranından güncelleyin ve "İncelendi" olarak işaretleyin.</p>
    <ul class="og-bildirim-liste">
    <?php foreach ($bildirimler as $b): $bid = (int) ($b['id'] ?? 0); $bp = (array) ($b['parametreler'] ?? []); $ba = $aracAdlari($b['araclar'] ?? []); ?>
      <li class="og-bildirim" aria-labelledby="og-bildirim-<?= $bid ?>">
        <div class="og-bildirim-ic">
          <p class="og-bildirim-baslik" id="og-bildirim-<?= $bid ?>"><?php if (($b['url'] ?? '') !== ''): ?><a href="<?= e((string) $b['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $b['baslik']) ?><span class="sr-only"> (yeni sekmede açılır)</span></a><?php else: ?><?= e((string) ($b['baslik'] ?? '')) ?><?php endif; ?></p>
          <small class="muted"><?= e((string) ($b['yayin'] ?? 'Resmî Gazete')) ?><?php if (!empty($b['yayin_tarihi'])): ?> <?= e(tr_date((string) $b['yayin_tarihi'])) ?><?php endif; ?>
            <?php if (!empty($b['konu'])): ?> · Konu: <?= e((string) $b['konu']) ?><?php endif; ?></small>
          <?php if ($bp): ?><details class="og-param"><summary><?= count($bp) ?> ilgili parametre</summary><ul><?php foreach ($bp as $p): ?><li><?= e((string) ($p['label'] ?? $p['skey'] ?? '')) ?><?php if (($p['label'] ?? '') !== ($p['skey'] ?? '')): ?> <code><?= e((string) ($p['skey'] ?? '')) ?></code><?php endif; ?></li><?php endforeach; ?></ul></details><?php endif; ?>
          <?php if ($ba): ?><details class="og-param"><summary><?= count($ba) ?> ilgili araç</summary><ul class="og-araclar"><?php foreach ($ba as $a): ?><li><?= $aracLink($a) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
        </div>
        <form method="post" action="<?= e($yol('bildirim', '/bildirim') . '/' . $bid . '/incelendi') ?>" class="og-bildirim-islem"><?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('check') ?> İncelendi<span class="sr-only">: <?= e(mb_strimwidth((string) ($b['baslik'] ?? ''), 0, 80, '…')) ?></span></button></form>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="card og-gecmis" id="gecmis" aria-labelledby="og-gecmis-baslik">
  <div class="page-head"><h2 id="og-gecmis-baslik">Geçmiş <small class="muted">(son kayıtlar)</small></h2>
    <a class="btn btn-ghost btn-sm" href="<?= e($yol('gecmis', '/gecmis')) ?>">Tüm geçmiş</a></div>
  <?php if (!$gecmisRows): ?>
    <p class="muted">Henüz sorgu yapılmadı.</p>
  <?php else: ?>
    <?= $this->insert('admin/otomatik-guncelleme/_gecmis-tablo', ['rows' => $gecmisRows, 'kaynakAdi' => $kaynakAdi, 'geriAlTaban' => $yol('gecmis_geri_al', '/gecmis')]) ?>
  <?php endif; ?>
</section>

<dialog class="modal og-modal" id="og-modal" aria-labelledby="og-modal-baslik" aria-describedby="og-modal-uyari" data-og-modal>
  <div class="modal-head"><h2 id="og-modal-baslik" tabindex="-1">Sorgulama</h2></div>
  <div class="modal-body">
    <p class="og-uyari" id="og-modal-uyari" data-og-uyari><?= icon('alert') ?> <strong>Sorgulama sürerken yönetim panelinden çıkmayın ve bu kutuyu kapatmayın; pencere kapanırsa işlem durur.</strong></p>
    <div class="og-ilerleme">
      <progress max="1" value="0" data-og-progress aria-labelledby="og-ilerleme-metin"></progress>
      <span id="og-ilerleme-metin" class="og-ilerleme-metin" data-og-sayac>0 / 0</span>
    </div>
    <p class="og-simdi" role="status" aria-live="polite" aria-atomic="true" data-og-simdi></p>
    <ol class="og-liste" data-og-liste aria-label="Kaynak sonuçları"></ol>
    <p class="og-ozet" role="status" aria-live="polite" data-og-ozet hidden></p>
  </div>
  <div class="modal-foot">
    <button type="button" class="btn btn-ghost og-durdur" data-og-durdur>Durdur</button>
    <button type="button" class="btn btn-primary" data-og-kapat>Kapat</button>
  </div>
</dialog>
<script type="application/json" id="og-veri"><?= json_encode(['sorgula' => $yol('sorgula', '/sorgula'), 'ayar' => $yol('ayar', '/ayar'), 'hazir' => $tablolarHazir], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?= L::betikler() ?>
<script src="<?= e(asset('js/admin-guncelleme.js')) ?>" defer></script>
