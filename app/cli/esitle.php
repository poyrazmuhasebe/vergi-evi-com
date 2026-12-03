<?php
declare(strict_types=1);

/**
 * Yayın sonrası eşitleme (yalnız komut satırı) — Yönetim → "Kod ile eşitle" ekranının komut satırı karşılığı:
 *   php app/cli/esitle.php                      bekleyen migration'ları uygular; eksik araçları (meta.php'de name + category) ve eksik
 *                                               ayarları ekler; yalnız "code" durumundaki (panelde değiştirilmemiş) alanları koddan günceller
 *   php app/cli/esitle.php --arac=slug1,slug2   ek olarak bu araçların "unknown" durumdaki alanlarını da koddan günceller
 *                                               (aktarım geçmişi olmayan yeni araçlar için); "conflict" alanlarına hiçbir zaman dokunmaz
 *   php app/cli/esitle.php --kuru               hiçbir şey yazmaz, yalnız ne yapılacağını listeler
 * Ayrıca boş arama anahtar kelimelerini (tools.keywords) meta.php / arama-anahtar-kelimeleri.php'den doldurur (dev/setup.php --sync ile
 * aynı kural; panelde yazılmış anahtar kelimelere dokunulmaz).
 * Panelde elle değiştirilmiş alanlar (conflict) raporlanır, yönetim panelinden karara bırakılır.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Audit;
use App\Core\CodeSync;
use App\Core\Migrator;

$kuru = in_array('--kuru', $argv, true);
$zorla = [];
foreach ($argv as $a) {
    if (str_starts_with($a, '--arac=')) {
        $zorla = array_values(array_filter(array_map('trim', explode(',', substr($a, 7)))));
    }
}

if (Migrator::pending()) {
    if ($kuru) {
        echo 'Bekleyen veritabanı güncellemesi: ' . implode(', ', array_map('strval', Migrator::pending())) . "\n";
        exit(0);
    }
    $r = Migrator::run();
    if ($r['error'] !== null) {
        fwrite(STDERR, 'Veritabanı güncellemesi başarısız: ' . $r['error'] . "\n");
        exit(2);
    }
    echo 'Veritabanı güncellendi: ' . ($r['applied'] ? implode(', ', $r['applied']) : 'yok') . "\n";
}

$d = CodeSync::diff(!$kuru);
$selection = [];
$inserts = [];
$conflicts = [];
foreach ($d['tools'] as $t) {
    if ($t['missing']) {
        if ($t['insertable']) {
            $inserts[] = $t['slug'];
        }
        continue;
    }
    foreach ($t['fields'] as $f => $x) {
        if ($x['state'] === 'code' || ($x['state'] === 'unknown' && in_array($t['slug'], $zorla, true))) {
            $selection[$t['slug']][] = $f;
        } else {
            $conflicts[] = $t['slug'] . '.' . $f . ' (' . $x['state'] . ')';
        }
    }
}
$settings = array_column($d['settings'], 'key');

echo 'Eklenecek araç: ' . ($inserts ? implode(', ', $inserts) : 'yok') . "\n";
echo 'Güncellenecek alan: ' . (array_sum(array_map('count', $selection)) ?: 'yok') . "\n";
echo 'Eklenecek ayar: ' . ($settings ? implode(', ', $settings) : 'yok') . "\n";
if ($conflicts) {
    echo 'Dokunulmayan (panelde karar verin — Yönetim → Kod ile eşitle): ' . implode(', ', $conflicts) . "\n";
}
$bosKw = [];
$db = App\Core\Database::instance();
foreach (CodeSync::metas() as $slug => $m) {
    $kw = CodeSync::keywordsOf($m, (string) $slug);
    if ($kw !== '' && $db->value("SELECT 1 FROM tools WHERE slug = ? AND keywords = ''", [(string) $slug])) {
        $bosKw[(string) $slug] = $kw;
    }
}
echo 'Doldurulacak boş anahtar kelime: ' . ($bosKw ? implode(', ', array_keys($bosKw)) : 'yok') . "\n";
if ($kuru) {
    exit(0);
}
foreach ($bosKw as $slug => $kw) {
    $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND keywords = ''", [$kw, $slug]);
}
if ($selection || $settings || $inserts) {
    $r = CodeSync::apply($selection, $settings, $inserts);
    Audit::log('kod_esitle', sprintf('komut satırı: %d alan, %d ayar, %d araç', $r['fields'], $r['settings'], $r['tools']));
    printf("Eşitlendi: %d alan, %d ayar, %d araç.\n", $r['fields'], $r['settings'], $r['tools']);
}
