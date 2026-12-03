<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dosya tabanlı yapılandırma (app/config/config.php). Nokta gösterimiyle okunur: Config::get('db.host').
 */
final class Config
{
    private static array $items = [];
    private static bool $loaded = false;

    private static bool $test = false;

    private static string $testChannel = '';

    public static function load(string $file): void
    {
        if (is_file($file)) {
            $data = require $file;
            self::$items = is_array($data) ? $data : [];
            self::$loaded = true;
            self::applyTestDatabase();
        }
    }

    /**
     * Test koşusu (yalnız komut satırı, ortam değişkeni MUHASEBE_TEST_DB=1; dev/test-db.php ayarlar): MySQL veritabanı adı
     * config.php'deki db.test_name ile değiştirilir; testler geliştirme verisine yazmaz. Web isteklerinde hiçbir etkisi yoktur.
     * test_name tanımlı değilse ya da geliştirme veritabanıyla aynıysa süreç durdurulur (yanlışlıkla geliştirme verisi silinmesin).
     * Paralel test koşuları için isteğe bağlı MUHASEBE_TEST_KANAL=<a-z0-9, en çok 16> ortam değişkeni: veritabanı
     * "<test_name>_<kanal>", önbellek storage/cache/test-<kanal> olur (bkz. testCacheDir). Verilmezse davranış değişmez.
     */
    private static function applyTestDatabase(): void
    {
        if (PHP_SAPI !== 'cli' || getenv('MUHASEBE_TEST_DB') !== '1') {
            return;
        }
        $db = (array) (self::$items['db'] ?? []);
        if (($db['driver'] ?? 'mysql') === 'sqlite') {
            return; // SQLite: eski davranış (testler geliştirme dosyasında, transaction içinde)
        }
        $test = (string) ($db['test_name'] ?? '');
        if ($test === '' || $test === (string) ($db['name'] ?? '')) {
            fwrite(STDERR, "Test veritabanı tanımlı değil: app/config/config.php → db.test_name (ör. 'muhasebe_test') ekleyin.\n");
            exit(2);
        }
        $kanal = (string) getenv('MUHASEBE_TEST_KANAL');
        if ($kanal !== '') {
            if (!preg_match('/^[a-z0-9]{1,16}$/', $kanal)) {
                fwrite(STDERR, "MUHASEBE_TEST_KANAL yalnız küçük harf ve rakam olabilir (en çok 16 karakter).\n");
                exit(2);
            }
            $test .= '_' . $kanal;
            self::$testChannel = $kanal;
        }
        self::$items['db']['name'] = $test;
        self::$test = true;
    }

    /** Test kipinde önbellek klasörü (STORAGE_PATH'e göre): /cache/test ya da kanal verilmişse /cache/test-<kanal>. */
    public static function testCacheDir(): string
    {
        return self::$testChannel === '' ? '/cache/test' : '/cache/test-' . self::$testChannel;
    }

    /** Test veritabanı kullanılıyor mu (bkz. applyTestDatabase). */
    public static function isTest(): bool
    {
        return self::$test;
    }

    /**
     * Yalnız web kurulum sihirbazı için: config.php henüz yazılmadan, formdan gelen değerlerle Database/Migrator/Settings
     * çalışsın. isLoaded() değişmez (uygulama hâlâ "kurulmamış" sayılır).
     */
    public static function useForInstall(array $items): void
    {
        self::$items = $items;
    }

    public static function isLoaded(): bool
    {
        return self::$loaded;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
