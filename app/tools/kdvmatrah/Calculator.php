<?php
declare(strict_types=1);

namespace App\Tools\Kdvmatrah;

use App\Core\Formul\Arac;

/**
 * İki (ve üç) bilinmeyenli KDV matrahı ayrıştırma.
 *
 * Bilinenler: toplam matrah M (veya KDV dahil genel toplam T → M = T − K), toplam KDV K, oranlar r1, r2 (, r3).
 *   m1 + m2 = M
 *   r1·m1 + r2·m2 = K          ⇒  m1 = (K − r2·M) / (r1 − r2),  m2 = M − m1
 * Yuvarlama (kaynak Excel ile aynı): m1 kuruşa yuvarlanır, m2 = M − m1; k1 = m1·r1 yuvarlanır, k2 = K − k1.
 * Böylece matrah, KDV ve genel toplam sağlaması her zaman 0 olur; k2 ile m2·r2 arasındaki fark ayrıca raporlanır.
 *
 * Üç oranda iki denklem üç bilinmeyen vardır: tek çözüm yoktur. Bir gruptan bir değer biliniyorsa kalan ikisi çözülür;
 * bilinmiyorsa her grubun negatif olmayan çözümler içindeki en düşük/en yüksek değeri (aralık) verilir.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/kdvmatrah/formul.json;
 * islem = iki | uc_bilinen | uc_aralik); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Tutar içeren
 * "oluşamaz" ve "fark var" iletileri kodda, formülün verdiği sayılarla üretilir.
 */
final class Calculator
{
    public const EPS = 0.005;
    private const CIKTILAR = ['olusamaz', 'kdv_alt', 'kdv_ust', 'matrah1', 'kdv1', 'toplam1', 'matrah2', 'kdv2', 'toplam2', 'fark', 'genel_toplam',
        'bilinen_matrah', 'bilinen_kdv', 'bilinen_toplam', 'en_az1', 'en_cok1', 'en_az2', 'en_cok2', 'en_az3', 'en_cok3'];

    /**
     * Yayındaki formülle hesap (null → koddaki hesap). Sonlu olmayan tutar/oran formüle verilmez (koddaki hesap).
     * @param float[] $rates
     * @return array<string, float>|null
     */
    private static function formul(string $islem, float $M, float $K, array $rates, int $idx = 0, string $type = 'matrah', float $value = 0.0): ?array
    {
        foreach ([$M, $K, $value, ...$rates] as $x) {
            if (!is_finite($x)) {
                return null;
            }
        }
        return Arac::sayilar('kdvmatrah', ['islem' => $islem, 'matrah' => $M, 'kdv' => $K, 'oran1' => (float) $rates[0], 'oran2' => (float) $rates[1],
            'oran3' => (float) ($rates[2] ?? 0.0), 'bilinen_sira' => (float) $idx, 'bilinen_tur' => $type, 'bilinen_deger' => $value], self::CIKTILAR);
    }

    /** Formül çıktısından split2 sonucu (iletiler kodda). @param float[] $f */
    private static function ikiSonuc(array $f, float $M, float $K, float $r1, float $r2): array
    {
        if ($f['olusamaz'] === 1.0) {
            throw new \InvalidArgumentException(sprintf(
                'Bu KDV tutarı %%%s ve %%%s oranlarıyla oluşamaz. Bu oranlarla toplam KDV %s TL ile %s TL arasında olmalı. Oranları veya tutarları kontrol edin.',
                self::fmtRate($r1), self::fmtRate($r2), number_format($f['kdv_alt'], 2, ',', '.'), number_format($f['kdv_ust'], 2, ',', '.')
            ));
        }
        return [
            'rows' => [
                ['oran' => $r1, 'matrah' => $f['matrah1'], 'kdv' => $f['kdv1'], 'toplam' => $f['toplam1']],
                ['oran' => $r2, 'matrah' => $f['matrah2'], 'kdv' => $f['kdv2'], 'toplam' => $f['toplam2']],
            ],
            'M' => $M, 'K' => $K, 'T' => $f['genel_toplam'],
            'fark' => $f['fark'],
            'uyari' => abs($f['fark']) > 0.05
                ? sprintf('%%%s grubunda KDV ile "matrah × oran" arasında %s TL fark var. Girdilerde yuvarlama dışı bir tutarsızlık olabilir.', self::fmtRate($r2), number_format(abs($f['fark']), 2, ',', '.'))
                : null,
        ];
    }

    /** @return array{M: float, K: float, T: float} */
    public static function totals(string $mode, float $a, float $kdv): array
    {
        // mode 'toplam': a = KDV dahil genel toplam · 'matrah': a = matrah toplamı
        $M = $mode === 'matrah' ? $a : $a - $kdv;
        return ['M' => round($M, 2), 'K' => round($kdv, 2), 'T' => round($M + $kdv, 2)];
    }

