<?php
declare(strict_types=1);

/**
 * Ziyaretçi geçmişini yeni ziyaret modeli ve bot sınıflamasıyla yeniden hesaplar (ziyaretçi v2, Z2 dalga 1; migration 0082;
 * kullanıcı kararı 4: yeni bot süzgeci geçmişe de uygulanır).
 *   php app/cli/ziyaretci-yeniden.php            son 30 gün (bugün dahil); yalnız bekliyorsa (ayar ziyaretci_siniflama_surum)
 *   php app/cli/ziyaretci-yeniden.php --zorla    bekliyor olmasa da yeniden hesapla
 *   php app/cli/ziyaretci-yeniden.php --gun=7    gün sayısı (1–30)
 *
 * Her gün için: ziyaretler baştan kurulur, kimlik-gün puanları yeniden hesaplanır, tamamlanmış günlerin günlük/saatlik toplamları
 * yeniden üretilir. İdempotent; ayrıntı satırı olmayan günlerin (30 günden eski) toplamlarına dokunulmaz. Süreç kilidi tutulur:
 * bu sırada fırsat aktarımı atlanır, kuyruk birikir ve sonra aktarılır (veri kaybı yok); her gün ayrı işlemdir. Kesilirse yeniden
 * çalıştırmak güvenlidir. Bitince maskeleme (7 gün) bakım cron'unda başlar. Yalnız komut satırından; çıktıda kişisel veri yoktur.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\Ziyaretci\Depo;

@set_time_limit(0);
$arg = array_slice($argv, 1);
$zorla = in_array('--zorla', $arg, true);
$gun = Depo::YENIDEN_GUN;
foreach ($arg as $a) {
    if (preg_match('/^--gun=(\d+)$/', $a, $m)) {
        $gun = max(1, min(Depo::SAKLAMA_GUN, (int) $m[1]));
    }
}
$db = Database::instance();
if (!$zorla && !Depo::yenidenBekliyor($db)) {
    echo "Yeniden hesaplama beklemiyor (ayar ziyaretci_siniflama_surum güncel). Zorlamak için --zorla.\n";
    exit(0);
}
try {
    Depo::aktar($db); // bekleyen kuyruk önce
} catch (Throwable $e) {
    fwrite(STDERR, 'Uyarı: kuyruk aktarılamadı (' . get_class($e) . "), yeniden hesaplamaya devam.\n");
}
$s = Depo::yenidenHesapla($db, $gun, null, static function (string $satir): void {
    echo $satir, "\n";
});
echo "Tamam: {$s['gun']} gün, {$s['satir']} satır, {$s['ziyaret']} ziyaret, {$s['sure_ms']} ms\n";
