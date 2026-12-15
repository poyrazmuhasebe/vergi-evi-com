<?php
declare(strict_types=1);

namespace App\Tools\Maas;

use App\Core\BaslikYili;
use App\Core\Num;
use App\Core\Tax;

/**
 * Ücret bordrosu motoru (brütten nete, 12 aylık kümülatif). Netten brüte, asgari ücret ve fazla mesai araçları da bunu kullanır.
 *
 * Bir ay için (brüt B, takvim ayı m, yıl başından önceki kümülatif GV matrahı K):
 *   SGK matrahı       = min(B, SGK tavanı)                      tavan = brüt asgari ücret × tavan katsayısı
 *                       (taban uygulanmaz: brüt < asgari ücret kısmi ay sayılır, tabanAlti() ile uyarı verilir)
 *   SGK işçi payı     = SGK matrahı × %14   · işsizlik işçi payı = SGK matrahı × %1
 *   GV matrahı        = B − SGK işçi − işsizlik işçi
 *   Hesaplanan GV     = tarife(K + GV matrahı) − tarife(K)       (GVK 103, ücret tarifesi)
 *   Asgari ücret GV istisnası (GVK 23/18) = asgari ücretin m. aydaki vergisi:
 *                       tarife(A × (m−1) + A) − tarife(A × (m−1)),  A = asgari ücretin GV matrahı (brüt × (1 − %15))
 *                       istisna hesaplanan vergiyi aşamaz.
 *   Damga vergisi     = B × binde 7,59 − asgari ücret brütü × binde 7,59 (DVK ekli (1) sayılı tablo IV-1; asgari ücret istisnası DVK ekli (2) sayılı tablo, istisna damga tutarını aşamaz)
 *   Net               = B − SGK işçi − işsizlik işçi − GV − damga
 *   İşveren maliyeti  = B + SGK matrahı × (işveren oranı − teşvik puanı) + SGK matrahı × işveren işsizlik oranı
 * Her kesinti bordro uygulamasında olduğu gibi kuruşa yuvarlanır (Num::round2). JS karşılığı: views/bordro-js.php (birebir aynı).
 */
final class Bordro
{
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    /**
     * Bordro parametreleri (Site Ayarları → Yıllık Parametreler).
     * Hazine teşviki puanları: puanImalat (sgk_tesvik_imalat), puanDiger (sgk_tesvik_diger); seçim kuralı Tesvik sınıfında.
     * tesvikPuani = varsayılan seçimin (imalat dışı) puanı — Aralık 2026'dan beri sgk_isveren_tesvik_puani okunmaz.
     */
    public static function params(): array
    {
        $puanDiger = Tax::float('sgk_tesvik_diger');
        return [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'sgkIsci' => Tax::float('sgk_isci_orani'),
            'issizlikIsci' => Tax::float('issizlik_isci_orani'),
            'sgkIsveren' => Tax::float('sgk_isveren_orani'),
            'tesvikPuani' => $puanDiger,
            'puanImalat' => Tax::float('sgk_tesvik_imalat'),
            'puanDiger' => $puanDiger,
            'issizlikIsveren' => Tax::float('issizlik_isveren_orani'),
            'tavan' => Tax::sgkCeiling(),
            'damgaBinde' => Tax::float('damga_ucret_binde'),
            // Etiket yılı: değerlerin ait olduğu yıl (yeni yılın asgari ücreti/tarifesi yayına alınmadan önceki yılda kalır)
            'yil' => (string) BaslikYili::degerYili(BaslikYili::BORDRO),
        ];
    }

    /** Asgari ücretin GV matrahı (aylık). */
    public static function asgariMatrah(array $p): float
    {
        $a = $p['asgari'];
        return $a - Num::round2($a * $p['sgkIsci'] / 100) - Num::round2($a * $p['issizlikIsci'] / 100);
    }

    /**
     * Takvim ayına göre asgari ücret istisnası: ['gv' => …, 'dv' => …].
     * @param int $ay 1–12
     */
    public static function asgariIstisna(int $ay, array $p): array
    {
        $am = self::asgariMatrah($p);
        return [
            'gv' => Num::round2(Tax::incomeTaxCumulative($am * ($ay - 1), $am, 'ucret')),
            'dv' => Num::round2($p['asgari'] * $p['damgaBinde'] / 1000),
        ];
    }

    /**
     * Tek ayın bordrosu.
     * @param int $ay takvim ayı 1–12 (asgari ücret istisnası için)
     * @param float $kumulatif bu aydan önceki kümülatif GV matrahı
     * @param float $tesvikPuani işveren SGK payından düşülecek puan (0 = teşviksiz)
     */
    public static function ay(float $brut, int $ay, float $kumulatif, array $p, float $tesvikPuani = 0.0): array
    {
        $sgkMatrah = min($brut, $p['tavan']);
        $sgk = Num::round2($sgkMatrah * $p['sgkIsci'] / 100);
        $issizlik = Num::round2($sgkMatrah * $p['issizlikIsci'] / 100);
        $gvMatrah = Num::round2($brut - $sgk - $issizlik);
        $hesGv = Num::round2(Tax::incomeTaxCumulative($kumulatif, $gvMatrah, 'ucret'));
        $ist = self::asgariIstisna($ay, $p);
        $gvIst = min($hesGv, $ist['gv']);
        $gv = Num::round2($hesGv - $gvIst);
        $hesDv = Num::round2($brut * $p['damgaBinde'] / 1000);
        $dvIst = min($hesDv, $ist['dv']);
        $dv = Num::round2($hesDv - $dvIst);
        $net = Num::round2($brut - $sgk - $issizlik - $gv - $dv);
        $sgkIsv = Num::round2($sgkMatrah * max(0.0, $p['sgkIsveren'] - $tesvikPuani) / 100);
        $issIsv = Num::round2($sgkMatrah * $p['issizlikIsveren'] / 100);
        return [
            'ay' => $ay,
            'brut' => $brut,
            'sgkMatrah' => $sgkMatrah,
            'sgk' => $sgk,
            'issizlik' => $issizlik,
            'gvMatrah' => $gvMatrah,
            'kumulatif' => Num::round2($kumulatif + $gvMatrah),
            'hesGv' => $hesGv,
            'gvIstisna' => $gvIst,
            'gv' => $gv,
            'hesDv' => $hesDv,
            'dvIstisna' => $dvIst,
            'damga' => $dv,
            'net' => $net,
            'sgkIsveren' => $sgkIsv,
            'issizlikIsveren' => $issIsv,
            'maliyet' => Num::round2($brut + $sgkIsv + $issIsv),
        ];
    }

