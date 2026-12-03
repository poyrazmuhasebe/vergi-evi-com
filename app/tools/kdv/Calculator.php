<?php
declare(strict_types=1);

namespace App\Tools\Kdv;

use App\Core\Formul\Arac;

/**
 * KDV hesabı (3065 s. KDV Kanunu md. 20, 28): KDV hariç tutarda matrah = tutar; KDV dahil tutarda
 * matrah = tutar / (1 + oran/100); KDV = matrah × oran / 100; toplam = matrah + KDV. Yuvarlama yapılmaz (gösterimde kuruş).
 * İstemci karşılığı assets/js/tools/kdv.js.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap onunla yapılır (ilk tanım app/tools/kdv/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** @return array{matrah: float, kdv: float, toplam: float} */
    public static function hesapla(float $tutar, int|float $oran, string $tip): array
    {
        $tip = $tip === 'dahil' ? 'dahil' : 'haric';
        $f = Arac::sayilar('kdv', ['tutar' => $tutar, 'oran' => (float) $oran, 'tip' => $tip], ['matrah', 'kdv', 'toplam']);
        if ($f !== null) {
            return $f;
        }
        $matrah = $tip === 'dahil' ? $tutar / (1 + $oran / 100) : $tutar;
        $kdv = $matrah * $oran / 100;
        return ['matrah' => $matrah, 'kdv' => $kdv, 'toplam' => $matrah + $kdv];
    }
}
