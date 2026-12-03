<?php
declare(strict_types=1);

namespace App\Tools\Asgariiscilik;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Core\Tax;

/**
 * SGK asgari işçilik — özel nitelikteki inşaat ve ihale işleri (5510 md. 85; SSİY md. 110–112, RG 16.05.2026/33255).
 *
 *   Özel inşaat (ruhsat başına): maliyet = yapı alanı × birim maliyet (ÇŞB yapı yaklaşık birim maliyeti; aynı yıl içinde biten işte
 *       bitiş yılının, çok yıllı işte bitiş yılı hariç yılların aritmetik ortalaması, 2 haneye kesilir — SSİY md. 111/6, Genelge 2026/16);
 *       gereken işçilik = kuruş(maliyet × oran × eksiltme çarpanı / 100); eksiltme çarpanı 1 − %25 (md. 111/1), tescilsiz /
 *       işçilik bildirilmemiş işte 1 (md. 112/2).
 *   İhale: gereken = kuruş(hakediş × oran × eksiltme çarpanı / 100) (md. 110).
 *   Fark = max(0, gereken − bildirilen PEK); fark prim = kuruş(fark × (SGK işçi + işsizlik işçi + SGK işveren + işsizlik işveren) / 100).
 * Ruhsat satırları formdan okunup doğrulanır ve formüle liste girdisi olarak verilir. Yayındaki formül (formul.json) varsa hesap onunla,
 * yoksa aşağıdaki kod (yedek) çalışır. JS: assets/js/tools/asgariiscilik.js (yalnız formül; yoksa form sunucuda hesaplanır).
 */
final class Calculator
{
    /** ÇŞB yapı sınıfı / grupları (2026 tebliği, 18 grup). */
    public const SINIFLAR = ['I-A', 'I-B', 'I-C', 'I-D', 'II-A', 'II-B', 'II-C', 'III-A', 'III-B', 'III-C', 'IV-A', 'IV-B', 'IV-C',
        'V-A', 'V-B', 'V-C', 'V-D', 'V-E'];

    /** Ruhsat satırı sayısı (formda). */
    public const SATIR = 3;

    /** ÇŞB yapı yaklaşık birim maliyetleri [yıl, sınıf, TL/m²]: yılın son tebliği — 2026 RG 03.02.2026/33157; 2025 RG 31.01.2025/32799;
     *  2024 RG 20.02.2024/32466; 2023/2 RG 12.08.2023/32277 (01.07.2023'ten); 2022/3 RG 13.09.2022/31952 (01.07.2022'den); 2021 RG 24.03.2021/31433.
     *  2024 ve öncesinde I-C, I-D, III-C, V-E grupları yoktur. */
    public const VARSAYILAN_BM = '[[2026,"I-A",2600],[2026,"I-B",3900],[2026,"I-C",4200],[2026,"I-D",4800],[2026,"II-A",8100],[2026,"II-B",12500],'
        . '[2026,"II-C",15100],[2026,"III-A",19800],[2026,"III-B",21050],[2026,"III-C",23400],[2026,"IV-A",26450],'
        . '[2026,"IV-B",33900],[2026,"IV-C",40500],[2026,"V-A",42350],[2026,"V-B",43850],[2026,"V-C",48750],[2026,"V-D",53500],'
        . '[2026,"V-E",103500],[2025,"I-A",2100],[2025,"I-B",3050],[2025,"I-C",3300],[2025,"I-D",3900],[2025,"II-A",6600],'
        . '[2025,"II-B",10200],[2025,"II-C",12400],[2025,"III-A",17100],[2025,"III-B",18200],[2025,"III-C",19150],'
        . '[2025,"IV-A",21500],[2025,"IV-B",27500],[2025,"IV-C",32600],[2025,"V-A",34400],[2025,"V-B",35600],[2025,"V-C",39500],'
        . '[2025,"V-D",43400],[2025,"V-E",86250],[2024,"I-A",1450],[2024,"I-B",2100],[2024,"II-A",3500],[2024,"II-B",5250],'
        . '[2024,"II-C",7750],[2024,"III-A",12250],[2024,"III-B",14400],[2024,"IV-A",15300],[2024,"IV-B",17400],[2024,"IV-C",18700],'
        . '[2024,"V-A",21300],[2024,"V-B",22250],[2024,"V-C",24300],[2024,"V-D",26800],[2023,"I-A",1050],[2023,"I-B",1550],'
        . '[2023,"II-A",2600],[2023,"II-B",3800],[2023,"II-C",5350],[2023,"III-A",7500],[2023,"III-B",9000],[2023,"IV-A",10200],'
        . '[2023,"IV-B",12050],[2023,"IV-C",12450],[2023,"V-A",13800],[2023,"V-B",16250],[2023,"V-C",18100],[2023,"V-D",21400],'
        . '[2022,"I-A",650],[2022,"I-B",990],[2022,"II-A",1650],[2022,"II-B",2400],[2022,"II-C",2685],[2022,"III-A",3450],'
        . '[2022,"III-B",4650],[2022,"IV-A",4950],[2022,"IV-B",5900],[2022,"IV-C",6400],[2022,"V-A",7700],[2022,"V-B",9350],'
        . '[2022,"V-C",10300],[2022,"V-D",12150],[2021,"I-A",255],[2021,"I-B",390],[2021,"II-A",640],[2021,"II-B",940],'
        . '[2021,"II-C",1030],[2021,"III-A",1360],[2021,"III-B",1800],[2021,"IV-A",1920],[2021,"IV-B",2300],[2021,"IV-C",2480],'
        . '[2021,"V-A",2970],[2021,"V-B",3600],[2021,"V-C",4000],[2021,"V-D",4700]]';

