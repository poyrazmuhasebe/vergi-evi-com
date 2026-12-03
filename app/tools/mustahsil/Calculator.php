<?php
declare(strict_types=1);

namespace App\Tools\Mustahsil;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Giderpusulasi\Calculator as Gp;

/**
 * Müstahsil makbuzu (VUK md. 235) hesabı: çiftçiden alınan ürün ve hizmetlerde makbuz toplamından yapılan kesintiler.
 *
 * - Gelir vergisi stopajı: GVK md. 94/11 ve 2009/14592 sayılı BKK. Türler, oranlar ve stopaj hesabı gider pusulası aracından
 *   (App\Tools\Giderpusulasi\Calculator; parametre giderpusulasi_oranlar) alınır, burada tekrar yazılmaz.
 * - SGK prim kesintisi: 5510 s.K. md. 88/12 ve "Tarımsal Faaliyette Bulunanların Prim Borçlarının Sattıkları Tarımsal Ürün
 *   Bedellerinden Kesinti Yapılmak Suretiyle Tahsil Edilmesine Dair Tebliğ" (RG 01.03.2013, 28574) md. 5: 4/1-b kapsamındaki
 *   çiftçinin prim borcu varsa brüt satış tutarının %2'si, prim borcunu geçmemek üzere (parametre mustahsil_sgk_kesinti_orani).
 * - Borsa tescil ücreti (5174 s.K.): oran borsaya ve ürüne göre değişir, kullanıcı binde olarak girer; satıcıdan kesilebilir
 *   ya da alıcı tarafından ödenebilir.
 *
 * Hesap kuruş düzeyinde: stopaj = brüt × s, SGK = min(brüt × k, borç), borsa = brüt × b/1000 (her biri kuruşa yuvarlanır);
 * net = brüt − stopaj − SGK − (borsa, satıcıdan kesiliyorsa). Netten brüte yönünde brüt kapalı formülle bulunur ve yuvarlama
 * farkı kalmayacak şekilde ±3 kuruş içinde düzeltilir. Aynı hesap assets/js/tools/mustahsil.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/mustahsil/formul.json; ±3 kuruş
 * araması plan, kesintiler işlev); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const ODEYENLER = ['satici', 'alici'];
    public const VARSAYILAN_SGK = 2.0;
    public const AZAMI_BORSA = 50.0; // binde; borsa tescil ücretleri binde birkaç düzeyindedir, üst sınır yazım hatasını yakalar

    public const BICIM_HATA = 'Tutarları ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 100.000,00).';
    public const TUR_HATA = 'Ürün veya hizmet türünü seçin.';
    public const YON_HATA = 'Hesap yönü brüt veya net tutar olmalıdır.';
    public const TUTAR_HATA = 'Tutarı girin (0\'dan büyük olmalı).';
    public const BORC_HATA = 'SGK prim borcu 0\'dan büyük olmalıdır; borç tutarını bilmiyorsanız alanı boş bırakın.';
    public const BORSA_HATA = 'Borsa tescil ücreti binde 0 ile binde 50 arasında olmalıdır.';
    public const ODEYEN_HATA = 'Borsa tescil ücretini kimin ödeyeceğini seçin.';
    public const TOPLAM_HATA = 'Kesinti oranlarının toplamı %100\'ün altında olmalıdır.';

    /** Formül çıktı adları. */
    private const CIKTILAR = ['brut', 'stopaj', 'sgk', 'sgk_sinirli', 'borsa', 'net', 'alici_maliyet', 'odenecek_sgk'];

    public const HATA_ALAN = [
        'Tutarları ve oranları' => ['tutar', 'borc', 'borsa'],
        'Ürün veya hizmet' => ['tur'],
        'Hesap yönü' => ['yon'],
        'Tutarı girin' => ['tutar'],
        'SGK prim borcu' => ['borc'],
        'Borsa tescil ücreti binde' => ['borsa'],
        'Borsa tescil ücretini kimin' => ['odeyen'],
        'Kesinti oranlarının' => ['borsa'],
    ];

    /** @return array<string, array{0:string,1:string,2:string}> Müstahsil makbuzu türleri (gider pusulası aracından). */
    public static function turler(): array
    {
        return array_filter(Gp::TURLER, static fn (array $t): bool => $t[2] === 'mustahsil');
    }

    /** @return array<string, float> Yalnız müstahsil türlerinin stopaj oranları. */
    public static function oranlar(string $json): array
    {
        return array_intersect_key(Gp::oranlar($json), self::turler());
    }

    public static function sgkOrani(string $v): float
    {
        $x = Num::parse($v);
        return $x !== null && is_finite($x) && $x >= 0 && $x < 100 ? $x : self::VARSAYILAN_SGK;
    }

    /**
     * @param array<string, mixed> $q tur, yon, tutar, sgk, borc, borsa, odeyen
     * @param array<string, float> $oranlar
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $oranlar, float $sgkOran): array
    {
        $s = static fn (string $k, string $d = ''): string => is_scalar($q[$k] ?? null) ? trim((string) $q[$k]) : $d;
        $in = [
            'tur' => $s('tur', 'zirai_urun'),
            'yon' => $s('yon', 'brut'),
            'tutar' => $s('tutar'),
            'sgk' => $s('sgk') === '1' ? '1' : '',
            'borc' => $s('borc'),
            'borsa' => $s('borsa'),
            'odeyen' => $s('odeyen', 'satici'),
        ];
        $girdi = $in['tutar'] !== '';
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $tutar = Num::parse($in['tutar']);
                $borc = $in['sgk'] === '1' ? Num::parse($in['borc']) : null;
                $borsa = Num::parse($in['borsa']) ?? 0.0;
                foreach ([$tutar, $borc, $borsa] as $x) {
                    if ($x !== null && is_nan($x)) {
                        throw new \InvalidArgumentException(self::BICIM_HATA);
                    }
                }
                $sonuc = self::hesapla($in['tur'], $in['yon'], (float) $tutar, $oranlar, $in['sgk'] === '1' ? $sgkOran : 0.0, $borc, $borsa, $in['odeyen']);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * @param array<string, float> $oranlar stopaj oranları (%)
     * @param float $sgkOran SGK kesinti oranı (%); 0 → kesinti yok
     * @param ?float $sgkBorc çiftçinin SGK prim borcu (TL); null → sınır yok (borç kesinti tutarından büyük kabul edilir)
     * @param float $borsaBinde borsa tescil ücreti (binde)
     * @return array{tur:string, oran:float, sgkOran:float, borsaBinde:float, brut:float, stopaj:float, sgk:float, sgkSinirli:bool,
     *               borsa:float, borsaSaticidan:bool, net:float, aliciMaliyet:float, odenecekSgk:float, dayanak:string}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, string $yon, float $tutar, array $oranlar, float $sgkOran = 0.0, ?float $sgkBorc = null, float $borsaBinde = 0.0, string $odeyen = 'satici'): array
    {
        $turler = self::turler();
        $f = Arac::sayilar('mustahsil', ['tur' => $tur, 'oran' => (float) ($oranlar[$tur] ?? -1.0), 'oran_var' => isset($oranlar[$tur]) ? 1.0 : 0.0, 'yon' => $yon,
            'tutar' => $tutar, 'sgk_orani' => $sgkOran, 'borc_var' => $sgkBorc !== null ? 1.0 : 0.0, 'borc' => $sgkBorc ?? 0.0, 'borsa_binde' => $borsaBinde,
            'odeyen' => $odeyen], self::CIKTILAR);
        if ($f !== null) {
            return [
                'tur' => $tur, 'oran' => (float) $oranlar[$tur], 'sgkOran' => $sgkOran, 'borsaBinde' => $borsaBinde, 'brut' => $f['brut'], 'stopaj' => $f['stopaj'],
                'sgk' => $f['sgk'], 'sgkSinirli' => $f['sgk_sinirli'] === 1.0, 'borsa' => $f['borsa'], 'borsaSaticidan' => $odeyen === 'satici', 'net' => $f['net'],
                'aliciMaliyet' => $f['alici_maliyet'], 'odenecekSgk' => $f['odenecek_sgk'], 'dayanak' => $turler[$tur][1],
            ];
        }
        if (!isset($turler[$tur], $oranlar[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if (!in_array($yon, ['brut', 'net'], true)) {
            throw new \InvalidArgumentException(self::YON_HATA);
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e11) {
            throw new \InvalidArgumentException(self::TUTAR_HATA);
        }
        if ($sgkBorc !== null && (!is_finite($sgkBorc) || $sgkBorc <= 0 || $sgkBorc > 1e11)) {
            throw new \InvalidArgumentException(self::BORC_HATA);
        }
        if (!is_finite($borsaBinde) || $borsaBinde < 0 || $borsaBinde > self::AZAMI_BORSA) {
            throw new \InvalidArgumentException(self::BORSA_HATA);
        }
        if (!in_array($odeyen, self::ODEYENLER, true)) {
            throw new \InvalidArgumentException(self::ODEYEN_HATA);
        }
        $s = $oranlar[$tur] / 100;
        $k = $sgkOran / 100;
        $b = $borsaBinde / 1000;
        $bs = $odeyen === 'satici' ? $b : 0.0;
        if ($s + $k + $bs >= 1) {
            throw new \InvalidArgumentException(self::TOPLAM_HATA);
        }
        $borcK = $sgkBorc !== null ? self::rk($sgkBorc * 100) : null;
        $parca = static function (int $brut) use ($tur, $oranlar, $k, $b, $borcK, $odeyen): array {
            // Stopaj gider pusulası aracının hesabıyla (aynı yuvarlama) bulunur.
            $stopaj = self::rk(Gp::hesapla($tur, 'brut', $brut / 100, $oranlar)['stopaj'] * 100);
            $sgkHam = self::rk($brut * $k);
            $sgk = $borcK !== null ? min($sgkHam, $borcK) : $sgkHam;
            $borsa = self::rk($brut * $b);
            $net = $brut - $stopaj - $sgk - ($odeyen === 'satici' ? $borsa : 0);
            return [$stopaj, $sgk, $borsa, $net, $sgk < $sgkHam];
        };
        $x = self::rk($tutar * 100);
        if ($yon === 'brut') {
            $brut = $x;
        } else {
            $brut = self::rk($x / (1 - $s - $k - $bs));
            if ($borcK !== null && $brut * $k > $borcK) {
                $brut = self::rk(($x + $borcK) / (1 - $s - $bs));
            }
            // Yuvarlama nedeniyle net hedeften birkaç kuruş sapabilir; hedefi tutturan en küçük brüt seçilir.
            $en = null;
            for ($d = -3; $d <= 3; $d++) {
                if ($brut + $d > 0 && $parca($brut + $d)[3] === $x) {
                    $en = $brut + $d;
                    break;
                }
            }
            $brut = $en ?? $brut;
        }
        [$stopaj, $sgk, $borsa, $net, $sinirli] = $parca($brut);
        return [
            'tur' => $tur,
            'oran' => (float) $oranlar[$tur],
            'sgkOran' => $sgkOran,
            'borsaBinde' => $borsaBinde,
            'brut' => $brut / 100.0,
            'stopaj' => $stopaj / 100.0,
            'sgk' => $sgk / 100.0,
            'sgkSinirli' => $sinirli,
            'borsa' => $borsa / 100.0,
            'borsaSaticidan' => $odeyen === 'satici',
            'net' => $net / 100.0,
            'aliciMaliyet' => ($brut + ($odeyen === 'alici' ? $borsa : 0)) / 100.0,
            'odenecekSgk' => $sgk / 100.0,
            'dayanak' => $turler[$tur][1],
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (JS: Math.floor(x + 0.5 + 1e-6)); gider pusulası aracıyla aynı kural. */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
