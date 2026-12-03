<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

/**
 * Sunucuda üretilen, kütüphanesiz SVG grafikler (JS gerekmez; CSP'ye takılmaz — satır içi betik/olay niteliği yok).
 * Renkler CSS sınıflarıyla (assets/css/admin.css .zg-*), açık/koyu temaya uyar. Her sütunda <title> ipucu vardır;
 * grafiğin altında aynı veriler erişilebilir tablo olarak da verilir (görünüm dosyasında).
 */
final class Grafik
{
    /**
     * Gruplanmış sütun grafiği.
     * @param list<string> $etiketler x ekseni
     * @param array<string, array{0: string, 1: list<int>}> $seriler ad => [css sınıfı, değerler]
     */
    public static function sutun(array $etiketler, array $seriler, string $baslik): string
    {
        $n = count($etiketler);
        if ($n === 0) {
            return '';
        }
        $w = 760;
        $h = 220;
        $sol = 44;
        $alt = 26;
        $ust = 8;
        $max = 1;
        foreach ($seriler as [, $v]) {
            $max = max($max, ...array_map('intval', $v ?: [0]));
        }
        $adim = self::yuvarla($max);
        $tavan = $adim * 4;
        $alanW = $w - $sol - 6;
        $alanH = $h - $alt - $ust;
        $grupW = $alanW / $n;
        $sNo = count($seriler);
        $barW = max(1.0, ($grupW * 0.8) / max(1, $sNo));
        $svg = '<svg class="zg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($baslik) . '" preserveAspectRatio="xMidYMid meet">';
        for ($i = 0; $i <= 4; $i++) {
            $y = $ust + $alanH - $alanH * $i / 4;
            $svg .= '<line class="zg-izgara" x1="' . $sol . '" x2="' . ($w - 6) . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>'
                . '<text class="zg-eksen" x="' . ($sol - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . e(self::kisa($adim * $i)) . '</text>';
        }
        $her = max(1, (int) ceil($n / 12));
        foreach ($etiketler as $i => $et) {
            $x0 = $sol + $grupW * $i + $grupW * 0.1;
            $j = 0;
            foreach ($seriler as $ad => [$sinif, $v]) {
                $deg = (int) ($v[$i] ?? 0);
                $bh = $alanH * $deg / $tavan;
                $svg .= '<rect class="' . e($sinif) . '" x="' . round($x0 + $j * $barW, 1) . '" y="' . round($ust + $alanH - $bh, 1) . '" width="' . round($barW, 1)
                    . '" height="' . round($bh, 1) . '"><title>' . e($et . ' · ' . $ad . ': ' . number_format($deg, 0, ',', '.')) . '</title></rect>';
                $j++;
            }
            if ($i % $her === 0) {
                $svg .= '<text class="zg-eksen" x="' . round($sol + $grupW * ($i + 0.5), 1) . '" y="' . ($h - 8) . '" text-anchor="middle">' . e($et) . '</text>';
            }
        }
        return $svg . '</svg>';
    }

    /** Yatay oran çubuğu (dağılım tablolarında). */
    public static function cubuk(int $deger, int $max): string
    {
        $oran = $max > 0 ? min(100, round(100 * $deger / $max, 1)) : 0;
        return '<svg class="zg-cubuk" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true"><rect class="zg-arka" width="100" height="6"/>'
            . '<rect class="zg-on" width="' . $oran . '" height="6"/></svg>';
    }

    /** Eksen adımı: 1, 2, 5 × 10^k (tavan = 4 adım). */
    private static function yuvarla(int $max): int
    {
        $ham = max(1, (int) ceil($max / 4));
        $k = 10 ** (int) floor(log10($ham));
        foreach ([1, 2, 5, 10] as $c) {
            if ($c * $k >= $ham) {
                return (int) ($c * $k);
            }
        }
        return $ham;
    }

    private static function kisa(int $n): string
    {
        return $n >= 10000 ? number_format($n / 1000, 0, ',', '.') . ' B' : number_format($n, 0, ',', '.');
    }
}
