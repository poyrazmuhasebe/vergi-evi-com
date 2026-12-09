<?php
declare(strict_types=1);

namespace App\Core\Hava;

/**
 * Open-Meteo anlık hava kodu (https://open-meteo.com; anahtar gerekmez; veri lisansı CC BY 4.0, atıf gerekir).
 * Tek GET isteği, kısa zaman aşımı, yanıt boyutu sınırlı. İstekte sitenin adı, alan adı ya da iletişim bilgisi yok:
 * kullanıcı aracısı genel bir ad, sorguda yalnız koordinat.
 */
final class OpenMeteo implements Saglayici
{
    /** İstanbul (Fatih) koordinatı; gün doğumu/batımı hesabıyla aynı nokta. */
    public const ENLEM = 41.01;
    public const BOYLAM = 28.98;
    private const ADRES = 'https://api.open-meteo.com/v1/forecast?latitude=41.01&longitude=28.98&current=weather_code&timezone=Europe%2FIstanbul';
    /** Sayfa yanıtı gönderildikten sonra çalışsa da PHP işçisini uzun tutmasın. */
    private const ZAMAN_ASIMI = 3;
    private const AZAMI_BOYUT = 16384;

    public function kod(): ?int
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $govde = '';
        $ch = curl_init(self::ADRES);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_CONNECTTIMEOUT => self::ZAMAN_ASIMI,
            CURLOPT_TIMEOUT => self::ZAMAN_ASIMI,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'hava-istemcisi/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($c, string $parca) use (&$govde): int {
                if (strlen($govde) + strlen($parca) > self::AZAMI_BOYUT) {
                    return 0; // aktarımı keser
                }
                $govde .= $parca;
                return strlen($parca);
            },
        ]);
        $tamam = curl_exec($ch) !== false;
        $durum = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $tamam && $durum === 200 ? self::coz($govde) : null;
    }

    /** Yanıt gövdesinden current.weather_code; beklenmeyen biçimde null. */
    public static function coz(string $json): ?int
    {
        $d = json_decode($json, true);
        $k = is_array($d) && is_array($d['current'] ?? null) ? ($d['current']['weather_code'] ?? null) : null;
        if (is_float($k) && floor($k) === $k) {
            $k = (int) $k;
        }
        return is_int($k) && $k >= 0 && $k <= 99 ? $k : null;
    }
}
