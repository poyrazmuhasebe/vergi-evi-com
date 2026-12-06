<?php
declare(strict_types=1);

/**
 * Test önyüklemesi (dev/test-araclar.php ve dev/test-earsiv.php app/bootstrap.php yerine bunu yükler).
 * MySQL/MariaDB'de testler geliştirme veritabanını kirletmesin diye ayrı test veritabanı kullanılır:
 *   - MUHASEBE_TEST_DB=1 ortam değişkeni ayarlanır (putenv; testlerin başlattığı alt PHP süreçleri de devralır) →
 *     App\Core\Config, db.name yerine config.php'deki db.test_name'i kullanır, App\Core\Cache storage/cache/test'e yazar.
 *   - Test veritabanı her koşuda sıfırlanır: tüm tablolar silinir, database/database.sql canlıdaki kurulum sihirbazının
 *     yoluyla (Installer::splitSql + Installer::import) içe aktarılır, bekleyen migration'lar uygulanır.
 *     Yalnız 127.0.0.1/localhost hedefe izin verilir.
 * SQLite yapılandırmasında (isteğe bağlı eski kurulum) hiçbir şey değişmez: testler geliştirme dosyasında çalışır.
 * MUHASEBE_TEST_KANAL=k1 (a-z0-9) ile paralel koşular ayrı veritabanı (<test_name>_k1) ve önbellek (storage/cache/test-k1) kullanır.
 * MUHASEBE_TEST_DB_KORU=1 ile var olan test veritabanı yeniden kurulmadan kullanılır (hızlı tekrar).
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
putenv('MUHASEBE_TEST_DB=1');
require dirname(__DIR__) . '/app/bootstrap.php';

if (App\Core\Config::isTest() && !defined('MUHASEBE_TEST_DB_HAZIR')) {
    define('MUHASEBE_TEST_DB_HAZIR', true);
    require_once __DIR__ . '/_mysql.php';
    $__cfg = (array) App\Core\Config::get('db', []);
    dev_mysql_assert_local($__cfg, 'Test veritabanını sıfırlama');
    $__pdo = dev_mysql_pdo($__cfg);
    if (getenv('MUHASEBE_TEST_DB_KORU') !== '1' || !dev_mysql_tables($__pdo)) {
        dev_mysql_drop_all($__pdo);
        dev_mysql_install($__pdo, dirname(__DIR__));
        // Şema koruması (K1): migration'ların eklediği tablo/sütun/indeks schema.sql'de yoksa açık hata. Koruma veriye de
        // dokunduğu için test veritabanı ardından yeniden kurulur. MUHASEBE_SEMA_KORUMA=0 ile atlanır (önerilmez).
        if (getenv('MUHASEBE_SEMA_KORUMA') !== '0') {
            $__fark = dev_mysql_schema_guard($__pdo);
            dev_mysql_drop_all($__pdo);
            dev_mysql_install($__pdo, dirname(__DIR__));
            if ($__fark) {
                fwrite(STDERR, "HATA (şema koruması): database/schema.sql migration'ların şemasını içermiyor; seed bu migration'ları "
                    . "\"uygulandı\" işaretlediği için yeni kurulumda hiç koşmazlar. DDL'i schema.sql'e işleyip dev/setup.php ile "
                    . "database.sql'i yeniden üretin:\n - " . implode("\n - ", array_slice($__fark, 0, 40)) . "\n");
                exit(2);
            }
            unset($__fark);
        }
    }
    unset($__pdo, $__cfg);
    $__mig = App\Core\Migrator::run();
    if ($__mig['error'] !== null) {
        fwrite(STDERR, 'Test veritabanı güncellemesi başarısız: ' . $__mig['error'] . "\n");
        exit(2);
    }
    App\Core\Cache::clear();
    // Kalıcı TCMB son kur yedeği (Cache::clear kapsamı dışında; test kipinde storage/cache/test[-kanal]/kur) her koşuda sıfırlanır
    @unlink(App\Tools\Dovizcevirici\TcmbKur::yedekDosyasi());
    // Test hız sınırı sayaçları (App\Core\RateLimit, test kipinde storage/cache/test/rl_*.json) her koşuda sıfırlanır
    foreach (glob(STORAGE_PATH . App\Core\Config::testCacheDir() . '/rl_*.json') ?: [] as $__f) {
        @unlink($__f);
    }
    unset($__mig, $__f);
}
