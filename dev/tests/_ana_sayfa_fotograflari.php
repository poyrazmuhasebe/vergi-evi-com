<?php
declare(strict_types=1);

/**
 * Ana sayfa fotoğrafları (pages/home.php, main.css .hero-foto/.yaklasan-foto/.ccard-foto, migration 0142, dev/anasayfa-gorselleri.php):
 *  - Dosyalar var, WebP, boyut tavanı içinde (hero geniş 150 KB, dar 70 KB, takvim 40 KB, kategori 25 KB) ve media kaydıyla aynı en/boy.
 *  - media kayıtları (hero açık/koyu, takvim, sekiz kategori); 0142 ikinci kez koşunca çift kayıt yok, panelde değişmiş kayda dokunmaz.
 *  - HTML: hero adresleri tek <style> bloğunda CSS değişkeni (?v= sürümlü); <img> width/height/alt/srcset/sizes; kategori görselleri
 *    lazy + async; takvim şeridi düşük öncelik; satır içi betik yok. Kaydı olmayan kategori simgesini korur.
 *  - CSS: görsel yalnız background-image ile ve tema seçicileriyle seçilir; <img> gizleme yok; önden yükleme yok.
 *  - "Sık kullanılan araçlar" fotoğraf karoları (arac-kapak-<slug>); fotoğrafı olmayan araç aynı boyda simgeli karo.
 *  - Başlık altı hızlı bağlantılar (home_cipler) ve 0142 giriş metni güncellemesi.
 *  - Panelden yüklenen dosya: srcset ve dar kardeş yerine tek dosya.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Media;
use App\Core\Request;

$asDb = Database::instance();
$asDir = ROOT_PATH . '/assets/img/anasayfa/';
$asSluglar = ['vergi-hesaplamalari', 'bordro-sgk-tazminat', 'faiz-ve-gecikme', 'harc-ve-yargi-giderleri', 'donem-sonu-ve-degerleme',
    'ticari-hesaplamalar', 'fatura-ve-belge', 'dogrulama-araclari'];

// --- Dosyalar ve boyut tavanları
$asTavan = [];
foreach (['gunduz', 'gece'] as $t) {
    $asTavan["hero-$t-genis.webp"] = 150;
    $asTavan["hero-$t-dar.webp"] = 70;
}
$asTavan['takvim-1120.webp'] = 40;
$asTavan['takvim-560.webp'] = 40;
foreach ($asSluglar as $s) {
    $asTavan["kategori-$s-480.webp"] = 25;
    $asTavan["kategori-$s-320.webp"] = 25;
}
$asAraclar = ['kdv-hesaplama', 'kdv-tevkifat-hesaplama', 'gelir-vergisi-hesaplama', 'serbest-meslek-makbuzu-hesaplama', 'maas-hesaplama',
    'kidem-tazminati-hesaplama', 'sgk-borcu-taksitlendirme-hesaplama', 'gecikme-zammi-hesaplama', 'kira-artis-orani-hesaplama'];
foreach ($asAraclar as $s) {
    $asTavan["arac-$s-880.webp"] = 45;
    $asTavan["arac-$s-440.webp"] = 20;
}
$asSorun = [];
foreach ($asTavan as $f => $kb) {
    $yol = $asDir . $f;
    if (!is_file($yol)) {
        $asSorun[] = "$f yok";
        continue;
    }
    $info = getimagesize($yol);
    if (($info['mime'] ?? '') !== 'image/webp') {
        $asSorun[] = "$f WebP değil";
    }
    if (filesize($yol) > $kb * 1024) {
        $asSorun[] = "$f " . filesize($yol) . " bayt > $kb KB";
    }
}
$eq('ana sayfa fotoğrafları: 44 dosya var, WebP ve tavan içinde', $asSorun, []);
$eq('ana sayfa fotoğrafları: klasörde fazladan dosya yok (PNG dahil)', array_values(array_diff(array_map('basename', glob($asDir . '*') ?: []), array_keys($asTavan))), []);

// --- media kayıtları
$asKeys = ['anasayfa-hero', 'anasayfa-hero_koyu', 'anasayfa-takvim', ...array_map(static fn ($s) => 'kategori-' . $s, $asSluglar),
    ...array_map(static fn ($s) => 'arac-kapak-' . $s, $asAraclar)];
$asRows = [];
foreach ($asKeys as $k) {
    $asRows[$k] = $asDb->fetch('SELECT * FROM media WHERE mkey = ?', [$k]);
}
$eq('ana sayfa fotoğrafları: 20 media kaydı, grup anasayfa, varsayılan dosya var', array_map(static fn ($r) => $r ? [$r['mgroup'], is_file(ROOT_PATH . '/' . $r['default_path']), $r['file_path']] : null, $asRows),
    array_fill_keys($asKeys, ['anasayfa', true, '']));
$asOran = [];
foreach ($asRows as $k => $r) {
    $sz = $r ? getimagesize(ROOT_PATH . '/' . $r['default_path']) : false;
    if (!$sz || [(int) $r['width'], (int) $r['height']] !== [$sz[0], $sz[1]]) {
        $asOran[] = $k;
    }
}
$eq('ana sayfa fotoğrafları: media width/height varsayılan dosyanın gerçek boyutu (CLS)', $asOran, []);
$eq('ana sayfa fotoğrafları: araç kapağı anahtarları tools slug\'larıyla eşleşir', array_values(array_diff($asAraclar,
    array_column($asDb->fetchAll('SELECT slug FROM tools'), 'slug'))), []);
$eq('ana sayfa fotoğrafları: kategori anahtarları tool_categories slug\'larıyla eşleşir', array_values(array_diff($asSluglar,
    array_column($asDb->fetchAll('SELECT slug FROM tool_categories'), 'slug'))), []);

// --- 0142 idempotent; panelde değişmiş kayda dokunmaz
$asMig = require ROOT_PATH . '/database/migrations/0142_ana_sayfa_fotograflari_ve_hizli_baglantilar.php';
$asDb->update('media', ['alt_text' => 'panel metni'], 'mkey = :k', ['k' => 'anasayfa-takvim']);
$asMig['up']($asDb);
$asMig['up']($asDb);
$eq('0142 iki kez: çift kayıt yok, panelde değişen alan korunur', [
    (int) $asDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'anasayfa'"),
    $asDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['anasayfa-takvim']),
], [20, 'panel metni']);
$asDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'anasayfa-takvim']);
Media::flush();

// --- Ana sayfa HTML
$asRender = static function (): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['QUERY_STRING'] = '';
    $_SERVER['HTTP_HOST'] ??= 'localhost';
    $_SERVER['SCRIPT_NAME'] ??= '/index.php';
    $keep = $_GET;
    $_GET = [];
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new App\Controllers\HomeController())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $html;
};
$asHtml = $asRender();
preg_match_all('/<img\b[^>]*>/', $asHtml, $asImgs);
$asAttr = static function (string $tag, string $a): ?string {
    return preg_match('/\s' . preg_quote($a, '/') . '="([^"]*)"/', $tag, $m) ? html_entity_decode($m[1]) : null;
};
$asKat = array_values(array_filter($asImgs[0], static fn ($t) => str_contains($t, 'ccard-foto')));
$asTak = array_values(array_filter($asImgs[0], static fn ($t) => str_contains($t, 'yaklasan-foto')));
$eq('ana sayfa: 8 kategori görseli, her biri width/height, alt="", lazy, async, 320w+480w srcset, sizes', array_map(static fn ($t) => [
    $asAttr($t, 'width') === '480', in_array($asAttr($t, 'height'), ['360', '362'], true), $asAttr($t, 'alt'), $asAttr($t, 'loading'), $asAttr($t, 'decoding'),
    (bool) preg_match('#-320\.webp\?v=\d+ 320w, .*-480\.webp\?v=\d+ 480w$#', (string) $asAttr($t, 'srcset')), $asAttr($t, 'sizes') !== null,
], $asKat), array_fill(0, 8, [true, true, '', 'lazy', 'async', true, true]));
$eq('ana sayfa: kategori kartında simge kutusu yerine fotoğraf (kartta ikisi birden yok)', [substr_count($asHtml, 'class="ccard ccard-fotolu"'),
    (bool) preg_match('#class="ccard ccard-fotolu"[^>]*>\s*<img[^>]*>\s*<span class="ico-box"#', $asHtml)], [8, false]);
if (str_contains($asHtml, 'class="yaklasan"')) {
    $eq('ana sayfa: takvim şeridi tek, width/height, alt="", düşük öncelik, 560w+1120w srcset', array_map(static fn ($t) => [$asAttr($t, 'width'), $asAttr($t, 'height'),
        $asAttr($t, 'alt'), $asAttr($t, 'fetchpriority'), (bool) preg_match('#-560\.webp\?v=\d+ 560w, .*-1120\.webp\?v=\d+ 1120w$#', (string) $asAttr($t, 'srcset'))], $asTak),
        [['1120', '373', '', 'low', true]]);
}
$asStil = preg_match('#<style>\.hero-foto\{([^<]*)\}</style>#', $asHtml, $asM) ? $asM[1] : '';
$eq('ana sayfa: hero adresleri tek <style> bloğunda dört değişken, ?v= sürümlü, doğru dosyalar', [
    substr_count($asHtml, '<style>.hero-foto{'),
    (bool) preg_match('#--hf-gunduz-genis:url\("[^"]*/hero-gunduz-genis\.webp\?v=\d+"\)#', $asStil),
    (bool) preg_match('#--hf-gunduz-dar:url\("[^"]*/hero-gunduz-dar\.webp\?v=\d+"\)#', $asStil),
    (bool) preg_match('#--hf-gece-genis:url\("[^"]*/hero-gece-genis\.webp\?v=\d+"\)#', $asStil),
    (bool) preg_match('#--hf-gece-dar:url\("[^"]*/hero-gece-dar\.webp\?v=\d+"\)#', $asStil),
    substr_count($asHtml, '<div class="hero-foto">'),
], [1, true, true, true, true, 1]);
$eq('ana sayfa: hero görseli <img> ya da preload değil; satır içi betik yok', [str_contains($asHtml, '<img') && (bool) preg_match('#<img[^>]*hero-(gunduz|gece)#', $asHtml),
    (bool) preg_match('#rel="preload"[^>]*hero-#', $asHtml), (bool) preg_match('#<script(?![^>]*\bsrc=)(?![^>]*application/(ld\+)?json)[^>]*>#', $asHtml)], [false, false, false]);

