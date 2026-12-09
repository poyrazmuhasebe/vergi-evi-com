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
     * Koşullu sayım: pencere doluysa $kosul hiç çağrılmadan false; değilse $kosul() true dönerse sayılır ve true. Kota denetimi ve
     * kaydı tek kilit altında, tek dosya açılışıyla yapılır. Kota dolduktan sonra $kosul'un yan etkisi (ör. başka bir sayaç dosyası
     * açması) hiç gerçekleşmez.
     */
    public static function hitIf(string $key, int $max, int $window, callable $kosul): bool
    {
        if (Cache::golgede()) {
            return true;
        }
        $file = self::file($key);
        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return (bool) $kosul(); // Depolama yazılamıyorsa hizmeti kesme.
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh) ?: '[]';
        $now = time();
        $eski = (array) json_decode($raw, true);
        $hits = array_values(array_filter($eski, static fn ($t) => is_int($t) && $t > $now - $window));
        $ok = count($hits) < $max && (bool) $kosul();
        if ($ok) {
            $hits[] = $now;
        }
        if ($ok || count($hits) !== count($eski)) {
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($hits));
            fflush($fh);
        }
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

    /**
     * Yalnızca kontrol (kayıt yapmadan). Salt okur: sayaç dosyası yoksa oluşturulmaz, varsa yeniden yazılmaz. Böylece kota
     * denetimi tek başına diske dosya ekleyemez (her farklı anahtar yeni bir dosya demek olurdu).
     */
    public static function allowed(string $key, int $max, int $window): bool
    {
        if (Cache::golgede()) {
            return true;
        }
        $file = self::file($key);
        if (!is_file($file)) {
            return $max > 0;
        }
        $fh = @fopen($file, 'r');
        if ($fh === false) {
            return true;
        }
        flock($fh, LOCK_SH);
        $raw = stream_get_contents($fh) ?: '[]';
        flock($fh, LOCK_UN);
        fclose($fh);
        $now = time();
        return count(array_filter((array) json_decode($raw, true), static fn ($t) => is_int($t) && $t > $now - $window)) < $max;
    }

    /**
     * Sayaç klasörü. Test koşusunda ayrı klasör (storage/cache/test; dev/test-db.php her koşuda boşaltır): testlerin sayaçları
     * geliştirme sunucusunu etkilemez, art arda test koşuları da birbirinin sınırına takılmaz.
     */
    public static function klasor(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '/cache');
    }

    private static function file(string $key): string
    {
        $dir = self::klasor();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/rl_' . hash_hmac('sha256', $key, (string) Config::get('app_key', 'x')) . '.json';
    }

    /** İstek yolundaki temizliğin bir turda en çok bakacağı dosya sayısı ve süresi. */
    public const GC_DOSYA = 500;
    public const GC_SURE_SN = 0.02;

    /**
     * Eski sayaç dosyalarını temizler (isteklerin 1/50'sinde). Asıl temizlik günlük bakım işinde (app/cli/bakim.php) yapılır;
     * buradaki tur yalnız o iş hiç çalışmıyorsa birikmeyi yavaşlatan bir emniyettir. Bu yüzden sınırlıdır: klasör akışla okunur
     * (glob tüm listeyi belleğe alırdı), en çok GC_DOSYA girdiye ve GC_SURE_SN süreye bakılır. Klasörde yüz binlerce dosya
     * birikmiş olsa da tek bir isteğin gecikmesi bu sınırı aşmaz.
     */
    public static function gc(int $olderThan = 86400, bool $zorla = false): int
    {
        if (Cache::golgede() || (!$zorla && random_int(1, 50) !== 1)) {
            return 0;
        }
        $dir = self::klasor();
        $dh = @opendir($dir);
        if ($dh === false) {
            return 0;
        }
        $son = microtime(true) + self::GC_SURE_SN;
        $esik = time() - $olderThan;
        $bakilan = 0;
        $silinen = 0;
        $okunan = 0;
        while (($ad = readdir($dh)) !== false) {
            // Klasörde başka önbellek dosyaları da var: onlar da okuma sınırına sayılır
            if (++$okunan > self::GC_DOSYA * 4 || microtime(true) > $son) {
                break;
            }
            if (!str_starts_with($ad, 'rl_') || !str_ends_with($ad, '.json')) {
                continue;
            }
            if (++$bakilan > self::GC_DOSYA) {
                break;
            }
            $f = $dir . '/' . $ad;
            $m = @filemtime($f);
            if ($m !== false && $m < $esik && @unlink($f)) {
                $silinen++;
            }
        }
        closedir($dh);
        return $silinen;
    }
}
