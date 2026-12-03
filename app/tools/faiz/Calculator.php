<?php
declare(strict_types=1);

namespace App\Tools\Faiz;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;

/**
 * Basit ve bileşik faiz hesabı (yasal parametre yok; stopaj oranını kullanıcı girer).
 *
 * - Basit faiz: faiz = anapara × yıllık oran × süre katsayısı / 100. Süre katsayısı: gün / gün esası (365 veya 360),
 *   ay / 12, yıl.
 * - Bileşik faiz: dönem faizi i = yıllık oran / (100 × m); m = 12 (aylık), 4 (üç aylık), 1 (yıllık) kapitalizasyon.
 *   Dönem sayısı = süre × m (yıl), süre × m / 12 (ay), gün × m / gün esası (gün). Tam dönemler bileşik işler; kalan
 *   kesirli dönem (kıst dönem) son bakiyeye basit faizle eklenir.
 * - Stopaj (isteğe bağlı): her faiz tahakkukunda brüt faizin stopaj oranı kadarı kesilir; bileşikte bir sonraki döneme
 *   yalnız net faiz eklenir (vadesi yenilenen mevduatta olduğu gibi). Stopaj boşsa 0 kabul edilir.
 * - Her tahakkukta brüt faiz ve stopaj kuruşa yuvarlanır (bankaların dönem dönem yaptığı gibi); toplamlar yuvarlanmış tutarların toplamıdır. Aynı hesap assets/js/tools/faiz.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar, dönem tablosu (plan) ve toplamlar onunla hesaplanır (ilk tanım
 * app/tools/faiz/formul.json); yoksa ya da formül hata verirse / sınır dışına çıkarsa aşağıdaki kod (yedek) çalışır.
 * Efektif orandaki üs iki yolda da App\Core\Formul\Us::us (formül dilinin üs() algoritması).
 */
final class Calculator
{
    public const BIRIMLER = ['gun', 'ay', 'yil'];
    /** Kapitalizasyon sıklığı → yıldaki dönem sayısı. */
    public const KAP = ['aylik' => 12, 'ucaylik' => 4, 'yillik' => 1];
    public const KAP_AD = ['aylik' => 'Aylık', 'ucaylik' => 'Üç aylık', 'yillik' => 'Yıllık'];
    /** Süre üst sınırı (100 yıl). */
    public const AZAMI = ['gun' => 36500, 'ay' => 1200, 'yil' => 100];

    /**
     * Form girdilerini (ham metin) doğrular ve hesaplar.
     * @param array<string, mixed> $q anapara, oran, sure, birim, yontem, esas, kap, stopaj
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $in = [
            'anapara' => $s('anapara'),
            'oran' => $s('oran'),
            'sure' => $s('sure'),
            'birim' => in_array($s('birim'), self::BIRIMLER, true) ? $s('birim') : 'gun',
            'yontem' => $s('yontem') === 'bilesik' ? 'bilesik' : 'basit',
            'esas' => $s('esas') === '360' ? '360' : '365',
            'kap' => isset(self::KAP[$s('kap')]) ? $s('kap') : 'aylik',
            'stopaj' => $s('stopaj'),
        ];
        if ($in['anapara'] === '') {
            // Parametresiz açılışta sonuç yok; form gönderilmiş ama anapara boşsa hata.
            return ['in' => $in, 'sonuc' => null, 'hata' => isset($q['anapara']) ? 'Anaparayı girin (0\'dan büyük, rakam ve ondalık için virgül: 100.000,00).' : null, 'hataAlan' => ['anapara']];
        }
        $a = Num::parse($in['anapara']);
        $o = Num::parse($in['oran']);
        $su = Num::parse($in['sure']);
        $st = Num::parse($in['stopaj']);
        try {
            $sonuc = self::hesapla($a, $o, $su, $in['birim'], $in['yontem'], (int) $in['esas'], $in['kap'], $st);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'anapara']];
        }
    }

    /** Hata kodu → alan adı (görünümde aria-invalid için). */
    private const ALANLAR = [1 => 'anapara', 2 => 'oran', 3 => 'sure', 4 => 'stopaj'];

