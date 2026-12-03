<?php
declare(strict_types=1);

/**
 * IP konum veritabanını günceller: DB-IP "IP to City Lite" (CC BY 4.0, https://db-ip.com — atıf: Yönetim → Ziyaretçiler alt notu).
 * Ayda bir yayımlanır; cPanel → Cron İşleri (ayın 5'i, gece) önerilir:
 *   php /home/KULLANICI/public_html/app/cli/geoip-guncelle.php
 * Elle: php app/cli/geoip-guncelle.php [--zorla] [--dosya=/yol/dbip-city-lite-YYYY-MM.csv.gz]
 *
 * - Bu ayın dosyasını, yoksa geçen ayınkini indirir (≈ 85 MB .csv.gz), App\Core\Ziyaretci\GeoIp::donustur ile storage/geoip/
 *   altındaki ikili biçime çevirir (eski dosyalar ancak dönüşüm başarılı olursa değişir).
 * - Kurulu sürüm zaten bu aysa hiçbir şey yapmaz (--zorla ile yeniden kurar).
 * - Ağ yoksa ya da indirme başarısızsa SESSİZCE çıkar (çıkış kodu 0; mevcut veri kullanılmaya devam eder). Yalnız komut satırından.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Ziyaretci\GeoIp;

@set_time_limit(1800);
ini_set('memory_limit', '1024M');
$arg = array_slice($argv, 1);
$zorla = in_array('--zorla', $arg, true);
$elle = '';
foreach ($arg as $a) {
    if (str_starts_with($a, '--dosya=')) {
        $elle = substr($a, 8);
    }
}
$hedef = GeoIp::dizin();
$bilgi = GeoIp::bilgi();

if ($elle !== '') {
    $surum = preg_match('/(\d{4}-\d{2})/', basename($elle), $m) ? $m[1] : date('Y-m');
    $say = GeoIp::donustur($elle, $hedef, $surum);
    echo "geoip: {$surum} kuruldu ({$say['ip4']} IPv4, {$say['ip6']} IPv6 aralığı, {$say['konum']} konum)\n";
    exit(0);
}

$aylar = [date('Y-m'), date('Y-m', strtotime('first day of last month'))];
if (!$zorla && $bilgi && ($bilgi['surum'] ?? '') === $aylar[0]) {
    echo "geoip: güncel ({$aylar[0]})\n";
    exit(0);
}
if (!function_exists('curl_init')) {
    echo "geoip: curl eklentisi yok, atlandı\n";
    exit(0);
}
if (!is_dir($hedef)) {
    @mkdir($hedef, 0775, true);
}
foreach ($aylar as $ay) {
    if (!$zorla && $bilgi && ($bilgi['surum'] ?? '') >= $ay) {
        echo "geoip: kurulu sürüm ({$bilgi['surum']}) yeterince yeni\n";
        exit(0);
    }
    $gecici = $hedef . '/indirme-' . $ay . '.csv.gz';
    $fh = @fopen($gecici, 'wb');
    if ($fh === false) {
        echo "geoip: {$hedef} yazılamıyor, atlandı\n";
        exit(0);
    }
    $ch = curl_init('https://download.db-ip.com/free/dbip-city-lite-' . $ay . '.csv.gz');
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 900, CURLOPT_FAILONERROR => true, CURLOPT_USERAGENT => 'VergiEvi-geoip/1.0', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
    $ok = curl_exec($ch) !== false;
    $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($fh);
    if (!$ok || $kod !== 200 || filesize($gecici) < 1_000_000) {
        @unlink($gecici);
        continue; // bu ay henüz yayımlanmamış ya da ağ yok → geçen ay
    }
    try {
        $say = GeoIp::donustur($gecici, $hedef, $ay);
        echo "geoip: {$ay} kuruldu ({$say['ip4']} IPv4, {$say['ip6']} IPv6 aralığı, {$say['konum']} konum)\n";
    } catch (Throwable $e) {
        echo 'geoip: dönüştürme başarısız, eski veri korunuyor (' . $e->getMessage() . ")\n";
    } finally {
        @unlink($gecici);
    }
    exit(0);
}
echo "geoip: indirilemedi (ağ yok ya da dosya yayımlanmamış), mevcut veri korunuyor\n";
exit(0);
