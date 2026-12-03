<?php
declare(strict_types=1);

namespace App\Tools\Fazlamesai;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Maas\Bordro;

/**
 * Fazla çalışma (4857 md. 41) ücreti ve yaklaşık net tutarı.
 *
 *   Saatlik ücret             = aylık brüt / aylık saat (225 = 30 gün × 7,5 saat)
 *   Fazla çalışma ücreti      = saatlik × 1,50 × saat   (haftalık 45 saati aşan çalışma)
 *   Fazla sürelerle çalışma   = saatlik × 1,25 × saat   (sözleşmede 45 saatin altında süre varsa, 45 saate kadar)
 *   SGK / işsizlik            = fazla mesainin SGK tavanı altında kalan kısmı × %14 / %1
 *                               (prime esas kısım = min(aylık + FM, tavan) − min(aylık, tavan))
 *   Gelir vergisi             = tarife(K + FM matrahı) − tarife(K); K = fazla mesai öncesi kümülatif GV matrahı
 *                               (boşsa Ocak ayı maaşının GV matrahı kabul edilir). Asgari ücret istisnasının maaşta kullanıldığı varsayılır.
 *   Damga vergisi             = FM brüt × binde 7,59
 * Tutarlar kuruşa yuvarlanır. JS karşılığı: views/index.php (birebir aynı).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır (ilk tanım app/tools/fazlamesai/formul.json;
 * oranlar, tavan ve aylık saat girdi olarak verilir, GV tarifesi param.gv_tarife_ucret); yoksa ya da formül hata verirse
 * aşağıdaki kod (yedek) çalışır.
 */
final class FazlaMesai
{
    /** Sonuç anahtarları (formül çıktıları; koddaki hesapla aynı sıra). */
    private const CIKTILAR = ['saatlik', 'saatlik50', 'saatlik25', 'fazlaCalisma', 'fazlaSure', 'brut', 'kumulatif', 'sgkMatrah', 'sgk',
        'issizlik', 'gvMatrah', 'gv', 'damga', 'net'];

    /** @throws \InvalidArgumentException */
    public static function hesapla(float $aylik, float $saat50, float $saat25, ?float $kumulatif, array $p, float $aylikSaat = 225.0): array
    {
        $f = Arac::sayilar('fazlamesai', ['aylik' => $aylik, 'saat50' => $saat50, 'saat25' => $saat25, 'kum_var' => $kumulatif === null ? 0 : 1,
            'kumulatif' => $kumulatif ?? 0.0, 'aylik_saat' => $aylikSaat, 'tavan' => $p['tavan'], 'sgk_isci' => $p['sgkIsci'],
            'issizlik_isci' => $p['issizlikIsci'], 'damga_binde' => $p['damgaBinde']], self::CIKTILAR);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($aylik) || $aylik <= 0) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($aylik > 1e8) {
            throw new \InvalidArgumentException('Aylık brüt ücret en fazla 100.000.000 TL olabilir.');
        }
        if (!is_finite($saat50) || !is_finite($saat25) || $saat50 < 0 || $saat25 < 0 || $saat50 > 1000 || $saat25 > 1000) {
            throw new \InvalidArgumentException('Saat sayıları 0 ile 1.000 arasında olmalıdır.');
        }
        if ($saat50 + $saat25 <= 0) {
            throw new \InvalidArgumentException('Fazla çalışma ya da fazla sürelerle çalışma saatini girin.');
        }
        if ($kumulatif !== null && (!is_finite($kumulatif) || $kumulatif < 0 || $kumulatif > 1e10)) {
            throw new \InvalidArgumentException('Kümülatif matrah 0 ya da pozitif bir tutar olmalıdır.');
        }
        if (!($aylikSaat > 0)) {
            throw new \InvalidArgumentException('Aylık çalışma saati 0\'dan büyük olmalıdır.');
        }
        $saatlik = $aylik / $aylikSaat;
        $fc = Num::round2($saatlik * 1.5 * $saat50);
        $fs = Num::round2($saatlik * 1.25 * $saat25);
        $brut = Num::round2($fc + $fs);
        $kum = $kumulatif ?? Bordro::ay($aylik, 1, 0.0, $p)['gvMatrah'];
        $sgkMatrah = max(0.0, min($aylik + $brut, $p['tavan']) - min($aylik, $p['tavan']));
        $sgk = Num::round2($sgkMatrah * $p['sgkIsci'] / 100);
        $iss = Num::round2($sgkMatrah * $p['issizlikIsci'] / 100);
        $gvMatrah = Num::round2($brut - $sgk - $iss);
        $gv = Num::round2(Tax::incomeTaxCumulative($kum, $gvMatrah, 'ucret'));
        $damga = Num::round2($brut * $p['damgaBinde'] / 1000);
        return [
            'saatlik' => Num::round2($saatlik),
            'saatlik50' => Num::round2($saatlik * 1.5),
            'saatlik25' => Num::round2($saatlik * 1.25),
            'fazlaCalisma' => $fc,
            'fazlaSure' => $fs,
            'brut' => $brut,
            'kumulatif' => Num::round2($kum),
            'sgkMatrah' => Num::round2($sgkMatrah),
            'sgk' => $sgk,
            'issizlik' => $iss,
            'gvMatrah' => $gvMatrah,
            'gv' => $gv,
            'damga' => $damga,
            'net' => Num::round2($brut - $sgk - $iss - $gv - $damga),
        ];
    }
}
