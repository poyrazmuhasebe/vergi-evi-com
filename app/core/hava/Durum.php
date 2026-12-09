<?php
declare(strict_types=1);

namespace App\Core\Hava;

use App\Core\Cache;
use App\Core\Config;
use App\Core\Logger;

/**
 * İstanbul'un son bilinen hava durumu (arka plan için) ve tembel yenileme.
 *
 * Saklama: storage/hava/istanbul.json {kod, alindi, denendi}. Ayarlar tablosu yerine dosya: değer saatte bir değişir; settings'e
 * yazmak her seferinde ayar önbelleğini boşaltır ve panelde ayarı "değiştirildi" gösterirdi. storage/cache dışında durduğundan
 * önbellek temizliği (yayın, panel kaydı) son iyi durumu silmez. Yazım atomik (geçici dosya + rename).
 *
 * Yenileme (cron yok): sayfa çizilirken son deneme 1 saatten eskiyse, yanıt istemciye gönderildikten SONRA (fastcgi_finish_request /
 * litespeed_finish_request) tek istek atılır. Dosya kilidiyle aynı anda tek işçi; başarısızlıkta son iyi kod korunur ve deneme anı
 * yazılır (bir sonraki deneme de en erken 1 saat sonra). Veri yoksa ya da 6 saatten eskiyse "notr" görünüm.
 *
 * Sıklık sınırı durum dosyasının yazılmasına bağlı kalmaz: deneme anı istekten ÖNCE kilit dosyasının içine de yazılır. Klasör ya da
 * dosya yazılamazsa istek hiç atılmaz; dosya yazımı yine de başarısız olursa (disk dolu, kota, rename izni) kilitteki an bir sonraki
 * denemeyi 1 saat geciktirir. Aksi hâlde her sayfa isteğinden sonra sağlayıcıya yeniden gidilir ve ücretsiz kota tükenir.
 */
final class Durum
{
    public const KATEGORILER = ['acik', 'parcali', 'kapali', 'sis', 'yagmur', 'kar', 'firtina'];
    public const YENILEME = 3600;
    public const BAYAT = 6 * 3600;

    private static bool $planlandi = false;

    /** WMO hava kodu → arka plan kategorisi. Tanımsız kod (ör. 4–44 arası) "notr". */
    public static function kategori(?int $kod): string
    {
        return match (true) {
            $kod === null => 'notr',
            $kod <= 1 => 'acik',
            $kod === 2 => 'parcali',
            $kod === 3 => 'kapali',
            $kod === 45, $kod === 48 => 'sis',
            ($kod >= 51 && $kod <= 67) || ($kod >= 80 && $kod <= 82) => 'yagmur',
            ($kod >= 71 && $kod <= 77) || $kod === 85 || $kod === 86 => 'kar',
            $kod >= 95 && $kod <= 99 => 'firtina',
            default => 'notr',
        };
    }

    /** Gündüz/gece, sağlayıcının is_day alanına değil yerel hesaba göre: geçişler sayfa açıldığı anda doğru olsun. */
    public static function vakit(int $simdi): string
    {
        $g = date_sun_info($simdi, OpenMeteo::ENLEM, OpenMeteo::BOYLAM);
        $dogus = is_int($g['sunrise'] ?? null) ? $g['sunrise'] : null;
        $batis = is_int($g['sunset'] ?? null) ? $g['sunset'] : null;
        return $dogus !== null && $batis !== null && $simdi >= $dogus && $simdi < $batis ? 'gunduz' : 'gece';
    }