    public const VARSAYILAN_ISLER = '[["Betonarme karkas inşaat (inşaat, mekanik, elektrik komple)",9],["Binanın kaba inşaatı (karkas, çatı, duvarlar)",7],'
        . '["Çelik konstrüksiyon bina, hangar, fabrika",9],["İksa: ahşap veya çelik",8],["İksa: fore kazıklı veya palplanşlı",6],'
        . '["İnce inşaat (kabası biten inşaatın tamamlanması)",10],["Kat karşılığı inşaat: konvansiyonel",9],["Kat karşılığı inşaat: tünel kalıp",7.3],'
        . '["Prefabrik bina inşaatı (komple)",7],["Tünel kalıp sistemiyle inşaat (komple)",7],["Tünel kalıp, çevre düzenleme dahil",7.3],'
        . '["Yığma inşaat (komple)",12],["Cami inşaatı",10],["Kapalı garaj inşaatı",9]]';

    /** Form alanları. */
    public static function alanlar(): array
    {
        $a = ['tur', 'durum', 'bas', 'bit', 'hakedis', 'iis', 'ioran', 'bildirilen'];
        for ($i = 1; $i <= self::SATIR; $i++) {
            array_push($a, 'alan' . $i, 'sinif' . $i, 'is' . $i, 'oran' . $i, 'bm' . $i);
        }
        return $a;
    }

    /** İş türü listesi [[ad, oran %], …] (parametre; bozuksa varsayılan). */
    public static function isTurleri(): array
    {
        $t = json_decode(Tax::get('asgariiscilik_is_turleri', self::VARSAYILAN_ISLER), true);
        $ok = is_array($t) && $t !== [] && array_reduce($t, static fn (bool $c, $r): bool => $c && is_array($r) && is_string($r[0] ?? null)
            && is_numeric($r[1] ?? null) && (float) $r[1] > 0 && (float) $r[1] <= 100, true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_ISLER, true);
        return array_map(static fn (array $r): array => [$r[0], (float) $r[1]], array_values($t));
    }

    /** Birim maliyet tablosu [[yıl, sınıf, TL/m²], …] (bozuksa varsayılan). */
    public static function birimMaliyetler(): array
    {
        $t = json_decode(Tax::get('asgariiscilik_birim_maliyet', self::VARSAYILAN_BM), true);
        $ok = is_array($t) && $t !== [] && array_reduce($t, static fn (bool $c, $r): bool => $c && is_array($r) && is_int($r[0] ?? null)
            && is_string($r[1] ?? null) && is_numeric($r[2] ?? null), true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_BM, true);
        return array_map(static fn (array $r): array => [(float) $r[0], $r[1], (float) $r[2]], array_values($t));
    }

