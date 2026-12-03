<?php
declare(strict_types=1);

namespace App\Tools\Kdvbeyan;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;

/**
 * KDV beyannamesi (1 No.lu) ön hesabı: ödenecek ya da sonraki döneme devreden KDV (3065 KDVK md. 29, 41; KDVGUT I/C-2.1).
 *
 *   Tevkifatsız satırlar (oran başına):  KDV = yuvarla(matrah × oran / 100, 2)               — satır bazında kuruş
 *   Kısmi tevkifatlı satışlar:          KDV = yuvarla(matrah × oran / 100, 2); tevkif = yuvarla(KDV × pay / 10, 2);
 *                                        beyan edilecek = KDV − tevkif (alıcı tevkif edileni 2 No.lu ile öder)
 *   Toplam KDV  = tevkifatsız KDV + beyan edilen tevkifatlı KDV + ilave edilecek KDV
 *   İndirimler  = devreden + indirilecek (yurt içi) + sorumlu sıfatıyla ödenen (2 No.lu) + ithalatta ödenen + diğer
 *   Fark = Toplam KDV − İndirimler → > 0 ödenecek; ≤ 0 sonraki döneme devreden = |fark|. Toplamlar kuruşa yuvarlanır.
 * Kısmi tevkifatlı satırda KDV dahil tutar alt sınırı (kdvtevkifat_alt_sinir, VUK 232) aşmıyorsa tevkifat uygulanmaz: araç yalnız
 * uyarır, hesap girilen satıra göre yapılır. İade, kısmi istisna ve 2 No.lu beyanname ayrıntısı kapsam dışıdır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/kdvbeyan/formul.json; oran başına
 * matrahlar ve tevkifatlı satırlar kodun verdiği liste girdisi); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Aynı hesap assets/js/tools/kdvbeyan.js'te.
 */
final class Calculator
{
    public const SATIR = 4;
    public const AZAMI = 1e13;
    /** Tek tutar alanları (form adı => etiket), formüldeki sırayla. */
    public const ALANLAR = [
        'ilave' => 'İlave edilecek KDV',
        'devreden' => 'Önceki dönemden devreden KDV',
        'indirilecek' => 'Bu döneme ait indirilecek KDV',
        'sorumlu' => 'Sorumlu sıfatıyla ödenen KDV',
        'ithalat' => 'İthalatta ödenen KDV',
        'diger' => 'Diğer indirimler',
    ];
    /** Hata alanı kodu → alan (matrah: oran başına tüm matrah alanları; tm/to/tp: tevkifatlı satır sütunları). */
    public const HATA_ALAN = [1 => 'matrah', 2 => 'tm', 3 => 'to', 4 => 'tp', 5 => 'ilave', 6 => 'devreden', 7 => 'indirilecek', 8 => 'sorumlu',
        9 => 'ithalat', 10 => 'diger', 11 => 'matrah'];
    public const MESAJ = [
        1 => 'Matrah tutarları 0 veya daha büyük olmalıdır (ör. 250.000,00).',
        2 => 'Tevkifatlı satış matrahı 0 veya daha büyük olmalıdır.',
        3 => 'Tevkifatlı satırda geçerli bir KDV oranı seçin.',
        4 => 'Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.',
        5 => 'İlave edilecek KDV 0 veya daha büyük bir tutar olmalıdır.',
        6 => 'Önceki dönemden devreden KDV 0 veya daha büyük bir tutar olmalıdır.',
        7 => 'Bu döneme ait indirilecek KDV 0 veya daha büyük bir tutar olmalıdır.',
        8 => 'Sorumlu sıfatıyla ödenen KDV 0 veya daha büyük bir tutar olmalıdır.',
        9 => 'İthalatta ödenen KDV 0 veya daha büyük bir tutar olmalıdır.',
        10 => 'Diğer indirimler 0 veya daha büyük bir tutar olmalıdır.',
        11 => 'En az bir tutar girin.',
    ];
    /** Formülün sayısal çıktıları. */
    public const SAYILAR = ['tevkifatsizKdv', 'tevkifatliKdv', 'tevkifEdilen', 'matrahToplami', 'hesaplanan', 'toplamKdv', 'indirimler', 'fark',
        'odenecek', 'devredenSonraki', 'sinirAlti'];

    /** Oran → form alanı adı ("m_20", "m_0_5"). */
    public static function alanAdi(float $oran): string
    {
        return 'm_' . str_replace(['.', '-'], ['_', ''], (string) $oran);
    }

