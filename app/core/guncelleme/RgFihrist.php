<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Cache;

/**
 * Resmî Gazete günlük fihristi okuyucusu (RG kaynakları ortak: rg_gecikme_zammi, rg_tecil_faizi, rg_yeniden_degerleme, rg_izleme).
 *
 *  - Adres: https://www.resmigazete.gov.tr/eskiler/YYYY/AA/YYYYAAGG.htm — kodlama windows-1254, satır sonu CRLF (araştırma §3.1).
 *  - Fihristteki her <a> bağlantısı bir düzenlemedir: başlık (bağlantı metni, baştaki "––" atılır) + mutlak https adres.
 *    İlan bölümü (main.aspx / ilanlar) ve başlıksız bağlantılar (tam sayı PDF'i) atlanır. Bağlantılar yalnız aynı alana (https'e çevrilerek) izinlidir.
 *  - Geçmiş günler değişmez: önbellekte 8 gün tutulur; bugünün fihristi 1 saat. Böylece günlük cron'da RG'ye çoğunlukla tek istek gider
 *    ve dört RG kaynağı aynı fihristi paylaşır. Yayımlanmamış gün (404) boş sayılır ve önbelleğe alınmaz.
 *  - Mükerrer sayılar (…M1.htm) taranmaz (ana sayfadan bağlanır; her gün denemek boş istek demektir).
 *  - Süre bütçesi: kaynak isteği ≤ 10 sn kuralı için yeni ağ isteği yalnız bütçe dolmadıysa başlatılır; taranamayan günler bildirilir.
 */
final class RgFihrist
{
    public const ALAN = 'www.resmigazete.gov.tr';
    public const TABAN = 'https://www.resmigazete.gov.tr/eskiler/';
    public const GUN = 7;
    public const BUTCE_SN = 5.0;

    /** Testler: bugünün tarihi (Y-m-d) ve önbelleğin kapatılması. */
    public static ?string $bugun = null;
    public static bool $onbellek = true;

    /** @var array<string, array<int, array{baslik: string, url: string, tarih: string}>> istek içi önbellek */
    private static array $bellek = [];

    public static function bugun(): string
    {
        return self::$bugun ?? date('Y-m-d');
    }

    public static function url(string $ymd): string
    {
        $c = str_replace('-', '', $ymd);
        return self::TABAN . substr($c, 0, 4) . '/' . substr($c, 4, 2) . '/' . $c . '.htm';
    }

    public static function sifirla(): void
    {
        self::$bellek = [];
    }

    /**
     * Son $gun günün fihristi (bugünden geriye). Ağ hatası/bütçe aşımı olan günler 'eksik'te.
     * @return array{gunler: array<string, array<int, array{baslik: string, url: string, tarih: string}>>, eksik: string[], hata: string}
     */
    public static function sonGunler(Istemci $http, int $gun = self::GUN, float $butceSn = self::BUTCE_SN): array
    {
        $t0 = microtime(true);
        $bugun = new \DateTimeImmutable(self::bugun());
        $out = ['gunler' => [], 'eksik' => [], 'hata' => ''];
        for ($i = 0; $i < $gun; $i++) {
            $ymd = $bugun->modify('-' . $i . ' day')->format('Y-m-d');
            $hazir = self::hazirdaki($ymd);
            if ($hazir !== null) {
                $out['gunler'][$ymd] = $hazir;
                continue;
            }
            if (microtime(true) - $t0 > $butceSn) {
                $out['eksik'][] = $ymd;
                continue;
            }
            try {
                $out['gunler'][$ymd] = self::gun($http, $ymd);
            } catch (IstemciHatasi $e) {
                $out['eksik'][] = $ymd;
                $out['hata'] = $out['hata'] !== '' ? $out['hata'] : $e->getMessage();
            }
        }
        return $out;
    }

    /**
     * Tek günün fihristi (ağdan ya da önbellekten). Yayımlanmamış gün → [].
     * @return array<int, array{baslik: string, url: string, tarih: string}>
     */
    public static function gun(Istemci $http, string $ymd): array
    {
        $hazir = self::hazirdaki($ymd);
        if ($hazir !== null) {
            return $hazir;
        }
        try {
            $y = $http->get(self::url($ymd));
        } catch (IstemciHatasi $e) {
            if (str_contains($e->getMessage(), 'HTTP 404')) {
                return [];
            }
            throw $e;
        }
        $liste = self::coz($y->govde, $ymd);
        self::$bellek[$ymd] = $liste;
        if (self::$onbellek) {
            Cache::set(self::anahtar($ymd), $liste, $ymd < self::bugun() ? 8 * 86400 : 3600);
        }
        return $liste;
    }

