<?php
declare(strict_types=1);

namespace App\Tools\Mevduat;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;

/**
 * Vadeli mevduat faizi ve stopaj hesabı (GVK geçici 67; 2006/10731 sayılı BKK, 10041 sayılı CK ile değişik oranlar).
 *
 * - Brüt faiz = tutar × yıllık brüt oran × gün / 36.500 (365 gün esası, basit faiz); kuruşa yuvarlanır.
 * - Stopaj = brüt faiz × oran / 100 (kuruşa yuvarlanır). Oran kullanıcı girmezse hesap türü ve vade dilimine göre
 *   parametreden gelir: TL (mevduat, katılma hesabı, kur korumalı) vadesiz/6 aya kadar, 1 yıla kadar, 1 yıldan uzun;
 *   döviz hesaplarında tek oran. Dilim "otomatik" ise gün sayısına göre: ≤ 182 gün 6 aya kadar, ≤ 365 gün 1 yıla kadar,
 *   üstü 1 yıldan uzun (ay ile açılan hesaplarda banka dilimi aya göre belirler; sınır günlerinde dilim elle seçilebilir).
 * - Net faiz = brüt − stopaj; vade sonu = tutar + net. Yıllık net getiri (basit) = net / tutar × 36.500 / gün;
 *   yıllık bileşik eşdeğer = (1 + net / tutar)^(365 / gün) − 1 (aynı koşullarla vadenin yenilendiği varsayımı).
 * Aynı hesap assets/js/tools/mevduat.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/mevduat/formul.json; stopaj
 * oranları "parametre" girdisi olarak bu sınıfın parametreler() sonucundan verilir); yoksa ya da formül hata verirse aşağıdaki kod
 * (yedek) çalışır. Yıllık bileşik eşdeğerdeki gerçel üs iki yolda da App\Core\Formul\Us::us (formül dilinin üs() algoritması).
 */
final class Calculator
{
    public const TURLER = ['tl' => 'TL mevduat / katılma hesabı', 'doviz' => 'Döviz mevduatı', 'diger' => 'Diğer (oranı ben gireceğim)'];
    public const DILIMLER = ['oto' => 'Otomatik (gün sayısına göre)', '6ay' => 'Vadesiz ve 6 aya kadar', '1yil' => '1 yıla kadar', 'uzun' => '1 yıldan uzun'];
    public const DILIM_AD = ['6ay' => 'vadesiz ve 6 aya kadar', '1yil' => '6 aydan uzun, 1 yıla kadar', 'uzun' => '1 yıldan uzun'];
    public const VARSAYILAN = ['6ay' => 17.5, '1yil' => 15.0, 'uzun' => 10.0, 'doviz' => 25.0];
    public const ANAHTAR = ['6ay' => 'mevduat_stopaj_tl_6ay', '1yil' => 'mevduat_stopaj_tl_1yil', 'uzun' => 'mevduat_stopaj_tl_uzun', 'doviz' => 'mevduat_stopaj_doviz'];
    public const AZAMI_GUN = 3650;

    private const ALANLAR = [1 => 'tutar', 2 => 'oran', 3 => 'gun', 4 => 'stopaj'];