    /**
     * @return array{rows: array<int, array{oran: float, matrah: float, kdv: float, toplam: float}>, M: float, K: float, T: float,
     *               fark: float, uyari: ?string}
     * @throws \InvalidArgumentException
     */
    public static function split2(float $M, float $K, float $r1, float $r2): array
    {
        $f = self::formul('iki', $M, $K, [$r1, $r2]);
        if ($f !== null) {
            return self::ikiSonuc($f, $M, $K, $r1, $r2);
        }
        self::check($M, $K, [$r1, $r2]);
        $raw1 = ($K - $r2 / 100 * $M) / (($r1 - $r2) / 100);
        $raw2 = $M - $raw1;
        if ($raw1 < -self::EPS || $raw2 < -self::EPS) {
            [$lo, $hi] = [min($r1, $r2), max($r1, $r2)];
            throw new \InvalidArgumentException(sprintf(
                'Bu KDV tutarı %%%s ve %%%s oranlarıyla oluşamaz. Bu oranlarla toplam KDV %s TL ile %s TL arasında olmalı. Oranları veya tutarları kontrol edin.',
                self::fmtRate($r1), self::fmtRate($r2),
                number_format($M * $lo / 100, 2, ',', '.'), number_format($M * $hi / 100, 2, ',', '.')
            ));
        }
        $m1 = round(max(0, $raw1), 2);
        $m2 = round($M - $m1, 2);
        $k1 = round($m1 * $r1 / 100, 2);
        $k2 = round($K - $k1, 2);
        $fark = round($k2 - $m2 * $r2 / 100, 2);
        return [
            'rows' => [
                ['oran' => $r1, 'matrah' => $m1, 'kdv' => $k1, 'toplam' => round($m1 + $k1, 2)],
                ['oran' => $r2, 'matrah' => $m2, 'kdv' => $k2, 'toplam' => round($m2 + $k2, 2)],
            ],
            'M' => $M, 'K' => $K, 'T' => round($M + $K, 2),
            'fark' => $fark,
            'uyari' => abs($fark) > 0.05
                ? sprintf('%%%s grubunda KDV ile "matrah × oran" arasında %s TL fark var. Girdilerde yuvarlama dışı bir tutarsızlık olabilir.', self::fmtRate($r2), number_format(abs($fark), 2, ',', '.'))
                : null,
        ];
    }

    /**
     * Üç oran, bir grubun değeri biliniyor.
     * @param int $idx 0..2 bilinen grubun sırası; $type 'matrah' | 'kdv' | 'toplam'
     */
    public static function split3Known(float $M, float $K, array $rates, int $idx, string $type, float $value): array
    {
        $f = $idx >= 0 && $idx <= 2 && count($rates) === 3 ? self::formul('uc_bilinen', $M, $K, array_values($rates), $idx, $type, $value) : null;
        if ($f !== null) {
            $others = array_values(array_diff_key($rates, [$idx => true]));
            $two = self::ikiSonuc($f, round($M - $f['bilinen_matrah'], 2), round($K - $f['bilinen_kdv'], 2), $others[0], $others[1]);
            $rows = [];
            $j = 0;
            foreach ($rates as $i => $rate) {
                $rows[] = $i === $idx
                    ? ['oran' => $rate, 'matrah' => $f['bilinen_matrah'], 'kdv' => $f['bilinen_kdv'], 'toplam' => $f['bilinen_toplam'], 'bilinen' => true]
                    : $two['rows'][$j++];
            }
            return ['rows' => $rows, 'M' => $M, 'K' => $K, 'T' => $f['genel_toplam'], 'fark' => $two['fark'], 'uyari' => $two['uyari']];
        }
        self::check($M, $K, $rates);
        $r = $rates[$idx];
        if ($r <= 0 && $type === 'kdv') {
            throw new \InvalidArgumentException('%0 oranlı grubun KDV\'si bilinen değer olarak kullanılamaz; matrahını girin.');
        }
        $mk = match ($type) {
            'matrah' => $value,
            'kdv' => $value / ($r / 100),
            default => $value / (1 + $r / 100),
        };
        $mk = round($mk, 2);
        $kk = $type === 'kdv' ? round($value, 2) : round($mk * $r / 100, 2);
        if ($mk < 0 || $mk > $M + self::EPS || $kk > $K + self::EPS) {
            throw new \InvalidArgumentException('Bilinen değer toplam matrahtan veya toplam KDV\'den büyük olamaz.');
        }
        $others = array_values(array_diff_key($rates, [$idx => true]));
        $two = self::split2(round($M - $mk, 2), round($K - $kk, 2), $others[0], $others[1]);
        $rows = [];
        $j = 0;
        foreach ($rates as $i => $rate) {
            $rows[] = $i === $idx
                ? ['oran' => $rate, 'matrah' => $mk, 'kdv' => $kk, 'toplam' => round($mk + $kk, 2), 'bilinen' => true]
                : $two['rows'][$j++];
        }
        return ['rows' => $rows, 'M' => $M, 'K' => $K, 'T' => round($M + $K, 2), 'fark' => $two['fark'], 'uyari' => $two['uyari']];
    }

