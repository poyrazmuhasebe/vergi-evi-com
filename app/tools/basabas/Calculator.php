<?php
declare(strict_types=1);

namespace App\Tools\Basabas;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Başabaş noktası (maliyet-hacim-kâr) analizi.
 *
 *   birim katkı payı   = birim satış fiyatı − birim değişken maliyet
 *   katkı payı oranı   = birim katkı payı / birim satış fiyatı
 *   başabaş miktarı    = sabit giderler / birim katkı payı          (tam adet: yukarı yuvarlanır)
 *   başabaş satış      = sabit giderler / katkı payı oranı  (= başabaş miktarı × fiyat)
 *   hedef kâr miktarı  = (sabit giderler + hedef kâr) / birim katkı payı
 *   güvenlik marjı     = (planlanan satış − başabaş miktarı) / planlanan satış
 *   faaliyet kaldıracı = toplam katkı payı / faaliyet kârı (kâr > 0 iken)
 * Ara değerler yuvarlanmaz; yuvarlama yalnızca gösterimde. Aynı formül assets/js/tools/basabas.js içinde tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/basabas/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. İsteğe bağlı hedef kâr / planlanan satış formüle
 * hedef_var / plan_var bayrağıyla verilir; boşken ilgili sonuçlar null'dır (görünümde '—').
 */
final class Calculator
{
    public const BICIM_HATA = 'Tutarları ve miktarı yalnızca rakam ve ondalık için virgülle girin (ör. 300.000,00).';
    public const SABIT_HATA = 'Sabit giderleri girin (0 veya daha büyük olmalı).';
    public const FIYAT_HATA = 'Birim satış fiyatını girin (0\'dan büyük olmalı).';
    public const DEGISKEN_HATA = 'Birim değişken maliyeti girin (0 veya daha büyük olmalı).';
    public const KATKI_HATA = 'Birim satış fiyatı birim değişken maliyetten büyük olmalıdır; aksi halde her satış zarar ettirir ve başabaş noktası oluşmaz.';
    public const HEDEF_HATA = 'Hedef kâr 0 veya daha büyük olmalıdır.';
    public const PLAN_HATA = 'Planlanan satış miktarı 0\'dan büyük olmalıdır.';

