<?php
declare(strict_types=1);

namespace App\Tools\Asgariucret;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Maas\Bordro;

/**
 * Asgari ücret dökümü: brüt, işçi kesintileri, net, günlük/saatlik tutarlar, işveren maliyeti (teşvikli/teşviksiz)
 * ve aylara göre asgari ücret GV/DV istisnası. Bordro hesabı App\Tools\Maas\Bordro'dan gelir.
 * Günlük = aylık / 30, saatlik = aylık / 225 (30 gün × 7,5 saat). JS karşılığı: views/index.php (birebir aynı).
 * Yayındaki formül (app/tools/asgariucret/formul.json; Yönetim → Hesaplama formülleri) varsa doğrulama ve dökümün tüm tutarları
 * (Ocak ayı bordrosu, teşvikli/teşviksiz maliyet) onunla hesaplanır; yoksa / bozuksa koddaki hesap (yedek) çalışır.
 * Aylara göre istisna tablosu (12 aylık kümülatif döküm) her iki durumda Bordro::ay ile koddan üretilir.
 */
final class Asgari
{
    /** Formül çıktı adları (sayısal). */
    public const CIKTILAR = ['brut', 'sgk', 'issizlik', 'gvMatrah', 'gv', 'damga', 'net', 'gunlukBrut', 'gunlukNet', 'saatlikBrut', 'saatlikNet',
        'sgkIsverenTesvikli', 'sgkIsverenTesviksiz', 'issizlikIsveren', 'maliyetTesvikli', 'maliyetTesviksiz'];

    /** Formül girdileri (bordro parametreleri girdi olarak; sonlu olmayan puan −1 → koddakiyle aynı hata). */
    public static function formulGirdisi(array $p, float $tesvikPuani): array
    {
        return [
            'tesvik_puani' => is_finite($tesvikPuani) ? $tesvikPuani : -1.0, 'asgari' => (float) $p['asgari'],
            'sgk_isci_orani' => (float) $p['sgkIsci'], 'issizlik_isci_orani' => (float) $p['issizlikIsci'],
            'sgk_isveren_orani' => (float) $p['sgkIsveren'], 'issizlik_isveren_orani' => (float) $p['issizlikIsveren'],
            'sgk_tavani' => (float) $p['tavan'], 'damga_binde' => (float) $p['damgaBinde'],
        ];
    }

    /** Aylara göre asgari ücret istisnası tablosu (12 aylık kümülatif döküm; Bordro::ay). */
    private static function aylar(array $p, float $tesvikPuani): array
    {
        $aylar = [];
        $kum = 0.0;
        for ($m = 1; $m <= 12; $m++) {
            $r = Bordro::ay($p['asgari'], $m, $kum, $p, $tesvikPuani);
            $kum = $r['kumulatif'];
            $aylar[] = ['ay' => $m, 'kumulatif' => $kum, 'hesGv' => $r['hesGv'], 'gvIstisna' => $r['gvIstisna'], 'dvIstisna' => $r['dvIstisna'], 'net' => $r['net']];
        }
        return $aylar;
    }

    /** @throws \InvalidArgumentException */
    public static function dokum(array $p, float $tesvikPuani): array
    {
        $f = Arac::sayilar('asgariucret', self::formulGirdisi($p, $tesvikPuani), self::CIKTILAR);
        if ($f !== null) {
            return $f + ['aylar' => self::aylar($p, $tesvikPuani)];
        }
        if (!is_finite($tesvikPuani) || $tesvikPuani < 0 || $tesvikPuani > $p['sgkIsveren']) {
            throw new \InvalidArgumentException('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
        }
        $brut = $p['asgari'];
        $tesvikli = Bordro::ay($brut, 1, 0.0, $p, $tesvikPuani);
        $tesviksiz = Bordro::ay($brut, 1, 0.0, $p, 0.0);
        $aylar = [];
        $kum = 0.0;
        for ($m = 1; $m <= 12; $m++) {
            $r = Bordro::ay($brut, $m, $kum, $p, $tesvikPuani);
            $kum = $r['kumulatif'];
            $aylar[] = ['ay' => $m, 'kumulatif' => $kum, 'hesGv' => $r['hesGv'], 'gvIstisna' => $r['gvIstisna'], 'dvIstisna' => $r['dvIstisna'], 'net' => $r['net']];
        }
        return [
            'brut' => $brut,
            'sgk' => $tesvikli['sgk'],
            'issizlik' => $tesvikli['issizlik'],
            'gvMatrah' => $tesvikli['gvMatrah'],
            'gv' => $tesvikli['gv'],
            'damga' => $tesvikli['damga'],
            'net' => $tesvikli['net'],
            'gunlukBrut' => Num::round2($brut / 30),
            'gunlukNet' => Num::round2($tesvikli['net'] / 30),
            'saatlikBrut' => Num::round2($brut / 225),
            'saatlikNet' => Num::round2($tesvikli['net'] / 225),
            'sgkIsverenTesvikli' => $tesvikli['sgkIsveren'],
            'sgkIsverenTesviksiz' => $tesviksiz['sgkIsveren'],
            'issizlikIsveren' => $tesvikli['issizlikIsveren'],
            'maliyetTesvikli' => $tesvikli['maliyet'],
            'maliyetTesviksiz' => $tesviksiz['maliyet'],
            'aylar' => $aylar,
        ];
    }
}
