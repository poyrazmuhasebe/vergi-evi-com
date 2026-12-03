<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;

/**
 * YARDIMCI (Kaynak değildir; KaynakKaydi atlar) — TÜİK Veri Portalı haber bülteni JSON'u için ortak okuma/ayrıştırma.
 * Uçlar (TuikKiraArtis ile aynı; X-Requested-With başlığı zorunlu): GET /api/tr/press (liste), GET /api/tr/press/{id} (bülten).
 * Bülten nesnesi: title, period ("Ekim 2026"), date ("2026-11-03T10:00:00"), content (HTML; ilk <table> değişim oranları),
 * previousPresses ([{title, period, url: "/tr/press/{id}"}, …] — eski bültenler).
 * Sayılar yalnız "12,34" biçiminde kabul edilir; okunamayan değer null döner (uydurma yok).
 */
final class TuikBulten
{
    public const LISTE_URL = 'https://veriportali.tuik.gov.tr/api/tr/press';
    public const BULTEN_URL = 'https://veriportali.tuik.gov.tr/api/tr/press/';
    public const TUFE = 'Tüketici Fiyat Endeksi';
    public const YIUFE = 'Yurt İçi Üretici Fiyat Endeksi';
    public const BASLIK = ['X-Requested-With' => 'XMLHttpRequest'];
    public const AYLAR = ['ocak' => 1, 'şubat' => 2, 'mart' => 3, 'nisan' => 4, 'mayıs' => 5, 'haziran' => 6, 'temmuz' => 7,
        'ağustos' => 8, 'eylül' => 9, 'ekim' => 10, 'kasım' => 11, 'aralık' => 12];

    /** Satır etiketleri (bülten tablosu, küçük harf). */
    public const AYLIK = 'bir önceki aya göre değişim oranı';
    public const ARALIK = 'bir önceki yılın aralık ayına göre değişim oranı';
    public const YILLIK = 'bir önceki yılın aynı ayına göre değişim oranı';
    public const ORTALAMA = 'on iki aylık ortalamalara göre değişim oranı';

    /** @return array<int, array<string, mixed>> liste yanıtının data dizisi */
    public static function liste(Istemci $http): array
    {
        $l = Istemci::json($http->get(self::LISTE_URL, self::BASLIK))['data'] ?? null;
        if (!is_array($l)) {
            throw new IstemciHatasi('TÜİK bülten listesi beklenen biçimde değil.');
        }
        return $l;
    }

    /** Listede başlığı tam $baslik olan ilk (en güncel) bültenin id'si. */
    public static function sonId(array $liste, string $baslik): ?string
    {
        foreach ($liste as $b) {
            if (is_array($b) && trim((string) ($b['title'] ?? '')) === $baslik && preg_match('/^\d{1,9}$/', (string) ($b['id'] ?? ''))) {
                return (string) $b['id'];
            }
        }
        return null;
    }

    /** @return array<string, mixed> bülten (data nesnesi) */
    public static function bulten(Istemci $http, string $id): array
    {
        if (!preg_match('/^\d{1,9}$/', $id)) {
            throw new IstemciHatasi('Geçersiz TÜİK bülten numarası.');
        }
        $b = Istemci::json($http->get(self::BULTEN_URL . $id, self::BASLIK))['data'] ?? null;
        if (!is_array($b)) {
            throw new IstemciHatasi('TÜİK bülten yanıtı beklenen biçimde değil.');
        }
        return $b;
    }

    /** Liste + en güncel bülten (2 istek). Bulunamazsa null. */
    public static function sonBulten(Istemci $http, string $baslik, ?array $liste = null): ?array
    {
        $id = self::sonId($liste ?? self::liste($http), $baslik);
        return $id === null ? null : self::bulten($http, $id);
    }

    /** Bültenin "YYYY-AA" dönemi; başlık $baslik değilse ya da okunamazsa null. */
    public static function ay(array $b, string $baslik): ?string
    {
        return trim((string) ($b['title'] ?? '')) === $baslik ? self::donemAy((string) ($b['period'] ?? '')) : null;
    }

