<?php
declare(strict_types=1);

namespace App\Tools\Maas;

use App\Core\Num;

/**
 * Maaş zammı karşılaştırması (maas aracının kipi): brüt zam → yeni net ve net fark.
 *
 *   yeni brüt = kuruş(brüt × (1 + oran / 100))  |  kuruş(brüt + zam tutarı)  |  girilen zamlı brüt
 *   Senaryo A (zamsız): 12 ay brüt                       → Bordro::yil
 *   Senaryo B (zamlı) : zam ayından (Ocak dahil) itibaren yeni brüt → Bordro::yil (kümülatif GV matrahı sürer)
 *   Zam ayındaki net fark = B.net − A.net; net zam oranı = (B.net / A.net − 1) × 100; yıllık fark = ΣB − ΣA (kuruşa).
 * Kümülatif vergi matrahı yüzünden sonraki aylarda net fark azalabilir; aylık fark tablosu 'karsilastirma' satırlarıdır.
 * Yasal parametre eklemez: Bordro parametreleri (asgari ücret, oranlar, tavan, GV tarifesi) aynen kullanılır.
 *
 * Formül sistemi: yayındaki maas formülü (app/tools/maas/formul.json, karsilastir = 1) varsa hesap onunla (Formulden::maasZam);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek). JS karşılığı assets/js/tools/maas.js (zamHesap).
 */
final class Zam
{
    /** Zam türleri (form değeri => etiket). */
    public const TIPLER = ['oran' => 'Oran (%)', 'tutar' => 'Tutar (TL)', 'brut' => 'Zamlı brüt (TL)'];
    public const AZAMI_ORAN = 1000.0;

    /**
     * Form değerlerinden karşılaştırma girdileri. Boş değer 0 sayılır (doğrulama mesajı verir); sayı olmayan değer hata.
     * @return array{tip:string, deger:float, ay:int}
     * @throws \InvalidArgumentException
     */
    public static function formdan(string $tip, string $deger, string $ay): array
    {
        if (!isset(self::TIPLER[$tip])) {
            throw new \InvalidArgumentException('Zam türünü seçin (oran, tutar ya da zamlı brüt).');
        }
        $d = trim($deger) === '' ? 0.0 : Num::parse($deger);
        if ($d === null || is_nan($d)) {
            throw new \InvalidArgumentException('Zam değerini yalnızca rakam ve ondalık için virgülle girin (ör. 10 ya da 5.000,00).');
        }
        return ['tip' => $tip, 'deger' => $d, 'ay' => preg_match('/^\d{1,2}$/', trim($ay)) ? (int) trim($ay) : 0];
    }

    /**
     * @param int $zamAy zammın geçerli olduğu takvim ayı (1–12)
     * @param string $tip oran | tutar | brut
     * @param float $deger zam oranı (%), zam tutarı (TL) ya da zamlı brüt (TL)
     * @return array{rows: array, toplam: array, ozet: array<string, float>, karsilastirma: array}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $brut, int $zamAy, string $tip, float $deger, float $puan, array $p): array
    {
        $f = Formulden::maasZam($brut, $zamAy, $tip, $deger, $puan, $p);
        if ($f !== null) {
            return $f;
        }
        // Formüldeki doğrulama sırası: brüt (Bordro::check), zam ayı, zam değeri, zamlı brüt üst sınırı
        Bordro::check($brut);
        if ($zamAy < 1 || $zamAy > 12) {
            throw new \InvalidArgumentException('Zam ayını seçin (Ocak–Aralık).');
        }
        if (!isset(self::TIPLER[$tip])) {
            throw new \InvalidArgumentException('Zam türünü seçin (oran, tutar ya da zamlı brüt).');
        }
        if ($tip === 'oran' && !($deger > 0)) {
            throw new \InvalidArgumentException('Zam oranını 0\'dan büyük girin.');
        }
        if ($tip === 'oran' && !($deger <= self::AZAMI_ORAN)) {
            throw new \InvalidArgumentException('Zam oranı en fazla %1.000 olabilir.');
        }
        if ($tip === 'tutar' && !($deger > 0)) {
            throw new \InvalidArgumentException('Zam tutarını 0\'dan büyük girin.');
        }
        if ($tip === 'brut' && !($deger > $brut)) {
            throw new \InvalidArgumentException('Zamlı brüt mevcut brütten büyük olmalıdır.');
        }
        $yeni = match ($tip) {
            'oran' => Num::round2($brut * (1 + $deger / 100)),
            'tutar' => Num::round2($brut + $deger),
            default => $deger,
        };
        if (!($yeni <= 1e8)) {
            throw new \InvalidArgumentException('Zamlı brüt ücret en fazla 100.000.000 TL olabilir.');
        }
        $brutler = array_fill(0, 12, $brut);
        for ($i = $zamAy - 1; $i < 12; $i++) {
            $brutler[$i] = $yeni;
        }
        $a = Bordro::yil(array_fill(0, 12, $brut), $p, $puan);
        $b = Bordro::yil($brutler, $p, $puan);
        $eski = $a['rows'][$zamAy - 1]['net'];
        $yeniNet = $b['rows'][$zamAy - 1]['net'];
        $netFark = Num::round2($yeniNet - $eski);
        $ozet = [
            'yeniBrut' => $yeni,
            'eskiNet' => $eski,
            'yeniNet' => $yeniNet,
            'netFark' => $netFark,
            'netZamOrani' => $eski > 0 ? Num::round2(($yeniNet / $eski - 1) * 100) : 0.0,
            'brutZamOrani' => Num::round2(($yeni / $brut - 1) * 100),
            'kesintiFark' => Num::round2(($yeni - $brut) - $netFark),
            'maliyetFark' => Num::round2($b['rows'][$zamAy - 1]['maliyet'] - $a['rows'][$zamAy - 1]['maliyet']),
            'yillikNetFark' => Num::round2($b['toplam']['net'] - $a['toplam']['net']),
            'yillikMaliyetFark' => Num::round2($b['toplam']['maliyet'] - $a['toplam']['maliyet']),
        ];
        $aylar = [];
        foreach ($a['rows'] as $i => $r) {
            $aylar[] = ['ay' => $r['ay'], 'eskiNet' => $r['net'], 'yeniNet' => $b['rows'][$i]['net'], 'netFark' => Num::round2($b['rows'][$i]['net'] - $r['net']),
                'eskiMaliyet' => $r['maliyet']];
        }
        return ['rows' => $b['rows'], 'toplam' => $b['toplam'], 'ozet' => $ozet, 'karsilastirma' => $aylar];
    }
}