    /**
     * 12 aylık (ya da verilen ay sayısı kadar, Ocak'tan başlayarak) kümülatif bordro.
     * @param float[] $brutler her ayın brüt ücreti
     * @throws \InvalidArgumentException
     */
    public static function yil(array $brutler, array $p, float $tesvikPuani = 0.0): array
    {
        $brutler = array_values($brutler);
        if ($brutler === [] || count($brutler) > 12) {
            throw new \InvalidArgumentException('1 ile 12 ay arasında brüt ücret girilmelidir.');
        }
        foreach ($brutler as $b) {
            self::check($b);
        }
        $rows = [];
        $kum = 0.0;
        foreach ($brutler as $i => $b) {
            $r = self::ay((float) $b, $i + 1, $kum, $p, $tesvikPuani);
            $kum = $r['kumulatif'];
            $rows[] = $r;
        }
        return ['rows' => $rows, 'toplam' => self::sum($rows)];
    }

    /**
     * Netten brüte: her ay için net ücreti hedef nete ulaşan en küçük brüt (kuruş hassasiyetinde ikili arama).
     * @throws \InvalidArgumentException
     */
    public static function nettenYil(array $netler, array $p, float $tesvikPuani = 0.0): array
    {
        $netler = array_values($netler);
        if ($netler === [] || count($netler) > 12) {
            throw new \InvalidArgumentException('1 ile 12 ay arasında net ücret girilmelidir.');
        }
        foreach ($netler as $n) {
            if (!is_finite((float) $n) || $n <= 0) {
                throw new \InvalidArgumentException('Net ücreti girin (0\'dan büyük olmalı).');
            }
            if ($n > 1e8) {
                throw new \InvalidArgumentException('Net ücret en fazla 100.000.000 TL olabilir.');
            }
        }
        $rows = [];
        $kum = 0.0;
        foreach ($netler as $i => $hedef) {
            $r = self::nettenAy((float) $hedef, $i + 1, $kum, $p, $tesvikPuani);
            $r['hedef'] = (float) $hedef;
            $kum = $r['kumulatif'];
            $rows[] = $r;
        }
        return ['rows' => $rows, 'toplam' => self::sum($rows)];
    }

    /** Bir ay için hedef nete ulaşan en küçük brüt (kuruş). */
    public static function nettenAy(float $hedef, int $ay, float $kumulatif, array $p, float $tesvikPuani = 0.0): array
    {
        $target = (int) round($hedef * 100);
        $lo = $target;                               // brüt hiçbir zaman netten küçük değildir
        $hi = (int) ceil($target * 2.2) + 100;       // azami kesinti oranı %50'nin altında
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            $net = (int) round(self::ay($mid / 100, $ay, $kumulatif, $p, $tesvikPuani)['net'] * 100);
            if ($net >= $target) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }
        return self::ay($lo / 100, $ay, $kumulatif, $p, $tesvikPuani);
    }

    /**
     * SGK prime esas kazanç alt sınırı (taban = brüt asgari ücret, 5510 md. 82) uyarısı için: brütü tabanın altında kalan ayların numaraları.
     * Hesap kısmi ay varsayımıyla (SGK matrahı = brüt) yapılır; tam ay çalışmada matrah tabandan aşağı olamaz. JS: Bordro.tabanAlti.
     * @param array $rows Bordro::yil / nettenYil satırları
     * @return int[]
     */
    public static function tabanAlti(array $rows, array $p): array
    {
        $aylar = [];
        foreach ($rows as $r) {
            if ($r['brut'] < $p['asgari']) {
                $aylar[] = (int) $r['ay'];
            }
        }
        return $aylar;
    }

    /** Taban uyarısının metni (PHP ve JS aynı metni basar). */
    public static function tabanUyari(array $p): string
    {
        return 'Brüt ücret, SGK prime esas kazanç alt sınırının (brüt asgari ücret ' . Num::tl($p['asgari']) . ' TL) altında. '
            . 'Tam ay çalışmada SGK matrahı tabandan aşağı olamaz; tutarlar kısmi ay (eksik gün ya da kısmi süreli çalışma) varsayımıyla, SGK matrahı brüt ücrete eşit alınarak hesaplandı.';
    }

    /** @throws \InvalidArgumentException */
    public static function check(mixed $b): void
    {
        if (!is_float($b) && !is_int($b) || !is_finite((float) $b) || $b <= 0) {
            throw new \InvalidArgumentException('Brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($b > 1e8) {
            throw new \InvalidArgumentException('Brüt ücret en fazla 100.000.000 TL olabilir.');
        }
    }

    private static function sum(array $rows): array
    {
        $t = [];
        foreach (['brut', 'sgk', 'issizlik', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net', 'sgkIsveren', 'issizlikIsveren', 'maliyet'] as $k) {
            $t[$k] = Num::round2(array_sum(array_column($rows, $k)));
        }
        return $t;
    }
}
