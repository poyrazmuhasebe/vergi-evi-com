<?php
declare(strict_types=1);

/**
 * Rehber ve oran sayfalarında (8 rehber, 24 oran) sayfa fotoğrafları ve sadeleştirilmiş metin (migration 0150):
 *  - Her sayfada kayıtlı fotoğraflar basılır: bant başlık yanında, kayıtlı içerik figürlerinin hepsi (her biri bir h2 önünde), kapanış.
 *    İçerikteki fotoğraflar da sayılır; sayfa başına en çok dört fotoğraf.
 *  - Sadeleştirmede dokunulmazlar: dondurulmuş önceki metindeki her sayı, bağlantı, tablo, görsel, {{…}} yer tutucu (sırasıyla),
 *    SSS bölümü ve h2 başlıkları yeni metinde aynen var; metin kısalır ama %25'ten fazla kısalmaz.
 *  - Kurulumda veritabanı metni kaynakla (oranlar.php, rehberler.php) aynı; 0150 özetleri dondurulmuş metinlerle aynı.
 *  - 0150 iki kez koşunca aynı sonuç; panelden değişmiş metne ve media kaydına dokunmaz, tek not düşer; önceki varsayılanı günceller,
 *    "Son güncelleme" tarihini ilerletmez.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\PageController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;

$roDb = Database::instance();
$roOnceki = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$roMigDosya = ROOT_PATH . '/database/migrations/0150_rehber_ve_oran_sayfalari_fotograflari_ve_metin_sadelestirme.php';
$roOzetler = (static function () use ($roMigDosya): array {
    preg_match_all("~\['(rehber|oranlar)', '([a-z0-9-]+)', '([0-9a-f]{64})'\]~", (string) file_get_contents($roMigDosya), $m);
    return ['bolum' => array_combine($m[2], $m[1]), 'ozet' => array_combine($m[2], $m[3])];
})();
$roNorm = static fn (string $s): string => rtrim(str_replace("\r\n", "\n", $s));
$eq('0150: 32 sayfa, özetler dondurulmuş önceki metinlerle aynı', [count($roOnceki), array_map(static fn (string $c): string => hash('sha256', $roNorm($c)), $roOnceki)],
    [32, $roOzetler['ozet']]);

$roKaynak = ['oranlar' => require ROOT_PATH . '/database/content/oranlar.php', 'rehber' => require ROOT_PATH . '/database/content/rehberler.php'];
$roYeni = [];
foreach ($roOzetler['bolum'] as $s => $b) {
    $roYeni[$s] = (string) ($roKaynak[$b][$s][1] ?? '');
}

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$roKume = static function (string $html): array {
    $metin = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    preg_match_all('~\d+(?:[.,]\d+)*~u', $metin, $sayi);
    preg_match_all('~href="([^"]+)"~', $html, $href);
    preg_match_all('~<table\b.*?</table>~s', $html, $tablo);
    preg_match_all('~<img\b[^>]*src="([^"]+)"~', $html, $img);
    preg_match_all('~\{\{[^}]+\}\}~', $html, $yer);
    preg_match_all('~<h2\b[^>]*>.*?</h2>~s', $html, $h2);
    $sss = preg_match('~<h2[^>]*>Sık sorulan sorular</h2>(.*?)(?=<h2|$)~s', $html, $s) ? $s[1] : '';
    return ['sayı' => array_unique($sayi[0]), 'bağlantı' => array_unique($href[1]), 'tablo' => $tablo[0], 'görsel' => $img[1], 'yer tutucu' => $yer[0],
        'sss' => $sss, 'h2' => $h2[0]];
};
$roKel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
// Sonradan bilgi eklenen sayfalarda sadeleştirilmiş metnin kendisi (0152 ya da 0156 öncesi dondurulmuş hâl) karşılaştırılır
$roSade = (require ROOT_PATH . '/database/migrations/veri/0152_onceki_metinler.php') + (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $roYeni;
// 2027 tutarı açıklanınca asgari ücret sayfasının "ne zaman belli olur" bölümü yanıtla değişti; karşılaştırma o bölümün önceki hâliyle
$roSade['asgari-ucret'] = str_replace('<h2>2027 asgari ücreti ne kadar oldu?</h2>', '<h2>2027 asgari ücreti ne zaman belli olur?</h2>', $roSade['asgari-ucret']);
$roKayip = [];
$roOran = [];
foreach ($roOnceki as $s => $eski) {
    $o = $roKume($eski);
    $y = $roKume($roSade[$s] ?? '');
    foreach (['sayı', 'bağlantı', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $roKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    foreach (['tablo', 'yer tutucu', 'sss', 'h2'] as $k) {
        if ($o[$k] !== $y[$k]) {
            $roKayip[] = "$s $k değişmiş";
        }
    }
    $yeniKel = $roKel($roSade[$s] ?? '');
    $roOran[$s] = $yeniKel < $roKel($eski) && $yeniKel >= 0.75 * $roKel($eski);
}
$eq('0150 sadeleştirme: önceki metindeki sayı, bağlantı, tablo, görsel, yer tutucu, SSS ve h2 başlıkları korunur', $roKayip, []);
$eq('0150 sadeleştirme: 32 sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $roOran, array_fill_keys(array_keys($roOnceki), true));
$eq('kurulum: 32 sayfa veritabanında kaynakla aynı', array_map(static fn (string $s): bool => $roNorm((string) $roDb->value('SELECT content FROM pages WHERE slug = ? AND section = ?',
    [$s, $roOzetler['bolum'][$s]])) === $roNorm($roYeni[$s]), array_combine(array_keys($roOnceki), array_keys($roOnceki))), array_fill_keys(array_keys($roOnceki), true));

// --- Fotoğraf kayıtları ve sayfa çıktısı
$roTur = static fn (string $s): string => $roOzetler['bolum'][$s] === 'oranlar' ? 'oran' : 'rehber';
$roYerler = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-(oran|rehber)-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) && isset($roOnceki[$m[2]]) && $roTur($m[2]) === $m[1]) {
        $roYerler[$m[2]][] = $m[3];
    }
}
ksort($roYerler);
$roTekFigur = ['yi-ufe-endeksi', 'tufe-endeksi-tablosu', 'fatura-duzenleme-siniri', 'mtv-tutarlari', 'harc-tutarlari'];
$roBeklenen = [];
foreach (array_keys($roOnceki) as $s) {
    $roBeklenen[$s] = match (true) {
        $s === 'mali-musavir-e-donusum-bedeli' => ['baslik', 'kapanis'],
        in_array($s, $roTekFigur, true) => ['baslik', 'icerik-1', 'kapanis'],
        default => PageImages::SLOTS,
    };
}
ksort($roBeklenen);
$roAnahtar = [];
foreach ($roBeklenen as $s => $yerler) {
    foreach ($yerler as $y) {
        $roAnahtar[] = 'sayfa-' . $roTur($s) . "-$s-$y";
    }
}
$eq('0150 fotoğrafları: 32 sayfanın kayıtları listede (beş oran sayfasında tek figür; e-dönüşüm bedeli rehberinde yalnız bant ve kapanış), hepsi veritabanında',
    [$roYerler, (int) $roDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey IN (" . implode(',', array_fill(0, count($roAnahtar), '?')) . ')', $roAnahtar)],
    [$roBeklenen, count($roAnahtar)]);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$roGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
$roSorun = [];
foreach ($roBeklenen as $s => $yerler) {
    $b = $roOzetler['bolum'][$s];
    $_SERVER['REQUEST_URI'] = "/$b/$s";
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new PageController())->inSection(new Request(), $s);
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    preg_match('~<article class="prose">(.*?)</article>~s', $html, $art);
    $figur = preg_match_all('~<div class="sayfa-figur"><img[^>]*></div>\s*<h2\b~', $art[1] ?? '');
    $foto = preg_match_all('~<img\b~', $art[1] ?? '');
    $gercek = [(bool) preg_match('~<article class="prose">\s*<div class="page-head has-bant"><div>\s*<h1>~', $html), $figur,
        (bool) preg_match('~sayfa-kapanis"><img[^>]*></div>\s*</article>~', $html), $foto <= PageImages::MAX_PER_PAGE];
    if ($gercek !== [true, count($yerler) - 2, true, true]) {
        $roSorun[] = "$s: " . json_encode($gercek);
    }
}
$eq('0150 sayfaları: bant başlık yanında, kayıtlı figürlerin hepsi bir h2 önünde, kapanış makalenin sonunda, en çok 4 fotoğraf', $roSorun, []);
$_GET = $roGet;

// --- 0150 idempotent ve panel korumalı
$roMig = require $roMigDosya;
$roMedya = (int) $roDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$roDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-oran-asgari-ucret-baslik']);
$roDb->query("UPDATE pages SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'mtv-tutarlari' AND section = 'oranlar'");
$roDb->query("DELETE FROM audit_log WHERE detail LIKE '0150:%'");
$roMig['up']($roDb);
$roMig['up']($roDb);
$eq('0150 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $roDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $roMedya,
    $roDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-oran-asgari-ucret-baslik']),
    str_ends_with((string) $roDb->value("SELECT content FROM pages WHERE slug = 'mtv-tutarlari' AND section = 'oranlar'"), '<p>panel</p>'),
    (int) $roDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0150:%/oranlar/mtv-tutarlari%'"),
], [true, 'panel', true, 1]);
$roDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-oran-asgari-ucret-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir; "Son güncelleme" (updated_at) ilerletilmez
$roIkili = [['mtv-tutarlari', 'oranlar'], ['sahis-sirketi-nasil-kurulur', 'rehber']];
$roTarih = [];
foreach ($roIkili as [$s, $b]) {
    $roDb->query('UPDATE pages SET content = ? WHERE slug = ? AND section = ?', [$roOnceki[$s], $s, $b]);
    $roTarih[$s] = $roDb->value('SELECT updated_at FROM pages WHERE slug = ? AND section = ?', [$s, $b]);
}
$roMig['up']($roDb);
$eq('0150: önceki varsayılan → yeni metin, tarih aynı', array_map(static fn (array $sb): array => [
    $roNorm((string) $roDb->value('SELECT content FROM pages WHERE slug = ? AND section = ?', $sb)) === $roNorm($roYeni[$sb[0]]),
    $roDb->value('SELECT updated_at FROM pages WHERE slug = ? AND section = ?', $sb) === $roTarih[$sb[0]],
], $roIkili), [[true, true], [true, true]]);
$roDb->query("DELETE FROM audit_log WHERE detail LIKE '0150:%'");
Cache::clear();
Media::flush();