    public const HATA_ALAN = [
        'Tutarları ve miktarı' => ['sabit', 'fiyat', 'degisken', 'hedef', 'plan'],
        'Sabit giderleri' => ['sabit'],
        'Birim satış fiyatını' => ['fiyat'],
        'Birim değişken' => ['degisken'],
        'Birim satış fiyatı birim' => ['fiyat', 'degisken'],
        'Hedef kâr' => ['hedef'],
        'Planlanan satış' => ['plan'],
    ];
    public const ALANLAR = ['sabit', 'fiyat', 'degisken', 'hedef', 'plan'];
    private const AZAMI = 1e13;
    /** Formül çıktı adları. */
    private const CIKTILAR = ['katki_payi', 'katki_orani', 'basabas_miktari', 'basabas_adedi', 'basabas_tutari', 'hedef_miktari', 'hedef_adedi',
        'hedef_tutari', 'guvenlik_miktari', 'guvenlik_orani', 'plan_satis', 'plan_kari', 'kaldirac_var', 'kaldirac'];

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan tutar formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q): array
    {
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = is_scalar($q[$k] ?? null) ? mb_substr(trim((string) $q[$k]), 0, 40) : '';
        }
        $girdi = $in['sabit'] !== '' || $in['fiyat'] !== '' || $in['degisken'] !== '';
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $n = array_map(static fn (string $s): ?float => Num::parse($s), $in);
                foreach ($n as $x) {
                    if ($x !== null && is_nan($x)) {
                        throw new \InvalidArgumentException(self::BICIM_HATA);
                    }
                }
                $sonuc = self::hesapla($n['sabit'], $n['fiyat'], $n['degisken'], $n['hedef'], $n['plan']);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * @return array{katki: float, katkiOrani: float, bepMiktar: float, bepAdet: int, bepTutar: float,
     *               hedefMiktar: ?float, hedefAdet: ?int, hedefTutar: ?float,
     *               guvenlikMiktar: ?float, guvenlikOrani: ?float, planSatis: ?float, planKar: ?float, kaldirac: ?float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(?float $sabit, ?float $fiyat, ?float $degisken, ?float $hedef = null, ?float $plan = null): array
    {
        $f = Arac::sayilar('basabas', ['sabit' => self::sn($sabit), 'fiyat' => self::sn($fiyat), 'degisken' => self::sn($degisken),
            'hedef' => $hedef === null ? 0.0 : self::sn($hedef), 'hedef_var' => $hedef === null ? 0.0 : 1.0,
            'plan' => $plan === null ? 0.0 : self::sn($plan), 'plan_var' => $plan === null ? 0.0 : 1.0], self::CIKTILAR);
        if ($f !== null) {
            $h = $hedef !== null;
            $pl = $plan !== null;
            return [
                'katki' => $f['katki_payi'],
                'katkiOrani' => $f['katki_orani'],
                'bepMiktar' => $f['basabas_miktari'],
                'bepAdet' => (int) $f['basabas_adedi'],
                'bepTutar' => $f['basabas_tutari'],
                'hedefMiktar' => $h ? $f['hedef_miktari'] : null, 'hedefAdet' => $h ? (int) $f['hedef_adedi'] : null, 'hedefTutar' => $h ? $f['hedef_tutari'] : null,
                'guvenlikMiktar' => $pl ? $f['guvenlik_miktari'] : null, 'guvenlikOrani' => $pl ? $f['guvenlik_orani'] : null,
                'planSatis' => $pl ? $f['plan_satis'] : null, 'planKar' => $pl ? $f['plan_kari'] : null,
                'kaldirac' => $f['kaldirac_var'] === 1.0 ? $f['kaldirac'] : null,
            ];
        }
        if (!Num::valid($sabit, 0, self::AZAMI)) {
            throw new \InvalidArgumentException(self::SABIT_HATA);
        }
        if (!Num::valid($fiyat, 0, self::AZAMI) || $fiyat <= 0) {
            throw new \InvalidArgumentException(self::FIYAT_HATA);
        }
        if (!Num::valid($degisken, 0, self::AZAMI)) {
            throw new \InvalidArgumentException(self::DEGISKEN_HATA);
        }
        if ($fiyat <= $degisken) {
            throw new \InvalidArgumentException(self::KATKI_HATA);
        }
        if ($hedef !== null && !Num::valid($hedef, 0, self::AZAMI)) {
            throw new \InvalidArgumentException(self::HEDEF_HATA);
        }
        if ($plan !== null && (!Num::valid($plan, 0, self::AZAMI) || $plan <= 0)) {
            throw new \InvalidArgumentException(self::PLAN_HATA);
        }
        $katki = $fiyat - $degisken;
        $bep = $sabit / $katki;
        $r = [
            'katki' => $katki,
            'katkiOrani' => $katki / $fiyat * 100,
            'bepMiktar' => $bep,
            'bepAdet' => self::adet($bep),
            'bepTutar' => $bep * $fiyat,
            'hedefMiktar' => null, 'hedefAdet' => null, 'hedefTutar' => null,
            'guvenlikMiktar' => null, 'guvenlikOrani' => null, 'planSatis' => null, 'planKar' => null, 'kaldirac' => null,
        ];
        if ($hedef !== null) {
            $h = ($sabit + $hedef) / $katki;
            $r['hedefMiktar'] = $h;
            $r['hedefAdet'] = self::adet($h);
            $r['hedefTutar'] = $h * $fiyat;
        }
        if ($plan !== null) {
            $kar = $plan * $katki - $sabit;
            $r['guvenlikMiktar'] = $plan - $bep;
            $r['guvenlikOrani'] = ($plan - $bep) / $plan * 100;
            $r['planSatis'] = $plan * $fiyat;
            $r['planKar'] = $kar;
            $r['kaldirac'] = $kar > 1e-9 ? $plan * $katki / $kar : null;
        }
        return $r;
    }

    /** Tam adede yukarı yuvarlar (kayan nokta artığı için küçük pay bırakılır). JS: Math.ceil(x - 1e-9). */
    private static function adet(float $x): int
    {
        return (int) ceil($x - 1e-9);
    }
}