    /** Fihrist dışındaki bir RG metni (.htm) — UTF-8 düz metin olarak. */
    public static function metin(Istemci $http, string $url): string
    {
        if (self::guvenliUrl($url) === null) {
            throw new IstemciHatasi('Resmî Gazete dışı bağlantı reddedildi.');
        }
        return self::duzMetin(self::utf8($http->get($url)->govde));
    }

    /**
     * Fihrist HTML'ini düzenleme listesine çevirir — ağsız test edilebilir.
     * @return array<int, array{baslik: string, url: string, tarih: string}>
     */
    public static function coz(string $ham, string $ymd): array
    {
        $html = self::utf8($ham);
        if (!preg_match_all('#<a\s[^>]*?href\s*=\s*(["\'])([^"\']+)\1[^>]*>(.*?)</a>#siu', $html, $m, PREG_SET_ORDER)) {
            return [];
        }
        $taban = self::TABAN . substr($ymd, 0, 4) . '/' . substr($ymd, 5, 2) . '/';
        $out = [];
        $gorulen = [];
        foreach ($m as $a) {
            $href = html_entity_decode(trim($a[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (stripos($href, 'main.aspx') !== false || stripos($href, '/ilanlar/') !== false) {
                continue;
            }
            $baslik = self::duzMetin($a[3]);
            $baslik = trim((string) preg_replace('/^[\s\x{2013}\x{2014}\-–—]+/u', '', $baslik));
            if (mb_strlen($baslik) < 8) {
                continue;
            }
            $url = preg_match('#^[a-z][a-z0-9+.-]*:#i', $href) ? $href : $taban . ltrim($href, './');
            $url = self::guvenliUrl($url);
            if ($url === null || isset($gorulen[$url])) {
                continue;
            }
            $gorulen[$url] = true;
            $out[] = ['baslik' => mb_substr($baslik, 0, 600), 'url' => $url, 'tarih' => $ymd];
        }
        return $out;
    }

    /** windows-1254 (ya da UTF-8 bildiren) gövdeyi UTF-8'e çevirir. */
    public static function utf8(string $s): string
    {
        $utf = preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*utf-?8/i', substr($s, 0, 4000)) === 1 && mb_check_encoding($s, 'UTF-8');
        if ($utf) {
            return $s;
        }
        $c = function_exists('iconv') ? @iconv('windows-1254', 'UTF-8//IGNORE', $s) : false;
        return is_string($c) && $c !== '' ? $c : (string) mb_convert_encoding($s, 'UTF-8', 'Windows-1254');
    }

    /** HTML parçasını tek satırlık düz metne çevirir (style/script/xml/yorumlar atılır). */
    public static function duzMetin(string $html): string
    {
        $s = (string) preg_replace('#<(style|script|xml|head)\b[^>]*>.*?</\1>#siu', ' ', $html);
        $s = (string) preg_replace('#<!--.*?-->#su', ' ', $s);
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
    }

    /** Yalnız RG alanına https bağlantı (http → https). Değilse null. */
    public static function guvenliUrl(string $url): ?string
    {
        $p = parse_url($url);
        if (!is_array($p) || !isset($p['host']) || strtolower($p['host']) !== self::ALAN || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)
            || isset($p['user']) || isset($p['port'])) {
            return null;
        }
        $yol = (string) ($p['path'] ?? '/');
        if (!preg_match('#^/[A-Za-z0-9/_.\-]*$#', $yol) || str_contains($yol, '..')) {
            return null;
        }
        return 'https://' . self::ALAN . $yol;
    }

    /** @return array<int, array{baslik: string, url: string, tarih: string}>|null */
    private static function hazirdaki(string $ymd): ?array
    {
        if (isset(self::$bellek[$ymd])) {
            return self::$bellek[$ymd];
        }
        if (!self::$onbellek) {
            return null;
        }
        $v = Cache::get(self::anahtar($ymd));
        return is_array($v) ? (self::$bellek[$ymd] = $v) : null;
    }

    private static function anahtar(string $ymd): string
    {
        return 'og_rg_fihrist_' . str_replace('-', '', $ymd);
    }
}
