<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * VKN/TCKN kontrol basamağı, sayı girişi ve sorgu tarih aralığı kuralları (§7).
 * Aynı kurallar istemcide (earsiv.js) de uygulanır; sunucu her zaman yeniden doğrular.
 */
final class Validator
{
    public const MAX_GUN = 7;

    public static function vkn(string $v): bool
    {
        if (!preg_match('/^\d{10}$/', $v)) {
            return false;
        }
        $d = array_map('intval', str_split($v));
        $t = 0;
        for ($i = 0; $i < 9; $i++) {
            $x = ($d[$i] + (9 - $i)) % 10;
            if ($x === 0) {
                continue;
            }
            $p = ($x * (2 ** (9 - $i))) % 9;
            if ($p === 0) {
                $p = 9;
            }
            $t += $p;
        }
        return ((10 - ($t % 10)) % 10) === $d[9];
    }

    public static function tckn(string $v): bool
    {
        if (!preg_match('/^[1-9]\d{10}$/', $v)) {
            return false;
        }
        $d = array_map('intval', str_split($v));
        $tek = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $cift = $d[1] + $d[3] + $d[5] + $d[7];
        if (((($tek * 7 - $cift) % 10) + 10) % 10 !== $d[9]) {
            return false;
        }
        return array_sum(array_slice($d, 0, 10)) % 10 === $d[10];
    }

    public static function vknTckn(string $v): bool
    {
        $v = trim($v);
        return strlen($v) === 10 ? self::vkn($v) : (strlen($v) === 11 && self::tckn($v));
    }

    /** "10,5" / "10.5" / ",5" → float; geçersizse null. Negatif, üstel, binlik ayraç reddedilir. */
    public static function number(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return $v >= 0 && is_finite((float) $v) ? (float) $v : null;
        }
        $s = trim((string) $v);
        if (!preg_match('/^(\d+([.,]\d*)?|[.,]\d+)$/', $s)) {
            return null;
        }
        return (float) str_replace(',', '.', $s);
    }

    /** GG/AA/YYYY → DateTimeImmutable (Europe/Istanbul) */
    public static function date(string $s): ?\DateTimeImmutable
    {
        if (!preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s, $m) || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }
        return new \DateTimeImmutable(sprintf('%s-%s-%s 00:00:00', $m[3], $m[2], $m[1]), new \DateTimeZone('Europe/Istanbul'));
    }

    /** Sorgu aralığı: uçlar dahil ≤7 gün, aynı ay, ileri tarih yok. Hata metni ya da null. */
    public static function range(string $start, string $end): ?string
    {
        $a = self::date($start);
        $b = self::date($end);
        if (!$a || !$b) {
            return 'Tarihleri GG/AA/YYYY biçiminde girin.';
        }
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Istanbul'));
        if ($a > $today || $b > $today) {
            return 'Sorgu tarihi bugünden ileri olamaz.';
        }
        if ($b < $a) {
            return 'Bitiş tarihi başlangıçtan önce olamaz.';
        }
        if ($a->format('Y-m') !== $b->format('Y-m')) {
            return 'GİB yalnızca aynı ay içindeki tarihlerin sorgulanmasına izin veriyor.';
        }
        if ((int) $a->diff($b)->days > self::MAX_GUN - 1) {
            return 'GİB tek sorguda en fazla 7 günlük aralığa izin veriyor.';
        }
        return null;
    }

    /** Varsayılan aralık: bu ay içinde kalan son 7 gün. @return array{0:string,1:string} */
    public static function defaultRange(): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Istanbul'));
        $start = $today->modify('-6 days');
        if ($start->format('Y-m') !== $today->format('Y-m')) {
            $start = $today->modify('first day of this month');
        }
        return [$start->format('d/m/Y'), $today->format('d/m/Y')];
    }
}
