<?php
declare(strict_types=1);

/**
 * Bordro, SGK, tazminat ve izin hesap araçlarında (30 araç) sayfa fotoğrafları ve sadeleştirilmiş metin (migration 0148):
 *  - Her araçta kayıtlı fotoğraflar basılır: bant, kayıtlı içerik figürlerinin hepsi (her biri bir h2 önünde), kapanış.
 *  - Sadeleştirmede dokunulmazlar: dondurulmuş önceki metindeki her sayı, bağlantı, formül (<code>), görsel, {{…}} yer tutucu,
 *    SSS bölümü ve h2 sayısı yeni metinde aynen var; metin kısalır ama %25'ten fazla kısalmaz.
 *  - Kurulumda veritabanı metni kaynakla (meta.php) aynı; 0148 özetleri dondurulmuş metinlerle aynı.
 *  - 0148 iki kez koşunca aynı sonuç; panelden değişmiş metne ve media kaydına dokunmaz, tek not düşer; önceki varsayılanı günceller.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;
use App\Core\Tools;

$bdDb = Database::instance();
$bdOnceki = require ROOT_PATH . '/database/migrations/veri/0148_onceki_metinler.php';
$bdMigDosya = ROOT_PATH . '/database/migrations/0148_bordro_sgk_ve_tazminat_araclari_fotograflari_ve_metin_sadelestirme.php';
$bdOzetler = (static function () use ($bdMigDosya): array {
    preg_match_all("~'([a-z0-9-]+)' => \['([a-z]+)', '([0-9a-f]{64})'\]~", (string) file_get_contents($bdMigDosya), $m);
    return ['modul' => array_combine($m[1], $m[2]), 'ozet' => array_combine($m[1], $m[3])];
})();
$bdNorm = static fn (string $s): string => rtrim(str_replace("\r\n", "\n", $s));
$eq('0148: 30 araç, özetler dondurulmuş önceki metinlerle aynı', [count($bdOnceki), array_map(static fn (string $c): string => hash('sha256', $bdNorm($c)), $bdOnceki)],
    [30, $bdOzetler['ozet']]);

$bdKaynaklar = [];
foreach ($bdOzetler['modul'] as $s => $mod) {
    $bdKaynaklar[$s] = (string) (require ROOT_PATH . "/app/tools/$mod/meta.php")['content'];
}

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$bdKume = static function (string $html): array {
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
$bdKel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
// 2027 tutarları sonradan eklenen sayfalarda sadeleştirilmiş metnin kendisi (0156 öncesi dondurulmuş hâl) karşılaştırılır
$bdSade = (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $bdKaynaklar;
$bdKayip = [];
$bdOran = [];
foreach ($bdOnceki as $s => $eski) {
    $o = $bdKume($eski);
    $y = $bdKume($bdSade[$s] ?? '');
    foreach (['sayı', 'bağlantı', 'formül', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $bdKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    if ($o['formül'] !== $y['formül']) {
        $bdKayip[] = "$s formül sırası ya da sayısı değişmiş";
    }
    if ($o['sss'] !== $y['sss']) {
        $bdKayip[] = "$s SSS bölümü değişmiş";
    }
    if ($o['h2'] !== $y['h2']) {
        $bdKayip[] = "$s h2 sayısı değişmiş";
    }
    $yeniKel = $bdKel($bdSade[$s] ?? '');
    $bdOran[$s] = $yeniKel < $bdKel($eski) && $yeniKel >= 0.75 * $bdKel($eski);
}
$eq('0148 sadeleştirme: önceki metindeki sayı, bağlantı, formül, görsel, yer tutucu, SSS ve h2 sayısı korunur', $bdKayip, []);
$eq('0148 sadeleştirme: 30 sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $bdOran, array_fill_keys(array_keys($bdOnceki), true));
$eq('kurulum: 30 araç veritabanında kaynakla aynı', array_map(static fn (string $s): bool => rtrim((string) $bdDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($bdKaynaklar[$s]),
    array_combine(array_keys($bdOnceki), array_keys($bdOnceki))), array_fill_keys(array_keys($bdOnceki), true));

// --- Fotoğraf kayıtları ve sayfa çıktısı
$bdYerler = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-tool-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) && isset($bdOnceki[$m[1]])) {
        $bdYerler[$m[1]][] = $m[2];
    }
}
ksort($bdYerler);
$bdBeklenen = array_map(static fn (string $s): array => $s === 'saatlik-ucret-hesaplama' ? ['baslik', 'icerik-1', 'kapanis'] : PageImages::SLOTS, array_combine(array_keys($bdOnceki), array_keys($bdOnceki)));
ksort($bdBeklenen);
$bdAnahtar = array_merge(...array_map(static fn (string $s, array $y): array => array_map(static fn (string $k): string => "sayfa-tool-$s-$k", $y),
    array_keys($bdBeklenen), $bdBeklenen));
$eq('0148 fotoğrafları: 30 aracın kayıtları listede (saatlik ücrette tek figür), hepsi veritabanında', [$bdYerler, (int) $bdDb->value(
    "SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey IN (" . implode(',', array_fill(0, count($bdAnahtar), '?')) . ')', $bdAnahtar)],
    [$bdBeklenen, 119]);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$bdGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
Tools::flush();
$bdSorun = [];
foreach ($bdBeklenen as $s => $yerler) {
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
        $bdSorun[] = "$s: " . json_encode($gercek);
    }
}
$eq('0148 sayfaları: bant, kayıtlı figürlerin hepsi bir h2 önünde, kapanış', $bdSorun, []);
$_GET = $bdGet;

// --- 0148 idempotent ve panel korumalı
$bdMig = require $bdMigDosya;
$bdMedya = (int) $bdDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$bdDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-tool-asgari-ucret-hesaplama-baslik']);
$bdDb->query("UPDATE tools SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'saatlik-ucret-hesaplama'");
$bdDb->query("DELETE FROM audit_log WHERE detail LIKE '0148:%'");
$bdMig['up']($bdDb);
$bdMig['up']($bdDb);
$eq('0148 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $bdDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $bdMedya,
    $bdDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-tool-asgari-ucret-hesaplama-baslik']),
    str_ends_with((string) $bdDb->value("SELECT content FROM tools WHERE slug = 'saatlik-ucret-hesaplama'"), '<p>panel</p>'),
    (int) $bdDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0148:%saatlik-ucret-hesaplama%'"),
], [true, 'panel', true, 1]);
$bdDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-tool-asgari-ucret-hesaplama-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir, code_sync yeni metnin özetini taşır
foreach (['saatlik-ucret-hesaplama', 'isten-cikis-hesaplama'] as $s) {
    $bdDb->query('UPDATE tools SET content = ? WHERE slug = ?', [$bdOnceki[$s], $s]);
    $bdDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]);
}
$bdMig['up']($bdDb);
$eq('0148: önceki varsayılan → yeni metin, code_sync güncel', array_map(static fn (string $s): array => [
    rtrim((string) $bdDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($bdKaynaklar[$s]),
    $bdDb->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]) === hash('sha256', rtrim($bdKaynaklar[$s])),
], ['saatlik-ucret-hesaplama', 'isten-cikis-hesaplama']), [[true, true], [true, true]]);
$bdDb->query("DELETE FROM audit_log WHERE detail LIKE '0148:%'");
Cache::clear();
Media::flush();
Tools::flush();
