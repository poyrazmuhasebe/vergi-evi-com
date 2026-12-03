<?php
declare(strict_types=1);

namespace App\Tools\Yasalfaiz;

use App\Core\Num;
use App\Core\Tcmb;

/**
 * Kanuni (yasal) faiz, ticari temerrüt (avans) faizi, TTK 1530 geç ödeme faizi ve sabit oranlı basit faiz hesabı.
 *
 * - Basit faiz (3095 md. 3: mürekkep faiz yürütülmez): faiz = anapara × yıllık oran × gün / (100 × yıl esası).
 * - Faiz günleri: varsayılan başlangıç günü hariç, bitiş günü dahil; seçenekle her iki gün dahil.
 * - Yıl esası: varsayılan 365 gün; seçenekle "gerçek" (artık yıl günleri 366'ya bölünür, satırlar yıl sonunda bölünür).
 * - Süre oran dönemlerine bölünür; her satırın faizi kuruşa yuvarlanır, toplam yuvarlanmış satırların toplamıdır.
 * - Kanuni faiz: tarihçe (yasal_faiz_tarihcesi). 7589 s.K. (RG 31.07.2026/33326) ile md. 1: önceki yıl 31 Aralık reeskont
 *   oranının %80'i; 30 Haziran reeskont oranı 5 puan veya daha çok farklıysa ikinci yarıda 30 Haziran oranının %80'i.
 *   Tarihçenin son satırının yılından sonraki yıllar (en erken 2027) reeskont tarihçesinden bu kuralla türetilir.
 * - Ticari temerrüt faizi (md. 2/2): önceki yıl 31 Aralık avans oranı; 30 Haziran avans oranı 5 puan veya daha çok farklıysa
 *   ikinci yarıda o oran ("kanun" yöntemi). "tcmb" yönteminde her avans oranı değişikliği yürürlük tarihinden uygulanır.
 *   Avans oranı kanuni faizden düşükse kanuni faiz uygulanır (md. 2/1-2: avans oranı "yukarıda açıklanan miktardan fazla ise").
 * - TTK 1530/7: TCMB'nin her yıl ilan ettiği oran (takvim yılı bazında) + bilgi amaçlı asgari giderim tutarı.
 * - Hesap tarihinde henüz kesinleşmemiş dönemler (ör. 31.12.2026'dan önce 2027 oranı) bilinen son oranla "tahmini" işaretlenir.
 * Aynı hesap görünüm betiğinde birebir tekrarlanır (app/tools/yasalfaiz/views/index.php).
 */
final class Calculator
{
    /** Kanuni faiz: 3095 md. 1 — 01.05.2005 %12, 01.01.2006 %9 (BKK), 01.06.2024 %24 (CBK 8485), 31.07.2026 %31 (7589 s.K.; 38,75 × 0,8). */
    public const DEFAULT_YASAL = '[["2005-05-01",12],["2006-01-01",9],["2024-06-01",24],["2026-07-31",31]]';
    /** TCMB reeskont / avans faiz oranları (yürürlük tarihi, reeskont %, avans %). Ortak altyapıya taşındı: App\Core\Tcmb::DEFAULT. */
    public const DEFAULT_AVANS = Tcmb::DEFAULT;
    /** TTK 1530/7: yıl → [temerrüt faizi %, asgari giderim TL]. Kaynak: TCMB "TTK Md. 1530" sayfası, kontrol 23.11.2026. */
    public const DEFAULT_TTK = '{"2019":[21.25,245],"2020":[15,260],"2021":[18.25,385],"2022":[17.25,555],"2023":[11.75,800],"2024":[48,1310],"2025":[53.25,1475],"2026":[43,2020]}';
    /** 7589 s.K. kuralının tam yıl olarak uygulandığı ilk yıl (31.07.2026 yürürlük; 2026'nın kalanı tarihçede). */
    public const YIL_7589 = 2027;
    public const KATSAYI_7589 = 0.8;
    /** 3095 md. 1 ve 2/2: "beş puan veya daha çok farklı ise". */
    public const ESIK = 5.0;
    public const TURLER = ['kanuni', 'ticari', 'ttk1530', 'sabit'];

    // ---- Parametre çözümleme -------------------------------------------------------------------------------

    /** @return array<int, array{0:string,1:float}> */
    public static function yasalTarihce(?string $json): array
    {
        $r = self::liste($json, 1);
        return $r !== [] ? $r : self::liste(self::DEFAULT_YASAL, 1);
    }

