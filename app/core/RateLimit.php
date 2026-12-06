<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Oturumdan bağımsız, dosya tabanlı hız sınırlayıcı (storage/cache/rl_*.json).
 * Çerez silinerek atlatılamaz; anahtarlar özetlenerek saklanır (kullanıcı kodu vb. açık yazılmaz).
 */
final class RateLimit
{
    /**
     * Sayaç penceresi içinde $max'a ulaşıldıysa false döner; aksi halde (kaydederse) true.
     */
    public static function hit(string $key, int $max, int $window, bool $record = true): bool
    {
        if (Cache::golgede()) {
            return true; // otomatik güncelleme gölge denetimi: sayaç dosyası yazılmaz (yan etki yok)
        }
        $file = self::file($key);
        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return true; // Depolama yazılamıyorsa hizmeti kesme.
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh) ?: '[]';
        $now = time();
        $hits = array_values(array_filter((array) json_decode($raw, true), static fn ($t) => is_int($t) && $t > $now - $window));
        $ok = count($hits) < $max;
        if ($ok && $record) {
            $hits[] = $now;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($hits));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        @chmod($file, 0600);
        return $ok;
    }

    /**
     * İstemci anahtarı: IPv4 adresin kendisi, IPv6 /64 önek (adres döndürerek sınır aşılmasın). Anahtar dosya adına HMAC ile
     * özetlenerek girer; IP açık olarak hiçbir yere yazılmaz.
     */
    public static function istemci(string $ip): string
    {
        if (str_contains($ip, ':')) {
            $b = @inet_pton($ip);
            if ($b !== false && strlen($b) === 16) {
                return bin2hex(substr($b, 0, 8)) . '::/64';
            }
        }
        return $ip;
    }

    /** Yalnızca kontrol (kayıt yapmadan). */
    public static function allowed(string $key, int $max, int $window): bool
    {
        return self::hit($key, $max, $window, false);
    }

    private static function file(string $key): string
    {
        // Test koşusunda ayrı klasör (storage/cache/test; dev/test-db.php her koşuda boşaltır): testlerin sayaçları geliştirme
        // sunucusunu etkilemez, art arda test koşuları da birbirinin sınırına takılmaz.
        $dir = STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '/cache');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/rl_' . hash_hmac('sha256', $key, (string) Config::get('app_key', 'x')) . '.json';
    }

    /** Eski sayaç dosyalarını temizler (ara sıra çağrılır). */
    public static function gc(int $olderThan = 86400): void
    {
        if (Cache::golgede() || random_int(1, 50) !== 1) {
            return;
        }
        foreach (glob(STORAGE_PATH . '/cache/rl_*.json') ?: [] as $f) {
            if (filemtime($f) < time() - $olderThan) {
                @unlink($f);
            }
        }
    }
}
