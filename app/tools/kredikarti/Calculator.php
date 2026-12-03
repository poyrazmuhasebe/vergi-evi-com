<?php
declare(strict_types=1);

namespace App\Tools\Kredikarti;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Logger;
use App\Core\Num;

/**
 * Kredi kartı akdi ve gecikme faizi (bir ekstre dönemi).
 *
 * - Azami aylık oranlar: TCMB, 5464 s. Kanun md. 26/3 ve TCMB 2020/16 sayılı Tebliğ (2025/28 ile değişik). Dönem borcu
 *   tutarına göre üç dilim (2026: 30.000 TL altı / 30.000–180.000 TL / 180.000 TL üzeri); oranlar ayda bir ilan edilir.
 *   Parametre kredikarti_oran_tarihcesi: [["yürürlük", alt sınır, üst sınır, akdi1, gecikme1, akdi2, gecikme2, akdi3, gecikme3], …]
 *   Hesap kesim tarihinde yürürlükteki satır kullanılır.
 * - Asgari ödeme oranı: Banka Kartları ve Kredi Kartları Hakkında Yönetmelik md. 22/7 uyarınca BDDK kararı (kart limitine göre).
 *   Parametre kredikarti_asgari_tarihcesi: [["yürürlük", [[limit üst sınırı, %], …, [null, %]]], …]
 * - Faiz (bankaların ilan ettiği yöntem; bileşik faiz yok, 5464 md. 26):
 *     ödenmeyen U = dönem borcu − ödeme; ödenmeyen asgari G = max(0, asgari − ödeme)
 *     1) hesap kesim → son ödeme (gün1): akdi faiz, U üzerinden
 *     2) son ödeme → sonraki hesap kesim (gün2): gecikme faizi G üzerinden, akdi faiz (U − G) üzerinden
 *     tutar = matrah × aylık oran × gün / 30; her kalem kuruşa yuvarlanır. Dönem borcunun tamamı ödenirse faiz yoktur.
 * - KKDF ve BSMV faiz tutarı üzerinden (tüketici kredisi oranları, Tax::kreditVergileri('tuketici')).
 * Aynı hesap assets/js/tools/kredikarti.js'te birebir tekrarlanır.
 * Formül sistemi (dalga 3b): yayındaki formül (app/tools/kredikarti/formul.json — oran ve asgari tabloları liste girdisi; yürürlükteki satır,
 * dilim ve tutarlar formülde) varsa onunla; yoksa / bozuksa / sınır dışıysa aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const ORAN_TARIHCE = '[["2026-01-01",30000,180000,3.25,3.55,3.75,4.05,4.25,4.55],["2026-12-01",30000,180000,3.08,3.38,3.58,3.88,4.08,4.38]]';
    public const ASGARI_TARIHCE = '[["2026-01-01",[[50000,20],[null,40]]],["2026-10-01",[[100000,20],[null,40]]],["2026-11-19",[[100000,20],[200000,30],[null,40]]]]';
    public const ANAHTAR = ['oran' => 'kredikarti_oran_tarihcesi', 'asgari' => 'kredikarti_asgari_tarihcesi'];

    private const ALANLAR = [1 => 'borc', 2 => 'limit', 3 => 'odeme', 4 => 'kesim', 5 => 'gun1', 6 => 'gun2', 7 => 'akdi', 8 => 'gecikme', 9 => 'asgari'];

    /**
     * @return array{oran: array<int, array{0:string,1:float,2:float,3:float,4:float,5:float,6:float,7:float,8:float}>,
     *   asgari: array<int, array{0:string,1:array<int, array{0:?float,1:float}>}>}
     */
    public static function parametreler(callable $get): array
    {
        $oran = self::oranTablosu((string) $get(self::ANAHTAR['oran'], self::ORAN_TARIHCE)) ?: self::oranTablosu(self::ORAN_TARIHCE);
        $asgari = self::asgariTablosu((string) $get(self::ANAHTAR['asgari'], self::ASGARI_TARIHCE)) ?: self::asgariTablosu(self::ASGARI_TARIHCE);
        return ['oran' => $oran, 'asgari' => $asgari];
    }

    /** @return array<int, array<int, mixed>> geçersizse [] */
    public static function oranTablosu(string $json): array
    {
        $t = json_decode($json, true);
        if (!is_array($t) || !$t) {
            return [];
        }
        $out = [];
        foreach ($t as $r) {
            if (!is_array($r) || count($r) !== 9 || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0])) {
                return [];
            }
            $row = [$r[0]];
            for ($i = 1; $i <= 8; $i++) {
                if (!is_numeric($r[$i]) || (float) $r[$i] < 0) {
                    return [];
                }
                $row[] = (float) $r[$i];
            }
            $out[] = $row;
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    /** @return array<int, array{0:string,1:array<int, array{0:?float,1:float}>}> geçersizse [] */
    public static function asgariTablosu(string $json): array
    {
        $t = json_decode($json, true);
        if (!is_array($t) || !$t) {
            return [];
        }
        $out = [];
        foreach ($t as $r) {
            if (!is_array($r) || count($r) !== 2 || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0]) || !is_array($r[1]) || !$r[1]) {
                return [];
            }
            $dilim = [];
            foreach ($r[1] as $d) {
                if (!is_array($d) || count($d) !== 2 || ($d[0] !== null && !is_numeric($d[0])) || !is_numeric($d[1])) {
                    return [];
                }
                $dilim[] = [$d[0] === null ? null : (float) $d[0], (float) $d[1]];
            }
            if (end($dilim)[0] !== null) {
                return [];
            }
            $out[] = [$r[0], $dilim];
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    /** Tarihte yürürlükteki satır; tablo başlangıcından önceyse null. */
    public static function yururlukte(array $tablo, string $tarih): ?array
    {
        $sec = null;
        foreach ($tablo as $r) {
            if ($r[0] <= $tarih) {
                $sec = $r;
            }
        }
        return $sec;
    }

    /** @return array{akdi: float, gecikme: float, dilim: int, alt: float, ust: float} */
    public static function tcmbOran(array $satir, float $borc): array
    {
        [, $alt, $ust] = $satir;
        $dilim = $borc < $alt ? 1 : ($borc <= $ust ? 2 : 3);
        return ['akdi' => $satir[1 + $dilim * 2], 'gecikme' => $satir[2 + $dilim * 2], 'dilim' => $dilim, 'alt' => $alt, 'ust' => $ust];
    }

    public static function asgariOran(array $satir, float $limit): float
    {
        foreach ($satir[1] as [$ust, $oran]) {
            if ($ust === null || $limit <= $ust) {
                return $oran;
            }
        }
        return (float) end($satir[1])[1];
    }

    /**
     * @param array{borc:?float, limit:?float, odeme:?float, kesim:string, gun1:?float, gun2:?float, mod:string,
     *   akdi:?float, gecikme:?float, asgari:?float} $g  asgari: null → limite göre otomatik
     * @param array{kkdf: float, bsmv: float} $vergi
     * @throws \InvalidArgumentException (kod: ALANLAR anahtarı)
     */
    public static function hesapla(array $g, array $p, array $vergi): array
    {
        $f = self::formul($g, $p, $vergi);
        if ($f !== null) {
            return $f;
        }
        $ok = static fn (?float $v, float $min, float $max): bool => $v !== null && is_finite($v) && $v >= $min && $v <= $max;
        $borc = $g['borc'];
        if (!$ok($borc, 0.01, 1e11)) {
            throw new \InvalidArgumentException('Dönem borcunu girin (0\'dan büyük, ör. 45.000,00).', 1);
        }
        $odeme = $g['odeme'] ?? 0.0;
        if (!$ok($odeme, 0, 1e11)) {
            throw new \InvalidArgumentException('Ödenen tutar 0 veya daha büyük olmalı (boş bırakılırsa 0).', 3);
        }
        foreach ([[5, 'gun1', 'Hesap kesim ile son ödeme arası gün'], [6, 'gun2', 'Son ödeme ile sonraki hesap kesim arası gün']] as [$c, $k, $ad]) {
            if (!$ok($g[$k], 0, 62) || floor((float) $g[$k]) !== (float) $g[$k]) {
                throw new \InvalidArgumentException($ad . ' 0 ile 62 arasında tam sayı olmalı.', $c);
            }
        }
        $tarih = $g['kesim'];
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $tarih);
        if (!$dt || $dt->format('Y-m-d') !== $tarih) {
            throw new \InvalidArgumentException('Hesap kesim tarihini girin (GG.AA.YYYY).', 4);
        }
        $asgariOtomatik = $g['asgari'] === null;
        if ($asgariOtomatik) {
            $limit = $g['limit'];
            if (!$ok($limit, 1, 1e11)) {
                throw new \InvalidArgumentException('Asgari ödeme oranı için kart limitini girin (ya da oranı elle yazın).', 2);
            }
            $as = self::yururlukte($p['asgari'], $tarih);
            if ($as === null) {
                throw new \InvalidArgumentException('Asgari ödeme tablosu ' . self::tr($p['asgari'][0][0]) . ' tarihinden başlar; daha eski dönemlerde asgari ödeme oranını elle girin.', 4);
            }
            $asgariOran = self::asgariOran($as, (float) $limit);
        } else {
            if (!$ok($g['asgari'], 0, 100)) {
                throw new \InvalidArgumentException('Asgari ödeme oranı 0 ile 100 arasında olmalı.', 9);
            }
            $asgariOran = (float) $g['asgari'];
        }
        if ($g['mod'] === 'ozel') {
            if (!$ok($g['akdi'], 0, 20)) {
                throw new \InvalidArgumentException('Aylık akdi faiz oranını girin (0 ile 20 arasında, ör. 3,25).', 7);
            }
            if (!$ok($g['gecikme'], 0, 20)) {
                throw new \InvalidArgumentException('Aylık gecikme faizi oranını girin (0 ile 20 arasında, ör. 3,55).', 8);
            }
            $oran = ['akdi' => (float) $g['akdi'], 'gecikme' => (float) $g['gecikme'], 'dilim' => 0, 'alt' => 0.0, 'ust' => 0.0];
            $kaynak = null;
        } else {
            $satir = self::yururlukte($p['oran'], $tarih);
            if ($satir === null) {
                throw new \InvalidArgumentException('TCMB oran tablosu ' . self::tr($p['oran'][0][0]) . ' tarihinden başlar; daha eski dönemler için bankanızın oranlarını girin.', 4);
            }
            $oran = self::tcmbOran($satir, $borc);
            $kaynak = $satir[0];
        }

        $asgari = Num::round2($borc * $asgariOran / 100);
        $odenmeyen = Num::round2(max(0.0, $borc - $odeme));
        $asgariEksik = Num::round2(max(0.0, min($asgari, $borc) - $odeme));
        $akdiMatrah2 = Num::round2($odenmeyen - $asgariEksik);
        $gun1 = (int) $g['gun1'];
        $gun2 = (int) $g['gun2'];
        $akdi1 = Num::round2($odenmeyen * $oran['akdi'] / 100 * $gun1 / 30);
        $akdi2 = Num::round2($akdiMatrah2 * $oran['akdi'] / 100 * $gun2 / 30);
        $gecikme = Num::round2($asgariEksik * $oran['gecikme'] / 100 * $gun2 / 30);
        $faiz = Num::round2($akdi1 + $akdi2 + $gecikme);
        $kkdf = Num::round2($faiz * $vergi['kkdf'] / 100);
        $bsmv = Num::round2($faiz * $vergi['bsmv'] / 100);
        $maliyet = Num::round2($faiz + $kkdf + $bsmv);
        return [
            'borc' => $borc, 'odeme' => $odeme, 'asgariOran' => $asgariOran, 'asgariOtomatik' => $asgariOtomatik, 'asgari' => $asgari,
            'odenmeyen' => $odenmeyen, 'asgariEksik' => $asgariEksik, 'akdiMatrah2' => $akdiMatrah2, 'gun1' => $gun1, 'gun2' => $gun2,
            'akdiOran' => $oran['akdi'], 'gecikmeOran' => $oran['gecikme'], 'dilim' => $oran['dilim'], 'alt' => $oran['alt'], 'ust' => $oran['ust'],
            'kaynak' => $kaynak, 'akdi1' => $akdi1, 'akdi2' => $akdi2, 'gecikme' => $gecikme, 'faiz' => $faiz,
            'kkdfOran' => $vergi['kkdf'], 'bsmvOran' => $vergi['bsmv'], 'kkdf' => $kkdf, 'bsmv' => $bsmv, 'maliyet' => $maliyet,
            'sonrakiBorc' => Num::round2($odenmeyen + $maliyet), 'tamOdeme' => $odenmeyen <= 0.0, 'fazla' => Num::round2(max(0.0, $odeme - $borc)),
        ];
    }

    /** Form girdileri → hesap. @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool} */
    public static function sorgu(array $q, array $p, array $vergi, string $bugun): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['borc' => $s('borc'), 'limit' => $s('limit'), 'odeme' => $s('odeme'), 'kesim' => $s('kesim') !== '' ? $s('kesim') : $bugun,
            'gun1' => $s('gun1') !== '' ? $s('gun1') : '10', 'gun2' => $s('gun2') !== '' ? $s('gun2') : '20',
            'mod' => $s('mod') === 'ozel' ? 'ozel' : 'tcmb', 'akdi' => $s('akdi'), 'gecikme' => $s('gecikme'), 'asgari' => $s('asgari')];
        if ($in['borc'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $n = static fn (string $v): ?float => $v === '' ? null : Num::parse(str_replace('%', '', $v));
        try {
            $sonuc = self::hesapla(['borc' => $n($in['borc']), 'limit' => $n($in['limit']), 'odeme' => $n($in['odeme']), 'kesim' => $in['kesim'],
                'gun1' => $n($in['gun1']), 'gun2' => $n($in['gun2']), 'mod' => $in['mod'], 'akdi' => $n($in['akdi']), 'gecikme' => $n($in['gecikme']),
                'asgari' => $n($in['asgari'])], $p, $vergi);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'borc'], 'dolu' => true];
        }
    }

    public static function tr(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    /** Formül girdisi: boş / sonlu olmayan / 10¹⁸'i aşan sayı −1 (aralık denetimlerinde kalır). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** Formülün sayısal çıktıları (hesapla() ile aynı adlar). */
    private const SAYILAR = ['asgariOran', 'asgari', 'odenmeyen', 'asgariEksik', 'akdiMatrah2', 'akdiOran', 'gecikmeOran', 'dilim', 'alt', 'ust',
        'akdi1', 'akdi2', 'gecikme', 'faiz', 'kkdf', 'bsmv', 'maliyet', 'sonrakiBorc', 'fazla'];

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa / sınır dışıysa null → koddaki hesap). Tablolar liste girdisi (asgari tarihçesi düzleştirilir:
     * grup, yürürlük, üst sınır, oran); yürürlükteki satırın ve dilimin seçimi formülde. Doğrulama hatası alan koduyla InvalidArgumentException.
     */
    private static function formul(array $g, array $p, array $vergi): ?array
    {
        $kesim = (string) $g['kesim'];
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $kesim);
        $dilimler = [];
        foreach ($p['asgari'] as $i => [$tarih, $dl]) {
            foreach ($dl as [$ust, $oran]) {
                $dilimler[] = ['grup' => (float) ($i + 1), 'yururluk' => $tarih, 'ust' => $ust === null ? null : (float) $ust, 'oran' => (float) $oran];
            }
        }
        $sut = ['yururluk', 'alt', 'ust', 'akdi1', 'gecikme1', 'akdi2', 'gecikme2', 'akdi3', 'gecikme3'];
        try {
            $c = Arac::calistir('kredikarti', ['borc' => self::sn($g['borc']), 'limit' => self::sn($g['limit']), 'odeme' => self::sn($g['odeme'] ?? 0.0),
                'kesim' => $kesim, 'kesim_gecerli' => $dt && $dt->format('Y-m-d') === $kesim ? 1.0 : 0.0, 'gun1' => self::sn($g['gun1']), 'gun2' => self::sn($g['gun2']),
                'mod' => $g['mod'] === 'ozel' ? 'ozel' : 'tcmb', 'akdi' => self::sn($g['akdi']), 'gecikme' => self::sn($g['gecikme']),
                'asgari_otomatik' => $g['asgari'] === null ? 1.0 : 0.0, 'asgari' => self::sn($g['asgari']), 'kkdf' => (float) $vergi['kkdf'], 'bsmv' => (float) $vergi['bsmv'],
                'oranlar' => array_map(static fn (array $r): array => array_combine($sut, $r), $p['oran']), 'asgari_dilimleri' => $dilimler]);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $ok = is_bool($c['tamOdeme'] ?? null) && array_key_exists('kaynak', $c)
            // banka oranı kipinde kaynak boş (null), TCMB kipinde yürürlük tarihi (metin)
            && ($g['mod'] === 'ozel' ? $c['kaynak'] === null : is_string($c['kaynak']));
        foreach (self::SAYILAR as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kredikarti']);
            return null;
        }
        return [
            'borc' => $g['borc'], 'odeme' => $g['odeme'] ?? 0.0, 'asgariOran' => $c['asgariOran'], 'asgariOtomatik' => $g['asgari'] === null, 'asgari' => $c['asgari'],
            'odenmeyen' => $c['odenmeyen'], 'asgariEksik' => $c['asgariEksik'], 'akdiMatrah2' => $c['akdiMatrah2'], 'gun1' => (int) $g['gun1'], 'gun2' => (int) $g['gun2'],
            'akdiOran' => $c['akdiOran'], 'gecikmeOran' => $c['gecikmeOran'], 'dilim' => (int) $c['dilim'], 'alt' => $c['alt'], 'ust' => $c['ust'],
            'kaynak' => $c['kaynak'], 'akdi1' => $c['akdi1'], 'akdi2' => $c['akdi2'], 'gecikme' => $c['gecikme'], 'faiz' => $c['faiz'],
            'kkdfOran' => $vergi['kkdf'], 'bsmvOran' => $vergi['bsmv'], 'kkdf' => $c['kkdf'], 'bsmv' => $c['bsmv'], 'maliyet' => $c['maliyet'],
            'sonrakiBorc' => $c['sonrakiBorc'], 'tamOdeme' => $c['tamOdeme'], 'fazla' => $c['fazla'],
        ];
    }
}