$asKap = array_values(array_filter($asImgs[0], static fn ($t) => str_contains($t, 'tcard-karo-foto')));
$eq('ana sayfa: 9 araç fotoğraf karosu; görsel width/height 880×495, alt="", lazy, async, 440w+880w srcset, sizes', [substr_count($asHtml, 'class="tcard tcard-karo"'),
    array_unique(array_map(static fn ($t) => json_encode([$asAttr($t, 'width'), $asAttr($t, 'height'), $asAttr($t, 'alt'), $asAttr($t, 'loading'), $asAttr($t, 'decoding'),
    (bool) preg_match('#-440\.webp\?v=\d+ 440w, .*-880\.webp\?v=\d+ 880w$#', (string) $asAttr($t, 'srcset')), $asAttr($t, 'sizes') !== null]), $asKap))],
    [9, [json_encode(['880', '495', '', 'lazy', 'async', true, true])]]);

// --- CSS: tema başına tek görsel (background-image), iki tema seçicisi, <img> gizleme yok
$asCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
$eq('main.css: hero görseli iki tema seçicisiyle (data-theme + sistem tercihi), dar/geniş medya sorgusuyla, aşağı doğru zemine eriyen maske', [
    str_contains($asCss, ':root[data-theme="dark"] .hero-foto{--hf-dar:var(--hf-gece-dar);--hf-genis:var(--hf-gece-genis)'),
    str_contains($asCss, ':root:not([data-theme="light"]) .hero-foto{--hf-dar:var(--hf-gece-dar);--hf-genis:var(--hf-gece-genis)'),
    (bool) preg_match('/@media \(max-width:1023\.98px\)\{\s*\.hero-foto::before\{[^}]*var\(--hf-dar\)/', $asCss),
    (bool) preg_match('/\.hero-foto::before\{[^}]*mask-image:linear-gradient\(#000 \d+%,transparent\)/', $asCss),
    (bool) preg_match('/@media \(min-width:1024px\)\{[^@]*?\.hero-foto::before\{[^}]*var\(--hf-genis\)/', $asCss),
    (bool) preg_match('#(^|\})[^{}]*\.hero-foto[^{}/]*\bimg\b[^{}/]*\{#m', (string) preg_replace('#/\*.*?\*/#s', '', $asCss)),
], [true, true, true, true, true, false]);

