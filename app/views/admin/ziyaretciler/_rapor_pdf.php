<?php
/**
 * Anonim PDF rapor formu (docs/planlar/pdf-rapor/D3.md). Ziyaretçiler → Bugünün özeti ve Arama kayıtları sayfalarında.
 * Değişken: $tur ('ziyaretci' | 'arama'): formun ana raporu ve bulunduğu sayfa. Genel rapor düğmesi yalnız iki izni de ('ayar' + 'seo')
 * olan yöneticiye görünür (formaction ile ayrı uç; JS gerekmez). GET formu: dönem seçimi + özel aralık (JS kapalıyken tarih alanları
 * hep görünür, sunucu doğrular; JS açıkken yalnız "Özel aralık" seçiliyken — assets/js/admin-rapor-pdf.js).
 * Geçersiz dönemde controller buraya (#rapor-pdf) döner: uyarı ve girilen değerler RaporController::GIRDI tek seferlik iletisinden.
 * Kalıcı ziyaretçi verisi beklemesinde (iletide 'neden' dolu; QA n4) uyarının altında Kurulum kontrolleri (Özet; yalnız tam yönetici
 * görür) ve Hata günlüğü ('sistem' izni) bağlantıları — yönetim yolu iletiye yazılmaz, admin_path ile üretilir.
 * QA n5 (kabul edilen risk, kullanıcı kararı): örtüşen çok sayıda raporun aynı kişiye verilmemesi için kısa not.
 * Faz D: hiçbir dönem bugünü içermez — tarih alanlarının en büyüğü dün; özel aralık en az Donem::EN_KISA_OZEL gün (başlangıcın en büyüğü
 * dün − 6); "Bu ay" henüz yeterli tam gün yokken (ayın 1–7'si) devre dışı ve nedeni yazılı (Donem::coz ile aynı kural; sunucu yine doğrular).
 * @var App\Core\View $this
 */
use App\Controllers\Admin\RaporController;
use App\Core\Auth;
use App\Core\Rapor\Donem;
use App\Core\Rapor\Gizlilik;
use App\Core\Session;

