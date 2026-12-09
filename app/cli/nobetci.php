<?php
declare(strict_types=1);

/**
 * Nöbetçi (App\Core\Nobetci): sunucu ve uygulama sağlığı denetimi; uyarılar panelin Özet ekranında ve e-postayla.
 * Zamanlanmış görev olarak web sunucusu kullanıcısıyla beş dakikada bir çalışır (ziyaretçi isteğine yük bindirmez):
 *   0-59/5 * * * * www-data php /var/www/vergievi/app/cli/nobetci.php >> /var/www/vergievi/storage/logs/nobetci.log 2>&1
 * Yalnız değişiklik olduğunda (yeni uyarı, düzelme, e-posta) ya da hata olduğunda satır yazar; günlük kendiliğinden büyümez.
 *
 * Seçenekler:
 *   --sessiz   e-posta göndermez (denetim ve panel durumu yine güncellenir)
 *   --ozet     sonucu ve denetim özetlerini yazdırır (elle deneme)
 * Eşikler ve alıcı: Site Ayarları → İzleme ve Uyarılar. Yollar: config.php 'nobetci' bölümü (config.sample.php).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Logger;
use App\Core\Nobetci;

$sessiz = false;
$ozet = false;
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--sessiz') {
        $sessiz = true;
    } elseif ($a === '--ozet') {
        $ozet = true;
    } else {
        fwrite(STDERR, "Kullanım: php app/cli/nobetci.php [--sessiz] [--ozet]\n");
        exit(2);
    }
}

$dosya = Nobetci::durumDosyasi();
$dizin = dirname($dosya);
if (!is_dir($dizin) && !@mkdir($dizin, 0770, true) && !is_dir($dizin)) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . "] Nöbetçi: durum klasörü oluşturulamadı ({$dizin}); sahibini ve iznini kontrol edin.\n");
    exit(1);
}
// Üst üste binen iki koşu aynı durumu yazmasın (yavaş bir denetim beş dakikayı aşarsa).
$kilit = @fopen($dizin . '/.kilit', 'c');
if ($kilit === false || !flock($kilit, LOCK_EX | LOCK_NB)) {
    exit(0);
}

try {
    $n = new Nobetci($sessiz ? ['eposta' => false] : []);
    $r = $n->calistir();
} catch (Throwable $e) {
    Logger::error('Nöbetçi çalışmadı', ['hata' => get_class($e) . ': ' . $e->getMessage()]);
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Nöbetçi çalışmadı: ' . get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
}

if ($r['acilan'] || $r['duzelen'] || $r['eposta'] !== null || $ozet) {
    echo '[' . date('Y-m-d H:i:s') . '] '
        . ($r['acilan'] ? 'yeni: ' . implode(', ', $r['acilan']) . '; ' : '')
        . ($r['duzelen'] ? 'düzeldi: ' . implode(', ', $r['duzelen']) . '; ' : '')
        . "etkin {$r['aktif']} ({$r['alarm']} alarm)"
        . ($r['eposta'] === true ? '; e-posta gönderildi' : ($r['eposta'] === false ? '; e-posta GÖNDERİLEMEDİ' : ''))
        . " ({$r['sure_ms']} ms)\n";
}
if ($ozet) {
    $d = Nobetci::oku($dosya);
    foreach ((array) ($d['kontroller'] ?? []) as $ad => $k) {
        printf("  %-10s %s\n", $ad, (string) ($k['ozet'] ?? ''));
    }
    foreach (Nobetci::panelUyarilari($dosya) as $u) {
        echo '  [' . ($u['level'] === 'error' ? 'ALARM' : 'uyarı') . '] ' . $u['message'] . "\n";
    }
}
exit(0);
