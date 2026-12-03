<?php
declare(strict_types=1);

namespace App\Tools\Veraset;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Veraset ve intikal vergisi (7338 sayılı Kanun).
 *
 * - md. 4/b: füruğ (çocuk, torun; evlatlık dahil) ve eşten her birine isabet eden miras hissesinde istisna 2.907.136 TL;
 *   füruğ yoksa eşe isabet eden hissede 5.817.845 TL. md. 4/d: ivazsız intikallerde 66.935 TL (2026, VİV GT Seri No: 57).
 * - md. 12: murisin belgeli borçları, vergi borçları ve cenaze masrafları (ivazsızda malın aynına ait borçlar) düşülür.
 * - md. 16 tarifesi (2026): ilk 3.000.000 TL %1 / %10; sonra gelen 7.000.000 %3 / %15; 15.000.000 %5 / %20; 30.000.000 %7 / %25;
 *   55.000.000 TL'yi aşan kısım %10 / %30 (veraset / ivazsız). Ana, baba, eş ve çocuklardan ivazsız intikalde (evlatlıktan evlat
 *   edinene hariç) ivazsız tarifenin oranlarının yarısı uygulanır. 7582 s.K. (RG 04.06.2026) ile GVK mükerrer 20/D istisnasından (miras bırakan)
 *   yararlananların istisna süresi içindeki veraset yoluyla intikallerinde oran %1'dir.
 * - md. 19: vergi tahakkuktan itibaren 3 yılda, her yıl Mayıs ve Kasım aylarında iki eşit taksitte (6 taksit) ödenir.
 * Aynı hesap assets/js/tools/veraset.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/veraset/formul.json; tarife
 * liste girdisi, dilim dökümü plan çıktısı); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const VARSAYILAN_TARIFE = '[[3000000,1,10],[7000000,3,15],[15000000,5,20],[30000000,7,25],[null,10,30]]';
    public const VARSAYILAN = ['fer' => 2907136.0, 'es' => 5817845.0, 'ivazsiz' => 66935.0];
    public const ANAHTAR = ['fer' => 'veraset_istisna_fer', 'es' => 'veraset_istisna_es', 'ivazsiz' => 'veraset_istisna_ivazsiz'];
    public const YAKINLIK_V = ['fer' => 'Çocuk, torun veya evlatlık (füruğ)', 'es' => 'Eş (füruğ varken)', 'es_tek' => 'Eş (füruğ yokken)', 'diger' => 'Anne, baba, kardeş veya diğer'];
    public const YAKINLIK_I = ['aile' => 'Anne, baba, eş veya çocuktan', 'diger' => 'Diğer kişilerden (kardeş, akraba, üçüncü kişi)'];
    public const TAKSIT = 6;

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 12.000.000).';
    public const DEGER_HATA = 'Size intikal eden malların değerini girin (0\'dan büyük olmalı).';
    public const BORC_HATA = 'Borç ve masraflar negatif olamaz.';
    public const TUR_HATA = 'İntikal türünü seçin (veraset veya ivazsız intikal).';
    public const YAKINLIK_HATA = 'Yakınlık derecesini seçin.';

    /** Sabit oran (%; formüldeki param.veraset_sabit_oran ile aynı). */
    public static function sabitOran(): float
    {
        return Tax::sayiParam('veraset_sabit_oran', 1.0);
    }

    /** Taksit sayısı (md. 19: 3 yılda 6 taksit; formüldeki aşağı(param.veraset_taksit_sayisi) ile aynı, en az 1). */
    public static function taksitSayisi(): int
    {
        return max(1, (int) floor(Tax::sayiParam('veraset_taksit_sayisi', self::TAKSIT)));
    }

    /**
     * @return array{fer: float, es: float, ivazsiz: float, tarife: list<array{0: ?float, 1: float, 2: float}>}
     */
    public static function params(?callable $get = null): array
    {
        $get ??= static fn (string $k, string $d): string => Tax::get($k, $d);
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = is_numeric($raw) ? (float) $raw : Num::parse($raw);
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 ? $v : self::VARSAYILAN[$k];
        }
        $out['tarife'] = self::tarife((string) $get('veraset_tarife', self::VARSAYILAN_TARIFE));
        return $out;
    }

    /** JSON tarife: [[dilim genişliği|null, veraset %, ivazsız %], …]; bozuksa yasal 2026 tarifesi. */
    public static function tarife(string $json): array
    {
        $t = json_decode($json, true);
        $ok = is_array($t) && $t !== [];
        foreach ($ok ? $t : [] as $i => $r) {
            if (!is_array($r) || count($r) !== 3 || !is_numeric($r[1]) || !is_numeric($r[2])
                || ($r[0] === null) !== ($i === count($t) - 1) || ($r[0] !== null && (!is_numeric($r[0]) || $r[0] <= 0))) {
                $ok = false;
                break;
            }
        }
        if (!$ok) {
            $t = json_decode(self::VARSAYILAN_TARIFE, true);
        }
        return array_map(static fn (array $r): array => [$r[0] === null ? null : (float) $r[0], (float) $r[1], (float) $r[2]], array_values($t));
    }

    /**
     * @param string $tur veraset | ivazsiz
     * @param string $yakinlik veraset: fer | es | es_tek | diger; ivazsız: aile | diger
     * @param bool $gvk20d veraset: muris GVK mükerrer 20/D istisnasından yararlanıyordu ve ölüm 20 yıllık sürede (oran %1)
     * @return array<string, mixed>
     */
    private const CIKTILAR = ['net', 'istisna_haddi', 'istisna', 'matrah', 'vergi', 'taksit', 'son_taksit', 'efektif'];

    /**
     * Yayındaki formülle hesap (hesapla() ile aynı dönüş); formül yoksa/bozuksa null.
     * @return array<string, mixed>|null
     */
    private static function formul(string $tur, string $yakinlik, float $deger, float $borc, bool $gvk20d, array $p): ?array
    {
        $c = Arac::calistir('veraset', ['tur' => $tur, 'yakinlik' => $yakinlik, 'deger' => $deger, 'borc' => $borc, 'gvk20d' => $gvk20d ? 1.0 : 0.0,
            'istisna_fer' => (float) $p['fer'], 'istisna_es' => (float) $p['es'], 'istisna_ivazsiz' => (float) $p['ivazsiz'],
            'tarife' => array_map(static fn (array $r): array => ['genislik' => $r[0], 'veraset_orani' => $r[1], 'ivazsiz_orani' => $r[2]], $p['tarife'])]);
        if ($c === null) {
            return null;
        }
        foreach (self::CIKTILAR as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'veraset', 'cikti' => $k]);
                return null;
            }
        }
        if (!($c['dilimler'] ?? null) instanceof Plan) {
            Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'veraset', 'cikti' => 'dilimler']);
            return null;
        }
        $dilimler = array_map(static fn (array $r): array => ['alt' => $r['alt'], 'ust' => $r['ust'], 'oran' => $r['oran'], 'tutar' => $r['tutar'],
            'vergi' => $r['dilim_vergisi']], $c['dilimler']->satirlar);
        return [
            'tur' => $tur, 'yakinlik' => $yakinlik, 'deger' => $deger, 'borc' => min($borc, $deger), 'net' => $c['net'],
            'istisnaHad' => $c['istisna_haddi'], 'istisna' => $c['istisna'], 'matrah' => $c['matrah'], 'yari' => $tur === 'ivazsiz' && $yakinlik === 'aile',
            'sabit' => $tur === 'veraset' && $gvk20d, 'dilimler' => $dilimler, 'vergi' => $c['vergi'], 'taksit' => $c['taksit'], 'sonTaksit' => $c['son_taksit'],
            'efektif' => $c['efektif'],
        ];
    }

    public static function hesapla(string $tur, string $yakinlik, float $deger, float $borc, bool $gvk20d, array $p): array
    {
        $f = self::formul($tur, $yakinlik, $deger, $borc, $gvk20d, $p);
        if ($f !== null) {
            return $f;
        }
        if ($tur !== 'veraset' && $tur !== 'ivazsiz') {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if (!isset(($tur === 'veraset' ? self::YAKINLIK_V : self::YAKINLIK_I)[$yakinlik])) {
            throw new \InvalidArgumentException(self::YAKINLIK_HATA);
        }
        if (!Num::valid($deger, 1e-9, 1e13)) {
            throw new \InvalidArgumentException(self::DEGER_HATA);
        }
        if (!is_finite($borc) || $borc < 0 || $borc > 1e13) {
            throw new \InvalidArgumentException(self::BORC_HATA);
        }
        $net = max(0.0, $deger - $borc);
        if ($tur === 'veraset') {
            $istisnaHad = match ($yakinlik) { 'fer', 'es' => $p['fer'], 'es_tek' => $p['es'], default => 0.0 };
        } else {
            $istisnaHad = $p['ivazsiz'];
        }
        $istisna = min($net, $istisnaHad);
        $matrah = $net - $istisna;
        $yari = $tur === 'ivazsiz' && $yakinlik === 'aile';
        $sabit = $tur === 'veraset' && $gvk20d;
        $dilimler = [];
        $vergi = 0.0;
        if ($sabit) {
            $vergi = $matrah * (self::sabitOran() / 100);
            $dilimler[] = ['alt' => 0.0, 'ust' => null, 'oran' => self::sabitOran(), 'tutar' => $matrah, 'vergi' => $vergi];
        } else {
            $alt = 0.0;
            foreach ($p['tarife'] as [$gen, $ov, $oi]) {
                $oran = ($tur === 'veraset' ? $ov : $oi) * ($yari ? 0.5 : 1);
                $ust = $gen === null ? null : $alt + $gen;
                $parca = max(0.0, ($ust === null ? $matrah : min($matrah, $ust)) - $alt);
                $dilimler[] = ['alt' => $alt, 'ust' => $ust, 'oran' => $oran, 'tutar' => $parca, 'vergi' => $parca * $oran / 100];
                $vergi += $parca * $oran / 100;
                if ($ust === null || $matrah <= $ust) {
                    break;
                }
                $alt = $ust;
            }
        }
        $vergi = Num::round2($vergi);
        $taksit = floor($vergi * 100 / self::taksitSayisi() + 1e-6) / 100;
        return [
            'tur' => $tur, 'yakinlik' => $yakinlik, 'deger' => $deger, 'borc' => min($borc, $deger), 'net' => $net,
            'istisnaHad' => $istisnaHad, 'istisna' => $istisna, 'matrah' => $matrah, 'yari' => $yari, 'sabit' => $sabit,
            'dilimler' => $dilimler, 'vergi' => $vergi, 'taksit' => $taksit, 'sonTaksit' => Num::round2($vergi - $taksit * (self::taksitSayisi() - 1)),
            'efektif' => $net > 0 ? $vergi / $net * 100 : 0.0,
        ];
    }

    /**
     * JS kapalıyken gelen form değerleri.
     * @param array<string, string> $q tur, yakinlik_v, yakinlik_i, deger, borc, gvk20d
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'tur' => $s('tur', 'veraset') === 'ivazsiz' ? 'ivazsiz' : 'veraset',
            'yakinlik_v' => $s('yakinlik_v', 'fer'),
            'yakinlik_i' => $s('yakinlik_i', 'aile'),
            'deger' => $s('deger'),
            'borc' => $s('borc'),
            'gvk20d' => $s('gvk20d') === '1' ? '1' : '',
        ];
        $out = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'girdi' => $in['deger'] !== ''];
        if (!$out['girdi']) {
            return $out;
        }
        $n = [];
        foreach (['deger', 'borc'] as $k) {
            $n[$k] = Num::parse($in[$k]);
            if ($n[$k] !== null && is_nan($n[$k])) {
                return ['hata' => self::BICIM_HATA, 'hataAlan' => [$k]] + $out;
            }
        }
        try {
            $out['sonuc'] = self::hesapla($in['tur'], $in['tur'] === 'veraset' ? $in['yakinlik_v'] : $in['yakinlik_i'], (float) $n['deger'],
                $n['borc'] ?? 0.0, $in['gvk20d'] === '1', $p);
        } catch (\InvalidArgumentException $e) {
            $alan = match ($e->getMessage()) { self::DEGER_HATA => ['deger'], self::BORC_HATA => ['borc'], default => [] };
            return ['hata' => $e->getMessage(), 'hataAlan' => $alan] + $out;
        }
        return $out;
    }
}
