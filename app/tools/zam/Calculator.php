<?php
declare(strict_types=1);

namespace App\Tools\Zam;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Zam ve indirim hesabı (yasal parametre yok).
 *
 * - zam / indirim: tutar, en fazla 5 ardışık oran. Her adımda yeni = önceki × (1 ± oran / 100); oranlar bir öncekinin
 *   üzerine uygulanır (bileşik). Toplam oran = (son / ilk − 1) × 100.
 * - oran: eski ve yeni fiyattan değişim oranı = (yeni − eski) / eski × 100 (pozitif zam, negatif indirim).
 * - eski: zamlı (veya indirimli) fiyattan zam öncesi fiyat = son / (1 ± oran / 100).
 * Ara adımlarda yuvarlama yapılmaz; tutarlar yalnızca gösterimde kuruşa yuvarlanır. Aynı hesap assets/js/tools/zam.js'te.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır (ilk tanım app/tools/zam/formul.json; üç hesap
 * türü tek tanımda, mod girdisiyle); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Adım dökümü (rows)
 * formülün cN çıktılarından koddan üretilir. Formülün doğrulama hatası, hata alanı kodu (getCode) eklenerek yeniden fırlatılır.
 */
final class Calculator
{
    public const MODLAR = ['zam' => 'Zam uygula', 'indirim' => 'İndirim uygula', 'oran' => 'Zam oranını bul', 'eski' => 'Eski fiyatı bul'];
    public const ADIM = 5;
    public const AZAMI_ORAN = 1000.0;
    public const AZAMI_TUTAR = 1e13;

    /** Hata kodu → alan adı (21–25: o1–o5). */
    private const ALANLAR = [1 => 'tutar', 3 => 'eski', 4 => 'yeni', 5 => 'son', 6 => 'oran'];

    /**
     * @param array<string, mixed> $q mod, tutar, o1…o5, eski, yeni, son, oran, yon
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['mod' => isset(self::MODLAR[$s('mod')]) ? $s('mod') : 'zam'];
        foreach (['tutar', 'eski', 'yeni', 'son', 'oran'] as $k) {
            $in[$k] = $s($k);
        }
        for ($i = 1; $i <= self::ADIM; $i++) {
            $in['o' . $i] = $s('o' . $i);
        }
        $in['yon'] = $s('yon') === 'indirim' ? 'indirim' : 'zam';
        $dolu = match ($in['mod']) {
            'oran' => $in['eski'] !== '' || $in['yeni'] !== '',
            'eski' => $in['son'] !== '',
            default => $in['tutar'] !== '',
        };
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $sonuc = match ($in['mod']) {
                'oran' => self::oran(Num::parse($in['eski']), Num::parse($in['yeni'])),
                'eski' => self::eski(Num::parse($in['son']), Num::parse($in['oran']), $in['yon']),
                default => self::uygula(Num::parse($in['tutar']), array_map(static fn ($i) => Num::parse($in['o' . $i]), range(1, self::ADIM)), $in['mod']),
            };
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [$e->getCode() > 20 ? 'o' . ($e->getCode() - 20) : (self::ALANLAR[$e->getCode()] ?? 'tutar')], 'dolu' => true];
        }
    }

    /** Formül çıktı adları. */
    private const CIKTILAR = ['c1', 'c2', 'c3', 'c4', 'c5', 'zamli', 'fark', 'toplamOran', 'degisim', 'kat', 'eskiFiyat'];

