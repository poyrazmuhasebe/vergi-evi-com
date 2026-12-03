<?php
declare(strict_types=1);

namespace App\Tools\Gunfarki;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;

/**
 * Tarih ve gün farkı hesabı (yasal parametre yok).
 *
 * - Tarihler gün numarasına çevrilir (1970-01-01 = 0, proleptik Gregoryen takvim; saat dilimi yok).
 * - Fark: bitiş − başlangıç gün. "Başlangıç ve bitiş günü dahil" seçilirse bitiş bir gün ileri alınır (gün + 1);
 *   yıl/ay/gün dökümü de bu ileri alınmış bitişle yapılır (01.01–31.12 dahil = 1 yıl).
 * - Ay/yıl dökümü: başlangıca eklendiğinde bitişi geçmeyen en büyük tam ay sayısı (k) bulunur; kalan gün = bitiş −
 *   (başlangıç + k ay). Ay eklemede gün, hedef ayın gün sayısını aşarsa ayın son gününe çekilir (31.01 + 1 ay = 28.02).
 * - Ekle/çıkar: gün ve haftada doğrudan gün eklenir; ay ve yılda yukarıdaki ay ekleme kuralı uygulanır.
 * Aynı hesap assets/js/tools/gunfarki.js'te birebir tekrarlanır.
 */
final class Calculator
{
    public const YIL_ALT = 1900;
    public const YIL_UST = 2200;
    public const BIRIMLER = ['gun' => 'gün', 'hafta' => 'hafta', 'ay' => 'ay', 'yil' => 'yıl'];
    /** Eklenebilecek en büyük miktar (yaklaşık 300 yıl). */
    public const AZAMI = ['gun' => 110000, 'hafta' => 15700, 'ay' => 3600, 'yil' => 300];
    public const GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    /** Hata kodu → alan adı. */
    private const ALANLAR = [1 => 'bas', 2 => 'bit', 3 => 'tarih', 4 => 'miktar'];

