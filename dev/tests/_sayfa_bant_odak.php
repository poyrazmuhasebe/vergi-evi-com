<?php
declare(strict_types=1);

/**
 * Başlık bandı kırpma odağı (App\Core\PageImages::bannerFocusClass, database/content/sayfa-bant-odak.php, main.css .sayfa-bant img.odak-*)
 * ve kurum numaraları dizininde il bağlantılarının kapalı kutuda durması (pages/kurumlar.php):
 *  - Listedeki her satır var olan bir bandı ve bilinen bir odak adını gösterir; her odak sınıfının CSS kuralı var.
 *  - Odak sınıfı yalnız ilgili bandın img'sine basılır; listede olmayan sayfada, bilinmeyen odak adında ve panelden dosya yüklenmiş
 *    bantta sınıf yok.
 *  - Kurum dizini: il bağlantıları HTML'de, kapalı <details> içinde; arama formundan önce açık il listesi yok.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\KurumController;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;

$boOdak = (array) require ROOT_PATH . '/database/content/sayfa-bant-odak.php';
$boCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');

// --- Liste ve CSS
$boSorun = [];
foreach ($boOdak as $ad => $odak) {
    if (!isset(PageImages::BANNER_FOCUS[$odak])) {
        $boSorun[] = "$ad: bilinmeyen odak $odak";
    }
    if (!preg_match('~^(tool|rehber|oran|genel)-(.+)$~', (string) $ad, $m) || !PageImages::has($m[1], $m[2], 'baslik')) {
        $boSorun[] = "$ad: bant yok";
    }
}
foreach (PageImages::BANNER_FOCUS as $sinif) {
    if (!str_contains($boCss, '.sayfa-bant img.' . $sinif . '{--odak-y:')) {
        $boSorun[] = "CSS kuralı yok: $sinif";
    }
}
$eq('bant odağı: liste satırları var olan banda ve bilinen odağa; her odak sınıfının CSS kuralı var; kırpma konumu değişkenle', [
    $boSorun, count($boOdak) > 50, str_contains($boCss, '.sayfa-bant img{object-position:var(--odak-x,50%) var(--odak-y,50%)}'),
    str_contains($boCss, '.has-bant.liste-bant>.sayfa-bant img{--odak-x:100%}')], [[], true, true, true]);

// --- Basılan işaretleme
$boOdakAyarla = static function (?array $harita): void {
    $p = new ReflectionProperty(PageImages::class, 'focus');
    $p->setValue(null, $harita);
};
$boImgSinif = static function (string $html): ?string {
    return preg_match('~<img\b[^>]*\bclass="([^"]*)"~', $html, $m) ? $m[1] : null;
};
$boOdakAyarla(null);
$boHakkimizda = PageImages::banner('genel', 'hakkimizda', 'read');
$boKurum = PageImages::banner('genel', 'kurum-numaralari', 'list');
$boKapanis = PageImages::closing('genel', 'hakkimizda');
$boListeDisi = PageImages::banner('genel', 'araclar', 'list');
$eq('bant odağı: sınıf bandın img\'sine basılır (insanlı sayfada üst, alçak nesnede alt); kapanış fotoğrafında ve listede olmayan bantta yok', [
    $boImgSinif($boHakkimizda), $boImgSinif($boKurum), str_contains($boKapanis, 'odak-'), $boImgSinif($boListeDisi), isset($boOdak['genel-araclar'])],
    ['odak-' . $boOdak['genel-hakkimizda'], 'odak-' . $boOdak['genel-kurum-numaralari'], false, null, false]);

// Bilinmeyen değer ve CSS/HTML enjeksiyonu denemesi basılmaz
$boOdakAyarla(['genel-hakkimizda' => 'yan', 'genel-kurum-numaralari' => 'ust" onload="x', 'genel-araclar' => 'tepe']);
$eq('bant odağı: bilinmeyen odak adı basılmaz (ham değer işaretlemeye hiç girmez), bilinen ad sınıfa çevrilir', [
    $boImgSinif(PageImages::banner('genel', 'hakkimizda', 'read')), str_contains(PageImages::banner('genel', 'kurum-numaralari', 'list'), 'onload'),
    $boImgSinif(PageImages::banner('genel', 'araclar', 'list'))], [null, false, 'odak-tepe']);
$boOdakAyarla(null);

// Panelden dosya yüklenmiş bant: odak eski fotoğrafa göre seçildiği için basılmaz
$boItems = new ReflectionProperty(Media::class, 'items');
$boEski = $boItems->getValue();
$boAnahtar = PageImages::key('genel', 'hakkimizda', 'baslik');
$boTum = Media::all();
$boTum[$boAnahtar]['file_path'] = 'assets/img/sayfa/genel-hakkimizda-icerik-1-960.webp';
$boItems->setValue(null, $boTum);
try {
    $boYuklenmis = PageImages::banner('genel', 'hakkimizda', 'read');
} finally {
    $boItems->setValue(null, $boEski);
}
$eq('bant odağı: panelden yüklenmiş dosyada sınıf yok, dosya basılır', [
    $boImgSinif($boYuklenmis), str_contains($boYuklenmis, 'genel-hakkimizda-icerik-1-960.webp')], [null, true]);

// --- Kurum dizini: il bağlantıları kapalı kutuda, arama formu ilk ekrana yakın
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/kurum-numaralari';
$boGet = $_GET;
$_GET = [];
ob_start();
try {
    (new KurumController())->index(new Request());
} finally {
    $boSayfa = (string) ob_get_clean();
    $_GET = $boGet;
}
$boForm = strpos($boSayfa, '<form class="kr-ara"');
$boKutu = strpos($boSayfa, '<details class="kr-il-kap"');
$boKutuSon = $boKutu === false ? false : strpos($boSayfa, '</details>', $boKutu);
$boOnce = $boForm === false ? '' : substr($boSayfa, 0, $boForm);
// Formdan önceki il bağlantıları kutunun içinde mi
$boDisarida = $boKutu === false ? -1 : substr_count(substr($boOnce, 0, $boKutu), '/kurum-numaralari/il/')
    + substr_count(substr($boOnce, (int) $boKutuSon), '/kurum-numaralari/il/');
$boIlSay = substr_count((string) substr($boSayfa, (int) $boKutu, (int) $boKutuSon - (int) $boKutu), 'href="' . e(path('/kurum-numaralari/il/')));
$boOzet = preg_match('~<details class="kr-il-kap">\s*<summary>(\d+) ilin kurum listeleri</summary>~', $boSayfa, $m) ? (int) $m[1] : 0;
$eq('kurum dizini: il bağlantıları HTML\'de, kapalı kutuda ve formdan önce; özetteki il sayısı bağlantı sayısıyla aynı; kutu dışında il bağlantısı yok', [
    $boForm !== false, $boKutu !== false && $boKutu < $boForm, $boKutuSon !== false && $boKutuSon < $boForm,
    str_contains((string) substr($boSayfa, (int) $boKutu, 40), ' open'), $boDisarida, $boIlSay > 1, $boOzet === $boIlSay,
    str_contains($boSayfa, 'href="' . e(path('/kurum-numaralari/il/konya')) . '"')],
    [true, true, true, false, 0, true, true, true]);
