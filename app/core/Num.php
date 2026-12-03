<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Türkçe sayı girişi ve para biçimi. Tüm hesaplama araçları bunu kullanır
 * (istemci tarafı karşılığı: assets/js/calc-kit.js → Calc.num / Calc.tl).
 */
final class Num
{
    /**
     * "1.250,50" → 1250.5 · "10.000" → 10000 · "1250.5" → 1250.5 · "" → null · geçersiz → NAN
     */
    public static function parse(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        $neg = false;
        if (str_starts_with($s, '-')) {
            $neg = true;
            $s = ltrim(substr($s, 1));
        }
        if (str_contains($s, ',')) {
            $s = str_replace(',', '.', str_replace('.', '', $s));
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }
        if (!preg_match('/^\d+(\.\d+)?$/', $s)) {
            return NAN;
        }
        return $neg ? -(float) $s : (float) $s;
    }

    /** Geçerli, sonlu ve [min,max] aralığında mı? */
    public static function valid(?float $n, float $min = 0, float $max = 1e13): bool
    {
        return $n !== null && is_finite($n) && $n >= $min && $n <= $max;
    }

    public static function round2(float $n): float
    {
        return round($n + ($n >= 0 ? 1e-9 : -1e-9), 2);
    }

    /** 1234.5 → "1.234,50" */
    public static function tl(float $n, int $dec = 2): string
    {
        return number_format($n, $dec, ',', '.');
    }

    /** Oran/katsayı gösterimi: sondaki sıfırlar atılır. 21.75 → "21,75"; 15.0 → "15"; 7.59 → "7,59" */
    public static function format(float $n, int $maxDec = 2): string
    {
        $s = number_format($n, $maxDec, ',', '.');
        return str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}
