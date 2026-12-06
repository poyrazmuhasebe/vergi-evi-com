<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dosya tabanlı önbellek (storage/cache). Yalnızca kodun ürettiği veriler saklanır.
 * Test koşusunda (Config::isTest) ayrı klasör (storage/cache/test) kullanılır: test veritabanından üretilen veriler
 * çalışan geliştirme sunucusunun önbelleğine karışmaz.
 *
 * GÖLGE KİPİ (otomatik güncelleme gölge denetimi, App\Core\Guncelleme\Golge): kaydedilmemiş (ROLLBACK edilecek) değerlerle sayfa
 * çizilirken önbellek YALNIZ süreç belleğinde tutulur — dosya okunmaz, yazılmaz, silinmez. Böylece (1) eski dosya gölge değerlerini
 * gizlemez, (2) uygulanmamış değerler dosyaya yazılıp canlı ziyaretçilere sızmaz. Önbellek klasörüne kendi dosyasını yazan
 * bileşenler (Arama\Dizin, RateLimit) golgede() ile aynı kurala uyar.
 */
final class Cache
{
    private static bool $golge = false;
    /** @var array<string, array{exp: int, val: mixed}> gölge kipindeki süreç içi önbellek */
    private static array $golgeBellek = [];

    /** Gölge kipini açar/kapatır; her geçişte süreç içi bellek boşaltılır. */
    public static function golgeKipi(bool $acik): void
    {
        self::$golge = $acik;
        self::$golgeBellek = [];
    }

    public static function golgede(): bool
    {
        return self::$golge;
    }
    private static function dir(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '/cache');
    }

    /** Önbellek klasörü (test koşusunda test klasörü); kendi dosyalarını yazan bileşenler için (ör. App\Core\Arama\Dizin). */
    public static function klasor(): string
    {
        return self::dir();
    }

    private static function file(string $key): string
    {
        return self::dir() . '/' . preg_replace('/[^a-z0-9_\-]/i', '_', $key) . '.cache.php';
    }

    public static function get(string $key): mixed
    {
        if (self::$golge) {
            $d = self::$golgeBellek[$key] ?? null;
            return $d === null || ($d['exp'] !== 0 && $d['exp'] < time()) ? null : $d['val'];
        }
        $file = self::file($key);
        if (!is_file($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }
        // İlk satır doğrudan erişime karşı korumadır.
        $raw = substr($raw, strlen("<?php exit; ?>\n"));
        $data = @unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($data) || ($data['exp'] !== 0 && $data['exp'] < time())) {
            return null;
        }
        return $data['val'];
    }

    public static function set(string $key, mixed $value, int $ttl = 3600): void
    {
        if (self::$golge) {
            self::$golgeBellek[$key] = ['exp' => $ttl > 0 ? time() + $ttl : 0, 'val' => $value];
            return;
        }
        $dir = self::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $payload = "<?php exit; ?>\n" . serialize(['exp' => $ttl > 0 ? time() + $ttl : 0, 'val' => $value]);
        @file_put_contents(self::file($key), $payload, LOCK_EX);
    }

    public static function remember(string $key, int $ttl, callable $fn): mixed
    {
        $v = self::get($key);
        if ($v !== null) {
            return $v;
        }
        $v = $fn();
        self::set($key, $v, $ttl);
        return $v;
    }

    public static function forget(string $key): void
    {
        if (self::$golge) {
            unset(self::$golgeBellek[$key]);
            return;
        }
        @unlink(self::file($key));
    }

    public static function clear(): void
    {
        if (self::$golge) {
            self::$golgeBellek = [];
            return;
        }
        foreach (glob(self::dir() . '/*.cache.php') ?: [] as $f) {
            @unlink($f);
        }
    }
}