// --- Panelden yüklenen dosya: srcset ve dar kardeş yok, tek dosya
$asYuk = 'uploads/test-anasayfa-' . bin2hex(random_bytes(3)) . '.webp';
@mkdir(dirname(ROOT_PATH . '/' . $asYuk), 0775, true);
copy($asDir . 'takvim-560.webp', ROOT_PATH . '/' . $asYuk);
$asDb->update('media', ['file_path' => $asYuk], 'mkey IN (:a, :b)', ['a' => 'anasayfa-takvim', 'b' => 'anasayfa-hero']);
Media::flush();
try {
    $asImg = Media::imgSrcset('anasayfa-takvim', [560, 1120], ['sizes' => '100vw']);
    $eq('panelden yüklenen: srcset/sizes yok, src yüklenen dosya; hero dar kardeşi de yüklenen dosya', [
        str_contains($asImg, 'srcset='), str_contains($asImg, 'sizes='), str_contains($asImg, $asYuk . '?v='),
        str_contains(Media::variantUrl('anasayfa-hero', '-gunduz-genis.webp', '-gunduz-dar.webp'), $asYuk . '?v='),
        str_contains(Media::variantUrl('anasayfa-hero_koyu', '-gece-genis.webp', '-gece-dar.webp'), 'hero-gece-dar.webp?v='),
    ], [false, false, true, true, true]);
} finally {
    $asDb->update('media', ['file_path' => ''], 'mkey IN (:a, :b)', ['a' => 'anasayfa-takvim', 'b' => 'anasayfa-hero']);
    @unlink(ROOT_PATH . '/' . $asYuk);
    Media::flush();
}