$girdi = Session::pullFlash(RaporController::GIRDI);
$girdi = is_array($girdi) ? $girdi : [];
$secili = isset(Donem::TURLER[$girdi['donem'] ?? '']) ? (string) $girdi['donem'] : 'son30';
$simdi = new DateTimeImmutable('now', new DateTimeZone(Donem::SAAT_DILIMI));
$dun = $simdi->modify('-1 day')->format('Y-m-d');
$basEnGec = $simdi->modify('-' . Donem::EN_KISA_OZEL . ' days')->format('Y-m-d');  // dün − (EN_KISA_OZEL − 1)
$buayHata = '';
try {
    Donem::coz(['donem' => 'buay'], $simdi);
} catch (InvalidArgumentException $e) {
    $buayHata = $e->getMessage();
}
if ($buayHata !== '' && $secili === 'buay') {
    $secili = 'son30';
}
$tarihMetni = static fn (string $g): string => implode('.', array_reverse(explode('-', $g)));
$genel = Auth::can('ayar') && Auth::can('seo');
$ana = $tur === 'arama' ? 'arama-kayitlari/rapor-pdf' : 'ziyaretciler/rapor-pdf';
$kaynak = $tur === 'arama' ? 'arama-kayitlari' : 'ziyaretciler';
$hata = (string) ($girdi['hata'] ?? '');
$kalici = $hata !== '' && isset(RaporController::NEDENLER[(string) ($girdi['neden'] ?? '')]);
$baglantilar = [];
if ($kalici && (Auth::user()['role'] ?? '') === 'admin') {
    $baglantilar[] = ['Kurulum kontrolleri', admin_path() . '#kurulum-kontrolleri'];
}
if ($kalici && Auth::can('sistem')) {
    $baglantilar[] = ['Hata günlüğü', admin_path('gunluk')];
}
$tarih = static fn (string $k): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($girdi[$k] ?? '')) ? (string) $girdi[$k] : '';
?>
<section class="card rp-pdf" id="rapor-pdf" aria-labelledby="rapor-pdf-b">
  <h2 class="h3" id="rapor-pdf-b">PDF rapor</h2>
  <p class="muted">Dışarıya (üçüncü kişiye) verilebilir, yalnız toplu sayılardan oluşan rapor. Anonim: IP, ziyaretçi kimliği, tarayıcı ve
    şehir yer almaz; tüm sayılar <?= (int) Gizlilik::YUVARLAMA ?>'in katına yuvarlanır, 1–4 arası sayılar “<?= e(Gizlilik::KUCUK_METIN) ?>” yazılır.
    Arama sorguları yalnız dönemde en az <?= (int) Gizlilik::ARAMA_ESIK ?> kez ve en az bir günde <?= (int) Gizlilik::ARAMA_EN_AZ_ISTEMCI ?> farklı
    cihaz/bağlantıdan aranmışsa ve kişisel veri biçimi taşımıyorsa gösterilir.</p>
  <?php if ($hata !== ''): ?><div class="alert alert-error" role="alert"><?= e($hata) ?><?php if ($kalici): ?>
    <span class="rp-baglanti"><?php if ($baglantilar): ?>Bakın:
      <?php foreach ($baglantilar as $i => [$ad, $href]): ?><?= $i > 0 ? ' · ' : '' ?><a href="<?= e($href) ?>"><?= e($ad) ?></a><?php endforeach; ?>
    <?php else: ?>Site yöneticisine bildirin.<?php endif; ?></span><?php endif; ?></div><?php endif; ?>
  <form method="get" action="<?= e(admin_path($ana)) ?>" class="rp-form" data-rapor-pdf>
    <input type="hidden" name="kaynak" value="<?= e($kaynak) ?>">
    <fieldset class="fld rp-donem">
      <legend>Dönem</legend>
      <div class="seg">
        <?php foreach (Donem::TURLER as $k => $ad): ?>
          <?php $kapali = $k === 'buay' && $buayHata !== ''; ?>
          <label<?= $kapali ? ' class="rp-kapali"' : '' ?>><input type="radio" name="donem" value="<?= e($k) ?>"<?= $secili === $k ? ' checked' : '' ?><?= $kapali ? ' disabled aria-describedby="rapor-pdf-buay"' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small>Rapor hiçbir zaman bugünü içermez: “Son N gün” dün biter (tam günler); “Bu ay” ayın 1'i–dün. Saat dilimi: Türkiye.</small>
      <?php if ($buayHata !== ''): ?><small id="rapor-pdf-buay" class="rp-not">“Bu ay” şu an seçilemez: <?= e($buayHata) ?></small><?php endif; ?>
    </fieldset>
    <fieldset class="fld rp-ozel" data-rapor-ozel>
      <legend>Özel aralık <span class="muted">(yalnız “Özel aralık” seçiliyken)</span></legend>
      <div class="rp-tarihler">
        <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($tarih('bas')) ?>" max="<?= e($basEnGec) ?>" min="2000-01-01" aria-describedby="rapor-pdf-aralik"></label>
        <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($tarih('bit')) ?>" max="<?= e($dun) ?>" min="2000-01-01" aria-describedby="rapor-pdf-aralik" data-gun="<?= (int) Donem::EN_KISA_OZEL ?>"></label>
      </div>
      <small id="rapor-pdf-aralik">En az <?= (int) Donem::EN_KISA_OZEL ?>, en çok <?= (int) Donem::EN_UZUN_GUN ?> gün (iki uç dahil); bitiş en geç dün (<?= e($tarihMetni($dun)) ?>).</small>
    </fieldset>
    <div class="rp-dugmeler">
      <button class="btn btn-primary" type="submit"><?= icon('download') ?> PDF indir</button>
      <?php if ($genel): ?>
        <button class="btn btn-ghost" type="submit" formaction="<?= e(admin_path('ziyaretciler/genel-rapor-pdf')) ?>"><?= icon('download') ?> Genel rapor (ziyaretçi + arama)</button>
      <?php endif; ?>
    </div>
  </form>
  <p class="muted zy-kucuk rp-ortusme">Aynı kişiye aynı dönemi kapsayan çok sayıda (örtüşen) rapor vermeyin; birlikte değerlendirilince küçük sayılar daraltılabilir.</p>
  <p class="muted zy-kucuk">Her indirme işlem kaydına yazılır (yalnız rapor türü ve dönem). Yönetici başına dakikada en çok <?= (int) RaporController::SINIR ?> rapor.</p>
</section>
<script src="<?= e(asset('js/admin-rapor-pdf.js')) ?>" defer></script>
