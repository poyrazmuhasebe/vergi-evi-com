<?php
declare(strict_types=1);

/**
 * Yönetim paneli "Kurulum kontrolleri" — geliştirme kopyası bayrağı (config 'gelistirme_kopyasi') ve test günlüğü yalıtımı.
 *  - Bayrak yalnız env != production iken geçerli; üretime özgü/bilinçli durumlar (env, panel adresi, HTTPS, dizinleme) susar,
 *    gerçek sorunlar (ör. e-Arşiv sahte kipi, bekleyen migration) yine görünür.
 *  - Bayrak üretimde (env = production) hiçbir şeyi susturmaz.
 *  - Test kipinde Logger::dir() test önbelleğinin altındadır: testlerin bilerek ürettiği hatalar geliştirme günlüğüne yazılmaz.
 *  - Backup: okunamayan yedek klasörü PHP uyarısı üretmez.
 */

use App\Core\Config;
use App\Core\Health;
use App\Core\Logger;
use App\Core\Settings;

$skProp = new ReflectionProperty(Config::class, 'items');
$skItems = $skProp->getValue();
$skServer = $_SERVER;
$skMesajlar = static fn (): string => implode(' | ', array_column(Health::checks(), 'message'));
$skKur = static function (string $env, bool $kopya) use ($skProp, $skItems): void {
    $i = $skItems;
    $i['env'] = $env;
    $i['gelistirme_kopyasi'] = $kopya;
    $i['admin_path'] = 'yonetim';
    $skProp->setValue(null, $i);
};
$skIndeks = Settings::get('site_indexing', '1');
$skMock = Settings::get('earsiv_mock', '0');
try {
    $_SERVER['HTTP_HOST'] = '198.51.100.7:8020';
    $_SERVER['REMOTE_ADDR'] = '198.51.100.7';
    unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
    $_SERVER['SERVER_PORT'] = 80;
    Settings::set('site_indexing', '0');
    Settings::set('earsiv_mock', '1');

    $varMi = static fn (string $m, string $parca): bool => str_contains($m, $parca);
    $parcalar = ["Ortam (env) 'production' değil", 'varsayılan adreste (/yonetim)', 'HTTPS üzerinden açılmıyor', 'Arama motoru dizinleme kapalı', 'e-Arşiv deneme (sahte) modu'];

    $skKur('development', false);
    $m = $skMesajlar();
    $eq('Sağlık: bayraksız geliştirme ortamında üretim uyarıları görünür (env, panel adresi, HTTPS, dizinleme, e-Arşiv sahte kipi)',
        array_map(static fn ($p) => $varMi($m, $p), $parcalar), [true, true, true, true, true]);

    $skKur('development', true);
    $m = $skMesajlar();
    $eq('Sağlık: geliştirme kopyasında bilinçli durumlar susar, gerçek uyarı (e-Arşiv sahte kipi) yine görünür',
        array_map(static fn ($p) => $varMi($m, $p), $parcalar), [false, false, false, false, true]);
    // Takılı ziyaretçi kuyruğu (PDF rapor n4) gerçek sorundur: geliştirme kopyasında da görünür; dosya yokken görünmez (test kuyruk klasörü)
    $skKuyruk = App\Core\Ziyaretci\Kayit::dizin() . '/kuyruk-' . date('YmdHi', time() - 3 * 86400) . '.jsonl';
    @mkdir(dirname($skKuyruk), 0770, true);
    $skOnce = $varMi($skMesajlar(), 'Ziyaretçi kuyruğu takılı');
    file_put_contents($skKuyruk, '');
    try {
        $skSonra = $varMi($skMesajlar(), 'Ziyaretçi kuyruğu takılı');
    } finally {
        @unlink($skKuyruk);
    }
    $eq('Sağlık: takılı ziyaretçi kuyruğu uyarısı geliştirme kopyasında da görünür (yalnız takılı dosya varken)', [$skOnce, $skSonra], [false, true]);

    $skKur('production', true);
    $m = $skMesajlar();
    $eq('Sağlık: bayrak üretimde (env = production) hiçbir uyarıyı susturmaz',
        array_map(static fn ($p) => $varMi($m, $p), array_slice($parcalar, 1)), [true, true, true, true]);
} finally {
    $skProp->setValue(null, $skItems);
    $_SERVER = $skServer;
    Settings::set('site_indexing', $skIndeks);
    Settings::set('earsiv_mock', $skMock);
}

$eq('Günlük: test kipinde Logger::dir() test önbelleğinin altında (geliştirme günlüğüne karışmaz)', [
    str_starts_with(Logger::dir(), STORAGE_PATH . Config::testCacheDir()), str_ends_with(Logger::dir(), '/logs'),
    ini_get('error_log') === Logger::dir() . '/php-error.log',
], [true, true, true]);
$skAnahtar = 'saglik-kopya-' . bin2hex(random_bytes(4));
Logger::error('Test günlük yalıtımı ' . $skAnahtar);
$eq('Günlük: test hatası test klasörüne yazılır, storage/logs\'a yazılmaz', [
    str_contains((string) @file_get_contents(Logger::dir() . '/app-' . date('Y-m') . '.log'), $skAnahtar),
    str_contains((string) @file_get_contents(STORAGE_PATH . '/logs/app-' . date('Y-m') . '.log'), $skAnahtar),
], [true, false]);

// Backup: okunamayan klasör uyarı üretmez (root olarak izin kısıtı geçerli olmaz; yalnız root dışı kullanıcıda sınanır)
if (function_exists('posix_geteuid') && posix_geteuid() !== 0) {
    $skDir = STORAGE_PATH . Config::testCacheDir() . '/okunamaz-' . bin2hex(random_bytes(3));
    @mkdir($skDir, 0700, true);
    chmod($skDir, 0000);
    $skBdProp = new ReflectionProperty(App\Core\Backup::class, 'dirOverride');
    $skBdEski = $skBdProp->getValue();
    $skBdProp->setValue(null, $skDir);
    $skUyari = [];
    set_error_handler(static function (int $n, string $s) use (&$skUyari): bool { $skUyari[] = $s; return true; });
    try {
        $skListe = [App\Core\Backup::all(), App\Core\Backup::leftovers(), App\Core\Backup::queued()];
    } finally {
        restore_error_handler();
        $skBdProp->setValue(null, $skBdEski);
        chmod($skDir, 0700);
        @rmdir($skDir);
    }
    $eq('Yedek: okunamayan klasörde liste boş ve PHP uyarısı yok', [$skListe, $skUyari], [[[], [], []], []]);
} else {
    echo "BİLGİ: root ile çalışıyor; okunamayan yedek klasörü testi atlandı.\n";
}