    /** Boş → 0; sayı olmayan, sonsuz ya da dil sınırını aşan → −1 (negatif tutar hatası). */
    private static function tutar(string $s): float
    {
        if ($s === '') {
            return 0.0;
        }
        $v = Num::parse($s);
        return $v !== null && is_finite($v) && abs($v) <= 1e18 ? $v : -1.0;
    }

    /**
     * @param array<string, mixed> $q form/sorgu
     * @param float[] $oranlar geçerli KDV oranları (Tax::kdvOranlari)
     * @return array{in: array, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $oranlar, float $altSinir): array
    {
        $s = static fn (mixed $v): string => is_string($v) ? trim($v) : '';
        $in = ['m' => [], 'tm' => [], 'to' => [], 'tp' => []];
        $dolu = false;
        foreach ($oranlar as $o) {
            $in['m'][self::alanAdi($o)] = $s($q[self::alanAdi($o)] ?? null);
            $dolu = $dolu || $in['m'][self::alanAdi($o)] !== '';
        }
        foreach (['tm', 'to', 'tp'] as $k) {
            $l = is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
            for ($i = 0; $i < self::SATIR; $i++) {
                $in[$k][$i] = $s($l[$i] ?? null);
            }
        }
        foreach (array_keys(self::ALANLAR) as $k) {
            $in[$k] = $s($q[$k] ?? null);
            $dolu = $dolu || $in[$k] !== '';
        }
        $dolu = $dolu || array_filter($in['tm'], static fn (string $v): bool => $v !== '') !== [];
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $matrahlar = [];
        foreach ($oranlar as $o) {
            $matrahlar[] = ['oran' => (float) $o, 'matrah' => self::tutar($in['m'][self::alanAdi($o)])];
        }
        $tev = [];
        for ($i = 0; $i < self::SATIR; $i++) {
            if ($in['tm'][$i] === '') {
                continue;
            }
            $oran = -1.0;
            foreach ($oranlar as $o) {
                if ($in['to'][$i] !== '' && Num::parse($in['to'][$i]) === (float) $o) {
                    $oran = (float) $o;
                }
            }
            $tev[] = ['matrah' => self::tutar($in['tm'][$i]), 'oran' => $oran,
                'pay' => preg_match('/^\d{1,2}$/D', $in['tp'][$i]) ? (float) $in['tp'][$i] : -1.0];
        }
        $tek = [];
        foreach (array_keys(self::ALANLAR) as $k) {
            $tek[$k] = self::tutar($in[$k]);
        }
        try {
            return ['in' => $in, 'sonuc' => self::hesapla($matrahlar, $tev, $tek, $altSinir), 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::HATA_ALAN[$e->getCode()] ?? 'matrah'], 'dolu' => true];
        }
    }

    /** Formül girdisi (testler de kullanır). */
    public static function formulGirdisi(array $matrahlar, array $tev, array $tek, float $altSinir): array
    {
        return ['matrahlar' => array_values($matrahlar), 'tevkifatli' => array_values($tev)] + $tek + ['alt_sinir' => $altSinir];
    }

    /** @return array<string, mixed>|null */
    private static function formul(array $girdi): ?array
    {
        try {
            $c = Arac::calistir('kdvbeyan', $girdi);
        } catch (DogrulamaHatasi $e) {
            $kod = array_search($e->getMessage(), self::MESAJ, true);
            if ($kod === false && $e->alan !== null) {
                $kod = array_search($e->alan, self::HATA_ALAN, true);
            }
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        foreach (self::SAYILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kdvbeyan', 'cikti' => $k]);
                return null;
            }
        }
        $planlar = ['satirlar' => [count($girdi['matrahlar']), ['oran', 'matrah', 'kdv']],
            'tevkifatSatirlari' => [count($girdi['tevkifatli']), ['matrah', 'oran', 'pay', 'kdv', 'tevkif', 'beyan', 'sinirAlti']]];
        foreach ($planlar as $k => [$n, $sutunlar]) {
            $p = $c[$k] ?? null;
            if (!$p instanceof Plan || count($p->satirlar) !== $n) {
                Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kdvbeyan', 'cikti' => $k]);
                return null;
            }
            $rows = [];
            foreach ($p->satirlar as $r) {
                $row = [];
                foreach ($sutunlar as $sx) {
                    if (!is_float($r[$sx] ?? null)) {
                        Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kdvbeyan', 'cikti' => $k . '.' . $sx]);
                        return null;
                    }
                    $row[$sx] = $r[$sx];
                }
                $rows[] = $row;
            }
            $c[$k] = $rows;
        }
        return $c;
    }

