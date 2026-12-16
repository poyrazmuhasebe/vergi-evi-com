<?php
declare(strict_types=1);

/**
 * Resmî kurum duyurularını toplar (App\Core\ResmiDuyuru\Toplayici; ön yüzde "Haberler"). Her gece bir kez, web sunucusu kullanıcısıyla:
 *   0 23 * * * www-data php /var/www/site/app/cli/duyurular.php >> /var/www/site/storage/logs/duyurular.log 2>&1
 * (sunucu UTC; 23:00 UTC = 02:00 İstanbul). cPanel: php <site kökü>/app/cli/duyurular.php
 *
 * Bir kaynağın hatası diğerlerini durdurmaz; ardışık hata sayısı panelde (Haberler, resmî kaynaklar) görünür. Kayıt eklenince ya da
 * eskisi silinince ön yüz listesinin önbelleği temizlenir. Başka bir çekim sürüyorsa (panelden "Şimdi çek") hiçbir şey yapmaz.
 *
 * Seçenekler: --kaynak=sgk,hmb  yalnız bu kaynakları çeker (elle deneme).
 *             --root-izin      root ile çalışmaya izin verir (yalnız her şeyin root ile çalıştığı geliştirme sunucusunda).
 * root ile çalıştırılmaz: kilit (storage/cache) ve günlük dosyası root'a ait kalırsa web kullanıcısının cron'u onları açamaz ve gece
 * çekimi sessizce durur. Hesabın / web sunucusunun kullanıcısıyla çalıştırın (sudo -u www-data php …).
 * Çıkış kodu: 0 = en az bir kaynak başarılı, 1 = hepsi başarısız, 2 = kullanım hatası, 3 = başka çekim sürüyor, 4 = root ile çalıştırıldı.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\Duyurular;
use App\Core\Guncelleme\Kilit;
use App\Core\ResmiDuyuru\Istemci;
use App\Core\ResmiDuyuru\Toplayici;

$kodlar = null;
$rootIzin = false;
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--root-izin') {
        $rootIzin = true;
    } elseif (preg_match('/^--kaynak=([a-z0-9_,]+)$/', $a, $m)) {
        $kodlar = array_values(array_filter(explode(',', $m[1])));
        foreach ($kodlar as $k) {
            if (!isset(Duyurular::KAYNAKLAR[$k])) {
                fwrite(STDERR, "Bilinmeyen kaynak: {$k}\n");
                exit(2);
            }
        }
    } else {
        fwrite(STDERR, "Kullanım: php app/cli/duyurular.php [--kaynak=sgk,hmb] [--root-izin]\n");
        exit(2);
    }
}
if (!$rootIzin && function_exists('posix_geteuid') && posix_geteuid() === 0) {
    fwrite(STDERR, "root ile çalıştırılmaz: kilit ve günlük dosyası root'a ait kalırsa gece cron'u (web kullanıcısı) bunlara yazamaz.\n"
        . "Web sunucusunun kullanıcısıyla çalıştırın, ör.: sudo -u www-data php app/cli/duyurular.php\n");
    exit(4);
}

$t0 = microtime(true);
$sonuc = (new Toplayici(new Istemci(), Database::instance()))->calistir($kodlar);
$zaman = date('Y-m-d H:i:s');
if ($sonuc === null) {
    echo "[{$zaman}] atlandı: " . (Kilit::sonNeden() === 'yazilamiyor' ? Kilit::hataMesaji(Toplayici::KILIT) : 'başka bir çekim sürüyor') . "\n";
    exit(3);
}
$basarili = 0;
$satirlar = [];
foreach ($sonuc as $kod => $s) {
    if ($kod === '_silinen') {
        continue;
    }
    $basarili += $s['ok'] ? 1 : 0;
    $satirlar[] = $kod . ': ' . ($s['ok'] ? "{$s['bulunan']} bulundu, " . (int) ($s['elenen'] ?? 0) . " süzgeçte elendi, {$s['eklenen']} yeni" . (!empty($s['mukerrer']) ? ", {$s['mukerrer']} mükerrer" : '') . (!empty($s['suzulen']) ? ", {$s['suzulen']} konu dışı silindi" : '') : 'HATA ' . $s['hata']);
}
echo "[{$zaman}] " . implode(' | ', $satirlar) . ' | eski silinen: ' . (int) $sonuc['_silinen']
    . ' | ' . number_format(microtime(true) - $t0, 1, ',', '') . " sn\n";
exit($basarili > 0 || $satirlar === [] ? 0 : 1);
