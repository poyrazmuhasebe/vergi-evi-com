<?php
declare(strict_types=1);

/**
 * Vergi hesap araçlarında (36 araç) sayfa fotoğrafları ve sadeleştirilmiş metin (migration 0149):
 *  - Her araçta kayıtlı fotoğraflar basılır: bant, kayıtlı içerik figürlerinin hepsi (her biri bir h2 önünde), kapanış.
 *  - Sadeleştirmede dokunulmazlar: dondurulmuş önceki metindeki her sayı, bağlantı, formül (<code>), görsel, {{…}} yer tutucu,
 *    SSS bölümü ve h2 sayısı yeni metinde aynen var; metin kısalır ama %25'ten fazla kısalmaz.
 *  - Kurulumda veritabanı metni kaynakla (meta.php) aynı; 0149 özetleri dondurulmuş metinlerle aynı.
 *  - 0149 iki kez koşunca aynı sonuç; panelden değişmiş metne ve media kaydına dokunmaz, tek not düşer; önceki varsayılanı günceller.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;
use App\Core\Request;
use App\Core\Tools;

$vgDb = Database::instance();
$vgOnceki = require ROOT_PATH . '/database/migrations/veri/0149_onceki_metinler.php';
$vgMigDosya = ROOT_PATH . '/database/migrations/0149_vergi_hesap_araclari_fotograflari_ve_metin_sadelestirme.php';
$vgOzetler = (static function () use ($vgMigDosya): array {
    preg_match_all("~'([a-z0-9-]+)' => \['([a-z0-9]+)', '([0-9a-f]{64})'\]~", (string) file_get_contents($vgMigDosya), $m);
    return ['modul' => array_combine($m[1], $m[2]), 'ozet' => array_combine($m[1], $m[3])];
})();
$vgNorm = static fn (string $s): string => rtrim(str_replace("\r\n", "\n", $s));
$eq('0149: 36 araç, özetler dondurulmuş önceki metinlerle aynı', [count($vgOnceki), array_map(static fn (string $c): string => hash('sha256', $vgNorm($c)), $vgOnceki)],
    [36, $vgOzetler['ozet']]);

$vgKaynaklar = [];
foreach ($vgOzetler['modul'] as $s => $mod) {
    $vgKaynaklar[$s] = (string) (require ROOT_PATH . "/app/tools/$mod/meta.php")['content'];
}

// --- Sadeleştirme: dokunulmazlar korunur, metin kısalır
$vgKume = static function (string $html): array {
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
$vgKel = static fn (string $h): int => count(preg_split('~\s+~u', trim(strip_tags($h)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
// 2027 tutarları sonradan eklenen sayfalarda sadeleştirilmiş metnin kendisi (0156 öncesi dondurulmuş hâl) karşılaştırılır
$vgSade = (require __DIR__ . '/veri/icerik-0156-oncesi.php') + $vgKaynaklar;
// 0160 dört sayfaya 01.01.2027'de yürürlüğe giren kararların satırlarını bilerek ekledi, iki sayfada kontrol tarihini ileri aldı. Yalnız bu satırlar
// çıkarılır, tarih eskisine çevrilir; metnin geri kalanı ölçütlerin tamamına uymaya devam eder. Desen tam beklenen sayıda bulunmazsa test hata verir.
$vg0160 = [
    'stopaj-hesaplama' => ['~^<li>.*(?:Bahamalar ve Curaçao|20261210-3\.pdf).*\n~mu', 2, 'Son kontrol tarihi: 28.12.2026.', 'Son kontrol tarihi: 01.12.2026.'],
    'kdv2-sorumlu-sifatiyla-hesaplama' => ['~^<(?:p|li)>.*(?:Bahamalar ve Curaçao|20261210-3\.pdf).*\n~mu', 2, 'son olarak 28.12.2026\'da', 'son olarak 02.12.2026\'da'],
    'kdv-beyannamesi-hesaplama' => ['~^<p>Hasılatının tamamını taksi mali cihazla.*20261224-16\.pdf.*\n~mu', 1, '', ''],
    'gecici-vergi-hesaplama' => ['~^<li>Hasılatının tamamını elektronik ücret toplama.*20261218-7\.htm.*\n~mu', 1, '', ''],
];
$vg0160Bulunan = [];
foreach ($vg0160 as $s => [$desen, , $yeniTarih, $eskiTarih]) {
    $vgSade[$s] = (string) preg_replace($desen, '', $vgSade[$s], -1, $adet);
    $vg0160Bulunan[$s] = [$adet, $yeniTarih === '' ? 0 : substr_count($vgSade[$s], $yeniTarih)];
    $vgSade[$s] = $yeniTarih === '' ? $vgSade[$s] : str_replace($yeniTarih, $eskiTarih, $vgSade[$s]);
}
$eq('0160 ekleri: dört sayfada yalnız beklenen satırlar ve kontrol tarihi', $vg0160Bulunan,
    array_map(static fn (array $x): array => [$x[1], $x[2] === '' ? 0 : 1], $vg0160));
$vgKayip = [];
$vgOran = [];
foreach ($vgOnceki as $s => $eski) {
    $o = $vgKume($eski);
    $y = $vgKume($vgSade[$s] ?? '');
    foreach (['sayı', 'bağlantı', 'formül', 'görsel', 'yer tutucu'] as $k) {
        if ($d = array_values(array_diff($o[$k], $y[$k]))) {
            $vgKayip[] = "$s $k: " . implode(' | ', array_slice($d, 0, 5));
        }
    }
    if ($o['formül'] !== $y['formül']) {
        $vgKayip[] = "$s formül sırası ya da sayısı değişmiş";
    }
    if ($o['sss'] !== $y['sss']) {
        $vgKayip[] = "$s SSS bölümü değişmiş";
    }
    if ($o['h2'] !== $y['h2']) {
        $vgKayip[] = "$s h2 sayısı değişmiş";
    }
    $yeniKel = $vgKel($vgSade[$s] ?? '');
    $vgOran[$s] = $yeniKel < $vgKel($eski) && $yeniKel >= 0.75 * $vgKel($eski);
}
$eq('0149 sadeleştirme: önceki metindeki sayı, bağlantı, formül, görsel, yer tutucu, SSS ve h2 sayısı korunur', $vgKayip, []);
$eq('0149 sadeleştirme: 36 sayfa kısaldı, hiçbiri %25\'ten fazla kısalmadı', $vgOran, array_fill_keys(array_keys($vgOnceki), true));
$eq('kurulum: 36 araç veritabanında kaynakla aynı', array_map(static fn (string $s): bool => rtrim((string) $vgDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($vgKaynaklar[$s]),
    array_combine(array_keys($vgOnceki), array_keys($vgOnceki))), array_fill_keys(array_keys($vgOnceki), true));

// --- Fotoğraf kayıtları ve sayfa çıktısı
$vgYerler = [];
foreach (PageImages::records() as [$key]) {
    if (preg_match('~^sayfa-tool-(.+)-(baslik|icerik-1|icerik-2|kapanis)$~', $key, $m) && isset($vgOnceki[$m[1]])) {
        $vgYerler[$m[1]][] = $m[2];
    }
}
ksort($vgYerler);
$vgBeklenen = array_map(static fn (string $s): array => in_array($s, ['kdv2-sorumlu-sifatiyla-hesaplama', 'kambiyo-vergisi-hesaplama', 'konaklama-vergisi-hesaplama'], true) ? ['baslik', 'icerik-1', 'kapanis'] : PageImages::SLOTS, array_combine(array_keys($vgOnceki), array_keys($vgOnceki)));
ksort($vgBeklenen);
$vgAnahtar = array_merge(...array_map(static fn (string $s, array $y): array => array_map(static fn (string $k): string => "sayfa-tool-$s-$k", $y),
    array_keys($vgBeklenen), $vgBeklenen));
$eq('0149 fotoğrafları: 36 aracın kayıtları listede (KDV-2, kambiyo ve konaklamada tek figür), hepsi veritabanında', [$vgYerler, (int) $vgDb->value(
    "SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa' AND mkey IN (" . implode(',', array_fill(0, count($vgAnahtar), '?')) . ')', $vgAnahtar)],
    [$vgBeklenen, 141]);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$vgGet = $_GET;
$_GET = [];
Cache::clear();
Media::flush();
Tools::flush();
$vgSorun = [];
foreach ($vgBeklenen as $s => $yerler) {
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
        $vgSorun[] = "$s: " . json_encode($gercek);
    }
}
$eq('0149 sayfaları: bant, kayıtlı figürlerin hepsi bir h2 önünde, kapanış', $vgSorun, []);
$_GET = $vgGet;

// --- 0149 idempotent ve panel korumalı
$vgMig = require $vgMigDosya;
$vgMedya = (int) $vgDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'");
$vgDb->update('media', ['alt_text' => 'panel'], 'mkey = :k', ['k' => 'sayfa-tool-mtv-hesaplama-baslik']);
$vgDb->query("UPDATE tools SET content = CONCAT(content, '<p>panel</p>') WHERE slug = 'kambiyo-vergisi-hesaplama'");
$vgDb->query("DELETE FROM audit_log WHERE detail LIKE '0149:%'");
$vgMig['up']($vgDb);
$vgMig['up']($vgDb);
$eq('0149 iki kez: çift media kaydı yok, panelde değişen kayıt ve metin korunur, tek not', [
    (int) $vgDb->value("SELECT COUNT(*) FROM media WHERE mgroup = 'sayfa'") === $vgMedya,
    $vgDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['sayfa-tool-mtv-hesaplama-baslik']),
    str_ends_with((string) $vgDb->value("SELECT content FROM tools WHERE slug = 'kambiyo-vergisi-hesaplama'"), '<p>panel</p>'),
    (int) $vgDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0149:%kambiyo-vergisi-hesaplama%'"),
], [true, 'panel', true, 1]);
$vgDb->update('media', ['alt_text' => ''], 'mkey = :k', ['k' => 'sayfa-tool-mtv-hesaplama-baslik']);

// Önceki varsayılanı taşıyan alan güncellenir, code_sync yeni metnin özetini taşır
foreach (['kambiyo-vergisi-hesaplama', 'gelir-vergisi-hesaplama'] as $s) {
    $vgDb->query('UPDATE tools SET content = ? WHERE slug = ?', [$vgOnceki[$s], $s]);
    $vgDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]);
}
$vgMig['up']($vgDb);
$eq('0149: önceki varsayılan → yeni metin, code_sync güncel', array_map(static fn (string $s): array => [
    rtrim((string) $vgDb->value('SELECT content FROM tools WHERE slug = ?', [$s])) === rtrim($vgKaynaklar[$s]),
    $vgDb->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$s]) === hash('sha256', rtrim($vgKaynaklar[$s])),
], ['kambiyo-vergisi-hesaplama', 'gelir-vergisi-hesaplama']), [[true, true], [true, true]]);
$vgDb->query("DELETE FROM audit_log WHERE detail LIKE '0149:%'");
Cache::clear();
Media::flush();
Tools::flush();
