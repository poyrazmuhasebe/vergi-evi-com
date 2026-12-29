<?php
declare(strict_types=1);

/**
 * Sayfa fotoğrafları (App\Core\PageImages; pages/tool.php, pages/page.php, main.css .sayfa-bant/.sayfa-figur, migration 0143,
 * dev/sayfa-gorselleri.php) ve beş araç, bir oran, iki rehberde sadeleştirilmiş metin:
 *  - Dosyalar: kayıt listesindeki her yer WebP, iki boyu var, boyut tavanı içinde; media width/height gerçek boyut (CLS).
 *  - Yerler: araçta başlık bandı .page-head içinde (lazy değil), iki figür h2 önünde, kapanış ilgili araçlardan önce;
 *    okuma sayfasında bant başlık yanında; rehberde içerikteki fotoğraflar sayılır, toplam 4'ü geçmez.
 *  - Kaydı ya da dosyası olmayan sayfada hiçbir yer basılmaz (boş kutu yok). Panelden yüklenen dosyada srcset yok.
 *  - Yerleştirme kuralı (withFigures): kısa içerik, h2 sayısı, mevcut görsellerin yanı.
 *  - 0143 iki kez koşunca aynı sonuç; panelden değişmiş metne dokunmaz, tek not düşer.
 *  - Sadeleştirmede dokunulmazlar: önceki metindeki her sayı, bağlantı, formül (<code>), SSS sorusu ve görsel yeni metinde var.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\PageController;
use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;
use App\Core\Tools;

$sfDb = Database::instance();
$sfKayitlar = PageImages::records();
$sfTavan = [1600 => 60, 800 => 30, 960 => 40, 480 => 20];

// --- Dosyalar ve kayıt listesi
$sfSorun = [];
foreach ($sfKayitlar as [$key, , $grup, $yol, $alt, $w, $h]) {
    if (!preg_match('~^sayfa-(tool|rehber|oran|genel)-[a-z0-9-]+-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) || $grup !== 'sayfa' || $alt !== '') {
        $sfSorun[] = "$key anahtar/grup/alt";
        continue;
    }
    foreach (PageImages::WIDTHS[$m[2]] as $bw) {
        $f = ROOT_PATH . '/' . preg_replace('~-\d+\.webp$~', "-$bw.webp", $yol);
        $info = is_file($f) ? getimagesize($f) : false;
        if (!$info || $info['mime'] !== 'image/webp') {
            $sfSorun[] = basename($f) . ' yok ya da WebP değil';
        } elseif (filesize($f) > $sfTavan[$bw] * 1024) {
            $sfSorun[] = basename($f) . ' ' . filesize($f) . " bayt > {$sfTavan[$bw]} KB";
        }
    }
    $sz = getimagesize(ROOT_PATH . '/' . $yol);
    if (!$sz || [$sz[0], $sz[1]] !== [$w, $h] || !str_ends_with($yol, '-' . max(PageImages::WIDTHS[$m[2]]) . '.webp')) {
        $sfSorun[] = "$key width/height ya da varsayılan boy";
    }
}
$eq('sayfa fotoğrafları: her kayıt WebP, iki boy, tavan içinde (başlık 60/30 KB, figür 40/20 KB), width/height gerçek', $sfSorun, []);
$sfDosyalar = array_map('basename', glob(ROOT_PATH . '/assets/img/sayfa/*') ?: []);
$sfBekleyen = [];
foreach ($sfKayitlar as [$key, , , $yol]) {
    preg_match('~-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m);
    foreach (PageImages::WIDTHS[$m[1]] as $bw) {
        $sfBekleyen[] = basename((string) preg_replace('~-\d+\.webp$~', "-$bw.webp", $yol));
    }
}
$eq('sayfa fotoğrafları: klasörde kayıtsız dosya yok', array_values(array_diff($sfDosyalar, $sfBekleyen)), []);
$sfPilot = [];
foreach (['tool-kdv-hesaplama', 'tool-kidem-tazminati-hesaplama', 'tool-maas-hesaplama', 'tool-gecikme-zammi-hesaplama',
    'tool-emekli-ikramiyesi-hesaplama', 'oran-sgk-taban-tavan'] as $s) {
    foreach (PageImages::SLOTS as $y) {
        $sfPilot[] = "sayfa-$s-$y";
    }
}
foreach (['rehber-vergi-sgk-borcu-yuzde-18-tecil', 'rehber-bilgi-fisi-kalkiyor-2027'] as $s) {
    $sfPilot[] = "sayfa-$s-baslik";
    $sfPilot[] = "sayfa-$s-kapanis";
}
$eq('sayfa fotoğrafları: 28 kayıt veritabanında (grup sayfa, dosya yüklenmemiş)', array_map(static fn (string $k) => $sfDb->fetch('SELECT mgroup, file_path FROM media WHERE mkey = ?', [$k]) ?: null, $sfPilot),
    array_fill(0, 28, ['mgroup' => 'sayfa', 'file_path' => '']));
$sfTurler = ['tool' => array_column($sfDb->fetchAll('SELECT slug FROM tools'), 'slug'),
    'oran' => array_column($sfDb->fetchAll("SELECT slug FROM pages WHERE section = 'oranlar'"), 'slug'),
    'rehber' => array_column($sfDb->fetchAll("SELECT slug FROM pages WHERE section = 'rehber'"), 'slug'),
    // genel: kurumsal/yasal sayfalar ve liste sayfalarının bantları (slug liste adı; kategori bandı "kategori-<kategori slug'ı>")
    'genel' => array_merge(array_column($sfDb->fetchAll("SELECT slug FROM pages WHERE section = ''"), 'slug'),
        ['araclar', 'beyanname-takvimi', 'haberler', 'kurum-numaralari', 'oranlar', 'rehber'],
        array_map(static fn (string $s): string => 'kategori-' . $s, array_column($sfDb->fetchAll('SELECT slug FROM tool_categories'), 'slug')))];
$eq('sayfa fotoğrafları: her anahtar var olan bir sayfaya ait', array_values(array_filter(array_column($sfKayitlar, 0), static function (string $k) use ($sfTurler): bool {
    preg_match('~^sayfa-(tool|rehber|oran|genel)-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $k, $m);
    return !in_array($m[2] ?? '', $sfTurler[$m[1] ?? ''] ?? [], true);
})), []);

// --- Sayfa çıktısı
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$sfGet = $_GET;
$_GET = [];
$sfCikti = static function (string $yol, callable $calistir): string {
    $_SERVER['REQUEST_URI'] = $yol;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        $calistir();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
$sfArac = static fn (string $slug): string => $sfCikti('/araclar/' . $slug, static fn () => (new ToolController())->show(new Request(), Tools::bySlug($slug)));
$sfSayfa = static fn (string $bolum, string $slug): string => $sfCikti("/$bolum/$slug", static fn () => (new PageController())->inSection(new Request(), $slug));
$sfAttr = static fn (string $tag, string $a): ?string => preg_match('/\s' . preg_quote($a, '/') . '="([^"]*)"/', $tag, $m) ? html_entity_decode($m[1]) : null;
$sfFotolar = static function (string $html): array {
    preg_match_all('~<img\b[^>]*assets/img/sayfa/[^>]*>~', $html, $m);
    return $m[0];
};
Cache::clear();
Media::flush();
Tools::flush();

$sfHtml = $sfArac('kdv-hesaplama');
$sfImgs = $sfFotolar($sfHtml);
$eq('kdv: dört sayfa fotoğrafı (bant, iki figür, kapanış)', array_map(static fn (string $t) => (string) preg_replace('~^.*/tool-kdv-hesaplama-(.+)-\d+\.webp.*$~s', '$1', $t), $sfImgs),
    ['baslik', 'icerik-1', 'icerik-2', 'kapanis']);