    /**
     * Üç oran, ek bilgi yok: negatif olmayan çözümler içinde her grubun matrah aralığı.
     * @return array{araliklar: array<int, array{oran: float, min: float, max: float}>, M: float, K: float}
     */
    public static function ranges3(float $M, float $K, array $rates): array
    {
        $f = count($rates) === 3 ? self::formul('uc_aralik', $M, $K, array_values($rates)) : null;
        if ($f !== null) {
            $out = [];
            foreach (array_values($rates) as $i => $rate) {
                $out[] = ['oran' => $rate, 'min' => $f['en_az' . ($i + 1)], 'max' => $f['en_cok' . ($i + 1)]];
            }
            return ['araliklar' => $out, 'M' => $M, 'K' => $K];
        }
        self::check($M, $K, $rates);
        [$r1, $r2, $r3] = array_map(static fn ($r) => $r / 100, $rates);
        // m3 = t parametre; m1(t) = (K − r3 t − r2 (M − t)) / (r1 − r2) = a1 + b1 t ; m2 = M − t − m1
        $a1 = ($K - $r2 * $M) / ($r1 - $r2);
        $b1 = ($r2 - $r3) / ($r1 - $r2);
        $a2 = $M - $a1;
        $b2 = -1 - $b1;
        $lo = 0.0;
        $hi = $M;
        foreach ([[$a1, $b1], [$a2, $b2]] as [$a, $b]) {   // a + b t ≥ 0
            if (abs($b) < 1e-12) {
                if ($a < -self::EPS) {
                    $lo = 1;
                    $hi = 0;
                }
                continue;
            }
            $t = -$a / $b;
            if ($b > 0) {
                $lo = max($lo, $t);
            } else {
                $hi = min($hi, $t);
            }
        }
        if ($lo > $hi + self::EPS) {
            throw new \InvalidArgumentException('Bu KDV tutarı girilen üç oranla oluşamaz. KDV, matrahın en düşük ve en yüksek oranı arasında kalmalı.');
        }
        $vals = static fn (float $t) => [$a1 + $b1 * $t, $a2 + $b2 * $t, $t];
        $A = $vals($lo);
        $B = $vals(min($hi, max($lo, $hi)));
        $out = [];
        foreach ($rates as $i => $rate) {
            $out[] = ['oran' => $rate, 'min' => round(max(0, min($A[$i], $B[$i])), 2), 'max' => round(max(0, max($A[$i], $B[$i])), 2)];
        }
        return ['araliklar' => $out, 'M' => $M, 'K' => $K];
    }

    /** @throws \InvalidArgumentException */
    private static function check(float $M, float $K, array $rates): void
    {
        if (!is_finite($M) || $M <= 0) {
            throw new \InvalidArgumentException('Matrah toplamı sıfırdan büyük olmalı. Genel toplam KDV\'den büyük mü?');
        }
        if (!is_finite($K) || $K < 0) {
            throw new \InvalidArgumentException('Toplam KDV negatif olamaz.');
        }
        foreach ($rates as $r) {
            if (!is_finite($r) || $r < 0 || $r > 100) {
                throw new \InvalidArgumentException('KDV oranları 0 ile 100 arasında olmalı.');
            }
        }
        if (count(array_unique(array_map(static fn ($r) => (string) (round($r, 4) + 0.0), $rates))) !== count($rates)) {
            throw new \InvalidArgumentException('KDV oranları birbirinden farklı olmalı.');
        }
    }

    public static function fmtRate(float $r): string
    {
        return rtrim(rtrim(number_format($r, 2, ',', ''), '0'), ',');
    }

    /**
     * Excel'den yapıştırılan toplu satırlar: her satırda iki sayı (tutar ve KDV); sekme, noktalı virgül veya boşlukla ayrılır.
     * @return array<int, array{0: ?float, 1: ?float, 2: string}> [tutar, kdv, ham satır]
     */
    public static function parseLines(string $text, int $max = 200): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\t|;|\s{1,}/', $line) ?: [];
            $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
            $nums = array_map(static fn ($p) => \App\Core\Num::parse($p), array_slice($parts, 0, 2));
            $out[] = [$nums[0] ?? null, $nums[1] ?? null, mb_substr($line, 0, 80)];
            if (count($out) >= $max) {
                break;
            }
        }
        return $out;
    }
}
