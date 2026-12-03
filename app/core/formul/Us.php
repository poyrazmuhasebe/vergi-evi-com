<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Gerçel üs x^y — formül dilinin üs() işlevi ve pow() kullanan araç kodları (yedek hesap) için ORTAK algoritma.
 *
 * Neden pow() değil: PHP pow(float, …) C kütüphanesinin pow'unu çağırır; glibc 2.28+ doğru yuvarlanmış değildir (ölçüm: gerçekçi
 * girdilerin ≈%0,09'unda 1 ULP) ve sonucu glibc sürümüne / işlemcinin FMA desteğine göre değişebilir; JS Math.pow ise PHP'den
 * ≈%10 girdide farklıdır. Burada yalnız IEEE 754 temel işlemleri (+ − × ÷) kullanılır: çift-çift (≈106 bit) ln (atanh serisi) ve
 * exp (ln2 indirgemesi, 1/1024 ölçekleme, Taylor, 10 kare alma), sonda tek yuvarlama. Sonuç pratikte doğru yuvarlanmıştır ve
 * assets/js/formul.js us() ile her platformda BİT DÜZEYİNDE aynıdır (dev/tests/formul.php: 1 milyon+ rastgele girdi).
 * docs/panel/formul-dil-ekleri.md §5.
 */
final class Us
{
    private const LN2 = [0.6931471805599453, 2.3190468138462996e-17];
    private const SQRT2 = 1.4142135623730951;
    private const INV_LN2 = 1.4426950408889634;
    /** 1/(2k+1), k = 0…23 (çift-çift) */
    private const ATANH = [[1.0, 0.0], [0.3333333333333333, 1.850371707708594e-17], [0.2, -1.1102230246251566e-17],
        [0.14285714285714285, 7.93016446160826e-18], [0.1111111111111111, 6.1679056923619804e-18], [0.09090909090909091, -2.523234146875356e-18],
        [0.07692307692307693, -4.270088556250602e-18], [0.06666666666666667, 9.251858538542971e-19], [0.058823529411764705, 8.163404592832033e-19],
        [0.05263157894736842, 2.921639538487254e-18], [0.047619047619047616, 2.64338815386942e-18], [0.043478260869565216, 1.206764157201257e-18],
        [0.04, -8.326672684688674e-19], [0.037037037037037035, 2.05596856412066e-18], [0.034482758620689655, 4.785444071660157e-19],
        [0.03225806451612903, 8.953411488912552e-19], [0.030303030303030304, -8.410780489584519e-19], [0.02857142857142857, 8.921435019309293e-19],
        [0.02702702702702703, -1.50030138462859e-18], [0.02564102564102564, 8.896017825522087e-19], [0.024390243902439025, -8.46206573647223e-19],
        [0.023255813953488372, 3.2273925134452225e-19], [0.022222222222222223, -8.480870326997723e-19], [0.02127659574468085, 5.167261417803255e-19]];
    /** 1/n!, n = 0…10 (çift-çift) */
    private const FAKT = [[1.0, 0.0], [1.0, 0.0], [0.5, 0.0], [0.16666666666666666, 9.25185853854297e-18], [0.041666666666666664, 2.3129646346357427e-18],
        [0.008333333333333333, 1.1564823173178714e-19], [0.001388888888888889, -5.300543954373577e-20], [0.0001984126984126984, 1.7209558293420705e-22],
        [2.48015873015873e-05, 2.1511947866775882e-23], [2.7557319223985893e-06, -1.858393274046472e-22], [2.755731922398589e-07, 2.3767714622250297e-23]];

    /**
     * x^y. pow() ile aynı özel durumlar: y = 0 → 1, x = 1 → 1, 0^(y<0) → INF, negatif x ve tam sayı olmayan y → NAN.
     * (Formül dili bunları Türkçe hata olarak bildirir; burada değer döner.)
     */
    public static function us(float $x, float $y): float
    {
        if (is_nan($x) || is_nan($y)) {
            return NAN;
        }
        if ($y == 0.0 || $x == 1.0) {
            return 1.0;
        }
        if ($x == 0.0) {
            return $y > 0 ? 0.0 : INF;
        }
        if (is_infinite($x) || is_infinite($y)) {
            return pow($x, $y); // formül dili sonsuzu zaten reddeder; araç kodu için tanımlı davranış
        }
        $neg = false;
        if ($x < 0) {
            if ($y !== floor($y)) {
                return NAN;
            }
            $ay = abs($y);
            $neg = $ay < 9007199254740992.0 && floor($ay / 2) * 2 !== $ay;
            $x = -$x;
        }
        $r = self::tam($x, $y) ?? self::exp(self::mulD(self::ln($x), $y));
        return $neg ? -$r : $r;
    }

    /**
     * Tam sayı üs (1–62) ve kısa mantis: x^y tam olarak bir tam sayı × 2^k ise doğrudan (en yakın çifte yuvarlama; tam orta nokta
     * durumları — ör. 2483,25^4 — çift-çift yaklaşımda yanlış tarafa düşebilir). Aksi halde null (genel yol).
     */
    private static function tam(float $x, float $y): ?float
    {
        if ($y < 1 || $y > 62 || $y !== floor($y)) {
            return null;
        }
        $b = unpack('J', pack('E', $x))[1];
        $ex = ($b >> 52) & 0x7FF;
        if ($ex === 0) {
            return null;
        }
        $m = ($b & 0xFFFFFFFFFFFFF) | 0x10000000000000;
        $e = $ex - 1075;
        while (($m & 1) === 0) {
            $m >>= 1;
            $e++;
        }
        $n = (int) $y;
        $bit = 0;
        for ($t = $m; $t > 0; $t >>= 1) {
            $bit++;
        }
        if ($bit * $n > 62) {
            return null;
        }
        $p = 1;
        for ($i = 0; $i < $n; $i++) {
            $p *= $m;
        }
        $k = $e * $n;
        return $k > 1023 ? INF : ((float) $p) * self::iki($k);
    }