    /**
     * Form girdilerini doğrular ve hesaplar.
     * @param array<string, mixed> $q mod, bas, bit, dahil, tarih, yon, miktar, birim
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = [
            'mod' => $s('mod') === 'ekle' ? 'ekle' : 'fark',
            'bas' => $s('bas'),
            'bit' => $s('bit'),
            'dahil' => $s('dahil') === '1' ? '1' : '',
            'tarih' => $s('tarih'),
            'yon' => $s('yon') === 'cikar' ? 'cikar' : 'ekle',
            'miktar' => $s('miktar'),
            'birim' => isset(self::BIRIMLER[$s('birim')]) ? $s('birim') : 'gun',
        ];
        $dolu = $in['mod'] === 'fark' ? ($in['bas'] !== '' || $in['bit'] !== '') : ($in['tarih'] !== '' || $in['miktar'] !== '');
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            if ($in['mod'] === 'fark') {
                $sonuc = self::fark($in['bas'], $in['bit'], $in['dahil'] === '1');
            } else {
                $m = preg_match('/^\d{1,6}$/', $in['miktar']) ? (int) $in['miktar'] : -1;
                $sonuc = self::ekle($in['tarih'], $in['yon'] === 'cikar' ? -1 : 1, $m, $in['birim']);
            }
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            // Formül doğrulaması hatalı alanı "alan" anahtarıyla bildirir; koddaki hesap hata koduyla.
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : [self::ALANLAR[$e->getCode()] ?? 'bas'];
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /**
     * İki tarih arasındaki fark.
     * @return array{mod:string, bas:string, bit:string, ters:bool, dahil:bool, gun:int, hafta:int, haftaGun:int,
     *   ayToplam:int, ayGun:int, yil:int, ay:int, ymdGun:int, basGun:string, bitGun:string}
     */
    public static function fark(string $bas, string $bit, bool $dahil): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $a = self::gunNo($bas);
        $b = self::gunNo($bit);
        $c = self::formul(['mod' => 'fark', 'bas' => $a === null ? self::YER_TUTUCU : self::iso($a), 'bas_gecerli' => $a === null ? 0.0 : 1.0,
            'bit' => $b === null ? self::YER_TUTUCU : self::iso($b), 'bit_gecerli' => $b === null ? 0.0 : 1.0, 'dahil' => $dahil ? 1.0 : 0.0,
            'tarih' => self::YER_TUTUCU, 'tarih_gecerli' => 0.0, 'yon' => 1.0, 'miktar' => 0.0, 'birim' => 'gun']);
        if ($c !== null) {
            $fa = self::gunNo($c['bas']);
            $fb = self::gunNo($c['bit']);
            if ($fa !== null && $fb !== null) {
                return [
                    'mod' => 'fark', 'bas' => self::iso($fa), 'bit' => self::iso($fb), 'ters' => $c['ters'], 'dahil' => $dahil,
                    'gun' => (int) $c['gun'], 'hafta' => (int) $c['hafta'], 'haftaGun' => (int) $c['haftaGun'],
                    'ayToplam' => (int) $c['ayToplam'], 'ayGun' => (int) $c['ayGun'], 'yil' => (int) $c['yil'], 'ay' => (int) $c['ay'], 'ymdGun' => (int) $c['ayGun'],
                    'basGun' => self::GUNLER[(int) $c['basHaftaGunu'] % 7], 'bitGun' => self::GUNLER[(int) $c['bitHaftaGunu'] % 7],
                ];
            }
        }
        $a = self::gunNo($bas);
        if ($a === null) {
            throw new \InvalidArgumentException('Başlangıç tarihini seçin (' . self::YIL_ALT . '–' . self::YIL_UST . ' arası).', 1);
        }
        $b = self::gunNo($bit);
        if ($b === null) {
            throw new \InvalidArgumentException('Bitiş tarihini seçin (' . self::YIL_ALT . '–' . self::YIL_UST . ' arası).', 2);
        }
        $ters = $b < $a;
        if ($ters) {
            [$a, $b] = [$b, $a];
        }
        $son = $dahil ? $b + 1 : $b;
        $gun = $son - $a;
        [$ay0, $ay1, $ay2] = self::tarih($a);
        [$by, $bm] = self::tarih($son);
        $k = ($by - $ay0) * 12 + ($bm - $ay1);
        while ($k > 0 && self::gunNoYmd(...self::ayEkle($ay0, $ay1, $ay2, $k)) > $son) {
            $k--;
        }
        $kalan = $son - self::gunNoYmd(...self::ayEkle($ay0, $ay1, $ay2, $k));
        return [
            'mod' => 'fark', 'bas' => self::iso($a), 'bit' => self::iso($b), 'ters' => $ters, 'dahil' => $dahil,
            'gun' => $gun, 'hafta' => intdiv($gun, 7), 'haftaGun' => $gun % 7,
            'ayToplam' => $k, 'ayGun' => $kalan, 'yil' => intdiv($k, 12), 'ay' => $k % 12, 'ymdGun' => $kalan,
            'basGun' => self::GUNLER[self::haftaGunu($a)], 'bitGun' => self::GUNLER[self::haftaGunu($b)],
        ];
    }

    /**
     * Tarihe gün/hafta/ay/yıl ekler veya çıkarır.
     * @return array{mod:string, tarih:string, sonuc:string, sonucGun:string, fark:int, kirpildi:bool, yon:int, miktar:int, birim:string}
     */
    public static function ekle(string $tarih, int $yon, int $miktar, string $birim): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $t = self::gunNo($tarih);
        $fb = isset(self::BIRIMLER[$birim]) ? $birim : 'gun';
        $fy = $yon < 0 ? -1 : 1;
        $c = self::formul(['mod' => 'ekle', 'bas' => self::YER_TUTUCU, 'bas_gecerli' => 0.0, 'bit' => self::YER_TUTUCU, 'bit_gecerli' => 0.0, 'dahil' => 0.0,
            'tarih' => $t === null ? self::YER_TUTUCU : self::iso($t), 'tarih_gecerli' => $t === null ? 0.0 : 1.0,
            'yon' => (float) $fy, 'miktar' => (float) $miktar, 'birim' => $fb]);
        if ($c !== null && $t !== null && ($z = self::gunNo($c['sonuc'])) !== null) {
            return [
                'mod' => 'ekle', 'tarih' => self::iso($t), 'sonuc' => self::iso($z), 'sonucGun' => self::GUNLER[(int) $c['sonucHaftaGunu'] % 7],
                'fark' => (int) $c['fark'], 'kirpildi' => $c['kirpildi'], 'yon' => $fy, 'miktar' => $miktar, 'birim' => $fb,
            ];
        }
        $a = self::gunNo($tarih);
        if ($a === null) {
            throw new \InvalidArgumentException('Tarihi seçin (' . self::YIL_ALT . '–' . self::YIL_UST . ' arası).', 3);
        }
        $birim = isset(self::BIRIMLER[$birim]) ? $birim : 'gun';
        if ($miktar < 0 || $miktar > self::AZAMI[$birim]) {
            throw new \InvalidArgumentException('Miktarı 0 ile ' . number_format(self::AZAMI[$birim], 0, ',', '.') . ' ' . self::BIRIMLER[$birim] . ' arasında tam sayı olarak girin.', 4);
        }
        $yon = $yon < 0 ? -1 : 1;
        $kirpildi = false;
        if ($birim === 'gun' || $birim === 'hafta') {
            $z = $a + $yon * $miktar * ($birim === 'hafta' ? 7 : 1);
        } else {
            [$y, $m, $d] = self::tarih($a);
            [$ny, $nm, $nd] = self::ayEkle($y, $m, $d, $yon * $miktar * ($birim === 'yil' ? 12 : 1));
            $kirpildi = $nd !== $d;
            $z = self::gunNoYmd($ny, $nm, $nd);
        }
        $zy = self::tarih($z)[0];
        if ($zy < self::YIL_ALT || $zy > self::YIL_UST) {
            throw new \InvalidArgumentException('Sonuç tarihi ' . self::YIL_ALT . '–' . self::YIL_UST . ' aralığının dışında kalıyor; miktarı küçültün.', 4);
        }
        return [
            'mod' => 'ekle', 'tarih' => self::iso($a), 'sonuc' => self::iso($z), 'sonucGun' => self::GUNLER[self::haftaGunu($z)],
            'fark' => $z - $a, 'kirpildi' => $kirpildi, 'yon' => $yon, 'miktar' => $miktar, 'birim' => $birim,
        ];
    }

    /** Formüle geçersiz tarih yerine verilen değer (doğrulama "_gecerli = 0" ile reddeder; hesapta kullanılmaz). */
    private const YER_TUTUCU = '2000-01-01';

    /**
     * Yayındaki formülle hesap (app/tools/gunfarki/formul.json): çıktılar beklenen türde değilse null (koddaki hesap).
     * Doğrulama hatası DogrulamaHatasi olarak fırlar (alan anahtarıyla).
     * @param array<string, mixed> $girdi
     */
    private static function formul(array $girdi): ?array
    {
        $c = Arac::calistir('gunfarki', $girdi);
        if ($c === null) {
            return null;
        }
        foreach (['gun', 'hafta', 'haftaGun', 'ayToplam', 'ayGun', 'yil', 'ay', 'basHaftaGunu', 'bitHaftaGunu', 'sonucHaftaGunu', 'fark'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        foreach (['bas', 'bit', 'sonuc'] as $k) {
            if (!is_string($c[$k] ?? null)) {
                return null;
            }
        }
        return is_bool($c['ters'] ?? null) && is_bool($c['kirpildi'] ?? null) ? $c : null;
    }

    /** "YYYY-AA-GG" → gün numarası; geçersiz veya aralık dışı → null. */
    public static function gunNo(string $iso): ?int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m)) {
            return null;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < self::YIL_ALT || $y > self::YIL_UST || $mo < 1 || $mo > 12 || $d < 1 || $d > self::ayGunu($y, $mo)) {
            return null;
        }
        return self::gunNoYmd($y, $mo, $d);
    }

    /** Yıl, ay, gün → gün numarası (H. Hinnant, days_from_civil). */
    public static function gunNoYmd(int $y, int $m, int $d): int
    {
        $y -= $m <= 2 ? 1 : 0;
        $era = intdiv($y >= 0 ? $y : $y - 399, 400);
        $yoe = $y - $era * 400;
        $doy = intdiv(153 * ($m + ($m > 2 ? -3 : 9)) + 2, 5) + $d - 1;
        $doe = $yoe * 365 + intdiv($yoe, 4) - intdiv($yoe, 100) + $doy;
        return $era * 146097 + $doe - 719468;
    }

    /** Gün numarası → [yıl, ay, gün]. */
    public static function tarih(int $z): array
    {
        $z += 719468;
        $era = intdiv($z >= 0 ? $z : $z - 146096, 146097);
        $doe = $z - $era * 146097;
        $yoe = intdiv($doe - intdiv($doe, 1460) + intdiv($doe, 36524) - intdiv($doe, 146096), 365);
        $y = $yoe + $era * 400;
        $doy = $doe - (365 * $yoe + intdiv($yoe, 4) - intdiv($yoe, 100));
        $mp = intdiv(5 * $doy + 2, 153);
        $d = $doy - intdiv(153 * $mp + 2, 5) + 1;
        $m = $mp < 10 ? $mp + 3 : $mp - 9;
        return [$y + ($m <= 2 ? 1 : 0), $m, $d];
    }

    /** k ay ekler; gün hedef ayın son gününü aşarsa son güne çekilir. */
    public static function ayEkle(int $y, int $m, int $d, int $k): array
    {
        $t = $y * 12 + ($m - 1) + $k;
        $ny = intdiv($t, 12);
        $nm = $t % 12 + 1;
        return [$ny, $nm, min($d, self::ayGunu($ny, $nm))];
    }

    public static function ayGunu(int $y, int $m): int
    {
        return $m === 2 ? (($y % 4 === 0 && $y % 100 !== 0) || $y % 400 === 0 ? 29 : 28) : (in_array($m, [4, 6, 9, 11], true) ? 30 : 31);
    }

    /** 0 = Pazar … 6 = Cumartesi (1970-01-01 Perşembe). */
    public static function haftaGunu(int $z): int
    {
        return (($z + 4) % 7 + 7) % 7;
    }

    public static function iso(int $z): string
    {
        [$y, $m, $d] = self::tarih($z);
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    /** "2026-03-15" → "15.03.2026" */
    public static function tr(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }
}