$eq('kdv: hepsi alt="", decoding async, width/height, iki boylu srcset, sizes', array_map(static fn (string $t) => [$sfAttr($t, 'alt'), $sfAttr($t, 'decoding'),
    (int) $sfAttr($t, 'width') > 0 && (int) $sfAttr($t, 'height') > 0, substr_count((string) $sfAttr($t, 'srcset'), 'w, ') === 1, $sfAttr($t, 'sizes') !== null], $sfImgs),
    array_fill(0, 4, ['', 'async', true, true, true]));
$eq('kdv: bant lazy değil ve önceliği düşürülmez (masaüstünde LCP); figürler ve kapanış lazy', array_map(static fn (string $t) => [$sfAttr($t, 'loading'), $sfAttr($t, 'fetchpriority')], $sfImgs),
    [[null, null], ['lazy', null], ['lazy', null], ['lazy', null]]);
$eq('kdv: bant başlık alanında (H1 ile aynı .page-head, formdan önce)', (bool) preg_match('~<div class="page-head has-bant"><div>\s*<h1>KDV Hesaplama</h1>.*?</div><div class="sayfa-bant"><img~s', $sfHtml)
    && strpos($sfHtml, 'sayfa-bant') < strpos($sfHtml, 'class="tool-layout'), true);
