<?php
declare(strict_types=1);

namespace App\Tools\Fgk;

use App\Core\Num;
use App\Core\Tax;

/**
 * Finansman gider kısıtlaması (GVK md. 41/9, KVK md. 11/1-i; oran: 3490 sayılı Cumhurbaşkanı Kararı, %10, 01.01.2021'den).
 *
 * - Aşan yabancı kaynak = yabancı kaynak − öz kaynak (öz kaynak sıfır veya negatifse yabancı kaynağın tamamı)
 * - Aşım oranı = aşan yabancı kaynak ÷ yabancı kaynak
 * - Kısıtlamaya konu gider = (finansman giderleri − yatırım maliyetine eklenenler) × aşım oranı
 * - KKEG = kısıtlamaya konu gider × oran (%10); kuruşa yuvarlanır.
 * Kredi kuruluşları, finansal kuruluşlar, finansal kiralama, faktoring ve finansman şirketleri kapsam dışıdır.
 * Aynı hesap assets/js/tools/fgk.js'te tekrarlanır.
 */
final class Calculator
{
    public static function oran(): float
    {
        return (float) str_replace(',', '.', Tax::get('fgk_oran', '10'));
    }

    /**
     * @return array{asan: float, asimOrani: float, netGider: float, konu: float, kkeg: float, oran: float, kapsamDisi: bool, kisitYok: bool}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $yabanci, float $ozkaynak, float $gider, float $yatirim, float $oran, bool $kapsamDisi = false): array
    {
        if (is_nan($yabanci) || $yabanci < 0 || $yabanci > 1e13) {
            throw new \InvalidArgumentException('Yabancı kaynak toplamını 0 veya pozitif bir tutar olarak girin.');
        }
        if (is_nan($ozkaynak) || abs($ozkaynak) > 1e13) {
            throw new \InvalidArgumentException('Öz kaynak tutarını girin (negatifse başına eksi yazın).');
        }
        if (is_nan($gider) || $gider < 0 || $gider > 1e13) {
            throw new \InvalidArgumentException('Finansman giderlerini 0 veya pozitif bir tutar olarak girin.');
        }
        if (is_nan($yatirim) || $yatirim < 0 || $yatirim > $gider) {
            throw new \InvalidArgumentException('Yatırım maliyetine eklenen tutar 0 ile finansman giderleri arasında olmalıdır.');
        }
        if (is_nan($oran) || $oran < 0 || $oran > 10) {
            throw new \InvalidArgumentException('Kısıtlama oranı 0 ile 10 arasında olmalıdır.');
        }
        $asan = max(0.0, $yabanci - max(0.0, $ozkaynak));
        $asimOrani = $yabanci > 0 ? $asan / $yabanci : 0.0;
        $netGider = $gider - $yatirim;
        $konu = $kapsamDisi ? 0.0 : $netGider * $asimOrani;
        return [
            'asan' => $asan,
            'asimOrani' => $asimOrani,
            'netGider' => $netGider,
            'konu' => $konu,
            'kkeg' => Num::round2($konu * $oran / 100),
            'oran' => $oran,
            'kapsamDisi' => $kapsamDisi,
            'kisitYok' => !$kapsamDisi && $asan <= 0,
        ];
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; betikle aynı sıra ve metinler).
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, float $oran): array
    {
        $keys = ['yabanci', 'ozkaynak', 'gider', 'yatirim'];
        $n = [];
        foreach ($keys as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        $hata = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => $alan];
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 85.000.000,00).', $bad);
        }
        $eksik = array_keys(array_filter(['yabanci' => $n['yabanci'], 'ozkaynak' => $n['ozkaynak'], 'gider' => $n['gider']], static fn (?float $x): bool => $x === null));
        if ($eksik) {
            return $hata('Yabancı kaynak, öz kaynak ve finansman gideri tutarlarını girin.', $eksik);
        }
        try {
            $sonuc = self::hesapla($n['yabanci'], $n['ozkaynak'], $n['gider'], $n['yatirim'] ?? 0.0, $oran, ($in['kapsam'] ?? '') === 'finans');
        } catch (\InvalidArgumentException $e) {
            $alan = match (true) {
                str_starts_with($e->getMessage(), 'Yabancı') => ['yabanci'],
                str_starts_with($e->getMessage(), 'Öz') => ['ozkaynak'],
                str_starts_with($e->getMessage(), 'Finansman') => ['gider'],
                str_starts_with($e->getMessage(), 'Yatırım') => ['yatirim'],
                default => [],
            };
            return $hata($e->getMessage(), $alan);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
