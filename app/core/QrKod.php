<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bağımlılıksız QR kod üretici (ISO/IEC 18004; bayt kipi, hata düzeltme M, sürüm 1–40, 8 maskeden en düşük cezalı olanı).
 * Yalnız iki adımlı doğrulama kurulumundaki otpauth:// adresini çizmek için yazıldı; çıktı satır içi SVG'dir
 * (betik yok, CSP ile uyumlu, sunucu dışına hiçbir veri gitmez — sır üçüncü taraf bir QR servisine gönderilmez).
 * Algoritma standarttaki adımları izler: veri kodlama → Reed–Solomon (GF(256), 0x11D) → blok serpiştirme →
 * işlev desenleri → zikzak yerleşim → maske + biçim/sürüm bilgisi.
 */
final class QrKod
{
    /** Blok başına hata düzeltme kod sözcüğü (M), indeks = sürüm */
    private const ECC_CW = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    /** Hata düzeltme blok sayısı (M) */
    private const ECC_BLOCKS = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];
    /** Biçim bilgisindeki M düzeyi kodu */
    private const ECL_FORMAT = 0;

    private int $version;
    private int $size;
    /** @var array<int, array<int, bool>> [y][x] */
    private array $modules = [];
    /** @var array<int, array<int, bool>> */
    private array $isFunction = [];

    private function __construct(string $data)
    {
        $len = strlen($data);
        for ($v = 1; $v <= 40; $v++) {
            $ccBits = $v <= 9 ? 8 : 16;
            if (4 + $ccBits + 8 * $len <= self::dataCodewords($v) * 8) {
                break;
            }
        }
        if ($v > 40) {
            throw new \InvalidArgumentException('QR kod için veri çok uzun.');
        }
        $this->version = $v;
        $this->size = $v * 4 + 17;
        $row = array_fill(0, $this->size, false);
        $this->modules = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);

        // Bit akışı
        $bits = [];
        $put = static function (int $val, int $n) use (&$bits): void {
            for ($i = $n - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };
        $put(0b0100, 4);
        $put($len, $v <= 9 ? 8 : 16);
        for ($i = 0; $i < $len; $i++) {
            $put(ord($data[$i]), 8);
        }
        $cap = self::dataCodewords($v) * 8;
        $put(0, min(4, $cap - count($bits)));
        $put(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $cap; $pad ^= 0xEC ^ 0x11) {
            $put($pad, 8);
        }
        $bytes = [];
        foreach (array_chunk($bits, 8) as $b) {
            $x = 0;
            foreach ($b as $bit) {
                $x = ($x << 1) | $bit;
            }
            $bytes[] = $x;
        }

        $this->drawFunctionPatterns();
        $this->drawCodewords($this->addEccAndInterleave($bytes));

        $best = 0;
        $minPenalty = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $this->applyMask($m);
            $this->drawFormatBits($m);
            $p = $this->penalty();
            if ($p < $minPenalty) {
                $best = $m;
                $minPenalty = $p;
            }
            $this->applyMask($m); // geri al (XOR)
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    /** @return array<int, array<int, bool>> [y][x] koyu modül matrisi */
    public static function matrix(string $data): array
    {
        return (new self($data))->modules;
    }

    /** Satır içi SVG (4 modül sessiz bölge). Boyut CSS ile verilir; viewBox ölçeklenir. */
    public static function svg(string $data, string $label = 'QR kod'): string
    {
        $q = new self($data);
        $n = $q->size + 8;
        $d = '';
        foreach ($q->modules as $y => $row) {
            $x = 0;
            while ($x < $q->size) {
                if (!$row[$x]) {
                    $x++;
                    continue;
                }
                $start = $x;
                while ($x < $q->size && $row[$x]) {
                    $x++;
                }
                $d .= 'M' . ($start + 4) . ' ' . ($y + 4) . 'h' . ($x - $start) . 'v1h-' . ($x - $start) . 'z';
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $n . ' ' . $n . '" role="img" aria-label="' . e($label)
            . '" shape-rendering="crispEdges" class="qr-kod"><rect width="' . $n . '" height="' . $n . '" fill="#fff"/><path fill="#000" d="' . $d . '"/></svg>';
    }

    public function version(): int
    {
        return $this->version;
    }

    // ---------- Kapasite ----------

    private static function rawDataModules(int $v): int
    {
        $r = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $na = intdiv($v, 7) + 2;
            $r -= (25 * $na - 10) * $na - 55;
            if ($v >= 7) {
                $r -= 36;
            }
        }
        return $r;
    }

    private static function dataCodewords(int $v): int
    {
        return intdiv(self::rawDataModules($v), 8) - self::ECC_CW[$v] * self::ECC_BLOCKS[$v];
    }

    // ---------- Reed–Solomon ----------

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    /** @return int[] */
    private static function rsDivisor(int $degree): array
    {
        $r = array_fill(0, $degree, 0);
        $r[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $r[$j] = self::gfMul($r[$j], $root);
                if ($j + 1 < $degree) {
                    $r[$j] ^= $r[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }
        return $r;
    }

    /** @param int[] $data @param int[] $div @return int[] */
    private static function rsRemainder(array $data, array $div): array
    {
        $r = array_fill(0, count($div), 0);
        foreach ($data as $b) {
            $f = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($div as $i => $c) {
                $r[$i] ^= self::gfMul($c, $f);
            }
        }
        return $r;
    }

    /** @param int[] $data @return int[] */
    private function addEccAndInterleave(array $data): array
    {
        $v = $this->version;
        $numBlocks = self::ECC_BLOCKS[$v];
        $eccLen = self::ECC_CW[$v];
        $raw = intdiv(self::rawDataModules($v), 8);
        $numShort = $numBlocks - $raw % $numBlocks;
        $shortLen = intdiv($raw, $numBlocks);
        $div = self::rsDivisor($eccLen);
        $blocks = [];
        $k = 0;
        for ($i = 0; $i < $numBlocks; $i++) {
            $datLen = $shortLen - $eccLen + ($i < $numShort ? 0 : 1);
            $dat = array_slice($data, $k, $datLen);
            $k += $datLen;
            $ecc = self::rsRemainder($dat, $div);
            if ($i < $numShort) {
                $dat[] = 0;
            }
            $blocks[] = array_merge($dat, $ecc);
        }
        $out = [];
        $bl = count($blocks[0]);
        for ($i = 0; $i < $bl; $i++) {
            foreach ($blocks as $j => $b) {
                if ($i !== $shortLen - $eccLen || $j >= $numShort) {
                    $out[] = $b[$i];
                }
            }
        }
        return $out;
    }

    // ---------- Desenler ----------

    private function set(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    /** @return int[] */
    private function alignmentPositions(): array
    {
        $v = $this->version;
        if ($v === 1) {
            return [];
        }
        $na = intdiv($v, 7) + 2;
        $step = $v === 32 ? 26 : intdiv($v * 4 + $na * 2 + 1, $na * 2 - 2) * 2;
        $r = array_fill(0, $na, 0);
        $r[0] = 6;
        for ($i = $na - 1, $pos = $this->size - 7; $i >= 1; $i--, $pos -= $step) {
            $r[$i] = $pos;
        }
        return $r;
    }

    private function drawFunctionPatterns(): void
    {
        $s = $this->size;
        for ($i = 0; $i < $s; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$s - 4, 3], [3, $s - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $xx = $cx + $dx;
                    $yy = $cy + $dy;
                    if ($xx >= 0 && $xx < $s && $yy >= 0 && $yy < $s) {
                        $this->set($xx, $yy, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }
        $ap = $this->alignmentPositions();
        $na = count($ap);
        for ($i = 0; $i < $na; $i++) {
            for ($j = 0; $j < $na; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $na - 1) || ($i === $na - 1 && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($ap[$i] + $dx, $ap[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormatBits(0);
        if ($this->version >= 7) {
            $rem = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($this->version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $s - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (self::ECL_FORMAT << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $b = static fn (int $i): bool => (($bits >> $i) & 1) === 1;
        $s = $this->size;
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $b($i));
        }
        $this->set(8, 7, $b(6));
        $this->set(8, 8, $b(7));
        $this->set(7, 8, $b(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $b($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($s - 1 - $i, 8, $b($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $s - 15 + $i, $b($i));
        }
        $this->set(8, $s - 8, true);
    }

    /** @param int[] $data */
    private function drawCodewords(array $data): void
    {
        $s = $this->size;
        $total = count($data) * 8;
        $i = 0;
        for ($right = $s - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $s; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $up = (($right + 1) & 2) === 0;
                    $y = $up ? $s - 1 - $vert : $vert;
                    if (!$this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $m): void
    {
        $s = $this->size;
        for ($y = 0; $y < $s; $y++) {
            for ($x = 0; $x < $s; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }
                $inv = match ($m) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($inv) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    /** Standart ceza puanı (kural 1: 5+ aynı renk dizisi, 2: 2×2 blok, 3: bulucuya benzer desen, 4: koyu oranı). */
    private function penalty(): int
    {
        $s = $this->size;
        $p = 0;
        $pat = [[true, false, true, true, true, false, true, false, false, false, false], [false, false, false, false, true, false, true, true, true, false, true]];
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $s; $a++) {
                $run = 0;
                $prev = null;
                $line = [];
                for ($b = 0; $b < $s; $b++) {
                    $c = $pass === 0 ? $this->modules[$a][$b] : $this->modules[$b][$a];
                    $line[] = $c;
                    if ($c === $prev) {
                        $run++;
                        if ($run === 5) {
                            $p += 3;
                        } elseif ($run > 5) {
                            $p++;
                        }
                    } else {
                        $run = 1;
                        $prev = $c;
                    }
                }
                for ($b = 0; $b + 11 <= $s; $b++) {
                    foreach ($pat as $pt) {
                        if (array_slice($line, $b, 11) === $pt) {
                            $p += 40;
                        }
                    }
                }
            }
        }
        $dark = 0;
        for ($y = 0; $y < $s; $y++) {
            for ($x = 0; $x < $s; $x++) {
                $c = $this->modules[$y][$x];
                $dark += $c ? 1 : 0;
                if ($x + 1 < $s && $y + 1 < $s && $c === $this->modules[$y][$x + 1] && $c === $this->modules[$y + 1][$x] && $c === $this->modules[$y + 1][$x + 1]) {
                    $p += 3;
                }
            }
        }
        $total = $s * $s;
        $k = intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1;
        return $p + max(0, $k) * 10;
    }
}
