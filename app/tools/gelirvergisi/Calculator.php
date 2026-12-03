<?php
declare(strict_types=1);

namespace App\Tools\Gelirvergisi;

use App\Core\Formul\Arac;
use App\Core\Tax;

/**
 * Gelir vergisi hesabı (GVK md. 103): yıllık matraha ücret ya da ücret dışı tarife uygulanır.
 * Toplam vergi Tax::incomeTax ile hesaplanır; dilim dökümü aynı tarifeden (Tax::tariff) üretilir.
 * Aynı formül görünüm betiğinde Calc.incomeTax ile birebir tekrarlanır (views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa vergi, net, efektif ve marjinal oran ile doğrulama onunla hesaplanır
 * (ilk tanım app/tools/gelirvergisi/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Dilim dökümü (görüntüleme) her durumda tarifeden üretilir.
 */
final class Calculator
{
    /**
     * @return array{matrah: float, tarife: string, vergi: float, net: float, efektif: float, marjinal: float,
     *               dilimler: array<int, array{no:int, alt:float, ust:?float, oran:float, tutar:float, vergi:float}>}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $matrah, string $tarife = 'ucret'): array
    {
        $tarife = $tarife === 'diger' ? 'diger' : 'ucret';
        $f = Arac::sayilar('gelirvergisi', ['matrah' => $matrah, 'tarife' => $tarife], ['vergi', 'net', 'efektif', 'marjinal']);
        if ($f === null && (!is_finite($matrah) || $matrah <= 0 || $matrah > 1e12)) {
            throw new \InvalidArgumentException('Vergi matrahını girin (0\'dan büyük olmalı).');
        }
        $dilimler = [];
        $prev = 0.0;
        $marjinal = 0.0;
        foreach (Tax::tariff($tarife) as $i => [$limit, $rate]) {
            $upper = $limit === null ? $matrah : min($matrah, $limit);
            $tutar = max(0.0, $upper - $prev);
            if ($tutar > 0) {
                $marjinal = $rate;
                $dilimler[] = ['no' => $i + 1, 'alt' => $prev, 'ust' => $limit, 'oran' => $rate, 'tutar' => $tutar, 'vergi' => $tutar * $rate / 100];
            }
            if ($limit === null || $matrah <= $limit) {
                break;
            }
            $prev = $limit;
        }
        if ($f !== null) {
            return ['matrah' => $matrah, 'tarife' => $tarife] + $f + ['dilimler' => $dilimler];
        }
        $vergi = Tax::incomeTax($matrah, $tarife);
        return [
            'matrah' => $matrah,
            'tarife' => $tarife,
            'vergi' => $vergi,
            'net' => $matrah - $vergi,
            'efektif' => $vergi / $matrah * 100,
            'marjinal' => $marjinal,
            'dilimler' => $dilimler,
        ];
    }
}