preg_match('~<article class="prose">(.*?)</article>~s', $sfHtml, $sfArt);
$eq('kdv: figürler içerikte, her biri bir h2\'nin hemen önünde; içerik h2 sayısı değişmez', [
    preg_match_all('~<div class="sayfa-figur"><img[^>]*></div>\s*<h2\b~', $sfArt[1] ?? ''),
    substr_count($sfArt[1] ?? '', '<h2'),
], [2, substr_count((string) Tools::bySlug('kdv-hesaplama')['content'], '<h2')]);
$eq('kdv: kapanış SSS\'den sonra, ilgili araçlardan önce', ($p = strpos($sfHtml, 'sayfa-kapanis')) !== false
    && $p > strpos($sfHtml, 'class="faq prose"') && $p < strpos($sfHtml, 'class="related-tools"'), true);

// Kaydı olmayan araç: hiçbir yer basılmaz
$sfKayitliAraclar = array_unique(array_map(static fn (string $k): string => (string) preg_replace('~^sayfa-tool-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', '$1', $k),
    array_filter(array_column($sfKayitlar, 0), static fn (string $k): bool => str_starts_with($k, 'sayfa-tool-'))));
$sfAktif = array_column($sfDb->fetchAll("SELECT slug FROM tools WHERE is_active = 1 AND module IS NOT NULL AND module <> '' ORDER BY id"), 'slug');
$sfKayitsiz = (string) (array_values(array_diff($sfAktif, $sfKayitliAraclar))[0] ?? '');
// Her araç fotoğraflıysa kayıtsız durum, bir aracın media satırları geçici olarak kaldırılarak sınanır; satırlar dosyasız kayıt denemesinden sonra aynen geri yazılır.
$sfGeriKoy = [];
if ($sfKayitsiz === '') {
    $sfKayitsiz = in_array('kambiyo-vergisi-hesaplama', $sfAktif, true) ? 'kambiyo-vergisi-hesaplama' : (string) (array_values(array_diff($sfAktif, ['kdv-hesaplama']))[0] ?? '');
    $sfGeriKoy = $sfDb->fetchAll('SELECT * FROM media WHERE mkey LIKE ?', ['sayfa-tool-' . $sfKayitsiz . '-%']);
    $sfDb->query('DELETE FROM media WHERE mkey LIKE ?', ['sayfa-tool-' . $sfKayitsiz . '-%']);
    Cache::clear();
    Media::flush();
}
$sfHtml2 = $sfArac($sfKayitsiz);
$eq("kaydı olmayan araç ($sfKayitsiz): bant, figür, kapanış ve boş kap yok", [str_contains($sfHtml2, 'sayfa-bant'), str_contains($sfHtml2, 'sayfa-figur'),
    str_contains($sfHtml2, 'has-bant'), str_contains($sfHtml2, '<h1>')], [false, false, false, true]);
