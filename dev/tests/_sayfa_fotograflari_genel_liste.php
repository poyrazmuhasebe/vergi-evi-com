<?php
declare(strict_types=1);

/**
 * Kurumsal, yasal ve liste sayfalarında sayfa fotoğrafları (tür "genel"; migration 0151):
 *  - Kurumsal sayfalar: bant + içerik uzunluğuna göre figürler + kapanış; değişiklik günlüğünde yalnız bant.
 *  - Yasal sayfalar ve iletişim: yalnız bant (figür ve kapanış yok).
 *  - Liste sayfaları (/araclar, 8 kategori, takvim, haberler, kurum numaraları, /oranlar, /rehber): yalnız ince bant, işaretlemede
 *    başlıktan önce (masaüstünde yüzer); kaydı olmayan listede bant ve sınıfı yok.
 *  - Kapsam dışı: kurum il sayfası ve tekil kurum sayfası bantsız.
 *  - Her fotoğrafta width/height (yerleşim kayması olmaz); telefonda liste şeridi en çok 56 px.
 *  - 0151 iki kez koşunca çift kayıt yok; panelde değişmiş kayda dokunmaz.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\HaberController;
use App\Controllers\KurumController;
use App\Controllers\PageController;
use App\Controllers\TakvimController;
use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;

$glDb = Database::instance();
$glKategoriler = ['vergi-hesaplamalari', 'bordro-sgk-tazminat', 'faiz-ve-gecikme', 'harc-ve-yargi-giderleri', 'donem-sonu-ve-degerleme',
    'ticari-hesaplamalar', 'fatura-ve-belge', 'dogrulama-araclari'];
$glKurumsal = [
    'hakkimizda' => PageImages::SLOTS,
    'editoryal-ilkeler' => PageImages::SLOTS,
    'hesaplama-yontemi-ve-kaynaklar' => ['baslik', 'icerik-1', 'kapanis'],
    'degisiklik-gunlugu' => ['baslik'],
];
$glYasal = ['gizlilik-politikasi', 'kvkk-aydinlatma-metni', 'kullanim-kosullari', 'cerez-politikasi', 'iletisim'];
$glListe = array_merge(['araclar'], array_map(static fn (string $k): string => 'kategori-' . $k, $glKategoriler),
    ['beyanname-takvimi', 'haberler', 'kurum-numaralari', 'oranlar', 'rehber']);

// --- Kayıtlar
$glBeklenen = $glKurumsal + array_fill_keys($glYasal, ['baslik']) + array_fill_keys($glListe, ['baslik']);
ksort($glBeklenen);
$glKayit = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-genel-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m)) {
        $glKayit[$m[1]][] = $m[2];
    }
}
ksort($glKayit);
$glAnahtar = [];
foreach ($glBeklenen as $s => $yerler) {
    foreach ($yerler as $y) {
        $glAnahtar[] = PageImages::key('genel', $s, $y);
    }
}
$eq('genel fotoğraflar: 31 sayfanın yerleri listede (kurumsal bant+figür+kapanış, yasal ve liste yalnız bant), hepsi veritabanında ve diskte', [
    $glKayit,
    (int) $glDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey IN (" . implode(',', array_fill(0, count($glAnahtar), '?')) . ')', $glAnahtar),
    array_values(array_filter($glAnahtar, static fn (string $k): bool => !is_file(ROOT_PATH . '/' . Media::relPath($k)))),
], [$glBeklenen, count($glAnahtar), []]);

// --- Sayfa çıktısı
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$glGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
$glCiz = static function (string $uri, callable $f): string {
    $_SERVER['REQUEST_URI'] = $uri;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        $f(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
$glOzet = static function (string $html): array {
    preg_match_all('~<img\b[^>]*>~', $html, $img);
    $sayfaImg = array_values(array_filter($img[0], static fn (string $t): bool => str_contains($t, '/assets/img/sayfa/')));
    return [
        'bant' => substr_count($html, '<div class="sayfa-bant">'),
        'figur' => preg_match_all('~<div class="sayfa-figur"><img~', $html),
        'kapanis' => substr_count($html, 'sayfa-figur sayfa-kapanis'),
        'boyut' => count(array_filter($sayfaImg, static fn (string $t): bool => !preg_match('~\swidth="\d+"~', $t) || !preg_match('~\sheight="\d+"~', $t))),
    ];
};

$glSorun = [];
foreach ($glKurumsal + array_fill_keys($glYasal, ['baslik']) as $s => $yerler) {
    $html = $glCiz("/$s", static fn (Request $r) => (new PageController())->resolve($r, $s));
    $o = $glOzet($html);
    $bekle = ['bant' => 1, 'figur' => count(array_intersect($yerler, ['icerik-1', 'icerik-2'])), 'kapanis' => (int) in_array('kapanis', $yerler, true), 'boyut' => 0];
    $basta = (bool) preg_match('~<article class="prose">\s*<div class="page-head has-bant"><div>\s*<h1>~', $html);
    if ($o !== $bekle || !$basta) {
        $glSorun[] = "$s: " . json_encode($o) . ($basta ? '' : ' bant başlık yanında değil');
    }
}
$eq('kurumsal ve yasal sayfalar: bant başlık yanında; figür/kapanış yalnız kurumsal sayfalarda, yasal sayfalar ve iletişimde yalnız bant; her fotoğrafta width/height', $glSorun, []);

$glListeCiz = [
    'araclar' => ['/araclar', static fn (Request $r) => (new ToolController())->hub($r)],
    'beyanname-takvimi' => ['/beyanname-takvimi', static fn (Request $r) => (new TakvimController())->index($r)],
    'haberler' => ['/haberler', static fn (Request $r) => (new HaberController())->index($r)],
    'kurum-numaralari' => ['/kurum-numaralari', static fn (Request $r) => (new KurumController())->index($r)],
    'oranlar' => ['/oranlar', static fn (Request $r) => (new PageController())->hub($r)],
    'rehber' => ['/rehber', static fn (Request $r) => (new PageController())->hub($r)],
];
foreach ($glKategoriler as $k) {
    $glListeCiz['kategori-' . $k] = ["/kategori/$k", static fn (Request $r) => (new ToolController())->category($r, $k)];
}
$glSorun = [];
foreach ($glListeCiz as $s => [$uri, $f]) {
    $html = $glCiz($uri, $f);
    $o = $glOzet($html);
    $dosya = str_contains($html, 'assets/img/sayfa/genel-' . $s . '-baslik-');
    // Bant, başlık alanının ilk çocuğu ve h1'den önce (masaüstünde sağa yüzer, telefonda şerit)
    $yer = (bool) preg_match('~class="[^"]*has-bant liste-bant[^"]*"><div class="sayfa-bant"><img[^>]*></div><div>\s*<h1~', $html);
    if ($o !== ['bant' => 1, 'figur' => 0, 'kapanis' => 0, 'boyut' => 0] || !$dosya || !$yer) {
        $glSorun[] = "$s: " . json_encode($o + ['dosya' => $dosya, 'yer' => $yer]);
    }
}
$eq('liste sayfaları (15): yalnız ince bant, kendi dosyası, başlıktan önce; figür ve kapanış yok; width/height var', $glSorun, []);

// Kaydı olmayan liste: bant da sınıf da basılmaz (boş kutu kalmaz)
$glKey = PageImages::key('genel', 'kategori-faiz-ve-gecikme', 'baslik');
$glSatir = $glDb->fetchAll('SELECT * FROM media WHERE mkey = ?', [$glKey])[0];
$glDb->query('DELETE FROM media WHERE mkey = ?', [$glKey]);
Media::flush();
$html = $glCiz('/kategori/faiz-ve-gecikme', static fn (Request $r) => (new ToolController())->category($r, 'faiz-ve-gecikme'));
$eq('kaydı silinmiş kategori: bant ve liste-bant sınıfı yok, liste yine basılır', [str_contains($html, 'sayfa-bant'), str_contains($html, 'liste-bant'),
    str_contains($html, 'class="grid liste-sade"')], [false, false, true]);
$glDb->insert('media', $glSatir);
Media::flush();

// Kapsam dışı: kurum il sayfası ve tekil kurum sayfası
$html = $glCiz('/kurum-numaralari/il/istanbul', static fn (Request $r) => (new KurumController())->il($r, 'istanbul'));
$glKurumSlug = (string) (array_values(array_filter(array_column(\App\Core\KurumRehberi::publicData(), 'slug')))[0] ?? '');
$html2 = $glKurumSlug !== '' ? $glCiz("/kurum-numaralari/$glKurumSlug", static fn (Request $r) => (new KurumController())->goster($r, $glKurumSlug)) : '';
$eq('kapsam dışı: kurum il sayfası ve tekil kurum sayfası çizilir, bantsız', [str_contains($html, '<h1'), str_contains($html, 'sayfa-bant'),
    $glKurumSlug !== '' && str_contains($html2, '<h1'), str_contains($html2, 'sayfa-bant')], [true, false, true, false]);
$_GET = $glGet;

// --- Telefon şeridi: liste bandı ≤56 px, okuma/araç bandı 56 px; masaüstünde liste bandı sabit alçak yükseklikte yüzer
$glCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
$glMobil = preg_match('~@media \(max-width:767\.98px\)\{\s*\.page-head\.has-bant.*?\n\}~s', $glCss, $mm) ? $mm[0] : '';
preg_match('~\.liste-bant>\.sayfa-bant\{height:(\d+)px\}~', $glMobil, $lh);
preg_match('~\.has-bant>\.sayfa-bant\{order:-1;flex:0 0 100%;height:(\d+)px\}~', $glMobil, $bh);
preg_match('~\.has-bant\.liste-bant>\.sayfa-bant\{[^}]*float:right;[^}]*height:(\d+)px~', $glCss, $dh);
$eq('telefon şeridi: liste ≤56 px ve okuma bandından alçak; masaüstü liste bandı yüzer ve ≤112 px', [
    isset($lh[1]) && (int) $lh[1] <= 56 && (int) $lh[1] <= (int) ($bh[1] ?? 0), isset($dh[1]) && (int) $dh[1] <= 112,
], [true, true]);

// --- 0151 idempotent ve panel korumalı
$glMig = require ROOT_PATH . '/database/migrations/0151_kurumsal_yasal_ve_liste_sayfalarina_fotograflar.php';
$glSay = (int) $glDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$glDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-genel-araclar-baslik']);
$glDb->query('DELETE FROM media WHERE mkey = ?', ['sayfa-genel-iletisim-baslik']);
$glMig['up']($glDb);
$glMig['up']($glDb);
$eq('0151 iki kez: eksik kayıt geri gelir, çift kayıt yok, panelde değişen kayıt korunur', [
    (int) $glDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $glSay,
    (int) $glDb->value('SELECT COUNT(*) FROM media WHERE mkey = ?', ['sayfa-genel-iletisim-baslik']),
    $glDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-genel-araclar-baslik']),
], [true, 1, 'panel']);
$glDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-genel-araclar-baslik']);
Cache::clear();
Media::flush();
