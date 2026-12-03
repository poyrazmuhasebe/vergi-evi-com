<?php
declare(strict_types=1);

namespace App\Tools\Emeklizam;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Memurzam\Calculator as Memur;

/**
 * Emekli zammı. SSK (4/a) ve Bağ-Kur (4/b): 5510 md. 55/2 — aylık, önceki 6 aylık TÜFE değişimi kadar artırılır
 * (negatif değişimde aylık düşürülmez). Artış sonrası aylık kanunla belirlenen en düşük aylığın altında kalırsa
 * ödeme en düşük aylığa tamamlanır. Memur emeklisi (5434): memur aylık katsayısı artışı kadar (toplu sözleşme +
 * enflasyon farkı; App\Tools\Memurzam\Calculator). Görünümdeki JS ile birebir aynı.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır
 * (ilk hâli app/tools/emeklizam/formul.json; dönem oranlarını takvimden bu sınıf bulur ve girdi olarak verir);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const STATULER = ['ssk' => 'SSK (4/a)', 'bagkur' => 'Bağ-Kur (4/b)', 'memur' => 'Memur emeklisi (5434)'];

    /**
     * @param float $tufe önceki yarı yılın 6 aylık TÜFE değişimi (%)
     * @param array<string, float> $tsz memur toplu sözleşme oranları (dönem => %)
     * @return array<string, mixed>
     */
    public static function hesapla(float $mevcut, string $statu, string $donem, float $tufe, array $tsz, float $enDusuk): array
    {
        // Sonlu olmayan / aşırı büyük sayılar formüle aralık dışı bir değer (−1e6) olarak verilir: koddaki denetimle aynı hata ve sıra.
        $sn = static fn (float $x): float => is_finite($x) && abs($x) <= 1e15 ? $x : -1e6;
        $bicim = preg_match('/^\d{4}-(01|07)$/', $donem) === 1;
        $takvimde = $bicim && isset($tsz[$donem]) && isset($tsz[Memur::oncekiDonem($donem)]);
        $f = Arac::sayilar('emeklizam', [
            'statu' => $statu, 'mevcut_aylik' => $sn($mevcut), 'tufe' => $sn($tufe), 'en_dusuk_aylik' => $enDusuk,
            'donem_bicimi_uygun' => $bicim ? 1.0 : 0.0, 'donem_takvimde' => $takvimde ? 1.0 : 0.0,
            'onceki_donem_orani' => $takvimde ? (float) $tsz[Memur::oncekiDonem($donem)] : 0.0, 'yeni_donem_orani' => $takvimde ? (float) $tsz[$donem] : 0.0,
        ], ['oran', 'fark', 'tsz', 'yeniAylik', 'artisTutari', 'enDusukUygulanir', 'odenecek', 'ilave']);
        if ($f !== null) {
            return ['statu' => $statu, 'oran' => $f['oran'], 'fark' => $f['fark'], 'tsz' => $statu === 'memur' ? $tsz[$donem] : $f['tsz'], 'yeniAylik' => $f['yeniAylik'],
                'artisTutari' => $f['artisTutari'], 'enDusukUygulanir' => $f['enDusukUygulanir'] !== 0.0, 'odenecek' => $f['odenecek'], 'ilave' => $f['ilave']];
        }
        if (!isset(self::STATULER[$statu])) {
            throw new \InvalidArgumentException('Emeklilik statüsünü seçin: SSK, Bağ-Kur ya da memur emeklisi.');
        }
        if (!is_finite($mevcut) || $mevcut <= 0 || $mevcut > 1e9) {
            throw new \InvalidArgumentException('Mevcut aylığı girin (0\'dan büyük olmalı).');
        }
        if (!is_finite($tufe) || $tufe < -50 || $tufe > 200) {
            throw new \InvalidArgumentException('6 aylık TÜFE oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).');
        }
        if ($statu === 'memur') {
            $m = Memur::hesapla($mevcut, $donem, $tufe, $tsz);
            return [
                'statu' => $statu,
                'oran' => $m['toplamArtis'],
                'fark' => $m['fark'],
                'tsz' => $m['yeniOran'],
                'yeniAylik' => $m['yeniMaas'],
                'artisTutari' => $m['artisTutari'],
                'enDusukUygulanir' => false,
                'odenecek' => $m['yeniMaas'],
                'ilave' => 0.0,
            ];
        }
        if (!preg_match('/^\d{4}-(01|07)$/', $donem)) {
            throw new \InvalidArgumentException('Zam dönemini listeden seçin.');
        }
        $oran = max(0.0, $tufe);
        $yeni = Num::round2($mevcut * (1 + $oran / 100));
        $alt = $enDusuk > 0 && $yeni < $enDusuk;
        return [
            'statu' => $statu,
            'oran' => $oran,
            'fark' => 0.0,
            'tsz' => 0.0,
            'yeniAylik' => $yeni,
            'artisTutari' => Num::round2($yeni - $mevcut),
            'enDusukUygulanir' => $alt,
            'odenecek' => $alt ? Num::round2($enDusuk) : $yeni,
            'ilave' => $alt ? Num::round2($enDusuk - $yeni) : 0.0,
        ];
    }
}
