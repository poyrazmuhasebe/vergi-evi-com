<?php
declare(strict_types=1);

namespace App\Tools\Pesingider;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;

/**
 * Peşin ödenen gider / peşin tahsil edilen gelir dağıtımı (Tek Düzen Hesap Planı 180/280, 380/480).
 * - Hizmet süresi takvim aylarına bölünür; her ayın payı başlangıç ve bitiş günleri dahil gün sayısıyla bulunur.
 * - Gün esası: ağırlık = aydaki hizmet günü; ay esası: ağırlık = aydaki hizmet günü ÷ ayın gün sayısı (tam ay = 1).
 * - Aylık pay = tutar × ağırlık ÷ toplam ağırlık, kuruşa yuvarlanır; kuruş farkı son aya yazılır.
 * - Bilanço günü (ay sonu) itibarıyla: bilanço gününde biten 12 aylık dönemden önceki aylar "önceki dönem", dönem içindekiler "cari dönem",
 *   izleyen 12 ay 180/380, daha sonrası 280/480.
 * - Açılış kaydı ödeme/tahsil gününde (hizmet başlangıcı; bilanço günü başlangıçtan önceyse bilanço günü) yapılır; o günden itibaren 12 ay
 *   içinde biten aylar 180/380'e, sonrakiler 280/480'e; sınırın içine düştüğü ayın payı gün oranında ikiye bölünür. Her dönem sonunda izleyen 12 aya giren tutar 280→180 (480→380) aktarılır.
 * Tarihler UTC gün numarasıyla işlenir. Aynı hesap assets/js/tools/pesingider.js'te birebir yapılır.
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/pesingider/formul.json)
 * çalışır; kayıt metinleri, hesap adları ve tarih biçimleme burada kalır. Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const AZAMI_AY = 120;
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    public const HESAP = [
        'gider' => ['kisa' => '180 Gelecek Aylara Ait Giderler', 'uzun' => '280 Gelecek Yıllara Ait Giderler', 'sonuc' => '770 Genel Yönetim Giderleri', 'kasa' => '102 Bankalar'],
        'gelir' => ['kisa' => '380 Gelecek Aylara Ait Gelirler', 'uzun' => '480 Gelecek Yıllara Ait Gelirler', 'sonuc' => '649 Diğer Olağan Gelir ve Kârlar', 'kasa' => '102 Bankalar'],
    ];
    public const H_TUTAR = 'Toplam tutarı girin (0\'dan büyük).';
    public const H_BICIM = 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 12.000,00).';
    public const H_BAS = 'Hizmet başlangıç tarihini seçin.';
    public const H_BIT = 'Hizmet bitiş tarihini seçin.';
    public const H_SIRA = 'Bitiş tarihi başlangıç tarihinden önce olamaz.';
    public const H_BILANCO = 'Bilanço (dönem sonu) gününü seçin.';
    public const H_AYSONU = 'Bilanço günü bir ayın son günü olmalıdır (ör. 31.12.2026).';
    public const H_SURE = 'Hizmet süresi en çok 120 ay olabilir.';
    /** Hata mesajı → işaretlenecek alanlar (calc-kit markErrors haritası). */
    public const HATA_ALAN = [
        self::H_TUTAR => ['tutar'], self::H_BICIM => ['tutar'], self::H_BAS => ['bas'], self::H_BIT => ['bit'], self::H_SIRA => ['bas', 'bit'],
        self::H_BILANCO => ['bilanco'], self::H_AYSONU => ['bilanco'], self::H_SURE => ['bas', 'bit'],
    ];

    /** "2026-03-15" → UTC gün numarası; geçersizse null. */
    public static function gun(string $iso): ?int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return intdiv(gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]), 86400);
    }

    private static function gn(int $y, int $m, int $d): int
    {
        return intdiv(gmmktime(0, 0, 0, $m, $d, $y), 86400);
    }

    /** Ayın gün sayısı ($m 1–12; taşan aylar yıla aktarılır). */
    private static function ayGun(int $y, int $m): int
    {
        return (int) gmdate('t', gmmktime(0, 0, 0, $m, 1, $y));
    }

    /** Gün numarası → [yıl, ay, gün]. */
    private static function ymd(int $g): array
    {
        $t = $g * 86400;
        return [(int) gmdate('Y', $t), (int) gmdate('n', $t), (int) gmdate('j', $t)];
    }

    public static function fd(int $g): string
    {
        return gmdate('d.m.Y', $g * 86400);
    }

    /** Gün numarasından 12 ay sonraki ayın son günü (ay sonu dönem günleri için). */
    private static function sinir(int $g): int
    {
        [$y, $m] = self::ymd($g);
        return self::gn($y + 1, $m, self::ayGun($y + 1, $m));
    }

    /**
     * @param string $esas 'gun' | 'ay'
     * @param string $tur 'gider' | 'gelir'
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $tutar, string $basIso, string $bitIso, string $bilancoIso, string $esas = 'gun', string $tur = 'gider'): array
    {
        $f = self::formul($tutar, $basIso, $bitIso, $bilancoIso, $esas, $tur);
        if ($f !== null) {
            return $f;
        }
        if (is_nan($tutar) || !($tutar > 0) || $tutar > 1e13) {
            throw new \InvalidArgumentException(self::H_TUTAR);
        }
        $b = self::gun($basIso);
        if ($b === null) {
            throw new \InvalidArgumentException(self::H_BAS);
        }
        $e = self::gun($bitIso);
        if ($e === null) {
            throw new \InvalidArgumentException(self::H_BIT);
        }
        if ($e < $b) {
            throw new \InvalidArgumentException(self::H_SIRA);
        }
        $bl = self::gun($bilancoIso);
        if ($bl === null) {
            throw new \InvalidArgumentException(self::H_BILANCO);
        }
        [$ly, $lm, $ld] = self::ymd($bl);
        if ($ld !== self::ayGun($ly, $lm)) {
            throw new \InvalidArgumentException(self::H_AYSONU);
        }
        [$by, $bm] = self::ymd($b);
        [$ey, $em] = self::ymd($e);
        $aySay = ($ey - $by) * 12 + $em - $bm + 1;
        if ($aySay > self::AZAMI_AY) {
            throw new \InvalidArgumentException(self::H_SURE);
        }
        $esas = $esas === 'ay' ? 'ay' : 'gun';
        $tur = $tur === 'gelir' ? 'gelir' : 'gider';
        $h = self::HESAP[$tur];

        // Aylar ve ağırlıklar
        $rows = [];
        $W = 0.0;
        for ($i = 0; $i < $aySay; $i++) {
            $y = $by + intdiv($bm - 1 + $i, 12);
            $m = ($bm - 1 + $i) % 12 + 1;
            $ag = self::ayGun($y, $m);
            $ps = max($b, self::gn($y, $m, 1));
            $pe = min($e, self::gn($y, $m, $ag));
            $gun = $pe - $ps + 1;
            $w = $esas === 'gun' ? (float) $gun : $gun / $ag;
            $W += $w;
            $rows[] = ['ay' => self::AYLAR[$m - 1] . ' ' . $y, 'ps' => $ps, 'pe' => $pe, 'bas' => self::fd($ps), 'bit' => self::fd($pe), 'gun' => $gun, 'agirlik' => $w];
        }
        // Paylar: kuruşa yuvarlanır, fark son aya
        $top = 0.0;
        foreach ($rows as $i => &$r) {
            $r['pay'] = $i === $aySay - 1 ? Num::round2($tutar - $top) : Num::round2($tutar * $r['agirlik'] / $W);
            $top += $r['pay'];
            $r['kumulatif'] = Num::round2($top);
            $r['kalan'] = Num::round2($tutar - $top);
        }
        unset($r);

        // Bilanço günü itibarıyla sınıflama
        $cariBas = self::gn($ly - 1, $lm + 1, 1); // bilanço gününde biten 12 ayın ilk günü
        $blSinir = self::sinir($bl);
        $t = ['onceki' => 0.0, 'cari' => 0.0, 'kisa' => 0.0, 'uzun' => 0.0];
        foreach ($rows as &$r) {
            $r['sinif'] = $r['pe'] < $cariBas ? 'onceki' : ($r['pe'] <= $bl ? 'cari' : ($r['pe'] <= $blSinir ? 'kisa' : 'uzun'));
            $t[$r['sinif']] += $r['pay'];
        }
        unset($r);
        $t = array_map([Num::class, 'round2'], $t);

        // Açılış (ödeme / tahsil) kaydı
        $once = $bl < $b; // bilanço günü hizmet başlangıcından önce: ödemenin bilanço gününe kadar yapıldığı varsayılır
        $p = $once ? $bl : $b;
        [$py, $pm, $pd] = self::ymd($b);
        $acSinir = $once ? $blSinir : self::gn($py + 1, $pm, $pd) - 1; // ödemeden itibaren 12 ay (artık gün taşması gmmktime ile)
        // 12 ay sınırı bir ayın içine düşerse (ay ortası başlangıç) o ayın payı gün oranında 180/380 ile 280/480 arasında bölünür.
        $acKisa = 0.0;
        $uzunda = []; // satır → 280/480'de kalan pay
        foreach ($rows as $i => $r) {
            if ($r['pe'] <= $acSinir) {
                $acKisa += $r['pay'];
            } elseif ($r['ps'] <= $acSinir) {
                $k = Num::round2($r['pay'] * ($acSinir - $r['ps'] + 1) / $r['gun']);
                $acKisa += $k;
                $uzunda[$i] = Num::round2($r['pay'] - $k);
            } else {
                $uzunda[$i] = $r['pay'];
            }
        }
        $acKisa = Num::round2($acKisa);
        $acUzun = Num::round2($tutar - $acKisa);

        // Dönem sonu aktarımları: bilanço ayının her yılki son günü, ödeme günü ile hizmet bitişi arasında
        $virmanlar = [];
        for ($y = $by - 1; $y <= $ey; $y++) {
            $D = self::gn($y, $lm, self::ayGun($y, $lm));
            if ($D < $p || $D >= $e || $uzunda === []) {
                continue;
            }
            $lim = self::sinir($D);
            $v = 0.0;
            foreach ($uzunda as $i => $u) {
                if ($rows[$i]['pe'] <= $lim) {
                    $v += $u;
                    unset($uzunda[$i]);
                }
            }
            $v = Num::round2($v);
            if ($v > 0) {
                $virmanlar[] = ['tarih' => self::fd($D), 'tutar' => $v];
            }
        }
        $kayit = self::kayitlar($tur, $h, $tutar, $acKisa, $acUzun, $once, self::fd($p), $rows[0]['ay'], self::fd($rows[0]['pe']), $rows[0]['pay'], $virmanlar);
        foreach ($rows as &$r) {
            unset($r['ps'], $r['pe']);
        }
        unset($r);

        return [
            'tur' => $tur, 'esas' => $esas, 'hesap' => $h, 'tutar' => Num::round2($tutar),
            'rows' => $rows, 'aySayisi' => $aySay, 'toplamGun' => $e - $b + 1, 'toplamAgirlik' => $W,
            'bilanco' => self::fd($bl), 'cariBas' => self::fd($cariBas), 'once' => $once,
            'onceki' => $t['onceki'], 'cari' => $t['cari'], 'kisa' => $t['kisa'], 'uzun' => $t['uzun'],
            'acilisKisa' => $acKisa, 'acilisUzun' => $acUzun, 'virmanlar' => $virmanlar, 'kayit' => $kayit,
        ];
    }

    /**
     * Yevmiye kayıtları: açılış (ödeme/tahsil), ilk ay sonu payı ve dönem sonu aktarımları (formül ve yedek hesap ortak).
     * @param list<array{tarih:string, tutar:float}> $virmanlar
     */
    private static function kayitlar(string $tur, array $h, float $tutar, float $acKisa, float $acUzun, bool $once, string $odemeTarihi,
        string $ilkAy, string $ilkBitis, float $ilkPay, array $virmanlar): array
    {
        $kayit = [];
        $satir = static fn (string $hesap, float $tutar): array => [$hesap, Num::round2($tutar)];
        $sifirsiz = static fn (array $l): array => array_values(array_filter($l, static fn (array $x): bool => $x[1] > 0));
        $kisaUzun = $sifirsiz([$satir($h['kisa'], $acKisa), $satir($h['uzun'], $acUzun)]);
        $kayit[] = [
            'tarih' => $odemeTarihi,
            'aciklama' => ($tur === 'gider' ? 'Peşin ödeme' : 'Peşin tahsilat') . ($once ? ' (bilanço gününe kadar)' : ''),
            'borc' => $tur === 'gider' ? $kisaUzun : [$satir($h['kasa'], $tutar)],
            'alacak' => $tur === 'gider' ? [$satir($h['kasa'], $tutar)] : $kisaUzun,
        ];
        $kayit[] = [
            'tarih' => $ilkBitis,
            'aciklama' => 'Ay sonu: ' . $ilkAy . ' payı (sonraki aylarda tablodaki pay)',
            'borc' => [$tur === 'gider' ? $satir($h['sonuc'], $ilkPay) : $satir($h['kisa'], $ilkPay)],
            'alacak' => [$tur === 'gider' ? $satir($h['kisa'], $ilkPay) : $satir($h['sonuc'], $ilkPay)],
        ];
        foreach ($virmanlar as $vr) {
            $v = $vr['tutar'];
            $kayit[] = [
                'tarih' => $vr['tarih'],
                'aciklama' => 'Dönem sonu: izleyen 12 aya düşen tutarın aktarımı',
                'borc' => [$tur === 'gider' ? $satir($h['kisa'], $v) : $satir($h['uzun'], $v)],
                'alacak' => [$tur === 'gider' ? $satir($h['uzun'], $v) : $satir($h['kisa'], $v)],
            ];
        }
        return $kayit;
    }

    /** "YYYY-AA-GG" → "GG.AA.YYYY". */
    private static function dmy(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa null (yedek hesap). Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar.
     * Geçersiz tarih formüle boş metin olarak verilir (formül aynı sırayla aynı mesajı verir).
     */
    private static function formul(float $tutar, string $basIso, string $bitIso, string $bilancoIso, string $esas, string $tur): ?array
    {
        $esas = $esas === 'ay' ? 'ay' : 'gun';
        $tur = $tur === 'gelir' ? 'gelir' : 'gider';
        $t = static fn (string $iso): string => self::gun($iso) === null ? '' : $iso;
        $c = Arac::calistir('pesingider', ['tutar' => $tutar, 'bas' => $t($basIso), 'bit' => $t($bitIso), 'bilanco' => $t($bilancoIso), 'esas' => $esas]);
        if ($c === null) {
            return null;
        }
        $ok = ($c['rows'] ?? null) instanceof Plan && ($c['virmanlar'] ?? null) instanceof Plan && is_bool($c['once'] ?? null)
            && is_string($c['cariBas'] ?? null) && is_string($c['odemeGunu'] ?? null);
        foreach (['tutar', 'aySayisi', 'toplamGun', 'toplamAgirlik', 'onceki', 'cari', 'kisa', 'uzun', 'acilisKisa', 'acilisUzun'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $ok = $ok && count($c['rows']->satirlar) === (int) $c['aySayisi'] && $c['rows']->satirlar !== [];
        $rows = [];
        foreach ($ok ? $c['rows']->satirlar : [] as $r) {
            $ok = $ok && is_string($r['ay_basi'] ?? null) && is_string($r['donem_basi'] ?? null) && is_string($r['donem_sonu'] ?? null)
                && is_float($r['gun'] ?? null) && is_float($r['agirlik'] ?? null) && is_float($r['pay'] ?? null) && is_float($r['kumulatif'] ?? null)
                && is_float($r['kalan'] ?? null) && in_array($r['sinif'] ?? null, ['onceki', 'cari', 'kisa', 'uzun'], true);
            if (!$ok) {
                break;
            }
            $rows[] = [
                'ay' => self::AYLAR[(int) substr($r['ay_basi'], 5, 2) - 1] . ' ' . (int) substr($r['ay_basi'], 0, 4),
                'bas' => self::dmy($r['donem_basi']), 'bit' => self::dmy($r['donem_sonu']), 'gun' => (int) $r['gun'],
                // Koddaki ay esası ağırlığı tam ayda (gün ÷ ayın gün sayısı = 1) PHP'de int kalır: tür aynen korunur
                'agirlik' => $esas === 'ay' && $r['agirlik'] === 1.0 ? 1 : $r['agirlik'],
                'pay' => $r['pay'], 'kumulatif' => $r['kumulatif'], 'kalan' => $r['kalan'], 'sinif' => $r['sinif'],
            ];
        }
        $virmanlar = [];
        foreach ($ok ? $c['virmanlar']->satirlar : [] as $v) {
            $ok = $ok && is_float($v['yil'] ?? null) && is_float($v['aktarim'] ?? null) && is_string($v['aktarim_gunu'] ?? null);
            if ($ok && $v['yil'] > 0 && $v['aktarim'] > 0) {
                $virmanlar[] = ['tarih' => self::dmy($v['aktarim_gunu']), 'tutar' => $v['aktarim']];
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'pesingider']);
            return null;
        }
        $h = self::HESAP[$tur];
        $ilk = $c['rows']->satirlar[0];
        return [
            'tur' => $tur, 'esas' => $esas, 'hesap' => $h, 'tutar' => $c['tutar'],
            'rows' => $rows, 'aySayisi' => (int) $c['aySayisi'], 'toplamGun' => (int) $c['toplamGun'], 'toplamAgirlik' => $c['toplamAgirlik'],
            'bilanco' => self::dmy($bilancoIso), 'cariBas' => self::dmy($c['cariBas']), 'once' => $c['once'],
            'onceki' => $c['onceki'], 'cari' => $c['cari'], 'kisa' => $c['kisa'], 'uzun' => $c['uzun'],
            'acilisKisa' => $c['acilisKisa'], 'acilisUzun' => $c['acilisUzun'], 'virmanlar' => $virmanlar,
            'kayit' => self::kayitlar($tur, $h, $tutar, $c['acilisKisa'], $c['acilisUzun'], $c['once'], self::dmy($c['odemeGunu']), $rows[0]['ay'],
                self::dmy($ilk['donem_sonu']), $ilk['pay'], $virmanlar),
        ];
    }

    /**
     * Form girdilerini çözer ve hesaplar (tool.php; betikle aynı sıra ve metinler).
     * @param array<string, mixed> $q tutar, bas, bit, bilanco, esas, tur
     * @return array{in: array, sonuc: ?array, hata: ?string, hataAlan: array, dolu: bool}
     */
    public static function sorgu(array $q, string $varsayilanBilanco): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [
            'tutar' => $s('tutar'), 'bas' => $s('bas'), 'bit' => $s('bit'),
            'bilanco' => ($q['bilanco'] ?? null) === null ? $varsayilanBilanco : $s('bilanco'),
            'esas' => $s('esas') === 'ay' ? 'ay' : 'gun',
            'tur' => $s('tur') === 'gelir' ? 'gelir' : 'gider',
        ];
        $dolu = ($q['tutar'] ?? null) !== null;
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => $dolu];
        if (!$dolu) {
            return $bos;
        }
        try {
            $x = Num::parse($in['tutar']);
            if ($x !== null && is_nan($x)) {
                throw new \InvalidArgumentException(self::H_BICIM);
            }
            return ['sonuc' => self::hesapla($x ?? NAN, $in['bas'], $in['bit'], $in['bilanco'], $in['esas'], $in['tur'])] + $bos;
        } catch (\InvalidArgumentException $ex) {
            // Formül doğrulamasında alan anahtarı (yönetici mesajı değiştirse de doğru alan), yoksa mesaj eşlemesi
            $alan = $ex instanceof \App\Core\Formul\DogrulamaHatasi && $ex->alan !== null ? explode(',', $ex->alan) : (self::HATA_ALAN[$ex->getMessage()] ?? []);
            return ['hata' => $ex->getMessage(), 'hataAlan' => $alan] + $bos;
        }
    }
}
