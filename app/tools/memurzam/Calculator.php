<?php
declare(strict_types=1);

namespace App\Tools\Memurzam;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Memur maaş zammı: toplu sözleşme artışı + enflasyon farkı (yaklaşık, kalem bazlı değil).
 * Enflasyon farkı = max(0, (1 + önceki yarı yıl 6 aylık TÜFE) / (1 + o yarı yılın toplu sözleşme artışı) − 1),
 * yüzde olarak 2 haneye yuvarlanır (resmî duyurulardaki gibi). Yeni maaş = mevcut × (1 + fark) × (1 + yeni dönem artışı).
 * Emekli zammı aracı (app/tools/emeklizam) memur emeklileri için aynı hesabı kullanır. Görünümdeki JS ile birebir aynı.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır
 * (ilk hâli app/tools/memurzam/formul.json; dönem oranlarını takvimden bu sınıf bulur ve girdi olarak verir);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** 8. Dönem Toplu Sözleşme (2026–2027) artış oranları; dönem "YYYY-01" / "YYYY-07". */
    public const TOPLU_SOZLESME = '[["2026-01",11],["2026-07",7],["2027-01",5],["2027-07",4]]';

    /** @return array<string, float> dönem => artış yüzdesi (artan sıralı) */
    public static function topluSozlesme(?string $raw = null): array
    {
        $raw ??= Tax::get('memurzam_toplu_sozlesme', self::TOPLU_SOZLESME);
        $rows = json_decode($raw, true);
        if (!is_array($rows) || $rows === []) {
            $rows = json_decode(self::TOPLU_SOZLESME, true);
        }
        $out = [];
        foreach ($rows as $r) {
            if (is_array($r) && isset($r[0], $r[1]) && is_string($r[0]) && preg_match('/^\d{4}-(01|07)$/', $r[0]) && is_numeric($r[1])) {
                $out[$r[0]] = (float) $r[1];
            }
        }
        ksort($out);
        return $out;
    }

    /** "2027-01" → "2026-07"; "2027-07" → "2027-01". */
    public static function oncekiDonem(string $donem): string
    {
        [$y, $m] = explode('-', $donem);
        return $m === '01' ? ((int) $y - 1) . '-07' : $y . '-01';
    }

    /** Dönemden önceki yarı yılın enflasyon parametre son eki: "2027-01" → "2026_2", "2027-07" → "2027_1". */
    public static function yariYil(string $donem): string
    {
        [$y, $m] = explode('-', self::oncekiDonem($donem));
        return $y . '_' . ($m === '01' ? '1' : '2');
    }

    /** "2027-01" → "Ocak 2027" */
    public static function donemAdi(string $donem): string
    {
        [$y, $m] = explode('-', $donem);
        return ($m === '01' ? 'Ocak ' : 'Temmuz ') . $y;
    }

    /** Hesaplanabilir dönemler: kendisinden önceki dönemin toplu sözleşme oranı da bilinenler. @return string[] */
    public static function donemler(array $tsz): array
    {
        return array_values(array_filter(array_keys($tsz), static fn ($d) => isset($tsz[self::oncekiDonem($d)])));
    }

    /**
     * @param float $enf önceki yarı yılın 6 aylık TÜFE değişimi (%)
     * @param array<string, float> $tsz
     * @return array{donem: string, onceki: float, yeniOran: float, enf: float, fark: float, toplamArtis: float, yeniMaas: float, artisTutari: float}
     */
    public static function hesapla(float $mevcut, string $donem, float $enf, array $tsz): array
    {
        // Sonlu olmayan / aşırı büyük sayılar formüle aralık dışı bir değer (−1e6) olarak verilir: koddaki denetimle aynı hata ve sıra.
        $sn = static fn (float $x): float => is_finite($x) && abs($x) <= 1e15 ? $x : -1e6;
        $takvimde = preg_match('/^\d{4}-(01|07)$/', $donem) && isset($tsz[$donem]) && isset($tsz[self::oncekiDonem($donem)]);
        $f = Arac::sayilar('memurzam', [
            'mevcut_maas' => $sn($mevcut), 'donem_takvimde' => $takvimde ? 1.0 : 0.0, 'enflasyon' => $sn($enf),
            'onceki_donem_orani' => $takvimde ? $tsz[self::oncekiDonem($donem)] : 0.0, 'yeni_donem_orani' => $takvimde ? $tsz[$donem] : 0.0,
        ], ['onceki', 'yeniOran', 'fark', 'toplamArtis', 'yeniMaas', 'artisTutari']);
        if ($f !== null) {
            // Dönem oranları takvimdeki değerin kendisi (tür dahil) döner; formül çıktısı aynı sayıdır.
            return ['donem' => $donem, 'onceki' => $tsz[self::oncekiDonem($donem)], 'yeniOran' => $tsz[$donem], 'enf' => $enf, 'fark' => $f['fark'],
                'toplamArtis' => $f['toplamArtis'], 'yeniMaas' => $f['yeniMaas'], 'artisTutari' => $f['artisTutari']];
        }
        if (!is_finite($mevcut) || $mevcut <= 0 || $mevcut > 1e9) {
            throw new \InvalidArgumentException('Mevcut maaşı girin (0\'dan büyük olmalı).');
        }
        if (!preg_match('/^\d{4}-(01|07)$/', $donem) || !isset($tsz[$donem]) || !isset($tsz[self::oncekiDonem($donem)])) {
            throw new \InvalidArgumentException('Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.');
        }
        if (!is_finite($enf) || $enf < -50 || $enf > 200) {
            throw new \InvalidArgumentException('6 aylık enflasyon oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).');
        }
        $onceki = $tsz[self::oncekiDonem($donem)];
        $yeni = $tsz[$donem];
        $fark = max(0.0, round(((1 + $enf / 100) / (1 + $onceki / 100) - 1) * 100 + 1e-9, 2));
        $carpan = (1 + $fark / 100) * (1 + $yeni / 100);
        $yeniMaas = Num::round2($mevcut * $carpan);
        return [
            'donem' => $donem,
            'onceki' => $onceki,
            'yeniOran' => $yeni,
            'enf' => $enf,
            'fark' => $fark,
            'toplamArtis' => round(($carpan - 1) * 100 + 1e-9, 2),
            'yeniMaas' => $yeniMaas,
            'artisTutari' => Num::round2($yeniMaas - $mevcut),
        ];
    }
}