// --- Kaydı olmayan kategori simgesini korur
$asSil = $asDb->fetch('SELECT * FROM media WHERE mkey = ?', ['kategori-faiz-ve-gecikme']);
$asDb->delete('media', 'mkey = :k', ['k' => 'kategori-faiz-ve-gecikme']);
Media::flush();
try {
    $asHtml2 = $asRender();
    $eq('kaydı olmayan kategori: simge kutusu, fotoğraf yok', [substr_count($asHtml2, 'class="ccard ccard-fotolu"'), substr_count($asHtml2, 'class="ccard" href="')
        >= 1, str_contains($asHtml2, 'kategori-faiz-ve-gecikme')], [7, true, false]);
} finally {
    unset($asSil['id']);
    $asDb->insert('media', $asSil);
    Media::flush();
}

// --- Başlık altı hızlı bağlantılar (home_cipler) ve kısa giriş metni
$asHtml3 = $asRender();
preg_match('#<ul class="hero-cipler" aria-label="[^"]+">(.*?)</ul>#s', $asHtml3, $asUl);
preg_match_all('#<li><a href="([^"]+)"><svg class="ico"[^>]*><use href="[^"]*\#([a-z-]+)"></use></svg>([^<]+)</a></li>#', $asUl[1] ?? '', $asCip, PREG_SET_ORDER);
$eq('hızlı bağlantılar: altı simgeli gerçek bağlantı (araç ya da kategori), etiket ve simge ayardan', array_map(static fn ($m) => [preg_replace('#^.*?(/(araclar|kategori)/)#', '$1', $m[1]), $m[2], $m[3]], $asCip), [
    ['/araclar/kdv-hesaplama', 'percent', 'KDV'], ['/araclar/kdv-tevkifat-hesaplama', 'receipt', 'Tevkifat'], ['/araclar/stopaj-hesaplama', 'wallet', 'Stopaj'],
    ['/araclar/gecikme-zammi-hesaplama', 'clock', 'Gecikme zammı'], ['/araclar/amortisman-hesaplama', 'layers', 'Amortisman'], ['/kategori/harc-ve-yargi-giderleri', 'scale', 'Harç'],
]);
$eq('hızlı bağlantılar: eski "Sık kullanılanlar" satırı yok, giriş metni listeyi yinelemez', [str_contains($asHtml3, 'Sık kullanılanlar'), str_contains($asHtml3, 'hero-quick'),
    (bool) preg_match('#<p class="lead">Üyelik gerekmez\.</p>#', $asHtml3)], [false, false, true]);
