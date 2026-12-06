<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Logger;

/**
 * Güncelleme notları — TEK giriş noktası (OG v2 §4; K2: bildirim yalnız panelde). Hat (Yonetici) insanın okuması gereken her şeyi
 * buradan geçirir: karantina, onaya düşen otomatik aday, gölge başarısızlığı/alarmı, otomatik uygulama, metin tutarlılığı.
 *
 * Not süreç belleğinde de toplanır (Notlar::bellek(); app/cli/guncelle.php günlüğe basar). Dalga 2 (İP-3): kalıcı hedef varsayılan
 * olarak NotDeposu'dur (guncelleme_not tablosu, migration 0081 + storage/logs/guncelleme-notlari.log); Notlar::hedef() başka hedef
 * takar, Notlar::hedef(null) kalıcı yazımı kapatır. Başlık kodun kalıbıdır; kontrol karakterleri temizlenir ve kısaltılır (günlük
 * enjeksiyonu yok).
 */
final class Notlar
{
    public const BILGI = 'bilgi';
    public const UYARI = 'uyari';
    public const ALARM = 'alarm';
    public const ONEMLER = [self::BILGI, self::UYARI, self::ALARM];

    private static ?NotHedefi $hedef = null;
    /** hedef() çağrıldı mı (çağrılmadıysa varsayılan NotDeposu kullanılır) */
    private static bool $hedefSecildi = false;
    /** @var array<int, array<string, mixed>> */
    private static array $bellek = [];
    private const BELLEK_SINIRI = 500;

    /** Kalıcı hedefi takar ya da çıkarır (null: yalnız süreç belleği). */
    public static function hedef(?NotHedefi $h): void
    {
        self::$hedef = $h;
        self::$hedefSecildi = true;
    }

    /** Varsayılan hedefe (NotDeposu) döner. */
    public static function varsayilanHedef(): void
    {
        self::$hedef = null;
        self::$hedefSecildi = false;
    }

    /**
     * @param string $tur karantina | onay_bekliyor | golge_hatasi | golge_yapilamadi | uygulandi | metin_tutarsiz | …
     * @param array<string, mixed> $ayrinti yapılandırılmış alanlar (param, eski, yeni, kategori, araçlar…)
     * @param ?string $kosu koşu günü (Y-m-d, İstanbul; null → bugün)
     */
    public static function ekle(string $onem, string $tur, string $baslik, array $ayrinti = [], ?string $kod = null, ?int $gecmisId = null, ?string $kosu = null): void
    {
        if (!in_array($onem, self::ONEMLER, true)) {
            $onem = self::UYARI;
        }
        $not = [
            'onem' => $onem,
            'tur' => mb_substr((string) preg_replace('/[^a-z0-9_]/', '', $tur), 0, 30),
            'kod' => $kod !== null ? mb_substr((string) preg_replace('/[^a-z0-9_]/', '', $kod), 0, 60) : null,
            'gecmis_id' => $gecmisId,
            'baslik' => self::temizle($baslik, 200),
            'ayrinti' => $ayrinti,
            'zaman' => date('Y-m-d H:i:s'),
        ];
        if ($kosu !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $kosu)) {
            $not['kosu'] = $kosu;
        }
        if (count(self::$bellek) < self::BELLEK_SINIRI) {
            self::$bellek[] = $not;
        }
        $hedef = self::$hedefSecildi ? self::$hedef : new NotDeposu();
        if ($hedef !== null) {
            try {
                $hedef->yaz($not);
            } catch (\Throwable $e) {
                // Not yazılamaması güncellemeyi durdurmaz; iz hata günlüğünde
                Logger::error('Güncelleme notu yazılamadı: ' . $e->getMessage());
            }
        }
    }

    /** @return array<int, array<string, mixed>> bu süreçte eklenen notlar (eskiden yeniye) */
    public static function bellek(): array
    {
        return self::$bellek;
    }

    public static function bellekSifirla(): void
    {
        self::$bellek = [];
    }

    /** Tek satır düz metin: kontrol karakterleri (satır sonu, ANSI kaçışı dahil) boşluğa, uzunluk sınırlı. */
    public static function temizle(string $s, int $sinir): string
    {
        if (!mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
        }
        $s = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s);
        return mb_substr(trim((string) preg_replace('/\s{2,}/u', ' ', $s)), 0, $sinir);
    }
}
