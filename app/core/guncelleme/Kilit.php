<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Dosya kilidi (flock) — çift çalışmayı engeller: cron koşusu ('guncelleme-cron') ve uygulama ('guncelleme-uygula').
 * Süreç ölürse işletim sistemi kilidi kendiliğinden bırakır (bayat kilit sorunu yok). Dosya: storage/cache/<ad>[-kanal].lock.
 */
final class Kilit
{
    /** @var resource|null */
    private $fp;

    /** @param resource $fp */
    private function __construct($fp)
    {
        $this->fp = $fp;
    }

    /** Son al() çağrısı neden başarısız oldu: 'mesgul' (başka süreç tutuyor), 'yazilamiyor' (dosya açılamadı) ya da null. */
    private static ?string $sonNeden = null;

    public const YAZILAMIYOR_MESAJI = 'Kilit dosyası yazılamıyor — sahibini/iznini düzeltin';

    /** Kilidi alır; $bekleSn kadar dener. Alınamazsa null (nedeni: sonNeden()). Yeni dosya 0664 izniyle oluşturulur. */
    public static function al(string $ad, float $bekleSn = 0.0): ?self
    {
        self::$sonNeden = null;
        $yol = self::yol($ad);
        $dir = dirname($yol);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $yeni = !is_file($yol);
        $fp = @fopen($yol, 'c');
        if ($fp === false) {
            self::$sonNeden = 'yazilamiyor';
            return null;
        }
        if ($yeni) {
            @chmod($yol, 0664); // cron kullanıcısı ile web kullanıcısı aynı grupta ise ikisi de açabilsin
        }
        $son = microtime(true) + $bekleSn;
        do {
            if (flock($fp, LOCK_EX | LOCK_NB)) {
                return new self($fp);
            }
            usleep(100000);
        } while (microtime(true) < $son);
        fclose($fp);
        self::$sonNeden = 'mesgul';
        return null;
    }

    public static function sonNeden(): ?string
    {
        return self::$sonNeden;
    }

    /** Kilit alınamadığında kullanıcıya gösterilecek mesaj (neden: sonNeden()). */
    public static function hataMesaji(string $ad): string
    {
        return self::$sonNeden === 'yazilamiyor'
            ? self::YAZILAMIYOR_MESAJI . ' (' . self::gorunenYol($ad) . ').'
            : 'Başka bir güncelleme sürüyor; biraz sonra yeniden deneyin.';
    }

    /** storage/cache/<ad>[-kanal].lock */
    public static function yol(string $ad): string
    {
        $kanal = preg_replace('/[^a-z0-9]/', '', (string) getenv('MUHASEBE_TEST_KANAL'));
        return STORAGE_PATH . '/cache/' . preg_replace('/[^a-z0-9_-]/', '', $ad) . ($kanal !== '' ? '-' . $kanal : '') . '.lock';
    }

    public static function gorunenYol(string $ad): string
    {
        return 'storage/cache/' . basename(self::yol($ad));
    }

    /**
     * Var olup bu süreçce yazılamayan kilit/günlük dosyaları (ör. root ile elle çalıştırılınca root'a ait kalmış). Panel uyarısı için.
     * Varsayılan: otomatik güncellemenin dosyaları; başka bir cron işi kendi kilit adlarını ve storage/logs altındaki günlüklerini verir.
     * @param string[] $adlar kilit adları
     * @param string[] $gunlukler storage/logs altındaki dosya adları
     * @return string[] görünen yollar
     */
    public static function sorunlar(array $adlar = ['guncelleme-cron', 'guncelleme-uygula'], array $gunlukler = ['guncelleme.log']): array
    {
        $out = [];
        foreach ($adlar as $ad) {
            $y = self::yol($ad);
            if (file_exists($y) && (!is_file($y) || !is_writable($y))) {
                $out[] = self::gorunenYol($ad);
            }
        }
        foreach ($gunlukler as $gd) {
            $g = STORAGE_PATH . '/logs/' . basename($gd);
            if (file_exists($g) && (!is_file($g) || !is_writable($g))) {
                $out[] = 'storage/logs/' . basename($gd);
            }
        }
        return $out;
    }

    public function birak(): void
    {
        if ($this->fp) {
            flock($this->fp, LOCK_UN);
            fclose($this->fp);
            $this->fp = null;
        }
    }

    public function __destruct()
    {
        $this->birak();
    }
}
