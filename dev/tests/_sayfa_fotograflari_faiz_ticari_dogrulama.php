<?php
declare(strict_types=1);

/**
 * Faiz, gecikme, kredi ve ticari hesap araçlarında (34 araç) sayfa fotoğrafları ve sadeleştirilmiş metin (migration 0147):
 *  - Her araçta kayıtlı fotoğraflar basılır: bant, kayıtlı içerik figürlerinin hepsi (her biri bir h2 önünde), kapanış.
 *  - Sadeleştirmede dokunulmazlar: dondurulmuş önceki metindeki her sayı, bağlantı, formül (<code>), görsel, {{…}} yer tutucu,
 *    SSS bölümü ve h2 sayısı yeni metinde aynen var; metin kısalır ama %25'ten fazla kısalmaz.
 *  - Kurulumda veritabanı metni kaynakla (meta.php) aynı; 0147 özetleri dondurulmuş metinlerle aynı.
 *  - 0147 iki kez koşunca aynı sonuç; panelden değişmiş metne ve media kaydına dokunmaz, tek not düşer; önceki varsayılanı günceller.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;
use App\Core\Tools;

$ftDb = Database::instance();
$ftOnceki = require ROOT_PATH . '/database/migrations/veri/0147_onceki_metinler.php';
$ftMigDosya = ROOT_PATH . '/database/migrations/0147_faiz_ve_ticari_hesap_araclari_fotograflari_ve_metin_sadelestirme.php';
$ftOzetler = (static function () use ($ftMigDosya): array {
    preg_match_all("~'([a-z0-9-]+)' => \['([a-z]+)', '([0-9a-f]{64})'\]~", (string) file_get_contents($ftMigDosya), $m);
    return ['modul' => array_combine($m[1], $m[2]), 'ozet' => array_combine($m[1], $m[3])];
})();
$ftNorm = static fn (string $s): string => rtrim(str_replace("\r\n", "\n", $s));
$eq('0147: 34 araç, özetler dondurulmuş önceki metinlerle aynı', [count($ftOnceki), array_map(static fn (string $c): string => hash('sha256', $ftNorm($c)), $ftOnceki)],
    [34, $ftOzetler['ozet']]);

$ftKaynaklar = [];
foreach ($ftOzetler['modul'] as $s => $mod) {
    $ftKaynaklar[$s] = (string) (require ROOT_PATH . "/app/tools/$mod/meta.php")['content'];
}

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$ftKume = static function (string $html): array {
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
$ftKel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
// 2027 tutarları sonradan eklenen sayfalarda sadeleştirilmiş metnin kendisi (0156 öncesi dondurulmuş hâl) karşılaştırılır
$ftSade = (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $ftKaynaklar;
$ftKayip = [];
$ftOran = [];
foreach ($ftOnceki as $s => $eski) {
    $o = $ftKume($eski);
    $y = $ftKume($ftSade[$s] ?? '');
    foreach (['sayı', 'bağlantı', 'formül', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $ftKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    if ($o['formül'] !== $y['formül']) {
        $ftKayip[] = "$s formül sırası ya da sayısı değişmiş";
    }
    if ($o['sss'] !== $y['sss']) {
        $ftKayip[] = "$s SSS bölümü değişmiş";
    }
    if ($o['h2'] !== $y['h2']) {
        $ftKayip[] = "$s h2 sayısı değişmiş";
    }
    $yeniKel = $ftKel($ftSade[$s] ?? '');
    $ftOran[$s] = $yeniKel < $ftKel($eski) && $yeniKel >= 0.75 * $ftKel($eski);
}
$eq('0147 sadeleştirme: önceki metindeki sayı, bağlantı, formül, görsel, yer tutucu, SSS ve h2 sayısı korunur', $ftKayip, []);
$eq('0147 sadeleştirme: 34 sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $ftOran, array_fill_keys(array_keys($ftOnceki), true));
$eq('kurulum: 34 araç veritabanında kaynakla aynı', array_map(static fn (string $s): bool => rtrim((string) $ftDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($ftKaynaklar[$s]),
    array_combine(array_keys($ftOnceki), array_keys($ftOnceki))), array_fill_keys(array_keys($ftOnceki), true));

// --- Fotoğraf kayıtları ve sayfa çıktısı
$ftYerler = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-tool-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) && isset($ftOnceki[$m[1]])) {
        $ftYerler[$m[1]][] = $m[2];
    }
}
ksort($ftYerler);
$ftBeklenen = array_map(static fn (string $s): array => in_array($s, ['enflasyon-hesaplama', 'emlakci-komisyonu-hesaplama', 'sermaye-artirimi-hesaplama',
    'yuzde-hesaplama'], true) ? ['baslik', 'icerik-1', 'kapanis'] : PageImages::SLOTS, array_combine(array_keys($ftOnceki), array_keys($ftOnceki)));
ksort($ftBeklenen);
$eq('0147 fotoğrafları: 34 aracın kayıtları listede (4 araçta tek figür), hepsi veritabanında', [$ftYerler, (int) $ftDb->value(
    "SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey LIKE 'sayfa-tool-%'") >= 132], [$ftBeklenen, true]);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$ftGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
Tools::flush();
$ftSorun = [];
foreach ($ftBeklenen as $s => $yerler) {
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
        $ftSorun[] = "$s: " . json_encode($gercek);
    }
}
$eq('0147 sayfaları: bant, kayıtlı figürlerin hepsi bir h2 önünde, kapanış', $ftSorun, []);
$_GET = $ftGet;

// --- 0147 idempotent ve panel korumalı
$ftMig = require $ftMigDosya;
$ftMedya = (int) $ftDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$ftDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-tool-kredi-hesaplama-baslik']);
$ftDb->query("UPDATE tools SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'yuzde-hesaplama'");
$ftDb->query("DELETE FROM audit_log WHERE detail LIKE '0147:%'");
$ftMig['up']($ftDb);
$ftMig['up']($ftDb);
$eq('0147 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $ftDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $ftMedya,
    $ftDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-tool-kredi-hesaplama-baslik']),
    str_ends_with((string) $ftDb->value("SELECT content FROM tools WHERE slug = 'yuzde-hesaplama'"), '<p>panel</p>'),
    (int) $ftDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0147:%yuzde-hesaplama%'"),
], [true, 'panel', true, 1]);
$ftDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-tool-kredi-hesaplama-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir, code_sync yeni metnin özetini taşır
foreach (['yuzde-hesaplama', 'faiz-hesaplama'] as $s) {
    $ftDb->query('UPDATE tools SET content = ? WHERE slug = ?', [$ftOnceki[$s], $s]);
    $ftDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]);
}
$ftMig['up']($ftDb);
$eq('0147: önceki varsayılan → yeni metin, code_sync güncel', array_map(static fn (string $s): array => [
    rtrim((string) $ftDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($ftKaynaklar[$s]),
    $ftDb->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]) === hash('sha256', rtrim($ftKaynaklar[$s])),
], ['yuzde-hesaplama', 'faiz-hesaplama']), [[true, true], [true, true]]);
$ftDb->query("DELETE FROM audit_log WHERE detail LIKE '0147:%'");
Cache::clear();
Media::flush();
Tools::flush();