// Kaydı olmayan oran sayfası; her oran sayfası fotoğraflıysa bir sayfanın media satırları geçici olarak kaldırılır ve hemen geri yazılır.
$sfKayitliOranlar = array_unique(array_map(static fn (string $k): string => (string) preg_replace('~^sayfa-oran-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', '$1', $k),
    array_filter(array_column($sfKayitlar, 0), static fn (string $k): bool => str_starts_with($k, 'sayfa-oran-'))));
$sfAktifOranlar = array_column($sfDb->fetchAll("SELECT slug FROM pages WHERE section = 'oranlar' AND is_active = 1 ORDER BY id"), 'slug');
$sfKayitsizOran = (string) (array_values(array_diff($sfAktifOranlar, $sfKayitliOranlar))[0] ?? '');
$sfOranGeriKoy = [];
if ($sfKayitsizOran === '') {
    $sfKayitsizOran = 'harc-tutarlari';
    $sfOranGeriKoy = $sfDb->fetchAll('SELECT * FROM media WHERE mkey LIKE ?', ['sayfa-oran-' . $sfKayitsizOran . '-%']);
    $sfDb->query('DELETE FROM media WHERE mkey LIKE ?', ['sayfa-oran-' . $sfKayitsizOran . '-%']);
    Cache::clear();
    Media::flush();
}
$sfHtml3 = $sfSayfa('oranlar', $sfKayitsizOran);
$eq("kaydı olmayan oran sayfası ($sfKayitsizOran): yer yok, başlık eski düzende", [str_contains($sfHtml3, 'sayfa-bant'), str_contains($sfHtml3, 'sayfa-figur'), str_contains($sfHtml3, 'has-bant')], [false, false, false]);
foreach ($sfOranGeriKoy as $sfSatir) {
    $sfDb->insert('media', $sfSatir);
}
if ($sfOranGeriKoy) {
    Cache::clear();
    Media::flush();
}

// Okuma sayfaları
$sfHtml4 = $sfSayfa('oranlar', 'sgk-taban-tavan');
$eq('sgk-taban-tavan: bant başlık yanında, iki figür, kapanış makalenin sonunda', [
    (bool) preg_match('~<article class="prose">\s*<div class="page-head has-bant"><div>\s*<h1>~', $sfHtml4),
    substr_count($sfHtml4, '<div class="sayfa-figur">'),
    (bool) preg_match('~sayfa-kapanis"><img[^>]*></div>\s*</article>~', $sfHtml4),
    count($sfFotolar($sfHtml4)),
], [true, 2, true, 4]);
$sfHtml5 = $sfSayfa('rehber', 'vergi-sgk-borcu-yuzde-18-tecil');
preg_match('~<article class="prose">(.*?)</article>~s', $sfHtml5, $sfArt5);
$eq('tecil rehberi: içerikteki 2 fotoğraf + bant + kapanış = 4; ek figür yok', [
    preg_match_all('~<img\b~', $sfArt5[1] ?? ''), substr_count($sfHtml5, '<div class="sayfa-figur">'), str_contains($sfHtml5, 'sayfa-kapanis'),
], [4, 0, true]);
$eq('tecil rehberi: okuma sayfası bandı lazy değil, önceliği düşürülmez', array_map(static fn (string $t) => [$sfAttr($t, 'loading'), $sfAttr($t, 'fetchpriority')],
    array_slice($sfFotolar($sfHtml5), 0, 1)), [[null, null]]);

