<?php
declare(strict_types=1);

/**
 * Dönem sonu, fatura, doğrulama ve harç/vekalet araçlarında (26 araç) sayfa fotoğrafları ve sadeleştirilmiş metin (migration 0146):
 *  - Her araçta kayıtlı fotoğraflar basılır: bant, kayıtlı içerik figürlerinin hepsi (her biri bir h2 önünde), kapanış.
 *  - Sadeleştirmede dokunulmazlar: dondurulmuş önceki metindeki her sayı, bağlantı, formül (<code>), görsel, {{…}} yer tutucu,
 *    SSS bölümü ve h2 sayısı yeni metinde aynen var; metin kısalır ama %25'ten fazla kısalmaz.
 *  - Kurulumda veritabanı metni kaynakla (meta.php) aynı; 0146 özetleri dondurulmuş metinlerle aynı.
 *  - 0146 iki kez koşunca aynı sonuç; panelden değişmiş metne ve media kaydına dokunmaz, tek not düşer; önceki varsayılanı günceller.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;
use App\Core\Tools;

$sdDb = Database::instance();
$sdOnceki = require ROOT_PATH . '/database/migrations/veri/0146_onceki_metinler.php';
$sdMigDosya = ROOT_PATH . '/database/migrations/0146_donem_fatura_harc_araclari_fotograflari_ve_metin_sadelestirme.php';
$sdOzetler = (static function () use ($sdMigDosya): array {
    preg_match_all("~'([a-z0-9-]+)' => \['([a-z]+)', '([0-9a-f]{64})'\]~", (string) file_get_contents($sdMigDosya), $m);
    return ['modul' => array_combine($m[1], $m[2]), 'ozet' => array_combine($m[1], $m[3])];
})();
$sdNorm = static fn (string $s): string => rtrim(str_replace("\r\n", "\n", $s));
$eq('0146: 26 araç, özetler dondurulmuş önceki metinlerle aynı', [count($sdOnceki), array_map(static fn (string $c): string => hash('sha256', $sdNorm($c)), $sdOnceki)],
    [26, $sdOzetler['ozet']]);

$sdKaynaklar = [];
foreach ($sdOzetler['modul'] as $s => $mod) {
    $sdKaynaklar[$s] = (string) (require ROOT_PATH . "/app/tools/$mod/meta.php")['content'];
}

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$sdKume = static function (string $html): array {
    $metin = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    preg_match_all('~\d+(?:[.,]\d+)*~u', $metin, $sayi);
    preg_match_all('~href="([^"]+)"~', $html, $href);
    preg_match_all('~<code>(.*?)</code>~s', $html, $code);
    preg_match_all('~<img\b[^>]*src="([^"]+)"~', $html, $img);
    preg_match_all('~\{\{[^}]+\}\}~', $html, $yer);
    $sss = preg_match('~<h2[^>]*>Sık sorulan sorular</h2>(.*?)(?=<h2|$)~s', $html, $s) ? $s[1] : '';
    return ['sayı' => array_unique($sayi[0]), 'bağlantı' => array_unique($href[1]), 'formül' => $code[1], 'görsel' => $img[1], 'yer tutucu' => $yer[0],
        'sss' => $sss, 'h2' => substr_count($html, '<h2')];
};
$sdKel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
// 2027 tutarları sonradan eklenen sayfalarda sadeleştirilmiş metnin kendisi (0156 öncesi dondurulmuş hâl) karşılaştırılır
$sdSade = (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $sdKaynaklar;
$sdKayip = [];
$sdOran = [];
foreach ($sdOnceki as $s => $eski) {
    $o = $sdKume($eski);
    $y = $sdKume($sdSade[$s] ?? '');
    foreach (['sayı', 'bağlantı', 'formül', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $sdKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    if ($o['formül'] !== $y['formül']) {
        $sdKayip[] = "$s formül sırası ya da sayısı değişmiş";
    }
    if ($o['sss'] !== $y['sss']) {
        $sdKayip[] = "$s SSS bölümü değişmiş";
    }
    if ($o['h2'] !== $y['h2']) {
        $sdKayip[] = "$s h2 sayısı değişmiş";
    }
    $yeniKel = $sdKel($sdSade[$s] ?? '');
    $sdOran[$s] = $yeniKel < $sdKel($eski) && $yeniKel >= 0.75 * $sdKel($eski);
}
$eq('0146 sadeleştirme: önceki metindeki sayı, bağlantı, formül, görsel, yer tutucu, SSS ve h2 sayısı korunur', $sdKayip, []);
$eq('0146 sadeleştirme: 26 sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $sdOran, array_fill_keys(array_keys($sdOnceki), true));
$eq('kurulum: 26 araç veritabanında kaynakla aynı', array_map(static fn (string $s): bool => rtrim((string) $sdDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($sdKaynaklar[$s]),
    array_combine(array_keys($sdOnceki), array_keys($sdOnceki))), array_fill_keys(array_keys($sdOnceki), true));

// --- Fotoğraf kayıtları ve sayfa çıktısı
$sdYerler = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-tool-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) && isset($sdOnceki[$m[1]])) {
        $sdYerler[$m[1]][] = $m[2];
    }
}
ksort($sdYerler);
$sdBeklenen = array_map(static fn (string $s): array => in_array($s, ['dava-harci-hesaplama', 'icra-masrafi-hesaplama', 'gider-pusulasi-hesaplama', 'proforma-fatura',
    'fatura-iptal-suresi'], true) ? ['baslik', 'icerik-1', 'kapanis'] : PageImages::SLOTS, array_combine(array_keys($sdOnceki), array_keys($sdOnceki)));
ksort($sdBeklenen);
$eq('0146 fotoğrafları: 26 aracın kayıtları listede (5 araçta tek figür), hepsi veritabanında', [$sdYerler, (int) $sdDb->value(
    "SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey LIKE 'sayfa-tool-%'") >= 99], [$sdBeklenen, true]);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$sdGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
Tools::flush();
$sdSorun = [];
foreach ($sdBeklenen as $s => $yerler) {
    $_SERVER['REQUEST_URI'] = '/araclar/' . $s;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new ToolController())->show(new Request(), Tools::bySlug($s));
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    preg_match('~<article class="prose">(.*?)</article>~s', $html, $art);
    $figur = preg_match_all('~<div class="sayfa-figur"><img[^>]*></div>\s*<h2\b~', $art[1] ?? '');
    $gercek = [str_contains($html, '<div class="page-head has-bant">'), $figur, str_contains($html, 'sayfa-kapanis')];
    if ($gercek !== [true, count($yerler) - 2, true]) {
        $sdSorun[] = "$s: " . json_encode($gercek);
    }
}
$eq('0146 sayfaları: bant, kayıtlı figürlerin hepsi bir h2 önünde, kapanış', $sdSorun, []);
$_GET = $sdGet;

// --- 0146 idempotent ve panel korumalı
$sdMig = require $sdMigDosya;
$sdMedya = (int) $sdDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$sdDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-tool-reeskont-hesaplama-baslik']);
$sdDb->query("UPDATE tools SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'iban-dogrulama'");
$sdDb->query("DELETE FROM audit_log WHERE detail LIKE '0146:%'");
$sdMig['up']($sdDb);
$sdMig['up']($sdDb);
$eq('0146 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $sdDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $sdMedya,
    $sdDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-tool-reeskont-hesaplama-baslik']),
    str_ends_with((string) $sdDb->value("SELECT content FROM tools WHERE slug = 'iban-dogrulama'"), '<p>panel</p>'),
    (int) $sdDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0146:%iban-dogrulama%'"),
], [true, 'panel', true, 1]);
$sdDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-tool-reeskont-hesaplama-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir, code_sync yeni metnin özetini taşır
foreach (['iban-dogrulama', 'amortisman-hesaplama'] as $s) {
    $sdDb->query('UPDATE tools SET content = ? WHERE slug = ?', [$sdOnceki[$s], $s]);
    $sdDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]);
}
$sdMig['up']($sdDb);
$eq('0146: önceki varsayılan → yeni metin, code_sync güncel', array_map(static fn (string $s): array => [
    rtrim((string) $sdDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($sdKaynaklar[$s]),
    $sdDb->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]) === hash('sha256', rtrim($sdKaynaklar[$s])),
], ['iban-dogrulama', 'amortisman-hesaplama']), [[true, true], [true, true]]);
$sdDb->query("DELETE FROM audit_log WHERE detail LIKE '0146:%'");
Cache::clear();
Media::flush();
Tools::flush();
