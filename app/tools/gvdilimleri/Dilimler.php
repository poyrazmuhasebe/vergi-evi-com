<?php
declare(strict_types=1);

namespace App\Tools\Gvdilimleri;

use App\Core\Formul\Arac;
use App\Core\Tax;

/**
 * Gelir vergisi dilim tablosu (GVK md. 103). Tablo koda gömülmez; Tax::tariff()'ten üretilir:
 * her dilim için alt/üst sınır, oran ve dilim başına kadar birikmiş vergi (Tax::incomeTax(alt)).
 * Mini hesap: matrahın düştüğü dilim, o dilime kadar birikmiş vergi ve aşan kısmın vergisi.
 * Aynı hesap görünüm betiğinde Calc.incomeTax ile tekrarlanır (views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa mini hesabın vergi, efektif oran ve dilim oranı ile doğrulama onunla yapılır
 * (ilk tanım app/tools/gvdilimleri/formul.json); yoksa ya da formül hata verirse koddaki hesap (yedek) çalışır.
 * Dilim tablosu ve matrahın düştüğü satırın bilgileri (no, alt/üst sınır, birikimli, aşan kısım) her durumda tarifeden üretilir.
 */
final class Dilimler
{
    /** @return array<int, array{no:int, alt:float, ust:?float, oran:float, birikimli:float, metin:string}> */
    public static function tablo(string $tarife = 'ucret'): array
    {
        $tarife = $tarife === 'diger' ? 'diger' : 'ucret';
        $rows = [];
        $prev = 0.0;
        foreach (Tax::tariff($tarife) as $i => [$limit, $rate]) {
            $birikimli = Tax::incomeTax($prev, $tarife);
            $rows[] = [
                'no' => $i + 1,
                'alt' => $prev,
                'ust' => $limit,
                'oran' => $rate,
                'birikimli' => $birikimli,
                'metin' => self::metin($prev, $limit, $birikimli),
            ];
            if ($limit === null) {
                break;
            }
            $prev = $limit;
        }
        return $rows;
    }

    /** GVK 103 yazımı: "400.000 TL'nin 190.000 TL'si için 28.500 TL, fazlası". */
    public static function metin(float $alt, ?float $ust, float $birikimli): string
    {
        $f = static fn (float $n): string => number_format($n, 0, ',', '.');
        if ($alt <= 0) {
            return $f((float) $ust) . " TL'ye kadar";
        }
        $bas = $ust === null ? $f($alt) . " TL'den fazlasının " : $f($ust) . " TL'nin ";
        return $bas . $f($alt) . " TL'si için " . $f($birikimli) . ' TL, fazlası';
    }

    /**
     * @return array{matrah: float, tarife: string, dilim: int, oran: float, alt: float, ust: ?float,
     *               birikimli: float, asan: float, asanVergi: float, vergi: float, efektif: float, sonrakiSinir: ?float,
     *               sonrakiOran: ?float}
     * @throws \InvalidArgumentException
     */
    public static function bul(float $matrah, string $tarife = 'ucret'): array
    {
        $tarife = $tarife === 'diger' ? 'diger' : 'ucret';
        $f = Arac::sayilar('gvdilimleri', ['matrah' => $matrah, 'tarife' => $tarife], ['vergi', 'efektif', 'oran']);
        if ($f === null && (!is_finite($matrah) || $matrah <= 0 || $matrah > 1e12)) {
            throw new \InvalidArgumentException('Vergi matrahını girin (0\'dan büyük olmalı).');
        }
        $hit = null;
        $tablo = self::tablo($tarife);
        foreach ($tablo as $r) {
            $hit = $r;
            if ($r['ust'] === null || $matrah <= $r['ust']) {
                break;
            }
        }
        // Matrah dilim sınırına tam eşitse bir sonraki liranın oranı (kullanıcıya "dilim sınırında" notu için).
        $sonraki = $tablo[$hit['no']] ?? null;
        $asan = $matrah - $hit['alt'];
        $vergi = $f['vergi'] ?? Tax::incomeTax($matrah, $tarife);
        $oran = $f['oran'] ?? $hit['oran'];
        return [
            'matrah' => $matrah,
            'tarife' => $tarife,
            'dilim' => $hit['no'],
            'oran' => $oran,
            'alt' => $hit['alt'],
            'ust' => $hit['ust'],
            'birikimli' => $hit['birikimli'],
            'asan' => $asan,
            'asanVergi' => $asan * $oran / 100,
            'vergi' => $vergi,
            'efektif' => $f['efektif'] ?? $vergi / $matrah * 100,
            'sonrakiSinir' => $hit['ust'] === null ? null : $hit['ust'] - $matrah,
            'sonrakiOran' => $sonraki === null ? null : $sonraki['oran'],
        ];
    }
}