// Dosyası olmayan kayıt ve panelden yüklenen dosya
$sfDb->insert('media', ['mkey' => PageImages::key('tool', $sfKayitsiz, 'baslik'), 'title' => 't', 'mgroup' => 'sayfa',
    'default_path' => 'assets/img/sayfa/yok-baslik-1600.webp', 'alt_text' => '', 'width' => 1600, 'height' => 533, 'usage_note' => '', 'sort_order' => 0]);
Media::flush();
$eq('dosyası olmayan kayıt: bant basılmaz', [PageImages::has('tool', $sfKayitsiz, 'baslik'), PageImages::banner('tool', $sfKayitsiz)], [false, '']);
$sfDb->delete('media', 'mkey = ?', [PageImages::key('tool', $sfKayitsiz, 'baslik')]);
foreach ($sfGeriKoy as $sfSatir) {
    $sfDb->insert('media', $sfSatir);
}
if ($sfGeriKoy) {
    Cache::clear();
    Media::flush();
}
$sfDb->update('media', ['file_path' => 'assets/img/sayfa/tool-maas-hesaplama-icerik-1-960.webp'], 'mkey = :k', ['k' => 'sayfa-tool-kdv-hesaplama-kapanis']);
Media::flush();
$sfKap = PageImages::closing('tool', 'kdv-hesaplama');
$eq('panelden yüklenen dosya: tek dosya, srcset/sizes yok', [str_contains($sfKap, 'tool-maas-hesaplama-icerik-1-960.webp'), str_contains($sfKap, 'srcset'), str_contains($sfKap, 'sizes')], [true, false, false]);
$sfDb->update('media', ['file_path' => ''], 'mkey = :k', ['k' => 'sayfa-tool-kdv-hesaplama-kapanis']);
Media::flush();

// --- Yerleştirme kuralı (kdv kayıtlarıyla)
$sfP = static fn (int $kelime): string => '<p>' . str_repeat('kelime ', $kelime) . '</p>';
// $h2 bölüm, her bölümde $kelime kelime
$sfMetin = static function (int $h2, int $kelime) use ($sfP): string {
    $s = '';
    for ($i = 1; $i <= $h2; $i++) {
        $s .= "<h2>B$i</h2>" . $sfP($kelime);
    }
    return $s;
};
$sfOnce = static fn (string $html): array => array_map(static fn ($m) => $m, preg_match_all('~sayfa-figur"><img[^>]*></div>\s*<h2>(B\d+)~', PageImages::withFigures($html, 'tool', 'kdv-hesaplama'), $mm) ? $mm[1] : []);
$eq('yerleşim: 4 h2, 800 kelime → 2. ve 4. h2 önü', $sfOnce($sfMetin(4, 200)), ['B2', 'B4']);
$eq('yerleşim: 7 h2 → 3. ve 6. h2 önü (üçte bir, üçte iki)', $sfOnce($sfMetin(7, 100)), ['B3', 'B6']);
$eq('yerleşim: 3 h2 → tek figür (ortadaki h2 önü)', $sfOnce($sfMetin(3, 300)), ['B3']);
$eq('yerleşim: tek h2 → figür yok', $sfOnce($sfMetin(1, 900)), []);
$eq('yerleşim: kısa içerik (200 kelime) → figür yok', $sfOnce($sfMetin(4, 50)), []);
$eq('yerleşim: 400 kelime → tek figür', count($sfOnce($sfMetin(4, 100))), 1);
$eq('yerleşim: içerikte iki görsel varsa (bant + kapanış ile 4) figür yok', $sfOnce('<figure><img src="a"></figure><figure><img src="b"></figure>' . $sfMetin(6, 200)), []);
$sfGorselli = '<h2>B1</h2>' . $sfP(200) . '<h2>B2</h2>' . $sfP(200) . '<h2>B3</h2>' . $sfP(200) . '<figure><img src="x"></figure><h2>B4</h2>' . $sfP(200) . '<h2>B5</h2>' . $sfP(200);
$eq('yerleşim: içerikte bir görsel → tek figür; görselli bölümün iki yanı (B3, B4 önü) atlanır, sonraki h2 seçilir', $sfOnce($sfGorselli), ['B5']);