    /** Boş, sayı olmayan ya da sonlu olmayan tutar formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) ? $x : -1.0;
    }

    /**
     * Yayındaki formülle hesap (yoksa null). Doğrulama hatası InvalidArgumentException olarak, hata alanı kodu $kod ile fırlar.
     * @param array<string, mixed> $g mod'a özgü girdiler (diğerleri 0)
     * @param callable(string): int $kod
     * @return array<string, float>|null
     */
    private static function formul(array $g, callable $kod): ?array
    {
        $girdi = ['mod' => 'zam', 'tutar' => 0.0];
        for ($i = 1; $i <= self::ADIM; $i++) {
            $girdi['o' . $i] = 0.0;
        }
        for ($i = 1; $i <= self::ADIM; $i++) {
            $girdi['d' . $i] = 0.0;
        }
        $girdi = array_merge($girdi, ['eski' => 0.0, 'yeni' => 0.0, 'son' => 0.0, 'oran' => 0.0, 'yon' => 'zam'], $g);
        try {
            return Arac::sayilar('zam', $girdi, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), $kod($e->getMessage()));
        }
    }

    private static function tutarGecerli(?float $n): bool
    {
        return $n !== null && !is_nan($n) && $n > 0 && $n <= self::AZAMI_TUTAR;
    }

    /**
     * Ardışık zam veya indirim. Boş oranlar atlanır; en az bir oran gerekir.
     * @param array<int, ?float> $oranlar
     * @return array{mod:string, tutar:float, son:float, fark:float, toplamOran:float, rows:array}
     */
    public static function uygula(?float $tutar, array $oranlar, string $mod): array
    {
        $mod = $mod === 'indirim' ? 'indirim' : 'zam';
        if (!self::tutarGecerli($tutar)) {
            throw new \InvalidArgumentException('Tutarı girin (0\'dan büyük, ondalık için virgül: 12.500,00).', 1);
        }
        $g = ['mod' => $mod, 'tutar' => self::sn($tutar)];
        $ol = array_values($oranlar);
        for ($i = 0; $i < self::ADIM; $i++) {
            $o = $ol[$i] ?? null;
            // dN: 0 boş, 1 sayı, 2 sayı değil; sonsuz oran aralık dışı bir sayıya çevrilir (aynı hata)
            $g['d' . ($i + 1)] = $o === null ? 0.0 : (is_nan($o) ? 2.0 : 1.0);
            $g['o' . ($i + 1)] = $o === null || is_nan($o) ? 0.0 : (is_finite($o) ? $o : ($o > 0 ? 1e6 : -1.0));
        }
        $f = count($ol) <= self::ADIM ? self::formul($g, static function (string $m): int {
            if (preg_match('/^(\d)\. /', $m, $x)) {
                return 20 + (int) $x[1];
            }
            return str_starts_with($m, 'En az bir') ? 21 : 1;
        }) : null;
        if ($f !== null) {
            $rows = [];
            $once = $tutar;
            foreach ($ol as $i => $o) {
                if ($o === null) {
                    continue;
                }
                $sonra = $f['c' . ($i + 1)];
                $rows[] = ['no' => count($rows) + 1, 'oran' => $o, 'once' => $once, 'fark' => $sonra - $once, 'sonra' => $sonra];
                $once = $sonra;
            }
            return ['mod' => $mod, 'tutar' => $tutar, 'son' => $f['zamli'], 'fark' => $f['fark'], 'toplamOran' => $f['toplamOran'], 'rows' => $rows];
        }
        $rows = [];
        $cur = $tutar;
        foreach (array_values($oranlar) as $i => $o) {
            if ($o === null) {
                continue;
            }
            if (is_nan($o)) {
                throw new \InvalidArgumentException(($i + 1) . '. ' . ($mod === 'indirim' ? 'indirim' : 'zam') . ' oranını sayı olarak girin (ör. 7,25).', 21 + $i);
            }
            $ust = $mod === 'indirim' ? 100.0 : self::AZAMI_ORAN;
            if ($o < 0 || $o > $ust) {
                throw new \InvalidArgumentException(($i + 1) . '. ' . ($mod === 'indirim' ? 'indirim' : 'zam') . ' oranı 0 ile ' . Num::format($ust) . ' arasında olmalıdır.', 21 + $i);
            }
            $yeni = $cur * (1 + ($mod === 'indirim' ? -$o : $o) / 100);
            $rows[] = ['no' => count($rows) + 1, 'oran' => $o, 'once' => $cur, 'fark' => $yeni - $cur, 'sonra' => $yeni];
            $cur = $yeni;
        }
        if ($rows === []) {
            throw new \InvalidArgumentException('En az bir ' . ($mod === 'indirim' ? 'indirim' : 'zam') . ' oranı girin.', 21);
        }
        return ['mod' => $mod, 'tutar' => $tutar, 'son' => $cur, 'fark' => $cur - $tutar, 'toplamOran' => ($cur / $tutar - 1) * 100, 'rows' => $rows];
    }

    /** @return array{mod:string, eski:float, yeni:float, fark:float, oran:float, kat:float} */
    public static function oran(?float $eski, ?float $yeni): array
    {
        $f = self::formul(['mod' => 'oran', 'eski' => self::sn($eski), 'yeni' => self::sn($yeni)],
            static fn (string $m): int => str_starts_with($m, 'Yeni') ? 4 : 3);
        if ($f !== null) {
            return ['mod' => 'oran', 'eski' => $eski, 'yeni' => $yeni, 'fark' => $f['fark'], 'oran' => $f['degisim'], 'kat' => $f['kat']];
        }
        if (!self::tutarGecerli($eski)) {
            throw new \InvalidArgumentException('Eski fiyatı girin (0\'dan büyük olmalı).', 3);
        }
        if ($yeni === null || is_nan($yeni) || $yeni < 0 || $yeni > self::AZAMI_TUTAR) {
            throw new \InvalidArgumentException('Yeni fiyatı girin (0 veya daha büyük olmalı).', 4);
        }
        return ['mod' => 'oran', 'eski' => $eski, 'yeni' => $yeni, 'fark' => $yeni - $eski, 'oran' => ($yeni - $eski) / $eski * 100, 'kat' => $yeni / $eski];
    }

    /** @return array{mod:string, yon:string, son:float, oran:float, eski:float, fark:float} */
    public static function eski(?float $son, ?float $oran, string $yon): array
    {
        $yon = $yon === 'indirim' ? 'indirim' : 'zam';
        $f = self::formul(['mod' => 'eski', 'son' => self::sn($son), 'oran' => self::sn($oran), 'yon' => $yon],
            static fn (string $m): int => str_contains($m, 'fiyatı') ? 5 : 6);
        if ($f !== null) {
            return ['mod' => 'eski', 'yon' => $yon, 'son' => $son, 'oran' => $oran, 'eski' => $f['eskiFiyat'], 'fark' => $f['fark']];
        }
        if (!self::tutarGecerli($son)) {
            throw new \InvalidArgumentException(($yon === 'indirim' ? 'İndirimli' : 'Zamlı') . ' fiyatı girin (0\'dan büyük olmalı).', 5);
        }
        $ust = $yon === 'indirim' ? 100.0 : self::AZAMI_ORAN;
        if ($oran === null || is_nan($oran) || $oran < 0 || $oran > $ust || ($yon === 'indirim' && $oran >= 100)) {
            throw new \InvalidArgumentException($yon === 'indirim' ? 'İndirim oranı 0 ile 100 arasında olmalıdır (%100 hariç).' : 'Zam oranı 0 ile 1.000 arasında olmalıdır.', 6);
        }
        $eski = $son / (1 + ($yon === 'indirim' ? -$oran : $oran) / 100);
        return ['mod' => 'eski', 'yon' => $yon, 'son' => $son, 'oran' => $oran, 'eski' => $eski, 'fark' => $son - $eski];
    }
}