    /** Tabloda kayıtlı en son yıl (bilgi notu için). */
    public static function sonYil(): int
    {
        return (int) max(array_map(static fn (array $r): float => $r[0], self::birimMaliyetler()));
    }

    private static function tarihGecerli(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2200;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [];
        foreach (self::alanlar() as $k) {
            $in[$k] = $s($k);
        }
        $in['tur'] = $in['tur'] === 'ihale' ? 'ihale' : 'ozel';
        $in['durum'] = $in['durum'] === 'bildirimsiz' ? 'bildirimsiz' : 'normal';
        $dolu = $in['tur'] === 'ihale' ? $in['hakedis'] !== '' : $in['alan1'] . $in['alan2'] . $in['alan3'] !== '';
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $sonuc = self::hesapla(self::girdi($in));
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : [];
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /**
     * Form girdisi → hesap girdisi (ruhsat satırları ayrıştırılıp doğrulanır; JS: asgariiscilik.js girdi()).
     * @throws DogrulamaHatasi
     */
    public static function girdi(array $in): array
    {
        $sayi = static function (string $v, string $alan): ?float {
            $n = Num::parse($v);
            if ($n !== null && is_nan($n)) {
                throw new DogrulamaHatasi('Sayıları yalnızca rakamla girin (ondalık için virgül).', $alan);
            }
            return $n;
        };
        $g = ['tur' => $in['tur'], 'durum' => $in['durum'], 'bas' => '2000-01-01', 'bit' => '2000-01-01', 'ruhsatlar' => [],
            'hakedis' => 0.0, 'ioran' => 0.0, 'bildirilen' => $sayi($in['bildirilen'], 'bildirilen') ?? 0.0];
        $isler = self::isTurleri();
        if ($in['tur'] === 'ihale') {
            $g['hakedis'] = $sayi($in['hakedis'], 'hakedis') ?? 0.0;
            $o = $sayi($in['ioran'], 'ioran');
            $g['ioran'] = $o ?? (preg_match('/^\d{1,3}$/D', $in['iis']) ? ($isler[(int) $in['iis']][1] ?? 0.0) : 0.0);
            return $g;
        }
        for ($i = 1; $i <= self::SATIR; $i++) {
            if ($in['alan' . $i] === '') {
                continue;
            }
            $alan = $sayi($in['alan' . $i], 'alan' . $i);
            if ($alan === null || !($alan > 0 && $alan <= 10000000)) {
                throw new DogrulamaHatasi($i . '. ruhsat: yapı alanını m² olarak girin (0\'dan büyük, en çok 10.000.000).', 'alan' . $i);
            }
            if (!in_array($in['sinif' . $i], self::SINIFLAR, true)) {
                throw new DogrulamaHatasi($i . '. ruhsat: yapı sınıfını seçin.', 'sinif' . $i);
            }
            $oran = $sayi($in['oran' . $i], 'oran' . $i);
            if ($oran === null) {
                $k = $in['is' . $i];
                $oran = preg_match('/^\d{1,3}$/D', $k) ? ($isler[(int) $k][1] ?? null) : null;
                if ($oran === null) {
                    throw new DogrulamaHatasi($i . '. ruhsat: iş türünü seçin ya da oranı girin.', 'is' . $i);
                }
            } elseif (!($oran > 0 && $oran <= 100)) {
                throw new DogrulamaHatasi($i . '. ruhsat: asgari işçilik oranı 0 ile 100 arasında olmalıdır.', 'oran' . $i);
            }
            $bm = $sayi($in['bm' . $i], 'bm' . $i) ?? 0.0;
            if (!($bm >= 0 && $bm <= 10000000)) {
                throw new DogrulamaHatasi($i . '. ruhsat: birim maliyet 0 ile 10.000.000 TL/m² arasında olmalıdır.', 'bm' . $i);
            }
            $g['ruhsatlar'][] = ['alan' => $alan, 'sinif' => $in['sinif' . $i], 'oran' => $oran, 'bm' => $bm];
        }
        if ($g['ruhsatlar'] !== [] && (!self::tarihGecerli($in['bas']) || !self::tarihGecerli($in['bit']))) {
            throw new DogrulamaHatasi('İnşaata başlama ve iş bitim tarihlerini seçin.', implode(',', array_keys(array_filter(['bas' => !self::tarihGecerli($in['bas']), 'bit' => !self::tarihGecerli($in['bit'])]))));
        }
        $g['bas'] = self::tarihGecerli($in['bas']) ? $in['bas'] : '2000-01-01';
        $g['bit'] = self::tarihGecerli($in['bit']) ? $in['bit'] : '2000-01-01';
        return $g;
    }

    private static function sn(float $x): float
    {
        return is_finite($x) ? $x : -1.0;
    }

    private const CIKTILAR = ['eksiltmeCarpani', 'maliyet', 'ihaleOran', 'gereken', 'fark', 'fazla', 'primOrani', 'farkPrim'];

    /**
     * @param array{tur: string, durum: string, bas: string, bit: string, ruhsatlar: array, hakedis: float, ioran: float, bildirilen: float} $g
     * @return array{ruhsatlar: array, eksiltmeCarpani: float, maliyet: float, ihaleOran: float, gereken: float, fark: float, fazla: float, primOrani: float, farkPrim: float}
     */
    public static function hesapla(array $g): array
    {
        $f = Arac::calistir('asgariiscilik', ['tur' => $g['tur'], 'durum' => $g['durum'], 'baslangic' => $g['bas'], 'bitis' => $g['bit'],
            'ruhsatlar' => $g['ruhsatlar'], 'hakedis' => self::sn($g['hakedis']), 'ihale_oran' => self::sn($g['ioran']), 'bildirilen' => self::sn($g['bildirilen'])]);
        if ($f !== null && ($f['ruhsatlar'] ?? null) instanceof Plan
            && array_reduce(self::CIKTILAR, static fn (bool $c, string $k): bool => $c && is_float($f[$k] ?? null), true)) {
            $r = ['ruhsatlar' => array_map(static fn (array $x): array => ['alan' => $x['alan'], 'sinif' => $x['sinif'], 'oran' => $x['oran'],
                'bm' => $x['bm'], 'maliyet' => $x['maliyet'], 'uygulananOran' => $x['uygulanan_oran'], 'gereken' => $x['gereken']], $f['ruhsatlar']->satirlar)];
            foreach (self::CIKTILAR as $k) {
                $r[$k] = $f[$k];
            }
            return $r;
        }
        return self::kod($g);
    }

    /** Tabloda yıl + sınıfın bedeli; yoksa −1. */
    private static function tabloBedel(array $t, float $yil, string $sinif): float
    {
        foreach ($t as $r) {
            if ($r[0] === $yil && $r[1] === $sinif) {
                return $r[2];
            }
        }
        return -1.0;
    }

    /** SSİY md. 111/6 birim maliyeti (eksik yıl → −1). */
    private static function birimMaliyet(array $t, string $sinif, float $yb, float $ye): float
    {
        $n = $yb === $ye ? 1.0 : $ye - $yb;
        $top = 0.0;
        $eksik = false;
        for ($i = 1; $i <= $n; $i++) {
            $v = self::tabloBedel($t, $yb === $ye ? $ye : $yb + $i - 1, $sinif);
            $eksik = $eksik || $v < 0;
            $top += $v;
        }
        return $eksik ? -1.0 : floor($top / $n * 100) / 100;
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra ve mesaj. */
    private static function kod(array $g): array
    {
        $ozel = $g['tur'] === 'ozel';
        if (!in_array($g['tur'], ['ozel', 'ihale'], true)) {
            throw new DogrulamaHatasi('İş türünü seçin (özel inşaat ya da ihale).', 'tur');
        }
        if (!in_array($g['durum'], ['normal', 'bildirimsiz'], true)) {
            throw new DogrulamaHatasi('Araştırma durumunu seçin.', 'durum');
        }
        $bild = self::sn($g['bildirilen']);
        if (!($bild >= 0 && $bild <= 1e13)) {
            throw new DogrulamaHatasi('Bildirilen prime esas kazancı 0 veya pozitif girin.', 'bildirilen');
        }
        $hak = self::sn($g['hakedis']);
        $io = self::sn($g['ioran']);
        if (!$ozel && !($hak > 0 && $hak <= 1e13)) {
            throw new DogrulamaHatasi('İhale işinin KDV hariç hakediş tutarını girin (0\'dan büyük olmalı).', 'hakedis');
        }
        if (!$ozel && !($io > 0 && $io <= 100)) {
            throw new DogrulamaHatasi('Asgari işçilik oranı 0 ile 100 arasında olmalıdır.', 'ioran');
        }
        if ($ozel && $g['ruhsatlar'] === []) {
            throw new DogrulamaHatasi('En az bir ruhsat satırında yapı alanını girin.', 'alan1');
        }
        if ($ozel && $g['bit'] < $g['bas']) {
            throw new DogrulamaHatasi('İş bitim tarihi inşaata başlama tarihinden önce olamaz.', 'bas,bit');
        }
        if ($ozel && (int) substr($g['bit'], 0, 4) - (int) substr($g['bas'], 0, 4) > 30) {
            throw new DogrulamaHatasi('İnşaata başlama ile iş bitim yılı arasında en çok 30 yıl olabilir.', 'bas');
        }
        $carpan = $g['durum'] === 'bildirimsiz' ? 1.0 : 1 - Tax::float('asgariiscilik_eksiltme') / 100;
        $yb = (float) substr($g['bas'], 0, 4);
        $ye = (float) substr($g['bit'], 0, 4);
        $t = self::birimMaliyetler();
        $satirlar = [];
        $eksik = 0.0;
        foreach ($g['ruhsatlar'] as $x) {
            $bm = $x['bm'] > 0 ? $x['bm'] : self::birimMaliyet($t, $x['sinif'], $yb, $ye);
            $eksik += $bm < 0 ? 1.0 : 0.0;
            $maliyet = $bm < 0 ? 0.0 : Num::round2($x['alan'] * $bm);
            $uo = $x['oran'] * $carpan;
            $satirlar[] = ['alan' => $x['alan'], 'sinif' => $x['sinif'], 'oran' => $x['oran'], 'bm' => $bm, 'maliyet' => $maliyet,
                'uygulananOran' => $uo, 'gereken' => Num::round2($maliyet * $uo / 100)];
        }
        if ($ozel && $eksik !== 0.0) {
            throw new DogrulamaHatasi('Bu yıllar için yapı yaklaşık birim maliyeti kayıtlı değil (yayımlanmamış ya da eklenmemiş). Birim maliyeti satırda elle girin.', 'bit');
        }
        $topla = static function (string $k) use ($satirlar): float {
            $s = 0.0;
            foreach ($satirlar as $r) {
                $s += $r[$k];
            }
            return $s;
        };
        $ihaleOran = $io * $carpan;
        $ihaleGereken = Num::round2($hak * $ihaleOran / 100);
        $gereken = $ozel ? $topla('gereken') : $ihaleGereken;
        $fark = max(0.0, Num::round2($gereken - $bild));
        $primOrani = Tax::float('sgk_isci_orani') + Tax::float('issizlik_isci_orani') + Tax::float('sgk_isveren_orani') + Tax::float('issizlik_isveren_orani');
        return ['ruhsatlar' => $satirlar, 'eksiltmeCarpani' => $carpan, 'maliyet' => $topla('maliyet'), 'ihaleOran' => $ihaleOran, 'gereken' => $gereken,
            'fark' => $fark, 'fazla' => max(0.0, Num::round2($bild - $gereken)), 'primOrani' => $primOrani, 'farkPrim' => Num::round2($fark * $primOrani / 100)];
    }
}