    /** Parametreleri okur (Tax::get ile). @return array<string, float> */
    public static function parametreler(callable $get): array
    {
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            // "17.5" (nokta + en çok 2 hane) ondalık; "2.227" gibi değerler binlik ayırıcılı Türkçe sayı olarak okunur.
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 && $v <= 100 ? $v : self::VARSAYILAN[$k];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $q tutar, oran, gun, tur, dilim, stopaj
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = [
            'tutar' => $s('tutar'), 'oran' => $s('oran'), 'gun' => $s('gun'),
            'tur' => isset(self::TURLER[$s('tur')]) ? $s('tur') : 'tl',
            'dilim' => isset(self::DILIMLER[$s('dilim')]) ? $s('dilim') : 'oto',
            'stopaj' => $s('stopaj'),
        ];
        if ($in['tutar'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $g = preg_match('/^\d{1,5}$/', $in['gun']) ? (float) $in['gun'] : ($in['gun'] === '' ? null : NAN);
        try {
            $sonuc = self::hesapla(Num::parse($in['tutar']), Num::parse($in['oran']), $g, $in['tur'], $in['dilim'], Num::parse($in['stopaj']), $p);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'tutar'], 'dolu' => true];
        }
    }

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** Formülün sayısal çıktıları. */
    private const SAYILAR = ['stopajOran', 'brut', 'stopaj', 'net', 'vadeSonu', 'netYillik', 'netBilesik', 'gunluk'];

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null). Doğrulama hatası InvalidArgumentException olarak, alan koduyla fırlar.
     * @param array<string, float> $p
     * @return array<string, mixed>|null
     */
    private static function formul(?float $tutar, ?float $oran, ?float $gun, string $tur, string $dilim, ?float $stopaj, array $p): ?array
    {
        try {
            $c = Arac::calistir('mevduat', ['tutar' => self::sn($tutar), 'oran' => self::sn($oran), 'gun' => self::sn($gun), 'tur' => $tur, 'dilim' => $dilim,
                'stopaj' => $stopaj === null ? 0.0 : self::sn($stopaj), 'stopaj_bos' => $stopaj === null ? 1.0 : 0.0,
                'oran_6ay' => $p['6ay'], 'oran_1yil' => $p['1yil'], 'oran_uzun' => $p['uzun'], 'oran_doviz' => $p['doviz']]);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        foreach (self::SAYILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'mevduat', 'cikti' => $k]);
                return null;
            }
        }
        if (!isset(self::TURLER[$c['tur'] ?? '']) || !is_string($c['tur']) || !is_string($c['dilim'] ?? null) || !isset(self::DILIM_AD[$c['dilim']])
            || !in_array($c['kaynak'] ?? null, ['elle', 'doviz', 'tl'], true) || !is_bool($c['sinirda'] ?? null)) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'mevduat', 'cikti' => 'tur/dilim/kaynak/sinirda']);
            return null;
        }
        return $c;
    }

    /** Gün sayısından vade dilimi. */
    public static function dilim(int $gun): string
    {
        return $gun <= 182 ? '6ay' : ($gun <= 365 ? '1yil' : 'uzun');
    }

    /**
     * @param array<string, float> $p parametreler()
     * @return array{tutar:float, oran:float, gun:int, tur:string, dilim:string, stopajOran:float, kaynak:string, sinirda:bool,
     *   brut:float, stopaj:float, net:float, vadeSonu:float, netYillik:float, netBilesik:float, gunluk:float}
     */
    public static function hesapla(?float $tutar, ?float $oran, ?float $gun, string $tur, string $dilim, ?float $stopaj, array $p): array
    {
        $f = self::formul($tutar, $oran, $gun, $tur, $dilim, $stopaj, $p);
        if ($f !== null) {
            return [
                'tutar' => $tutar, 'oran' => $oran, 'gun' => (int) $gun, 'tur' => $f['tur'], 'dilim' => $f['dilim'], 'stopajOran' => $f['stopajOran'], 'kaynak' => $f['kaynak'],
                'sinirda' => $f['sinirda'], 'brut' => $f['brut'], 'stopaj' => $f['stopaj'], 'net' => $f['net'], 'vadeSonu' => $f['vadeSonu'],
                'netYillik' => $f['netYillik'], 'netBilesik' => $f['netBilesik'], 'gunluk' => $f['gunluk'],
            ];
        }
        if ($tutar === null || is_nan($tutar) || !($tutar > 0) || $tutar > 1e13) {
            throw new \InvalidArgumentException('Mevduat tutarını girin (0\'dan büyük, ondalık için virgül: 250.000,00).', 1);
        }
        if ($oran === null || is_nan($oran) || $oran < 0 || $oran > 1000) {
            throw new \InvalidArgumentException('Yıllık brüt faiz oranını girin (0 ile 1.000 arasında).', 2);
        }
        if ($gun === null || is_nan($gun) || $gun < 1 || $gun > self::AZAMI_GUN || floor($gun) !== $gun) {
            throw new \InvalidArgumentException('Vadeyi 1 ile 3.650 gün arasında tam sayı olarak girin.', 3);
        }
        if ($stopaj !== null && (is_nan($stopaj) || $stopaj < 0 || $stopaj > 100)) {
            throw new \InvalidArgumentException('Stopaj oranı 0 ile 100 arasında olmalıdır (boş bırakılırsa otomatik belirlenir).', 4);
        }
        $tur = isset(self::TURLER[$tur]) ? $tur : 'tl';
        if ($tur === 'diger' && $stopaj === null) {
            throw new \InvalidArgumentException('"Diğer" hesap türünde stopaj oranını girin.', 4);
        }
        $g = (int) $gun;
        $d = isset(self::DILIM_AD[$dilim]) ? $dilim : self::dilim($g);
        if ($stopaj !== null) {
            [$s, $kaynak] = [$stopaj, 'elle'];
        } elseif ($tur === 'doviz') {
            [$s, $kaynak] = [$p['doviz'], 'doviz'];
        } else {
            [$s, $kaynak] = [$p[$d], 'tl'];
        }
        $brut = Num::round2($tutar * $oran * $g / 36500);
        $kes = Num::round2($brut * $s / 100);
        $net = $brut - $kes;
        return [
            'tutar' => $tutar, 'oran' => $oran, 'gun' => $g, 'tur' => $tur, 'dilim' => $d, 'stopajOran' => $s, 'kaynak' => $kaynak,
            'sinirda' => $dilim === 'oto' && $tur === 'tl' && $stopaj === null && (($g >= 180 && $g <= 185) || ($g >= 364 && $g <= 367)),
            'brut' => $brut, 'stopaj' => $kes, 'net' => $net, 'vadeSonu' => $tutar + $net,
            'netYillik' => $net / $tutar * 36500 / $g, 'netBilesik' => (Us::us(1 + $net / $tutar, 365 / $g) - 1) * 100, 'gunluk' => $net / $g,
        ];
    }
}