    /**
     * @param array<int, array{oran: float, matrah: float}> $matrahlar tevkifatsız satırlar (oran başına)
     * @param array<int, array{matrah: float, oran: float, pay: float}> $tev kısmi tevkifatlı satışlar
     * @param array<string, float> $tek ilave, devreden, indirilecek, sorumlu, ithalat, diger
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $matrahlar, array $tev, array $tek, float $altSinir): array
    {
        $tek += array_fill_keys(array_keys(self::ALANLAR), 0.0);
        $g = self::formulGirdisi($matrahlar, $tev, array_intersect_key($tek, self::ALANLAR), $altSinir);
        $f = self::formul($g);
        if ($f === null) {
            $f = self::kod($g);
        }
        $out = ['satirlar' => $f['satirlar'], 'tevkifatSatirlari' => $f['tevkifatSatirlari'], 'tek' => array_intersect_key($tek, self::ALANLAR), 'altSinir' => $altSinir];
        foreach (self::SAYILAR as $k) {
            $out[$k] = $f[$k];
        }
        $out['sinirAlti'] = (int) $out['sinirAlti'];
        return $out;
    }

    /** Koddaki (yedek) hesap — formül tanımıyla aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        $gecerli = static fn (float $x): bool => $x >= 0 && $x <= self::AZAMI;
        $hata = static fn (int $k) => new \InvalidArgumentException(self::MESAJ[$k], $k);
        foreach ($g['matrahlar'] as $r) {
            if (!$gecerli($r['matrah'])) {
                throw $hata(1);
            }
        }
        foreach ([2 => 'matrah', 3 => 'oran', 4 => 'pay'] as $k => $sx) {
            foreach ($g['tevkifatli'] as $r) {
                $ok = match ($sx) {
                    'matrah' => $gecerli($r['matrah']),
                    'oran' => $r['oran'] >= 0 && $r['oran'] <= 100,
                    default => $r['pay'] >= 1 && $r['pay'] <= 10,
                };
                if (!$ok) {
                    throw $hata($k);
                }
            }
        }
        $i = 5;
        foreach (array_keys(self::ALANLAR) as $k) {
            if (!$gecerli($g[$k])) {
                throw $hata($i);
            }
            $i++;
        }
        $toplamGirdi = array_sum(array_column($g['matrahlar'], 'matrah')) + array_sum(array_column($g['tevkifatli'], 'matrah'));
        foreach (array_keys(self::ALANLAR) as $k) {
            $toplamGirdi += $g[$k];
        }
        if (!($toplamGirdi > 0)) {
            throw $hata(11);
        }
        $satirlar = [];
        $h1 = 0.0;
        $mt = 0.0;
        foreach ($g['matrahlar'] as $r) {
            $kdv = Num::round2($r['matrah'] * $r['oran'] / 100);
            $satirlar[] = ['oran' => $r['oran'], 'matrah' => $r['matrah'], 'kdv' => $kdv];
            $h1 += $kdv;
            $mt += $r['matrah'];
        }
        $ts = [];
        $h2 = 0.0;
        $tevkif = 0.0;
        $mt2 = 0.0;
        $sinir = 0.0;
        foreach ($g['tevkifatli'] as $r) {
            $kdv = Num::round2($r['matrah'] * $r['oran'] / 100);
            $t = Num::round2($kdv * $r['pay'] / 10);
            $alti = $r['pay'] < 10 && $r['matrah'] + $kdv <= $g['alt_sinir'] ? 1.0 : 0.0;
            $ts[] = ['matrah' => $r['matrah'], 'oran' => $r['oran'], 'pay' => $r['pay'], 'kdv' => $kdv, 'tevkif' => $t, 'beyan' => $kdv - $t, 'sinirAlti' => $alti];
            $h2 += $kdv - $t;
            $tevkif += $t;
            $mt2 += $r['matrah'];
            $sinir += $alti;
        }
        $h1 = Num::round2($h1);
        $h2 = Num::round2($h2);
        $hesaplanan = Num::round2($h1 + $h2);
        $toplam = Num::round2($hesaplanan + $g['ilave']);
        $ind = Num::round2($g['devreden'] + $g['indirilecek'] + $g['sorumlu'] + $g['ithalat'] + $g['diger']);
        $fark = Num::round2($toplam - $ind);
        return [
            'satirlar' => $satirlar, 'tevkifatSatirlari' => $ts,
            'tevkifatsizKdv' => $h1, 'tevkifatliKdv' => $h2, 'tevkifEdilen' => Num::round2($tevkif), 'matrahToplami' => Num::round2($mt + $mt2),
            'hesaplanan' => $hesaplanan, 'toplamKdv' => $toplam, 'indirimler' => $ind, 'fark' => $fark,
            'odenecek' => max(0.0, $fark), 'devredenSonraki' => max(0.0, -$fark), 'sinirAlti' => $sinir,
        ];
    }
}
