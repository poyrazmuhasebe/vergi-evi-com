<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\RateLimit;

/**
 * Çerezsiz günlük ziyaretçi kimliği (ziyaretçi v2, Z2 dalga 1; docs/denetim/ziyaretci-v2-analiz.md §2.2, §4):
 *   özet = HMAC-SHA256(günlük tuz, IP-anahtarı | UA-ailesi | birincil dil) ilk 16 onaltılık hane.
 *  - IP-anahtarı: IPv4 tam adres, IPv6 /64 önek (RateLimit::istemci ile aynı; gizlilik uzantılı IPv6 gün içinde değişince kişi bölünmez).
 *  - UA-ailesi: tarayıcı + ANA sürüm | işletim sistemi | cihaz türü (küçük sürüm farkı kimliği bölmez); bilinen bot → "bot:<ad>".
 *  - Birincil dil: Accept-Language'in yalnız ilk etiketinin dil kısmı ("tr-TR,tr;q=0.9,en;q=0.8" → "tr"). Aynı IP + aynı tarayıcıdaki
 *    farklı dilde iki kişiyi ayırır; tam dil listesi kimliğe girmez (liste değişince kişi bölünmesin) ve saklanmaz.
 * Tuz gün bitince imha edilir (Kayit::tuz, Depo::tuzTemizle): özet ertesi gün değişir ve IP'ye geri çevrilemez.
 */
final class Kimlik
{
    /** Tarayıcı ana sürümünü yakalayan desenler (Cozumleyici::tarayici adlarıyla). */
    private const SURUM = [
        'Edge' => 'Edg(?:e|A|iOS)?/(\d+)', 'Opera' => 'OPR/(\d+)', 'Yandex Browser' => 'YaBrowser/(\d+)', 'Samsung Internet' => 'SamsungBrowser/(\d+)',
        'UC Browser' => 'UCBrowser/(\d+)', 'Vivaldi' => 'Vivaldi/(\d+)', 'Firefox' => '(?:Firefox|FxiOS)/(\d+)', 'Chrome' => '(?:Chrome|CriOS)/(\d+)',
        'Safari' => 'Version/(\d+)', 'Internet Explorer' => '(?:MSIE |rv:)(\d+)',
    ];

    /** IP-anahtarı: IPv4 tam, IPv6 /64 önek. */
    public static function ipAnahtari(string $ip): string
    {
        return RateLimit::istemci($ip);
    }

    /** Tarayıcının ana sürümü (bilinmiyorsa 0). */
    public static function surum(string $ua, ?string $tarayici = null): int
    {
        $tarayici ??= Cozumleyici::tarayici($ua);
        $d = self::SURUM[$tarayici] ?? null;
        return $d !== null && preg_match('#' . $d . '#', $ua, $m) ? (int) $m[1] : 0;
    }

    /** UA-ailesi: "Chrome 131|Windows|masaustu"; bilinen bot "bot:Googlebot"; UA yoksa "". En çok 60 karakter. */
    public static function aile(string $ua): string
    {
        $ua = trim($ua);
        if ($ua === '') {
            return '';
        }
        $bot = Cozumleyici::bot($ua);
        if ($bot !== '') {
            return mb_substr('bot:' . $bot, 0, 60);
        }
        $t = Cozumleyici::tarayici($ua);
        $s = self::surum($ua, $t);
        return mb_substr($t . ($s > 0 ? ' ' . $s : '') . '|' . Cozumleyici::os($ua) . '|' . Cozumleyici::cihaz($ua), 0, 60);
    }

    /** Accept-Language → birincil dil etiketi (2-3 küçük harf) ya da "". */
    public static function dil(string $acceptLanguage): string
    {
        return preg_match('/^\s*([a-zA-Z]{2,3})(?![a-zA-Z])/', $acceptLanguage, $m) ? strtolower($m[1]) : '';
    }

    /** Günlük özet (16 onaltılık hane). */
    public static function ozet(string $ip, string $ua, string $dil, string $tuz): string
    {
        return substr(hash_hmac('sha256', self::ipAnahtari($ip) . '|' . self::aile($ua) . '|' . $dil, $tuz), 0, 16);
    }

    /**
     * Maskeli IP (saklama: tam IP Depo::IP_TAM_GUN gün sonra): IPv4 son oktet 0 (203.0.113.7 → 203.0.113.0), IPv6 /48 önek
     * (2001:db8:1:2::5 → 2001:db8:1::), IPv4 eşlemeli IPv6 IPv4 gibi. Geçersiz → "".
     */
    public static function maskeIp(string $ip): string
    {
        $b = @inet_pton($ip);
        if ($b === false) {
            return '';
        }
        if (strlen($b) === 16 && str_starts_with($b, str_repeat("\0", 10) . "\xff\xff")) {
            $b = substr($b, 12);
        }
        if (strlen($b) === 4) {
            return (string) inet_ntop(substr($b, 0, 3) . "\0");
        }
        return (string) inet_ntop(substr($b, 0, 6) . str_repeat("\0", 10));
    }
}