    /** @return array<int, array{0:string,1:float,2:float}> [tarih, reeskont, avans] */
    public static function avansTarihce(?string $json): array
    {
        // Geriye uyumluluk sarmalayıcısı: ayrıştırıcı ortak altyapıda (App\Core\Tcmb::parse).
        return Tcmb::parse($json);
    }

    /** @return array<int, array{0:float,1:float}> yıl → [oran, asgari giderim] (yıla göre sıralı) */
    public static function ttkTablosu(?string $json): array
    {
        $parse = static function (?string $j): array {
            $t = $j === null ? null : json_decode($j, true);
            if (!is_array($t) || $t === []) {
                return [];
            }
            $out = [];
            foreach ($t as $y => $v) {
                if (!preg_match('/^\d{4}$/', (string) $y) || !is_array($v) || count($v) < 2 || !is_numeric($v[0]) || !is_numeric($v[1])) {
                    return [];
                }
                $out[(int) $y] = [(float) $v[0], (float) $v[1]];
            }
            ksort($out);
            return $out;
        };
        $r = $parse($json);
        return $r !== [] ? $r : $parse(self::DEFAULT_TTK);
    }

    /** [["YYYY-AA-GG", sayı, …], …] listesini çözer; bozuksa boş dizi. */
    private static function liste(?string $json, int $n): array
    {
        $t = $json === null ? null : json_decode($json, true);
        if (!is_array($t) || $t === []) {
            return [];
        }
        $out = [];
        foreach ($t as $r) {
            if (!is_array($r) || count($r) < $n + 1 || !is_string($r[0]) || !self::okIso($r[0])) {
                return [];
            }
            $row = [$r[0]];
            for ($i = 1; $i <= $n; $i++) {
                if (!is_numeric($r[$i])) {
                    return [];
                }
                $row[] = (float) $r[$i];
            }
            $out[] = $row;
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    // ---- Tarih yardımcıları (gün numarası = 01.01.1970'ten gün; JS ile aynı) -----------------------------------

    public static function okIso(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2100;
    }

    public static function dn(string $iso): int
    {
        return intdiv((int) gmmktime(0, 0, 0, (int) substr($iso, 5, 2), (int) substr($iso, 8, 2), (int) substr($iso, 0, 4)), 86400);
    }

    public static function iso(int $dn): string
    {
        return gmdate('Y-m-d', $dn * 86400);
    }

    public static function dmy(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    /** Tarihçede $iso günü yürürlükte olan satırın $col sütunu (yoksa null). */
    public static function oranAt(array $tarihce, string $iso, int $col = 1): ?float
    {
        $v = null;
        foreach ($tarihce as $r) {
            if ($r[0] <= $iso) {
                $v = $r[$col];
            }
        }
        return $v;
    }

    /**
     * TTK 1530 tablosunda $y yılının satırı; yoksa ondan önceki son bilinen yıl (tablo yıla göre sıralı, $y ≥ ilk yıl).
     * @return array{0:float,1:float}
     */
    public static function ttkYil(array $ttk, int $y): array
    {
        $v = reset($ttk);
        foreach ($ttk as $ky => $kv) {
            if ($ky <= $y) {
                $v = $kv;
            }
        }
        return $v;
    }

    private static function fark(float $a, float $b): bool
    {
        return abs($a - $b) >= self::ESIK - 1e-9;
    }

    // ---- Oran dönemleri ------------------------------------------------------------------------------------

    /**
     * Ticari temerrüt faizi altı aylık tablosu (3095 md. 2/2), kanun kuralıyla avans tarihçesinden türetilir.
     * @return array<int, array{yil:int, h1:float, h2:float, t1:bool, t2:bool}>
     */
    public static function ticariTablo(array $avans, int $y0, int $y1, string $today): array
    {
        $out = [];
        for ($y = $y0; $y <= $y1; $y++) {
            $r31 = sprintf('%04d-12-31', $y - 1);
            $h1 = self::oranAt($avans, $r31, 2);
            if ($h1 === null) {
                continue;
            }
            $r30 = sprintf('%04d-06-30', $y);
            $v30 = (float) self::oranAt($avans, $r30, 2);
            $out[] = ['yil' => $y, 'h1' => $h1, 'h2' => self::fark($v30, $h1) ? $v30 : $h1, 't1' => $r31 > $today, 't2' => $r30 > $today];
        }
        return $out;
    }

    /**
     * Kanuni faiz dönemleri: tarihçe + (tarihçenin son yılından sonraki, en erken 2027) 7589 kuralıyla türetilen yarıyıllar.
     * @return array<int, array{0:string,1:float,2:bool,3:string}> [başlangıç, oran, tahmini, kaynak]
     */
    public static function yasalDonemler(array $yasal, array $avans, int $y1, string $today): array
    {
        $out = array_map(static fn ($r) => [$r[0], $r[1], false, 'kanuni'], $yasal);
        $son = (int) substr($yasal[count($yasal) - 1][0], 0, 4);
        for ($y = max($son + 1, self::YIL_7589); $y <= $y1; $y++) {
            $r31 = sprintf('%04d-12-31', $y - 1);
            $b = self::oranAt($avans, $r31, 1);
            if ($b === null) {
                continue;
            }
            $r30 = sprintf('%04d-06-30', $y);
            $v30 = (float) self::oranAt($avans, $r30, 1);
            $out[] = [sprintf('%04d-01-01', $y), round($b * self::KATSAYI_7589, 4), $r31 > $today, 'kanuni'];
            $out[] = [sprintf('%04d-07-01', $y), round((self::fark($v30, $b) ? $v30 : $b) * self::KATSAYI_7589, 4), $r30 > $today, 'kanuni'];
        }
        return $out;
    }

    /** Aynı oran ve işaretli ardışık dönemleri birleştirir. */
    private static function birlestir(array $d): array
    {
        $out = [];
        foreach ($d as $s) {
            $k = count($out) - 1;
            if ($k >= 0 && abs($out[$k][1] - $s[1]) < 1e-9 && $out[$k][2] === $s[2] && $out[$k][3] === $s[3]) {
                continue;
            }
            $out[] = $s;
        }
        return $out;
    }

    /** $iso günü yürürlükteki dönem (yoksa null). */
    private static function donemAt(array $d, string $iso): ?array
    {
        $v = null;
        foreach ($d as $s) {
            if ($s[0] <= $iso) {
                $v = $s;
            }
        }
        return $v;
    }

    /** Her sınırda iki dönem listesinden oranı yüksek olanı alır (ticari faizde kanuni faiz tabanı). */
    private static function yuksek(array $a, array $b): array
    {
        $pts = array_unique(array_merge(array_column($a, 0), array_column($b, 0)));
        sort($pts);
        $out = [];
        foreach ($pts as $p) {
            $x = self::donemAt($a, $p);
            $y = self::donemAt($b, $p);
            $s = $y !== null && ($x === null || $y[1] > $x[1] + 1e-9) ? $y : $x;
            if ($s !== null) {
                $out[] = [$p, $s[1], $s[2], $s[3]];
            }
        }
        return $out;
    }

    // ---- Hesap ---------------------------------------------------------------------------------------------

    /**
     * @param array{anapara:?float, tur:string, yontem:string, oran:?float, baslangic:string, bitis:string, gun:string, yil:string} $g
     * @param array{yasal:array, avans:array, ttk:array} $p
     * @return array{rows: array<int, array{baslangic:string, bitis:string, gun:int, esas:int, oran:float, faiz:float, tahmini:bool, kaynak:string}>,
     *   anapara: float, toplamGun: int, toplamFaiz: float, toplam: float, uyarilar: string[], giderim: ?array{yil:int, tutar:float, tahmini:bool}, tur: string, yontem: string}
     * @throws Hata
     */
    public static function hesapla(array $g, array $p, string $today): array
    {
        $a = $g['anapara'];
        if ($a === null) {
            throw new Hata('Anapara tutarını girin.', ['anapara']);
        }
        if (!Num::valid($a, 0.01)) {
            throw new Hata('Anaparayı rakamla girin (ör. 100.000,00); 0\'dan büyük olmalıdır.', ['anapara']);
        }
        $tur = $g['tur'];
        if (!in_array($tur, self::TURLER, true)) {
            throw new Hata('Faiz türünü seçin.', ['tur']);
        }
        $yontem = $g['yontem'];
        if ($tur === 'ticari' && !in_array($yontem, ['kanun', 'tcmb'], true)) {
            throw new Hata('Ticari temerrüt faizinde oran uygulamasını seçin.', ['yontem']);
        }
        if ($tur === 'sabit' && !Num::valid($g['oran'], 0.0001, 1000)) {
            throw new Hata('Yıllık faiz oranını girin (ör. 45 veya 39,75); 0\'dan büyük, en fazla 1.000 olmalıdır.', ['oran']);
        }
        if (!in_array($g['gun'], ['haric', 'dahil'], true)) {
            throw new Hata('Gün sayımı seçeneğini seçin.', ['gun']);
        }
        if (!in_array($g['yil'], ['365', 'gercek'], true)) {
            throw new Hata('Yıl esasını seçin.', ['yil']);
        }
        $okB = self::okIso($g['baslangic']);
        $okE = self::okIso($g['bitis']);
        if (!$okB || !$okE) {
            throw new Hata('Başlangıç ve bitiş tarihini seçin (1900–2100).', array_keys(array_filter(['baslangic' => !$okB, 'bitis' => !$okE])));
        }
        $first = self::dn($g['baslangic']) + ($g['gun'] === 'dahil' ? 0 : 1);
        $last = self::dn($g['bitis']);
        if ($last < $first) {
            throw new Hata('Bitiş tarihi başlangıç tarihinden sonra olmalıdır.', ['baslangic', 'bitis']);
        }
        $firstIso = self::iso($first);
        $y1 = (int) substr($g['bitis'], 0, 4);
        $yasal = $p['yasal'];
        $avans = $p['avans'];
        $ttk = $p['ttk'];

        $alt = match (true) {
            $tur === 'kanuni' => [$yasal[0][0], 'Kanuni faiz oran tablosu'],
            $tur === 'ticari' && $yontem === 'kanun' => [sprintf('%04d-01-01', (int) substr($avans[0][0], 0, 4) + 1), 'Ticari temerrüt faizi tablosu'],
            $tur === 'ticari' => [$avans[0][0], 'TCMB avans oranı tablosu'],
            $tur === 'ttk1530' => [sprintf('%04d-01-01', array_key_first($ttk)), 'TTK 1530 oran tablosu'],
            default => null,
        };
        if ($alt !== null && $firstIso < $alt[0]) {
            throw new Hata($alt[1] . ' ' . self::dmy($alt[0]) . ' tarihinden başlıyor; daha eski başlangıç tarihleri için hesap yapılamaz (seçilen gün sayımında ilk faiz günü ' . self::dmy($firstIso) . ').', ['baslangic']);
        }

        $uyarilar = [];
        $giderim = null;
        if ($tur === 'kanuni') {
            $d = self::yasalDonemler($yasal, $avans, $y1, $today);
        } elseif ($tur === 'ticari') {
            if ($yontem === 'kanun') {
                $d = [];
                foreach (self::ticariTablo($avans, (int) substr($firstIso, 0, 4), $y1, $today) as $r) {
                    $d[] = [sprintf('%04d-01-01', $r['yil']), $r['h1'], $r['t1'], 'avans'];
                    $d[] = [sprintf('%04d-07-01', $r['yil']), $r['h2'], $r['t2'], 'avans'];
                }
            } else {
                // Her değişiklik yürürlük gününden uygulanır; hesap tarihinden sonraki günler tahmini işaretlenir.
                $d = array_map(static fn ($r) => [$r[0], $r[2], $r[0] > $today, 'avans'], $avans);
                $ertesi = self::iso(self::dn($today) + 1);
                if (!in_array($ertesi, array_column($avans, 0), true) && $ertesi > $avans[0][0]) {
                    $d[] = [$ertesi, (float) self::oranAt($avans, $ertesi, 2), true, 'avans'];
                    usort($d, static fn ($x, $y) => strcmp($x[0], $y[0]));
                }
            }
            $d = self::yuksek($d, self::yasalDonemler($yasal, $avans, $y1, $today));
        } elseif ($tur === 'ttk1530') {
            $d = [];
            for ($y = (int) substr($firstIso, 0, 4); $y <= $y1; $y++) {
                $d[] = [sprintf('%04d-01-01', $y), self::ttkYil($ttk, $y)[0], !isset($ttk[$y]), 'ttk'];
            }
            $gy = (int) substr($firstIso, 0, 4);
            $giderim = ['yil' => $gy, 'tutar' => self::ttkYil($ttk, $gy)[1], 'tahmini' => !isset($ttk[$gy])];
        } else {
            $d = [[$firstIso, (float) $g['oran'], false, 'sabit']];
        }
        $d = self::birlestir($d);

        $gercek = $g['yil'] === 'gercek';
        $rows = [];
        $toplam = 0.0;
        $n = count($d);
        for ($k = 0; $k < $n; $k++) {
            $s = max($first, self::dn($d[$k][0]));
            $e = min($last, $k + 1 < $n ? self::dn($d[$k + 1][0]) - 1 : $last);
            while ($s <= $e) {
                $y = (int) substr(self::iso($s), 0, 4);
                $son = $gercek ? min($e, self::dn(sprintf('%04d-12-31', $y))) : $e;
                $esas = $gercek && checkdate(2, 29, $y) ? 366 : 365;
                $gun = $son - $s + 1;
                $faiz = Num::round2($a * $d[$k][1] * $gun / (100 * $esas));
                $toplam += $faiz;
                $rows[] = ['baslangic' => self::dmy(self::iso($s)), 'bitis' => self::dmy(self::iso($son)), 'gun' => $gun, 'esas' => $esas,
                    'oran' => $d[$k][1], 'faiz' => $faiz, 'tahmini' => $d[$k][2], 'kaynak' => $d[$k][3]];
                $s = $son + 1;
            }
        }
        $toplam = Num::round2($toplam);

        $tahmini = in_array(true, array_column($rows, 'tahmini'), true);
        if ($tahmini) {
            $uyarilar[] = match ($tur) {
                'kanuni' => '(*) işaretli dönemlerin kanuni faiz oranı hesap tarihinde henüz kesinleşmedi. 7589 sayılı Kanun\'a göre oran, önceki yılın 31 Aralık günkü TCMB reeskont oranının %80\'idir (30 Haziran\'da 5 puan veya daha çok değişirse ikinci yarıda o oranın %80\'i); bu dönemler bilinen son reeskont oranıyla tahmini hesaplandı.',
                'ticari' => $yontem === 'kanun'
                    ? '(*) işaretli dönemlerin ticari temerrüt faizi oranı hesap tarihinde henüz kesinleşmedi (önceki yılın 31 Aralık veya o yılın 30 Haziran avans oranına bağlı); bilinen son avans oranıyla tahmini hesaplandı.'
                    : '(*) işaretli günler hesap tarihinden sonradır; TCMB avans oranı bu sürede değişebilir, bilinen son oran kullanıldı.',
                'ttk1530' => '(*) işaretli yılların TTK 1530 oranı tabloda yok; bilinen son yılın oranı kullanıldı. TCMB yeni oranı her yıl ocak başında ilan eder.',
                default => '',
            };
        }
        if ($tur === 'ticari' && $yontem === 'tcmb') {
            $uyarilar[] = 'Bu seçenekte avans oranı TCMB\'nin her değişikliğinden itibaren uygulandı. 3095 md. 2/2 ise yılda iki dönem öngörür (önceki yılın 31 Aralık oranı; 30 Haziran\'da 5 puan veya daha çok fark varsa ikinci yarıda o oran), bu nedenle sonuç kanun kuralına göre yapılan hesaptan farklı olabilir.';
        }
        if ($tur === 'ticari' && in_array('kanuni', array_column($rows, 'kaynak'), true)) {
            $uyarilar[] = 'Bazı dönemlerde kanuni faiz oranı avans oranından yüksek olduğu için o dönemlerde kanuni faiz uygulandı (3095 md. 2).';
        }

        return [
            'rows' => $rows,
            'anapara' => $a,
            'toplamGun' => $last - $first + 1,
            'toplamFaiz' => $toplam,
            'toplam' => Num::round2($a + $toplam),
            'uyarilar' => $uyarilar,
            'giderim' => $giderim,
            'tur' => $tur,
            'yontem' => $yontem,
        ];
    }

    /**
     * JS kapalıyken gelen değerleri okur ve hesaplar. Hesap yalnızca "anapara" alanı gönderilmişse yapılır;
     * eksik bitiş tarihi bugünü alır, gönderilmiş ama boş/geçersiz tarih bugüne dönmez (JS ile aynı hata).
     *
     * @param array<string, mixed> $q
     * @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function sorgu(array $q, string $today, array $p): array
    {
        $str = static fn (mixed $v): ?string => is_string($v) ? trim($v) : null;
        $in = [
            'anapara' => $str($q['anapara'] ?? null) ?? '',
            'tur' => $str($q['tur'] ?? null) ?? 'kanuni',
            'yontem' => $str($q['yontem'] ?? null) ?? 'kanun',
            'oran' => $str($q['oran'] ?? null) ?? '',
            'baslangic' => $str($q['baslangic'] ?? null) ?? '',
            'bitis' => $str($q['bitis'] ?? null) ?? $today,
            'gun' => $str($q['gun'] ?? null) ?? 'haric',
            'yil' => $str($q['yil'] ?? null) ?? '365',
        ];
        $sonuc = null;
        $hata = null;
        $alan = [];
        if (is_string($q['anapara'] ?? null)) {
            $oran = $in['tur'] === 'sabit' ? Num::parse($in['oran']) : null;
            try {
                $sonuc = self::hesapla([
                    'anapara' => Num::parse($in['anapara']),
                    'oran' => $oran,
                ] + $in, $p, $today);
            } catch (Hata $e) {
                $hata = $e->getMessage();
                $alan = $e->alanlar;
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $alan];
    }
}