// --- 0143 idempotent ve panel korumalı
$sfMig = require ROOT_PATH . '/database/migrations/0143_sayfa_fotograflari_ve_metin_sadelestirme.php';
$sfMedya = (int) $sfDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$sfDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-tool-maas-hesaplama-baslik']);
$sfDb->query("UPDATE tools SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'maas-hesaplama'");
$sfDb->query("UPDATE pages SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'bilgi-fisi-kalkiyor-2027' AND section = 'rehber'");
$sfDb->query("DELETE FROM audit_log WHERE detail LIKE '0143:%'");
$sfMig['up']($sfDb);
$sfMig['up']($sfDb);
$eq('0143 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $sfDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $sfMedya,
    $sfDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-tool-maas-hesaplama-baslik']),
    str_ends_with((string) $sfDb->value("SELECT content FROM tools WHERE slug = 'maas-hesaplama'"), '<p>panel</p>'),
    str_ends_with((string) $sfDb->value("SELECT content FROM pages WHERE slug = 'bilgi-fisi-kalkiyor-2027' AND section = 'rehber'"), '<p>panel</p>'),
    (int) $sfDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0143:%maas-hesaplama%bilgi-fisi-kalkiyor-2027%'"),
], [true, 'panel', true, true, 1]);
$sfDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-tool-maas-hesaplama-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir; tarih ilerlemez (pages.updated_at)
$sfOnceki = require ROOT_PATH . '/database/migrations/veri/0143_onceki_metinler.php';
$sfDb->query("UPDATE tools SET content = ? WHERE slug = 'maas-hesaplama'", [$sfOnceki['maas-hesaplama']]);
$sfDb->query("DELETE FROM code_sync WHERE tool_slug = 'maas-hesaplama' AND field = 'content'");
$sfDb->query("UPDATE pages SET content = ?, updated_at = '2026-12-01 10:00:00' WHERE slug = 'bilgi-fisi-kalkiyor-2027' AND section = 'rehber'", [$sfOnceki['bilgi-fisi-kalkiyor-2027']]);
$sfMig['up']($sfDb);
$sfKaynak = (require ROOT_PATH . '/app/tools/maas/meta.php')['content'];
$sfRehber = (require ROOT_PATH . '/database/content/rehberler.php')['bilgi-fisi-kalkiyor-2027'][1];
$eq('0143: önceki varsayılan → yeni metin, code_sync güncel, rehber tarihi ilerlemez', [
    rtrim((string) $sfDb->value("SELECT content FROM tools WHERE slug = 'maas-hesaplama'")) === rtrim($sfKaynak),
    $sfDb->value("SELECT hash FROM code_sync WHERE tool_slug = 'maas-hesaplama' AND field = 'content'") === hash('sha256', rtrim($sfKaynak)),
    rtrim((string) $sfDb->value("SELECT content FROM pages WHERE slug = 'bilgi-fisi-kalkiyor-2027' AND section = 'rehber'")) === rtrim($sfRehber),
    substr((string) $sfDb->value("SELECT updated_at FROM pages WHERE slug = 'bilgi-fisi-kalkiyor-2027' AND section = 'rehber'"), 0, 10),
], [true, true, true, '2026-12-01']);

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$sfKaynaklar = [];
foreach (['kdv-hesaplama' => 'kdv', 'kidem-tazminati-hesaplama' => 'kidem', 'maas-hesaplama' => 'maas', 'gecikme-zammi-hesaplama' => 'gecikmezammi',
    'emekli-ikramiyesi-hesaplama' => 'emekliikramiye'] as $s => $mod) {
    $sfKaynaklar[$s] = (string) (require ROOT_PATH . "/app/tools/$mod/meta.php")['content'];
}
$sfKaynaklar['sgk-taban-tavan'] = (string) (require ROOT_PATH . '/database/content/oranlar.php')['sgk-taban-tavan'][1];
foreach (['vergi-sgk-borcu-yuzde-18-tecil', 'bilgi-fisi-kalkiyor-2027'] as $s) {
    $sfKaynaklar[$s] = (string) (require ROOT_PATH . '/database/content/rehberler.php')[$s][1];
}
$sfOzetler = (static function (): array {
    $src = (string) file_get_contents(ROOT_PATH . '/database/migrations/0143_sayfa_fotograflari_ve_metin_sadelestirme.php');
    preg_match_all("~'([a-z0-9-]+)'(?: => \['[a-z]+'|, '[a-z]+\.php'), '([0-9a-f]{64})'~", $src, $m);
    return array_combine($m[1], $m[2]);
})();
$eq('0143 özetleri dondurulmuş önceki metinlerle aynı', array_map(static fn (string $c): string => hash('sha256', rtrim(str_replace("\r\n", "\n", $c))), $sfOnceki), $sfOzetler);
$sfKume = static function (string $html): array {
    $metin = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    preg_match_all('~\d+(?:[.,]\d+)*~u', $metin, $sayi);
    preg_match_all('~href="([^"]+)"~', $html, $href);
    preg_match_all('~<code>(.*?)</code>~s', $html, $code);
    preg_match_all('~<img\b[^>]*src="([^"]+)"~', $html, $img);
    preg_match_all('~\{\{[^}]+\}\}~', $html, $yer);
    $sss = preg_match('~<h2[^>]*>Sık sorulan sorular</h2>(.*?)(?=<h2|$)~s', $html, $s) ? $s[1] : '';
    return ['sayı' => array_unique($sayi[0]), 'bağlantı' => array_unique($href[1]), 'formül' => $code[1], 'görsel' => $img[1], 'yer tutucu' => $yer[0], 'sss' => $sss];
};
// 2027 tutarları sonradan eklenen sayfalarda sadeleştirilmiş metnin kendisi (0156 öncesi dondurulmuş hâl) karşılaştırılır
$sfSade = (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $sfKaynaklar;
$sfKayip = [];
$sfOran = [];
foreach ($sfOnceki as $s => $eski) {
    $o = $sfKume($eski);
    $y = $sfKume($sfSade[$s]);
    foreach (['sayı', 'bağlantı', 'formül', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $sfKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    if ($o['sss'] !== $y['sss']) {
        $sfKayip[] = "$s SSS bölümü değişmiş";
    }
    $kel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $sfOran[$s] = $kel($sfSade[$s]) < $kel($eski) && $kel($sfSade[$s]) >= 0.75 * $kel($eski);
}
$eq('sadeleştirme: önceki metindeki sayı, bağlantı, formül, görsel, yer tutucu ve SSS korunur', $sfKayip, []);
$eq('sadeleştirme: sekiz sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $sfOran, array_fill_keys(array_keys($sfOnceki), true));
$sfDbMetni = static function (string $s) use ($sfDb): string {
    $c = $sfDb->value('SELECT content FROM tools WHERE slug = ?', [$s]);
    return rtrim((string) ($c !== null && $c !== false ? $c : $sfDb->value("SELECT content FROM pages WHERE slug = ? AND section IN ('oranlar', 'rehber')", [$s])));
};
$eq('kurulum: sekiz sayfa veritabanında kaynakla aynı', array_map(static fn (string $s): bool => $sfDbMetni($s) === rtrim($sfKaynaklar[$s]), array_combine(array_keys($sfOnceki), array_keys($sfOnceki))),
    array_fill_keys(array_keys($sfOnceki), true));

$_GET = $sfGet;
Cache::clear();
Media::flush();
Tools::flush();