$asAyarEski = setting('home_cipler');
$asDb->update('settings', ['svalue' => "yok-boyle-arac\nstopaj-hesaplama|<b>|ka\"lp\nfaiz-ve-gecikme"], 'skey = :k', ['k' => 'home_cipler']);
App\Core\Settings::flush();
try {
    $asHtml4 = $asRender();
    $eq('hızlı bağlantılar: bilinmeyen slug atlanır, etiket kaçışlanır, geçersiz simge aracın simgesine döner, kategori adı varsayılan etiket', [
        substr_count($asHtml4, '<ul class="hero-cipler"'), str_contains($asHtml4, 'yok-boyle-arac'), str_contains($asHtml4, '&lt;b&gt;</a>'),
        (bool) preg_match('#/araclar/stopaj-hesaplama"><svg[^>]*><use href="[^"]*\#percent"#', $asHtml4), str_contains($asHtml4, '/kategori/faiz-ve-gecikme"><svg'),
        str_contains($asHtml4, '</svg>Faiz ve Gecikme</a>'),
    ], [1, false, true, true, true, true]);
    $asDb->update('settings', ['svalue' => ''], 'skey = :k', ['k' => 'home_cipler']);
    App\Core\Settings::flush();
    $eq('hızlı bağlantılar: ayar boşsa öne çıkan ilk 4 araç', substr_count((string) (preg_match('#<ul class="hero-cipler"[^>]*>(.*?)</ul>#s', $asRender(), $asM5) ? $asM5[1] : ''), '<li>'), 4);
} finally {
    $asDb->update('settings', ['svalue' => $asAyarEski], 'skey = :k', ['k' => 'home_cipler']);
    App\Core\Settings::flush();
}
// 0142 giriş metni: yalnız eski varsayılan değişir; panelden değişmiş metne dokunulmaz
$asEskiLead = 'Tevkifat, stopaj, gecikme zammı, amortisman ve harç hesapları da var; üyelik gerekmez.';
$asDb->update('settings', ['svalue' => $asEskiLead], 'skey = :k', ['k' => 'home_lead']);
$asMig['up']($asDb);
$asL1 = $asDb->value('SELECT svalue FROM settings WHERE skey = ?', ['home_lead']);
$asDb->update('settings', ['svalue' => 'Panelde yazılmış giriş.'], 'skey = :k', ['k' => 'home_lead']);
$asMig['up']($asDb);
$asL2 = $asDb->value('SELECT svalue FROM settings WHERE skey = ?', ['home_lead']);
$asDb->update('settings', ['svalue' => 'Üyelik gerekmez.'], 'skey = :k', ['k' => 'home_lead']);
App\Core\Settings::flush();
$eq('0142 giriş metni: eski varsayılan → "Üyelik gerekmez.", panel metni korunur; home_cipler tek satır', [$asL1, $asL2,
    (int) $asDb->value("SELECT COUNT(*) FROM settings WHERE skey = 'home_cipler'")], ['Üyelik gerekmez.', 'Panelde yazılmış giriş.', 1]);

// --- Fotoğrafı olmayan araç (öne çıkanlar panelden değişirse): aynı boyda düz zemin ve simge
$asKapSil = $asDb->fetch('SELECT * FROM media WHERE mkey = ?', ['arac-kapak-maas-hesaplama']);
$asDb->delete('media', 'mkey = :k', ['k' => 'arac-kapak-maas-hesaplama']);
Media::flush();
try {
    $asHtml6 = $asRender();
    $eq('fotoğrafı olmayan araç: 8 fotoğraflı karo, maaş karosu aynı düzende simgeli', [substr_count($asHtml6, 'class="tcard tcard-karo"'),
        preg_match_all('#<img[^>]*tcard-karo-foto#', $asHtml6), (bool) preg_match('#class="tcard tcard-karo tcard-karo-simge" href="[^"]*/araclar/maas-hesaplama">\s*<span class="ico-box"><svg#', $asHtml6)], [8, 8, true]);
} finally {
    unset($asKapSil['id']);
    $asDb->insert('media', $asKapSil);
    Media::flush();
}
