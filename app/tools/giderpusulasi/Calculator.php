<?php
declare(strict_types=1);

namespace App\Tools\Giderpusulasi;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Gider pusulası (VUK md. 234) ve müstahsil makbuzu (VUK md. 235) stopajı: GVK md. 94 ve 2009/14592 sayılı BKK oranları.
 *
 * - 94/13 esnaf muaflığından (GVK md. 9) yararlananlar: a) GVK 9/6 kapsamındaki emtia ve imal hizmeti %2, b) hurda mal %2,
 *   c) diğer mal %5, d) diğer hizmet (mal-hizmet ayrılamıyorsa da) %10.
 * - 94/11 çiftçilerden alınan zirai mahsul ve hizmetler (belge: müstahsil makbuzu): hayvan ve hayvansal ürün borsada tescilli %1,
 *   diğer %2; diğer zirai mahsul borsada tescilli %2, diğer %4; orman idaresine yönelik hizmetler %2, diğer zirai hizmetler %4.
 * - 94/2-a GVK 18 kapsamındaki serbest meslek (telif) ödemeleri %17.
 * Hesap kuruş düzeyinde:  brüt = girilen brüt | net / (1 − s) → kuruşa yuvarlanır; stopaj = brüt × s → kuruşa; net = brüt − stopaj.
 * Gider pusulasının satıcıya verilen nüshası damga vergisinden istisnadır (488 s.K. (2) sayılı tablo IV-14); müstahsil makbuzunun müstahsile verilen nüshası IV-13.
 * Aynı hesap assets/js/tools/giderpusulasi.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır (ilk tanım app/tools/giderpusulasi/formul.json;
 * formüle türün uygulanacak oranı verilir, oran yoksa −1); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** anahtar => [etiket, dayanak, belge] */
    public const TURLER = [
        'esnaf_hizmet' => ['Esnaf muafı – hizmet alımı (ör. tamir, taşıma, hamaliye)', 'GVK 94/13-d', 'gider'],
        'esnaf_mal' => ['Esnaf muafı – mal alımı', 'GVK 94/13-c', 'gider'],
        'esnaf_hurda' => ['Esnaf muafı – hurda mal alımı', 'GVK 94/13-b', 'gider'],
        'esnaf_9_6' => ['Esnaf muafı – evde üretilen emtia ve imal hizmeti (GVK 9/6)', 'GVK 94/13-a', 'gider'],
        'telif' => ['Telif ödemesi (GVK 18: yazar, çevirmen, besteci vb.)', 'GVK 94/2-a', 'gider'],
        'zirai_hayvan_borsa' => ['Çiftçi – hayvan ve hayvansal ürün, ticaret borsasında tescilli', 'GVK 94/11-a-i', 'mustahsil'],
        'zirai_hayvan' => ['Çiftçi – hayvan ve hayvansal ürün, borsa dışı', 'GVK 94/11-a-ii', 'mustahsil'],
        'zirai_urun_borsa' => ['Çiftçi – diğer zirai ürün, ticaret borsasında tescilli', 'GVK 94/11-b-i', 'mustahsil'],
        'zirai_urun' => ['Çiftçi – diğer zirai ürün, borsa dışı', 'GVK 94/11-b-ii', 'mustahsil'],
        'zirai_orman' => ['Çiftçi – orman idaresine yönelik ağaçlandırma, kesim, taşıma hizmeti', 'GVK 94/11-c-i', 'mustahsil'],
        'zirai_hizmet' => ['Çiftçi – diğer zirai hizmetler', 'GVK 94/11-c-ii', 'mustahsil'],
        'diger' => ['Diğer (oranı kendim gireceğim)', '', 'gider'],
    ];
    /** 2009/14592 sayılı BKK oranları (%) — Yıllık Parametreler'deki giderpusulasi_oranlar JSON'u ile değiştirilebilir. */
    public const VARSAYILAN_ORANLAR = [
        'esnaf_hizmet' => 10, 'esnaf_mal' => 5, 'esnaf_hurda' => 2, 'esnaf_9_6' => 2, 'telif' => 17,
        'zirai_hayvan_borsa' => 1, 'zirai_hayvan' => 2, 'zirai_urun_borsa' => 2, 'zirai_urun' => 4, 'zirai_orman' => 2, 'zirai_hizmet' => 4,
    ];
    public const YONLER = ['brut', 'net'];

    public const BICIM_HATA = 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).';
    public const TUR_HATA = 'Alım türünü seçin.';
    public const YON_HATA = 'Hesap yönü brüt veya net tutar olmalıdır.';
    public const TUTAR_HATA = 'Tutarı girin (0\'dan büyük olmalı).';
    public const ORAN_HATA = 'Stopaj oranı 0 veya daha büyük, 100\'den küçük olmalıdır.';
    public const ORAN_BOS_HATA = 'Stopaj oranını girin (zati eşya için 0).';

    public const HATA_ALAN = [
        'Tutarı ve oranı' => ['tutar', 'oran'],
        'Alım türünü' => ['tur'],
        'Hesap yönü' => ['yon'],
        'Tutarı girin' => ['tutar'],
        'Stopaj oranı' => ['oran'],
    ];

    /**
     * Parametre JSON'unu (ör. {"esnaf_hizmet":10,...}) varsayılanlarla birleştirir; geçersiz değerler yok sayılır.
     * @return array<string, float>
     */
    public static function oranlar(string $json): array
    {
        $out = array_map('floatval', self::VARSAYILAN_ORANLAR);
        $d = json_decode($json, true);
        if (is_array($d)) {
            foreach ($d as $k => $v) {
                if (isset($out[$k]) && is_numeric($v) && (float) $v >= 0 && (float) $v < 100) {
                    $out[$k] = (float) $v;
                }
            }
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $q tur, yon, tutar, oran
     * @param array<string, float> $oranlar
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $oranlar): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'tur' => $s('tur', 'esnaf_hizmet'),
            'yon' => $s('yon', 'brut'),
            'tutar' => $s('tutar'),
            'oran' => $s('oran', '20'),
        ];
        $girdi = $in['tutar'] !== '';
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $tutar = Num::parse($in['tutar']);
                if ($tutar !== null && !is_nan($tutar) && $in['tur'] === 'diger' && $in['oran'] === '') {
                    throw new \InvalidArgumentException(self::ORAN_BOS_HATA);
                }
                $oran =$in['tur'] === 'diger' ? Num::parse($in['oran']) : ($oranlar[$in['tur']] ?? 0.0);
                if ($tutar === null || is_nan($tutar) || $oran === null || is_nan($oran)) {
                    throw new \InvalidArgumentException(self::BICIM_HATA);
                }
                $sonuc = self::hesapla($in['tur'], $in['yon'], $tutar, $oranlar, $in['tur'] === 'diger' ? $oran : null);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * @param array<string, float> $oranlar
     * @param ?float $ozelOran 'diger' türünde kullanıcının girdiği oran
     * @return array{tur: string, oran: float, brut: float, stopaj: float, net: float, dayanak: string, belge: string}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, string $yon, float $tutar, array $oranlar, ?float $ozelOran = null): array
    {
        // Formül girdileri: oran yok ya da sonlu olmayan sayı → −1 (koddaki denetimle aynı hata metni ve sırası).
        $sn = static fn (?float $x): float => $x !== null && is_finite($x) ? $x : -1.0;
        $f = Arac::sayilar('giderpusulasi', ['tur' => $tur, 'yon' => $yon, 'tutar' => $sn($tutar),
            'oran' => $sn($tur === 'diger' ? $ozelOran : ($oranlar[$tur] ?? null))], ['brut', 'stopaj', 'net']);
        if ($f !== null) {
            $oran = $tur === 'diger' ? $ozelOran : $oranlar[$tur];
            return ['tur' => $tur, 'oran' => (float) $oran, 'brut' => $f['brut'], 'stopaj' => $f['stopaj'], 'net' => $f['net'],
                'dayanak' => self::TURLER[$tur][1], 'belge' => self::TURLER[$tur][2]];
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if (!in_array($yon, self::YONLER, true)) {
            throw new \InvalidArgumentException(self::YON_HATA);
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e11) {
            throw new \InvalidArgumentException(self::TUTAR_HATA);
        }
        $oran = $tur === 'diger' ? $ozelOran : ($oranlar[$tur] ?? null);
        if ($oran === null || !is_finite($oran) || $oran < 0 || $oran >= 100) {
            throw new \InvalidArgumentException(self::ORAN_HATA);
        }
        $s = $oran / 100;
        $x = $tutar * 100;
        $brut = self::rk($yon === 'brut' ? $x : $x / (1 - $s));
        $stopaj = self::rk($brut * $s);
        return [
            'tur' => $tur,
            'oran' => (float) $oran,
            'brut' => $brut / 100.0,
            'stopaj' => $stopaj / 100.0,
            'net' => ($brut - $stopaj) / 100.0,
            'dayanak' => self::TURLER[$tur][1],
            'belge' => self::TURLER[$tur][2],
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (JS: Math.floor(x + 0.5 + 1e-6)). */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