    public static function dosya(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() . '/hava' : '/hava') . '/istanbul.json';
    }

    /** @return array{kod: ?int, alindi: int, denendi: int} Dosya yoksa ya da bozuksa sıfır değerler. */
    public static function oku(): array
    {
        $f = self::dosya();
        $raw = is_file($f) ? @file_get_contents($f, false, null, 0, 4096) : false;
        $d = is_string($raw) ? json_decode($raw, true) : null;
        $kod = is_array($d) && is_int($d['kod'] ?? null) && $d['kod'] >= 0 && $d['kod'] <= 99 ? $d['kod'] : null;
        return ['kod' => $kod,
            'alindi' => $kod !== null && is_int($d['alindi'] ?? null) ? $d['alindi'] : 0,
            'denendi' => is_array($d) && is_int($d['denendi'] ?? null) ? $d['denendi'] : 0];
    }

    /** Sayfada gösterilecek kategori: son iyi veri 6 saatten eskiyse ya da hiç yoksa "notr". */
    public static function hava(int $simdi): string
    {
        $d = self::oku();
        return $d['kod'] === null || $d['alindi'] < $simdi - self::BAYAT ? 'notr' : self::kategori($d['kod']);
    }

    public static function yenilemeGerekli(int $simdi): bool
    {
        $sinir = $simdi - self::YENILEME;
        if (self::oku()['denendi'] > $sinir || !self::yazilabilir()) {
            return false;
        }
        $f = self::kilitDosyasi();
        $k = is_file($f) ? @file_get_contents($f, false, null, 0, 32) : false;
        return self::kilitZamani(is_string($k) ? $k : '') <= $sinir;
    }

    /** Klasör yoksa oluşturulabileceği varsayılır (yenile mkdir'i dener); varsa klasör ve var olan dosya yazılabilir olmalı. */
    private static function yazilabilir(): bool
    {
        $f = self::dosya();
        $dir = dirname($f);
        if (!is_dir($dir)) {
            return true;
        }
        return is_writable($dir) && (!file_exists($f) || is_writable($f));
    }

    private static function kilitDosyasi(): string
    {
        return dirname(self::dosya()) . '/.kilit';
    }

    /** Kilit dosyasındaki son deneme anı (boş ya da bozuksa 0). */
    private static function kilitZamani(string $icerik): int
    {
        $icerik = trim($icerik);
        return $icerik !== '' && ctype_digit($icerik) ? (int) $icerik : 0;
    }

    /**
     * Kilit alınabilirse ve hâlâ gerekliyse sağlayıcıya bir kez sorar. Sonuç: true başarı, false başarısız deneme,
     * null hiç denenmedi (kilit başka işçide ya da yenileme gerekmiyor).
     */
    public static function yenile(Saglayici $s, int $simdi): ?bool
    {
        if (Cache::golgede()) {
            return null;
        }
        $f = self::dosya();
        $dir = dirname($f);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        if (!self::yazilabilir()) {
            return null;
        }
        $k = @fopen(self::kilitDosyasi(), 'c+');
        if ($k === false) {
            return null;
        }
        try {
            if (!flock($k, LOCK_EX | LOCK_NB)) {
                return null;
            }
            $eski = self::oku(); // kilidi bekleyen başka işçi az önce yenilemiş olabilir
            $son = max($eski['denendi'], self::kilitZamani((string) stream_get_contents($k, 32, 0)));
            if ($son > $simdi - self::YENILEME) {
                return null;
            }
            // Deneme anı istekten önce kaydedilir; kaydedilemezse istek atılmaz (sıklığı sınırlayacak iz kalmazdı). Sabit genişlik:
            // aynı baytların üzerine yazılır, dosya büyümez ve dolu diskte de yeni blok istemez.
            $an = sprintf('%020d', max(0, $simdi));
            if (!rewind($k) || fwrite($k, $an) !== strlen($an) || !fflush($k)) {
                return null;
            }
            $kod = $s->kod();
            $yeni = $kod !== null ? ['kod' => $kod, 'alindi' => $simdi, 'denendi' => $simdi]
                : ['kod' => $eski['kod'], 'alindi' => $eski['alindi'], 'denendi' => $simdi];
            if (!self::yaz($f, $yeni)) {
                Logger::error('Hava durumu dosyası yazılamadı; bir sonraki deneme en erken bir saat sonra.', ['dosya' => basename($f)]);
            }
            return $kod !== null;
        } finally {
            flock($k, LOCK_UN);
            fclose($k);
        }
    }

    /**
     * Yenileme gerekiyorsa yanıttan sonra çalışacak işi bir kez planlar. Sayfa yanıtına gecikme eklemez: yanıtı erken bitiren işlev
     * (PHP-FPM, LiteSpeed) yoksa yenilemez. İstisna PHP'nin yerleşik geliştirme sunucusu: orada saatte bir istek ≤3 sn uzayabilir.
     */
    public static function gerekirsePlanla(int $simdi): void
    {
        if (self::$planlandi || Config::isTest() || !self::yenilemeGerekli($simdi)) {
            return;
        }
        $bitir = function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request'
            : (function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : null);
        if ($bitir === null && PHP_SAPI !== 'cli-server') {
            return;
        }
        self::$planlandi = true;
        register_shutdown_function(static function () use ($bitir): void {
            try {
                if ($bitir !== null) {
                    $bitir();
                }
                self::yenile(new OpenMeteo(), time());
            } catch (\Throwable) {
                // arka plan yenilemesi sayfayı ve günlüğü asla bozmaz; son iyi durum korunur
            }
        });
    }

    /** @param array{kod: ?int, alindi: int, denendi: int} $d */
    private static function yaz(string $f, array $d): bool
    {
        $json = (string) json_encode($d);
        $tmp = $f . '.' . getmypid() . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $json) !== strlen($json) || !@rename($tmp, $f)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }
}
