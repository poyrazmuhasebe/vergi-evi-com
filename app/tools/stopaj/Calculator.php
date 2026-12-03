<?php
declare(strict_types=1);

namespace App\Tools\Stopaj;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Genel gelir vergisi stopajı (GVK md. 94): ödeme türüne göre brüt, stopaj, net ve (SMM / kira için) KDV.
 *
 * Oranlar (2009/14592 sayılı BKK ve sonraki Cumhurbaşkanı Kararları):
 * - 94/2-b serbest meslek %20 ve 94/5-a GVK 70 kiraları %20 → ortak parametreler stopaj_smm / stopaj_kira,
 * - 94/2-a GVK 18 telif %17, 94/3 yıllara yaygın inşaat %5 (3491 s. CBK, 01.03.2021), raylı sistem / gemi (9707 s. CBK, 01.04.2025)
 *   ve nükleer santral (11344 s. CBK) inşaatı %1, 94/6-b-i kâr payı %15 (9286 s. CBK, 22.12.2024), internet reklam %15 (476 s. CBK)
 *   → araca özgü stopaj_oranlar JSON'u.
 * Hesap kuruş düzeyinde:
 *   brüt   = girilen brüt | net / (1 − s)  → kuruşa yuvarlanır
 *   stopaj = brüt × s                     → kuruşa
 *   KDV    = brüt × k (yalnız KDV'ye uygun türlerde ve "KDV'li" seçiliyse) → kuruşa
 *   net    = brüt − stopaj;  ödenecek = net + KDV
 * Aynı hesap ve hata metinleri assets/js/tools/stopaj.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır (ilk tanım app/tools/stopaj/formul.json;
 * formüle türün uygulanacak oranı verilir, oran yoksa −1); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** anahtar => [etiket, dayanak, KDV satırı gösterilebilir mi] */
    public const TURLER = [
        'smm' => ['Serbest meslek ödemesi (avukat, mali müşavir, doktor, danışman vb.)', 'GVK 94/2-b', true],
        'telif' => ['Telif ve GVK 18 kapsamındaki ödemeler (yazar, çevirmen, besteci vb.)', 'GVK 94/2-a', false],
        'kira' => ['İşyeri kirası ve diğer GVK 70 kiraları (gerçek kişiye)', 'GVK 94/5-a', true],
        'yillara_yaygin' => ['Yıllara yaygın inşaat ve onarım hakedişi', 'GVK 94/3', false],
        'yillara_yaygin_ozel' => ['Yıllara yaygın: raylı sistem, gemi ve nükleer santral inşaatı', 'GVK 94/3; 9707 ve 11344 s. CBK', false],
        'kar_payi' => ['Kâr payı (temettü): gerçek kişi ve dar mükellef ortağa', 'GVK 94/6-b-i; 9286 s. CBK', false],
        'internet_reklam' => ['İnternet reklam hizmeti (gerçek kişiye)', 'GVK 94; 476 s. CBK', false],
        'diger' => ['Diğer (oranı kendim gireceğim)', '', true],
    ];
    /** Varsayılan oranlar (%). smm ve kira ortak parametrelerden, diğerleri stopaj_oranlar JSON'undan gelir. */
    public const VARSAYILAN_ORANLAR = [
        'smm' => 20, 'telif' => 17, 'kira' => 20, 'yillara_yaygin' => 5, 'yillara_yaygin_ozel' => 1, 'kar_payi' => 15, 'internet_reklam' => 15,
    ];
    /** JSON parametresinde değiştirilebilen anahtarlar (smm / kira ortak parametrededir). */
    public const JSON_ANAHTARLAR = ['telif', 'yillara_yaygin', 'yillara_yaygin_ozel', 'kar_payi', 'internet_reklam'];
    public const YONLER = ['brut', 'net'];
    /** Kira + KDV sonuç notu (JS stopaj.js aynı metni stopaj-data JSON'undan okur). KDV GUT I/C-2.1.3.2.13; KDVK md. 9. */
    public const KIRA_KDV_NOT = 'Kiraya veren gerçek kişi olup kira geliri gayrimenkul sermaye iradı (GMSİ) ise işyeri kirasının KDV\'si, '
        . 'KDV mükellefi kiracı tarafından sorumlu sıfatıyla tamamen (10/10) tevkif edilir ve 2 No.lu KDV beyannamesiyle ödenir. '
        . 'Bu durumda yukarıdaki "Ödenecek toplam (net + KDV)" kiraya verene ödenmez; kiraya verene yalnız net kira ödenir, KDV vergi dairesine yatırılır.';

    public const BICIM_HATA = 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).';
    public const TUR_HATA = 'Ödeme türünü seçin.';
    public const YON_HATA = 'Hesap yönü brüt veya net tutar olmalıdır.';
    public const TUTAR_HATA = 'Tutarı girin (0\'dan büyük olmalı).';
    public const ORAN_HATA = 'Stopaj oranı 0 veya daha büyük, 100\'den küçük olmalıdır.';
    public const ORAN_BOS_HATA = 'Stopaj oranını girin.';
    public const KDV_HATA = 'KDV oranını listeden seçin.';

    public const HATA_ALAN = [
        'Tutarı ve oranı' => ['tutar', 'oran'],
        'Ödeme türünü' => ['tur'],
        'Hesap yönü' => ['yon'],
        'Tutarı girin' => ['tutar'],
        'Stopaj oranı' => ['oran'],
        'KDV oranını' => ['kdv'],
    ];

    /**
     * Oran tablosu: JSON parametresi (yalnız JSON_ANAHTARLAR) ve ortak SMM / kira oranlarıyla varsayılanları birleştirir.
     * Geçersiz değerler yok sayılır.
     * @return array<string, float>
     */
    public static function oranlar(string $json, ?float $smm = null, ?float $kira = null): array
    {
        $out = array_map('floatval', self::VARSAYILAN_ORANLAR);
        $gecerli = static fn ($v): bool => is_numeric($v) && (float) $v >= 0 && (float) $v < 100;
        $d = json_decode($json, true);
        if (is_array($d)) {
            foreach ($d as $k => $v) {
                if (in_array($k, self::JSON_ANAHTARLAR, true) && $gecerli($v)) {
                    $out[$k] = (float) $v;
                }
            }
        }
        if ($smm !== null && $gecerli($smm)) {
            $out['smm'] = $smm;
        }
        if ($kira !== null && $gecerli($kira)) {
            $out['kira'] = $kira;
        }
        return $out;
    }

    /**
     * JS kapalıyken gelen form değerlerini çözer ve hesaplar.
     * @param array<string, mixed> $q tur, yon, tutar, oran, kdvli, kdv
     * @param array<string, float> $oranlar
     * @param list<int|float> $kdvSecenek
     * @return array{in: array<string, mixed>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $oranlar, array $kdvSecenek): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'tur' => $s('tur', 'smm'),
            'yon' => $s('yon', 'brut'),
            'tutar' => $s('tutar'),
            'oran' => $s('oran', '20'),
            'kdvli' => ($q['kdvli'] ?? null) === '1',
            'kdv' => $s('kdv', (string) ($kdvSecenek[0] ?? 20)),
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
                $oran = $in['tur'] === 'diger' ? Num::parse($in['oran']) : ($oranlar[$in['tur']] ?? 0.0);
                if ($tutar === null || is_nan($tutar) || $oran === null || is_nan($oran)) {
                    throw new \InvalidArgumentException(self::BICIM_HATA);
                }
                $kdv = 0.0;
                if ($in['kdvli'] && (self::TURLER[$in['tur']][2] ?? false)) {
                    $secenek = array_map('floatval', $kdvSecenek);
                    if (!is_numeric($in['kdv']) || !in_array((float) $in['kdv'], $secenek, true)) {
                        throw new \InvalidArgumentException(self::KDV_HATA);
                    }
                    $kdv = (float) $in['kdv'];
                }
                $sonuc = self::hesapla($in['tur'], $in['yon'], $tutar, $oranlar, $in['tur'] === 'diger' ? $oran : null, $kdv);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * @param array<string, float> $oranlar
     * @param ?float $ozelOran 'diger' türünde kullanıcının girdiği oran
     * @param float $kdvOrani KDV oranı (%); KDV'ye uygun olmayan türlerde yok sayılır
     * @return array{tur: string, oran: float, brut: float, stopaj: float, net: float, kdvOrani: float, kdv: float, odenecek: float, dayanak: string}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, string $yon, float $tutar, array $oranlar, ?float $ozelOran = null, float $kdvOrani = 0.0): array
    {
        // Formül girdileri: oran yok ya da sonlu olmayan sayı → −1 (koddaki denetimle aynı hata metni ve sırası).
        $sn = static fn (?float $x): float => $x !== null && is_finite($x) ? $x : -1.0;
        $f = Arac::sayilar('stopaj', ['tur' => $tur, 'yon' => $yon, 'tutar' => $sn($tutar),
            'oran' => $sn($tur === 'diger' ? $ozelOran : ($oranlar[$tur] ?? null)), 'kdv_orani' => $sn($kdvOrani)],
            ['brut', 'stopaj', 'net', 'kdvOrani', 'kdv', 'odenecek']);
        if ($f !== null) {
            $oran = $tur === 'diger' ? $ozelOran : $oranlar[$tur];
            return ['tur' => $tur, 'oran' => (float) $oran, 'brut' => $f['brut'], 'stopaj' => $f['stopaj'], 'net' => $f['net'],
                'kdvOrani' => $f['kdvOrani'], 'kdv' => $f['kdv'], 'odenecek' => $f['odenecek'], 'dayanak' => self::TURLER[$tur][1]];
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if (!in_array($yon, self::YONLER, true)) {
            throw new \InvalidArgumentException(self::YON_HATA);
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e12) {
            throw new \InvalidArgumentException(self::TUTAR_HATA);
        }
        $oran = $tur === 'diger' ? $ozelOran : ($oranlar[$tur] ?? null);
        if ($oran === null || !is_finite($oran) || $oran < 0 || $oran >= 100) {
            throw new \InvalidArgumentException(self::ORAN_HATA);
        }
        if (!is_finite($kdvOrani) || $kdvOrani < 0 || $kdvOrani > 100) {
            throw new \InvalidArgumentException(self::KDV_HATA);
        }
        $k = self::TURLER[$tur][2] ? $kdvOrani / 100 : 0.0;
        $s = $oran / 100;
        $x = $tutar * 100;
        $brut = self::rk($yon === 'brut' ? $x : $x / (1 - $s));
        $stopaj = self::rk($brut * $s);
        $kdv = self::rk($brut * $k);
        $net = $brut - $stopaj;
        return [
            'tur' => $tur,
            'oran' => (float) $oran,
            'brut' => $brut / 100.0,
            'stopaj' => $stopaj / 100.0,
            'net' => $net / 100.0,
            'kdvOrani' => $k * 100,
            'kdv' => $kdv / 100.0,
            'odenecek' => ($net + $kdv) / 100.0,
            'dayanak' => self::TURLER[$tur][1],
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (JS: Math.floor(x + 0.5 + 1e-6)). */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