    // --- çift-çift (hi, lo) aritmetiği: yalnız + − × ÷ (FMA yok; iki dilde aynı işlem sırası)
    private static function ts(float $a, float $b): array
    {
        $s = $a + $b;
        $bb = $s - $a;
        return [$s, ($a - ($s - $bb)) + ($b - $bb)];
    }

    private static function qts(float $a, float $b): array
    {
        $s = $a + $b;
        return [$s, $b - ($s - $a)];
    }

    private static function tp(float $a, float $b): array
    {
        $p = $a * $b;
        $t = 134217729.0 * $a;
        $ah = $t - ($t - $a);
        $al = $a - $ah;
        $t = 134217729.0 * $b;
        $bh = $t - ($t - $b);
        $bl = $b - $bh;
        return [$p, (($ah * $bh - $p) + $ah * $bl + $al * $bh) + $al * $bl];
    }

    private static function add(array $a, array $b): array
    {
        [$s, $e] = self::ts($a[0], $b[0]);
        [$t, $f] = self::ts($a[1], $b[1]);
        $e = $e + $t;
        [$s, $e] = self::qts($s, $e);
        $e = $e + $f;
        return self::qts($s, $e);
    }

    private static function mul(array $a, array $b): array
    {
        [$p, $e] = self::tp($a[0], $b[0]);
        $e = $e + ($a[0] * $b[1] + $a[1] * $b[0]);
        return self::qts($p, $e);
    }

    private static function mulD(array $a, float $d): array
    {
        [$p, $e] = self::tp($a[0], $d);
        $e = $e + $a[1] * $d;
        return self::qts($p, $e);
    }

    private static function div(array $a, array $b): array
    {
        $q1 = $a[0] / $b[0];
        $r = self::add($a, self::neg(self::mulD($b, $q1)));
        $q2 = $r[0] / $b[0];
        $r = self::add($r, self::neg(self::mulD($b, $q2)));
        $q3 = $r[0] / $b[0];
        return self::add(self::qts($q1, $q2), [$q3, 0.0]);
    }

    private static function neg(array $a): array
    {
        return [-$a[0], -$a[1]];
    }

    /** 2^k (tam; bit düzeyinde kurulur). */
    private static function iki(int $k): float
    {
        if ($k < -1022) {
            return self::iki($k + 600) * self::iki(-600);
        }
        if ($k > 1023) {
            return INF;
        }
        return unpack('E', pack('J', ($k + 1023) << 52))[1];
    }

    /** ln(x), x > 0 sonlu → çift-çift. */
    private static function ln(float $x): array
    {
        $b = unpack('J', pack('E', $x))[1];
        $ex = ($b >> 52) & 0x7FF;
        $duz = 0;
        if ($ex === 0) { // alt normal
            $x *= 18014398509481984.0; // 2^54
            $b = unpack('J', pack('E', $x))[1];
            $ex = ($b >> 52) & 0x7FF;
            $duz = -54;
        }
        $m = unpack('E', pack('J', ($b & 0xFFFFFFFFFFFFF) | 0x3FF0000000000000))[1];
        $e = $ex - 1023 + $duz;
        if ($m > self::SQRT2) {
            $m = $m / 2;
            $e++;
        }
        $s = self::div([$m - 1.0, 0.0], self::ts($m, 1.0));
        $s2 = self::mul($s, $s);
        $t = self::ATANH[23];
        for ($k = 22; $k >= 0; $k--) {
            $t = self::add(self::mul($t, $s2), self::ATANH[$k]);
        }
        $lnm = self::mul([2 * $s[0], 2 * $s[1]], $t);
        return self::add(self::mulD(self::LN2, (float) $e), $lnm);
    }

    /** exp(t) çift-çift girdi → double (tek yuvarlama). */
    private static function exp(array $t): float
    {
        if ($t[0] > 710.0) {
            return INF;
        }
        if ($t[0] < -746.0) {
            return 0.0;
        }
        $k = floor($t[0] * self::INV_LN2 + 0.5);
        $r = self::add($t, self::neg(self::mulD(self::LN2, $k)));
        $r = [$r[0] / 1024, $r[1] / 1024];
        $q = self::FAKT[10];
        for ($n = 9; $n >= 1; $n--) {
            $q = self::add(self::mul($q, $r), self::FAKT[$n]);
        }
        $p = self::mul($q, $r); // expm1(r)
        for ($i = 0; $i < 10; $i++) {
            $p = self::add([2 * $p[0], 2 * $p[1]], self::mul($p, $p));
        }
        $s = self::add([1.0, 0.0], $p);
        $k = (int) $k;
        return $k > 1023 ? ($s[0] * 2.0) * self::iki($k - 1) : $s[0] * self::iki($k);
    }
}
