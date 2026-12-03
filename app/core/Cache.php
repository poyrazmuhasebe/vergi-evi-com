<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dosya tabanlı önbellek (storage/cache). Yalnızca kodun ürettiği veriler saklanır.
 * Test koşusunda (Config::isTest) ayrı klasör (storage/cache/test) kullanılır: test veritabanından üretilen veriler
 * çalışan geliştirme sunucusunun önbelleğine karışmaz.
 */
final class Cache
{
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
        @unlink(self::file($key));
    }

    public static function clear(): void
    {
        foreach (glob(self::dir() . '/*.cache.php') ?: [] as $f) {
            @unlink($f);
        }
    }
}
