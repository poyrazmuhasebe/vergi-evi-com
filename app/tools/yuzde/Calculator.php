<?php
declare(strict_types=1);

namespace App\Tools\Yuzde;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Yüzde hesapları. a ve b kullanıcının girdiği iki sayı:
 *   oran    : a × %b                  = a × b / 100
 *   kac     : a, b'nin yüzde kaçı   = a / b × 100              (b ≠ 0)
 *   degisim : a'dan b'ye % değişim = (b − a) / |a| × 100       (a ≠ 0)
 *   ekle    : a'ya %b ekle          = a × (1 + b / 100); çıkar: a × (1 − b / 100)
 *   asil    : %b artmış a'nın aslı  = a / (1 + b / 100); %b azalmış: a / (1 − b / 100)  (b ≠ 100)
 * Yuvarlama yalnızca gösterimde yapılır. Aynı formül assets/js/tools/yuzde.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa sonuç ve fark onunla hesaplanır (ilk tanım app/tools/yuzde/formul.json;
 * açıklama metni burada, metin()); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const MODLAR = ['oran', 'kac', 'degisim', 'ekle', 'asil'];
    public const YONLER = ['artis', 'azalis'];
    public const SINIR = 1e15;

    /**
     * @return array{sonuc:float, fark:?float, metin:string}
     * @throws \InvalidArgumentException
     */
    public static function hesap(string $mod, ?float $a, ?float $b, string $yon = 'artis'): array
    {
        // Ara değeri formül dilinin sınırını (|x| ≤ 1e18) aşacak girdide formül hiç çağrılmaz: sonuç zaten koddan gelir, günlük kirlenmez.
        $fr = self::formulSiniriAsar($mod, $a, $b, $yon) ? null : Arac::sayilar('yuzde', ['mod' => $mod, 'yon' => $yon, 'a' => $a ?? 0.0, 'aVar' => $a === null ? 0.0 : 1.0, 'b' => $b ?? 0.0,
            'bVar' => $b === null ? 0.0 : 1.0], ['sonuc', 'fark', 'farkVar']);
        if ($fr !== null) {
            return ['sonuc' => $fr['sonuc'], 'fark' => $fr['farkVar'] === 1.0 ? $fr['fark'] : null, 'metin' => self::metin($mod, (float) $a, (float) $b, $yon, $fr['sonuc'])];
        }
        if (!in_array($mod, self::MODLAR, true)) {
            throw new \InvalidArgumentException('Hesaplama türünü seçin.');
        }
        if (!in_array($yon, self::YONLER, true)) {
            throw new \InvalidArgumentException('Artış veya azalış seçin.');
        }
        $ok = static fn (?float $n): bool => $n !== null && is_finite($n) && abs($n) <= self::SINIR;
        if (!$ok($a)) {
            throw new \InvalidArgumentException('Birinci sayıyı girin.');
        }
        if (!$ok($b)) {
            throw new \InvalidArgumentException('İkinci sayıyı girin.');
        }
        switch ($mod) {
            case 'oran':
                $s = $a * $b / 100;
                return ['sonuc' => $s, 'fark' => null, 'metin' => self::metin($mod, $a, $b, $yon, $s)];
            case 'kac':
                if ($b == 0) {
                    throw new \InvalidArgumentException('İkinci sayı 0 olamaz; bir sayının 0\'a oranı hesaplanamaz.');
                }
                $s = $a / $b * 100;
                return ['sonuc' => $s, 'fark' => null, 'metin' => self::metin($mod, $a, $b, $yon, $s)];
            case 'degisim':
                if ($a == 0) {
                    throw new \InvalidArgumentException('Başlangıç değeri 0 olamaz; 0\'dan değişim yüzde olarak ifade edilemez.');
                }
                $s = ($b - $a) / abs($a) * 100;
                return ['sonuc' => $s, 'fark' => $b - $a, 'metin' => self::metin($mod, $a, $b, $yon, $s)];
            case 'ekle':
                $s = $yon === 'artis' ? $a * (1 + $b / 100) : $a * (1 - $b / 100);
                return ['sonuc' => $s, 'fark' => $s - $a, 'metin' => self::metin($mod, $a, $b, $yon, $s)];
            default: // asil
                $k = $yon === 'artis' ? 1 + $b / 100 : 1 - $b / 100;
                if ($k == 0) {
                    throw new \InvalidArgumentException('%100 azalmış bir değerin aslı bulunamaz (sonuç 0 olur).');
                }
                $s = $a / $k;
                return ['sonuc' => $s, 'fark' => $a - $s, 'metin' => self::metin($mod, $a, $b, $yon, $s)];
        }
    }

    /** Kodun hesap adımlarından biri 1e18'i aşıyor mu (formül "Sayı çok büyük" verip yedeğe düşerdi)? Geçersiz girdide false (doğrulama formülde). */
    private static function formulSiniriAsar(string $mod, ?float $a, ?float $b, string $yon): bool
    {
        if ($a === null || $b === null || !is_finite($a) || !is_finite($b) || abs($a) > self::SINIR || abs($b) > self::SINIR) {
            return false;
        }
        $k = $yon === 'artis' ? 1 + $b / 100 : 1 - $b / 100;
        $ara = match ($mod) {
            'oran' => [$a * $b],
            'kac' => $b == 0 ? [] : [$a / $b, $a / $b * 100],
            'degisim' => $a == 0 ? [] : [$b - $a, ($b - $a) / abs($a), ($b - $a) / abs($a) * 100],
            'ekle' => [$a * $k, $a * $k - $a],
            'asil' => $k == 0 ? [] : [$a / $k, $a - $a / $k],
            default => [],
        };
        foreach ($ara as $x) {
            if (!is_finite($x) || abs($x) > 1e18) {
                return true;
            }
        }
        return false;
    }

    /** Sonucun açıklama metni (kod ve formül yolu ortak; sayılar en çok 4 ondalık). */
    private static function metin(string $mod, float $a, float $b, string $yon, float $s): string
    {
        $f = static fn (float $n): string => Num::format($n, 4);
        return match ($mod) {
            'oran' => $f($a) . ' × %' . $f($b) . ' = ' . $f($s),
            'kac' => $f($a) . ' / ' . $f($b) . ' = %' . $f($s),
            'degisim' => $f($a) . ' → ' . $f($b) . ': %' . $f(abs($s)) . ' ' . ($s > 0 ? 'artış' : ($s < 0 ? 'azalış' : 'değişim yok')) . '.',
            'ekle' => $f($a) . ($yon === 'artis' ? ' + %' : ' − %') . $f($b) . ' = ' . $f($s),
            default => '%' . $f($b) . ($yon === 'artis' ? ' artışla ' : ' azalışla ') . $f($a) . ' olan değerin aslı ' . $f($s) . '.',
        };
    }

    /**
     * @param array<string, mixed> $q mod, a, b, yon
     * @return array{in: array{mod:string, a:string, b:string, yon:string}, sonuc:?array, hata:?string, dolu:bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $modRaw = $s('mod', 'oran');
        $yonRaw = $s('yon', 'artis');
        $in = [
            'mod' => in_array($modRaw, self::MODLAR, true) ? $modRaw : 'oran',
            'a' => $s('a'),
            'b' => $s('b'),
            'yon' => in_array($yonRaw, self::YONLER, true) ? $yonRaw : 'artis',
        ];
        $dolu = $in['a'] !== '' || $in['b'] !== '';
        $sonuc = null;
        $hata = null;
        if ($dolu) {
            $a = Num::parse($in['a']);
            $b = Num::parse($in['b']);
            if (($a !== null && is_nan($a)) || ($b !== null && is_nan($b))) {
                $hata = 'Sayıları yalnızca rakam, eksi işareti ve ondalık için virgülle girin (ör. 1.250,50).';
            } else {
                try {
                    $sonuc = self::hesap($modRaw, $a, $b, in_array($modRaw, ['ekle', 'asil'], true) ? $yonRaw : 'artis');
                } catch (\InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu];
    }
}