    /** Yayım tarihi "YYYY-AA-GG" ya da null. */
    public static function tarih(array $b): ?string
    {
        return preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) ($b['date'] ?? ''), $m) ? $m[1] : null;
    }

    /** "Ekim 2026" → "2026-10" */
    public static function donemAy(string $donem): ?string
    {
        if (!preg_match('/^(\S+)\s+(\d{4})$/u', trim($donem), $m)) {
            return null;
        }
        $a = self::AYLAR[mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $m[1]), 'UTF-8')] ?? null;
        return $a === null ? null : sprintf('%04d-%02d', (int) $m[2], $a);
    }

    /** "2026-06" → "Haziran 2026" */
    public static function ayAdi(string $ay): string
    {
        $adlar = array_flip(self::AYLAR);
        $n = (int) substr($ay, 5, 2);
        return isset($adlar[$n]) ? mb_convert_case($adlar[$n], MB_CASE_TITLE, 'UTF-8') . ' ' . substr($ay, 0, 4) : $ay;
    }

    /** previousPresses içinde dönemi $ay ("YYYY-AA") olan bültenin id'si. */
    public static function oncekiId(array $b, string $baslik, string $ay): ?string
    {
        foreach ((array) ($b['previousPresses'] ?? []) as $p) {
            if (is_array($p) && trim((string) ($p['title'] ?? '')) === $baslik && self::donemAy((string) ($p['period'] ?? '')) === $ay
                && preg_match('#^/tr/press/(\d{1,9})$#', (string) ($p['url'] ?? ''), $m)) {
                return $m[1];
            }
        }
        return null;
    }

    /**
     * İlk tablonun dönem sütunu (sütun başlığı bülten dönemi olmalı): küçük harf etiket => değer.
     * @return array<string, float|null>|null
     */
    public static function tablo(array $b): ?array
    {
        $html = (string) ($b['content'] ?? '');
        $donem = trim((string) ($b['period'] ?? ''));
        if ($donem === '' || !preg_match('#<table[^>]*>(.*?)</table>#su', $html, $t)) {
            return null;
        }
        preg_match_all('#<th[^>]*>(.*?)</th>#su', $t[1], $th);
        $basliklar = array_values(array_filter(array_map([self::class, 'metin'], $th[1]), static fn ($s) => $s !== ''));
        if (($basliklar[0] ?? '') !== $donem || !preg_match_all('#<tr[^>]*>(.*?)</tr>#su', $t[1], $tr)) {
            return null;
        }
        $out = [];
        foreach ($tr[1] as $satir) {
            preg_match_all('#<td[^>]*>(.*?)</td>#su', $satir, $td);
            $h = array_map([self::class, 'metin'], $td[1]);
            if (count($h) >= 2 && $h[0] !== '') {
                $out[mb_strtolower($h[0], 'UTF-8')] = self::sayi($h[1]);
            }
        }
        return $out;
    }

    /**
     * Özet cümlesinden ilk "… <ifade> %X artış|azalış" değeri (ilk eşleşme = ana endeks; özel kapsamlı göstergeler sonra gelir).
     * $ifade: ör. "bir önceki yılın Aralık ayına göre".
     */
    public static function cumle(array $b, string $ifade): ?float
    {
        $metin = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) ($b['content'] ?? '')))) ?? '';
        return preg_match('/' . preg_quote($ifade, '/') . ' %\s?(-?\d{1,3},\d{1,2}) (artış|azalış)/u', $metin, $m)
            ? (($m[2] === 'azalış' ? -1 : 1) * abs((float) self::sayi($m[1]))) : null;
    }

    public static function sayi(string $s): ?float
    {
        $s = trim($s);
        return preg_match('/^-?\d{1,3},\d{1,4}$/', $s) ? (float) str_replace(',', '.', $s) : null;
    }

    private static function metin(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
