<?php
declare(strict_types=1);

namespace App\Tools\Kdvtevkifat;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Earsiv\Constants;

/**
 * KDV tevkifatı hesabı (3065 sayılı KDV Kanunu md. 9, KDV Genel Uygulama Tebliği I/C-2.1).
 *
 * Adımlar (her tutar kuruşa yuvarlanır, toplamlar yuvarlanmış tutarlardan oluşur):
 *   matrah    = KDV hariç tutar  (KDV dahil girildiyse tutar / (1 + oran/100))
 *   KDV       = matrah × oran / 100   (KDV dahil girişte: tutar − matrah)
 *   tevkifat  = KDV × pay / 10        (kısmi tevkifatta KDV dahil toplam alt sınırı aşmıyorsa 0)
 *   satıcının tahsil edeceği KDV = KDV − tevkifat
 *   fatura toplamı (KDV dahil)   = matrah + KDV
 *   alıcının satıcıya ödeyeceği  = fatura toplamı − tevkifat
 * Aynı formül görünüm betiğinde birebir tekrarlanır (views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap onunla yapılır (ilk tanım app/tools/kdvtevkifat/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const KDV_ORANLARI = [1, 10, 20];

    /** @return array<string, array{oran:int, aciklama:string}> Tevkifat kodları (e-Arşiv sabitlerinden, salt okunur). */
    public static function kodlar(): array
    {
        return Constants::TEVKIFAT_KODLARI;
    }

    /**
     * @return array{matrah: float, kdv: float, tevkifat: float, saticiKdv: float, toplam: float, odenecek: float,
     *               pay: int, oran: int, sinirAlti: bool}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $tutar, bool $kdvDahil, int $kdvOrani, int $pay, float $altSinir = 0.0, bool $sinirUygula = false): array
    {
        $f = Arac::sayilar('kdvtevkifat', ['tutar' => $tutar, 'tip' => $kdvDahil ? 'dahil' : 'haric', 'oran' => (float) $kdvOrani, 'pay' => (float) $pay,
            'altSinir' => $altSinir, 'sinir' => $sinirUygula ? 1.0 : 0.0], ['matrah', 'kdv', 'tevkifat', 'saticiKdv', 'toplam', 'odenecek', 'sinirAlti']);
        if ($f !== null) {
            return ['matrah' => $f['matrah'], 'kdv' => $f['kdv'], 'tevkifat' => $f['tevkifat'], 'saticiKdv' => $f['saticiKdv'], 'toplam' => $f['toplam'],
                'odenecek' => $f['odenecek'], 'pay' => $pay, 'oran' => $kdvOrani, 'sinirAlti' => $f['sinirAlti'] === 1.0];
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e13) {
            throw new \InvalidArgumentException('Tutarı girin (0\'dan büyük olmalı).');
        }
        if (!in_array($kdvOrani, self::KDV_ORANLARI, true)) {
            throw new \InvalidArgumentException('KDV oranı %1, %10 veya %20 olmalıdır.');
        }
        if ($pay < 1 || $pay > 10) {
            throw new \InvalidArgumentException('Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.');
        }
        $r = Num::round2(...);

        if ($kdvDahil) {
            $toplam = $r($tutar);
            $matrah = $r($tutar / (1 + $kdvOrani / 100));
            $kdv = $r($toplam - $matrah);
        } else {
            $matrah = $r($tutar);
            $kdv = $r($matrah * $kdvOrani / 100);
            $toplam = $r($matrah + $kdv);
        }
        // Kısmi tevkifatta, KDV dahil tutar alt sınırı (VUK 232 fatura düzenleme sınırı) aşmıyorsa tevkifat uygulanmaz.
        $sinirAlti = $sinirUygula && $pay < 10 && $toplam <= $altSinir;
        $tevkifat = $sinirAlti ? 0.0 : $r($kdv * $pay / 10);

        return [
            'matrah' => $matrah,
            'kdv' => $kdv,
            'tevkifat' => $tevkifat,
            'saticiKdv' => $r($kdv - $tevkifat),
            'toplam' => $toplam,
            'odenecek' => $r($toplam - $tevkifat),
            'pay' => $pay,
            'oran' => $kdvOrani,
            'sinirAlti' => $sinirAlti,
        ];
    }
}