    /** Boş / sonlu olmayan sayı −1; süre için çok büyük (≥ 10¹⁸, +∞) değer 10¹⁸ (koddaki "en fazla" hatasıyla aynı sonuç). */
    private static function sn(?float $x, bool $tavan = false): float
    {
        if ($x === null || is_nan($x)) {
            return -1.0;
        }
        if ($tavan && $x > 1e18) {
            return 1e18;
        }
        return is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** Formülün sayısal çıktıları. */
    private const SAYILAR = ['esas', 'stopajOran', 'donem', 'brutFaiz', 'stopaj', 'netFaiz', 'vadeSonu', 'efektif'];

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null). Doğrulama hatası InvalidArgumentException olarak, alan koduyla fırlar.
     * @return array<string, mixed>|null
     */
    private static function formul(?float $anapara, ?float $oran, ?float $sure, string $birim, string $yontem, int $esas, string $kap, ?float $stopaj): ?array
    {
        try {
            $c = Arac::calistir('faiz', ['anapara' => self::sn($anapara), 'oran' => self::sn($oran), 'sure' => self::sn($sure, true), 'birim' => $birim,
                'yontem' => $yontem, 'esas' => (float) $esas, 'kap' => $kap, 'stopaj' => $stopaj === null ? 0.0 : self::sn($stopaj), 'stopaj_bos' => $stopaj === null ? 1.0 : 0.0]);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $ok = in_array($c['yontem'] ?? null, ['basit', 'bilesik'], true) && in_array($c['birim'] ?? null, self::BIRIMLER, true)
            && is_string($c['kap'] ?? null) && isset(self::KAP[$c['kap']]) && ($c['rows'] ?? null) instanceof Plan;
        foreach (self::SAYILAR as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        if ($ok) {
            foreach ($c['rows']->satirlar as $r) {
                $x = ['no' => $r['no'] ?? null, 'kist' => $r['kist'] ?? null, 'kat' => $r['kat'] ?? null, 'bas' => $r['bas'] ?? null, 'brut' => $r['brut'] ?? null,
                    'stopaj' => $r['kesinti'] ?? null, 'net' => $r['net'] ?? null, 'son' => $r['son'] ?? null];
                if (!is_bool($x['kist']) || count(array_filter($x, 'is_float')) !== 7) {
                    $ok = false;
                    break;
                }
                $x['no'] = (int) $x['no'];
                $rows[] = $x;
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'faiz']);
            return null;
        }
        $c['rows'] = $rows;
        return $c;
    }

    /**
     * @return array{yontem:string, anapara:float, oran:float, sure:float, birim:string, esas:int, kap:string,
     *   stopajOran:float, donem:float, brutFaiz:float, stopaj:float, netFaiz:float, vadeSonu:float, efektif:float, rows:array}
     */
    public static function hesapla(?float $anapara, ?float $oran, ?float $sure, string $birim, string $yontem, int $esas, string $kap, ?float $stopaj): array
    {
        $f = self::formul($anapara, $oran, $sure, $birim, $yontem, $esas, $kap, $stopaj);
        if ($f !== null) {
            return [
                'yontem' => $f['yontem'], 'anapara' => $anapara, 'oran' => $oran, 'sure' => $sure, 'birim' => $f['birim'], 'esas' => (int) $f['esas'], 'kap' => $f['kap'],
                'stopajOran' => $f['stopajOran'], 'donem' => $f['donem'],
                'brutFaiz' => $f['brutFaiz'], 'stopaj' => $f['stopaj'], 'netFaiz' => $f['netFaiz'], 'vadeSonu' => $f['vadeSonu'],
                'efektif' => $f['efektif'], 'rows' => $f['rows'],
            ];
        }
        if ($anapara === null || is_nan($anapara) || !($anapara > 0) || $anapara > 1e13) {
            throw new \InvalidArgumentException('Anaparayı girin (0\'dan büyük, rakam ve ondalık için virgül: 100.000,00).', 1);
        }
        if ($oran === null || is_nan($oran) || $oran < 0 || $oran > 1000) {
            throw new \InvalidArgumentException('Yıllık faiz oranı 0 ile 1.000 arasında olmalıdır.', 2);
        }
        if (!in_array($birim, self::BIRIMLER, true)) {
            $birim = 'gun';
        }
        if ($sure === null || is_nan($sure) || !($sure > 0)) {
            throw new \InvalidArgumentException('Süreyi girin (0\'dan büyük olmalı).', 3);
        }
        if ($sure > self::AZAMI[$birim]) {
            throw new \InvalidArgumentException('Süre en fazla 100 yıl (36.500 gün, 1.200 ay) olabilir.', 3);
        }
        if ($stopaj !== null && (is_nan($stopaj) || $stopaj < 0 || $stopaj > 100)) {
            throw new \InvalidArgumentException('Stopaj oranı 0 ile 100 arasında olmalıdır (boş bırakılabilir).', 4);
        }
        $esas = $esas === 360 ? 360 : 365;
        $kap = isset(self::KAP[$kap]) ? $kap : 'aylik';
        $s = $stopaj ?? 0.0;
        $yil = match ($birim) {
            'gun' => $sure / $esas,
            'ay' => $sure / 12,
            default => $sure,
        };
        $rows = [];
        $n = null;
        if ($yontem === 'bilesik') {
            $m = self::KAP[$kap];
            $n = match ($birim) {
                'gun' => $sure * $m / $esas,
                'ay' => $sure * $m / 12,
                default => $sure * $m,
            };
            $tam = (int) floor($n + 1e-9);
            $kesir = $n - $tam;
            if ($kesir < 1e-9) {
                $kesir = 0.0;
            }
            $i = $oran / 100 / $m;
            $bakiye = $anapara;
            for ($k = 1; $k <= $tam + ($kesir > 0 ? 1 : 0); $k++) {
                $kat = $k > $tam ? $kesir : 1.0;
                $brut = Num::round2($bakiye * $i * $kat);
                $kes = Num::round2($brut * $s / 100);
                $rows[] = ['no' => $k, 'kist' => $k > $tam, 'kat' => $kat, 'bas' => $bakiye, 'brut' => $brut, 'stopaj' => $kes, 'net' => $brut - $kes, 'son' => $bakiye + $brut - $kes];
                $bakiye += $brut - $kes;
            }
            $efektif = (Us::us(1 + $i, $m) - 1) * 100;
        } else {
            $yontem = 'basit';
            $brut = Num::round2($anapara * $oran / 100 * $yil);
            $kes = Num::round2($brut * $s / 100);
            $rows[] = ['no' => 1, 'kist' => false, 'kat' => $yil, 'bas' => $anapara, 'brut' => $brut, 'stopaj' => $kes, 'net' => $brut - $kes, 'son' => $anapara + $brut - $kes];
            $efektif = $oran;
        }
        $brutT = (float) array_sum(array_column($rows, 'brut'));
        $stT = (float) array_sum(array_column($rows, 'stopaj'));
        return [
            'yontem' => $yontem, 'anapara' => $anapara, 'oran' => $oran, 'sure' => $sure, 'birim' => $birim, 'esas' => $esas, 'kap' => $kap,
            'stopajOran' => $s, 'donem' => $n ?? $yil,
            'brutFaiz' => $brutT, 'stopaj' => $stT, 'netFaiz' => $brutT - $stT, 'vadeSonu' => $anapara + $brutT - $stT,
            'efektif' => $efektif, 'rows' => $rows,
        ];
    }
}
