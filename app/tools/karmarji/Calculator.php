<?php
declare(strict_types=1);

namespace App\Tools\Karmarji;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kâr marjı (satışa göre) ve kâr oranı / markup (maliyete göre) hesabı.
 *
 *   kâr    = satış − maliyet
 *   marj   = kâr / satış × 100
 *   markup = kâr / maliyet × 100
 *   marjdan satış   = maliyet / (1 − marj / 100)
 *   markuptan satış = maliyet × (1 + markup / 100)
 *   marjdan maliyet = satış × (1 − marj / 100)
 *
 * Tutarlar KDV dahil girildiyse önce KDV ayrıştırılır (tutar / (1 + oran / 100)); kâr KDV hariç tutarlardan hesaplanır.
 * Yuvarlama yalnızca gösterimde yapılır. Aynı formül görünümün betiğinde birebir tekrarlanır.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (tanımın ilk hâli app/tools/karmarji/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Seçilebilir listede olmayan KDV oranında (mesajı genel orana göre değişen hata) doğrudan koddaki hesap çalışır.
 */
final class Calculator
{
    public const MODLAR = ['fiyat', 'marj', 'markup', 'maliyet'];
    /** İndirimli oranlar ve istisna (%0). Ortak parametrelerde yalnızca genel oran (kdv_genel) bulunduğundan bunlar sabittir. */
    public const INDIRIMLI_KDV = [0, 1, 10];

    /**
     * Seçilebilir KDV oranları: indirimli oranlar + ortak parametredeki genel oran (Tax: kdv_genel, Yıllık Parametreler).
     * @return int[]
     */
    public static function kdvOranlari(): array
    {
        $o = [...self::INDIRIMLI_KDV, self::genelOran()];
        $o = array_values(array_unique($o));
        sort($o);
        return $o;
    }

    /** Genel KDV oranı (ortak parametre kdv_genel); tam sayı ve 1–99 değilse Tax varsayılanı (%20). */
    public static function genelOran(): int
    {
        $g = Tax::float('kdv_genel');
        return is_finite($g) && $g >= 1 && $g < 100 && floor($g) === $g ? (int) $g : (int) Tax::DEFAULTS['kdv_genel'];
    }

    /** "%0, %1, %10 veya %20" */
    private static function oranMetni(): string
    {
        $p = array_map(static fn (int $o): string => '%' . $o, self::kdvOranlari());
        $son = array_pop($p);
        return ($p ? implode(', ', $p) . ' veya ' : '') . $son;
    }

    /**
     * @param string $mod   fiyat: maliyet + satış · marj: maliyet + marj · markup: maliyet + markup · maliyet: satış + marj
     * @param ?float $maliyet maliyet (mod 'maliyet' dışında zorunlu)
     * @param ?float $satis   satış fiyatı ('fiyat' ve 'maliyet' modlarında zorunlu)
     * @param ?float $yuzde   marj veya markup yüzdesi
     * @return array{maliyet:float, satis:float, kar:float, marj:?float, markup:?float, kdvOrani:int,
     *               maliyetKdvli:float, satisKdvli:float, satisKdv:float}
     * @throws \InvalidArgumentException
     */
    public static function hesap(string $mod, ?float $maliyet, ?float $satis, ?float $yuzde, bool $kdvDahil = false, ?int $kdvOrani = null): array
    {
        if (!in_array($mod, self::MODLAR, true)) {
            throw new \InvalidArgumentException('Hesaplama türünü seçin.');
        }
        $kdvOrani ??= self::genelOran();
        if (in_array($kdvOrani, self::kdvOranlari(), true)) {
            // Formül girdileri: eksik / sayı olmayan tutar 0 (aynı "girin" hatası), yüzde −1 (aynı hata); sınır dışı yüzde kırpılır.
            $tt = static fn (?float $n): float => $n !== null && is_finite($n) && abs($n) <= 1e18 ? $n : 0.0;
            $yy = $yuzde === null || !is_finite($yuzde) || $yuzde < -1e18 ? -1.0 : min($yuzde, 1e18);
            $f = Arac::sayilar('karmarji', ['mod' => $mod, 'maliyet' => $tt($maliyet), 'satis' => $tt($satis), 'yuzde' => $yy,
                'kdv' => $kdvDahil ? 'dahil' : 'haric', 'oran' => (float) $kdvOrani],
                ['maliyet', 'satis', 'kar', 'marj', 'marjVar', 'markup', 'markupVar', 'maliyetKdvli', 'satisKdvli', 'satisKdv']);
            if ($f !== null) {
                return [
                    'maliyet' => $f['maliyet'],
                    'satis' => $f['satis'],
                    'kar' => $f['kar'],
                    'marj' => $f['marjVar'] === 1.0 ? $f['marj'] : null,
                    'markup' => $f['markupVar'] === 1.0 ? $f['markup'] : null,
                    'kdvOrani' => $kdvOrani,
                    'maliyetKdvli' => $f['maliyetKdvli'],
                    'satisKdvli' => $f['satisKdvli'],
                    'satisKdv' => $f['satisKdv'],
                ];
            }
        }
        if (!in_array($kdvOrani, self::kdvOranlari(), true)) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
        $ok = static fn (?float $n): bool => $n !== null && is_finite($n) && $n > 0 && $n <= 1e13;
        $k = 1 + $kdvOrani / 100;
        if ($mod !== 'maliyet' && !$ok($maliyet)) {
            throw new \InvalidArgumentException('Maliyeti girin (0\'dan büyük olmalı).');
        }
        if (($mod === 'fiyat' || $mod === 'maliyet') && !$ok($satis)) {
            throw new \InvalidArgumentException('Satış fiyatını girin (0\'dan büyük olmalı).');
        }
        if ($mod !== 'fiyat') {
            if ($yuzde === null || !is_finite($yuzde) || $yuzde < 0) {
                throw new \InvalidArgumentException($mod === 'markup' ? 'Kâr oranını (markup) girin; 0 veya daha büyük olmalı.' : 'Kâr marjını girin; 0 veya daha büyük olmalı.');
            }
            if ($mod === 'markup' && $yuzde > 100000) {
                throw new \InvalidArgumentException('Kâr oranı (markup) en fazla %100.000 olabilir.');
            }
            if ($mod !== 'markup' && $yuzde >= 100) {
                throw new \InvalidArgumentException('Kâr marjı %100\'ün altında olmalıdır; satış fiyatının tamamı kâr olamaz.');
            }
        }

        $m = $mod === 'maliyet' ? 0.0 : ($kdvDahil ? $maliyet / $k : $maliyet);
        $s = ($mod === 'fiyat' || $mod === 'maliyet') ? ($kdvDahil ? $satis / $k : $satis) : 0.0;
        if ($mod === 'marj') {
            $s = $m / (1 - $yuzde / 100);
        } elseif ($mod === 'markup') {
            $s = $m * (1 + $yuzde / 100);
        } elseif ($mod === 'maliyet') {
            $m = $s * (1 - $yuzde / 100);
        }
        $kar = $s - $m;
        return [
            'maliyet' => $m,
            'satis' => $s,
            'kar' => $kar,
            'marj' => $s > 0 ? $kar / $s * 100 : null,
            'markup' => $m > 0 ? $kar / $m * 100 : null,
            'kdvOrani' => $kdvOrani,
            'maliyetKdvli' => $m * $k,
            'satisKdvli' => $s * $k,
            'satisKdv' => $s * $k - $s,
        ];
    }
    /**
     * Sorgu parametrelerini (JS kapalıyken GET formu) okur ve hesaplar. Yalnızca seçili modun alanları hesaba girer
     * (görünüm betiğiyle aynı kural). Gönderilmiş ama geçersiz mod veya KDV oranı varsayılana dönmez; Türkçe hata verilir.
     * @param array<string, mixed> $q
     * @return array{in: array{mod:string, maliyet:string, satis:string, yuzde:string, kdv:string, oran:int}, sonuc: ?array, hata: ?string, dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $modRaw = $s('mod', 'fiyat');
        $oranRaw = $s('oran', (string) self::genelOran());
        $modOk = in_array($modRaw, self::MODLAR, true);
        $oran = preg_match('/^\d{1,3}$/', $oranRaw) ? (int) $oranRaw : -1;
        $in = [
            'mod' => $modOk ? $modRaw : 'fiyat',
            'maliyet' => $s('maliyet'),
            'satis' => $s('satis'),
            'yuzde' => $s('yuzde'),
            'kdv' => $s('kdv') === 'dahil' ? 'dahil' : 'haric',
            'oran' => in_array($oran, self::kdvOranlari(), true) ? $oran : self::genelOran(),
        ];
        $kullan = [
            'maliyet' => $in['mod'] !== 'maliyet',
            'satis' => $in['mod'] === 'fiyat' || $in['mod'] === 'maliyet',
            'yuzde' => $in['mod'] !== 'fiyat',
        ];
        $sonuc = null;
        $hata = null;
        $dolu = ($kullan['maliyet'] && $in['maliyet'] !== '') || ($kullan['satis'] && $in['satis'] !== '') || ($kullan['yuzde'] && $in['yuzde'] !== '');
        if ($dolu) {
            $m = $kullan['maliyet'] ? Num::parse($in['maliyet']) : null;
            $sa = $kullan['satis'] ? Num::parse($in['satis']) : null;
            $y = $kullan['yuzde'] ? Num::parse($in['yuzde']) : null;
            if (!$modOk) {
                $hata = 'Hesaplama türünü seçin.';
            } elseif (($m !== null && is_nan($m)) || ($sa !== null && is_nan($sa)) || ($y !== null && is_nan($y))) {
                $hata = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).';
            } else {
                try {
                    $sonuc = self::hesap($in['mod'], $m, $sa, $y, $in['kdv'] === 'dahil', $oran);
                } catch (\InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu];
    }
}
