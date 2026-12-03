<?php
declare(strict_types=1);

namespace App\Tools\Leasing;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Kredi\Calculator as Kredi;

/**
 * Leasing (finansal kiralama) ile banka kredisinin net bugünkü değer (NBD) karşılaştırması. Aynı varlık, aynı vade, aynı aylık iskonto oranı.
 *
 *   Kredi : kredi tutarı = varlık bedeli (KDV hariç). Taksit ve ödeme planı kredi aracının yöntemiyle: vergili aylık oran
 *           i = faiz × (1 + (KKDF + BSMV) / 100), taksit = P × i / (1 − (1 + i)^−n), son taksitte kuruş farkı (Kredi\Calculator::plan).
 *           KKDF/BSMV kredi türüne göre Yıllık Parametreler (ticari: kkdf_ticari, bsmv_ticari; tüketici: kkdf_tuketici, bsmv_tuketici).
 *           Ay 0: malın KDV'si (bedel × KDV oranı, peşin ödenir) + tahsis ücreti (BSMV dahil: tüketici kredisinde bsmv_tuketici %15 —
 *           98/11591 md. 1/1-ğ, 7345 s. CK —, ticari kredide kredi_tahsis_bsmv %5); ay 1…n: taksitler;
 *           KDV indirimi seçiliyse ay 1'de malın KDV'si geri gelir (indirim konusu yapılır).
 *   Leasing: ay 0: peşinat ve dosya masrafı + KDV (leasing KDV oranı; dosya masrafı kiralama bedelinin parçası, KDVK md. 24); ay 1…n: kira + KDV; ay n: satın alma
 *           opsiyonu + KDV. KDV indirimi seçiliyse her ödemenin KDV'si ertesi ay geri gelir. Leasing faizi türetilmez; teklif girdidir.
 *           Kiraya BSMV/KKDF eklenmez (finansal kiralama bedeli KDV'ye tabidir).
 *   NBD   = Σ nakit çıkışı_t × d_t; d_0 = 1, d_t = d_{t−1} / (1 + iskonto). Düşük NBD daha ucuzdur. Amortisman iki yolda da işletmede
 *           olduğundan vergi kalkanı karşılaştırmaya katılmaz (bilgi notu).
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla (ilk tanım app/tools/leasing/formul.json; kredi planı adımları
 * kredi aracının formülüyle aynı); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const ALANLAR = ['bedel', 'kdv', 'kredi_tur', 'faiz', 'vade', 'tahsis', 'kira', 'pesinat', 'dosya', 'opsiyon', 'leasing_kdv', 'iskonto', 'kdv_indirim'];
    public const KREDI_TURLERI = ['ticari' => 'Ticari kredi', 'tuketici' => 'Tüketici kredisi'];
    public const MESAJ = [
        'bedel' => 'Varlık bedelini girin (KDV hariç, 0\'dan büyük; ondalık için virgül).',
        'kdv' => 'Varlığın KDV oranını seçin.',
        'faiz' => 'Kredinin aylık faiz oranını 0 ile 20 arasında girin (ör. 3,5).',
        'vade' => 'Vadeyi 1 ile 360 ay arasında tam sayı olarak girin.',
        'tahsis' => 'Tahsis ücreti 0 veya daha büyük ve varlık bedelinden küçük olmalıdır (boş bırakılabilir).',
        'kira' => 'Leasing teklifindeki aylık kirayı girin (KDV hariç, 0\'dan büyük).',
        'pesinat' => 'Leasing peşinatı 0 veya daha büyük olmalıdır (boş bırakılabilir).',
        'dosya' => 'Dosya masrafı 0 veya daha büyük olmalıdır (boş bırakılabilir).',
        'opsiyon' => 'Satın alma opsiyonu bedeli 0 veya daha büyük olmalıdır (boş bırakılabilir).',
        'leasing_kdv' => 'Leasing kirasının KDV oranını seçin.',
        'iskonto' => 'Aylık iskonto oranını 0 ile 20 arasında girin (ör. 3).',
    ];
    public const SAYILAR = ['vergiliOran', 'kkdfOrani', 'bsmvOrani', 'taksit', 'krediToplamTaksit', 'krediFaiz', 'krediKkdf', 'krediBsmv', 'krediKdv', 'tahsisOdenen', 'tahsisBsmvOrani',
        'krediNakit', 'krediNbd', 'leasingToplamKira', 'leasingKdv', 'leasingNakit', 'leasingNbd', 'fark', 'kiraAz'];
    private const AZAMI = 1e12;

    /** Formda sunulan KDV oranları: Tax::kdvOranlari() + 0. @return array<int, int|float> */
    public static function kdvSecenekleri(): array
    {
        return array_merge([0], Tax::kdvOranlari());
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = $s($k);
        }
        $genel = (string) Tax::sayiParam('kdv_genel', 20.0);
        $in['kdv'] = $in['kdv'] !== '' ? $in['kdv'] : $genel;
        $in['leasing_kdv'] = $in['leasing_kdv'] !== '' ? $in['leasing_kdv'] : $in['kdv'];
        $in['kredi_tur'] = isset(self::KREDI_TURLERI[$in['kredi_tur']]) ? $in['kredi_tur'] : 'ticari';
        $in['kdv_indirim'] = $in['kdv_indirim'] === '0' ? '0' : '1';
        if ($in['bedel'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $n = static fn (string $k): ?float => Num::parse($in[$k]);
        try {
            $sonuc = self::hesapla(['bedel' => $n('bedel'), 'kdv' => $n('kdv'), 'kredi_tur' => $in['kredi_tur'], 'faiz' => $n('faiz'), 'vade' => $n('vade'),
                'tahsis' => $n('tahsis'), 'kira' => $n('kira'), 'pesinat' => $n('pesinat'), 'dosya' => $n('dosya'), 'opsiyon' => $n('opsiyon'),
                'leasing_kdv' => $n('leasing_kdv'), 'iskonto' => $n('iskonto'), 'kdv_indirim' => $in['kdv_indirim'] === '1']);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : [];
            if ($alan === []) {
                $k = array_search($e->getMessage(), self::MESAJ, true);
                $alan = [$k === false ? 'bedel' : $k];
            }
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    private static function sn(?float $x, float $bos = -1.0): float
    {
        if ($x === null) {
            return $bos;
        }
        return is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Calculator girdisi → formül girdisi (testler de kullanır). Boş tahsis, peşinat, dosya masrafı ve opsiyon 0; diğer boşlar −1.
     * @param array<string, mixed> $g
     */
    public static function formulGirdisi(array $g): array
    {
        return ['bedel' => self::sn($g['bedel']), 'kdv_orani' => self::sn($g['kdv']), 'kredi_tur' => $g['kredi_tur'] === 'tuketici' ? 'tuketici' : 'ticari',
            'faiz' => self::sn($g['faiz']), 'vade' => self::sn($g['vade']), 'tahsis' => self::sn($g['tahsis'], 0.0), 'kira' => self::sn($g['kira']),
            'pesinat' => self::sn($g['pesinat'], 0.0), 'dosya' => self::sn($g['dosya'], 0.0), 'opsiyon' => self::sn($g['opsiyon'], 0.0),
            'leasing_kdv_orani' => self::sn($g['leasing_kdv']), 'iskonto' => self::sn($g['iskonto']), 'kdv_indirim' => $g['kdv_indirim'] ? 1.0 : 0.0];
    }

    /**
     * @param array<string, mixed> $g bedel, kdv, kredi_tur, faiz, vade, tahsis, kira, pesinat, dosya, opsiyon, leasing_kdv, iskonto, kdv_indirim
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $g): array
    {
        $f = self::formulGirdisi($g);
        $r = self::formul($f) ?? self::kod($f);
        return $r + ['vade' => $f['vade'], 'iskonto' => $f['iskonto'], 'krediTur' => $f['kredi_tur'], 'kdvIndirim' => $f['kdv_indirim'] == 1];
    }

    /** @return array<string, mixed>|null */
    private static function formul(array $f): ?array
    {
        $c = Arac::calistir('leasing', $f);
        if ($c === null) {
            return null;
        }
        $ok = ($c['rows'] ?? null) instanceof Plan;
        foreach (self::SAYILAR as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        foreach ($ok ? $c['rows']->satirlar : [] as $r) {
            $x = ['ay' => $r['ay'] ?? null, 'kredi' => $r['kredi_cikis'] ?? null, 'leasing' => $r['leasing_cikis'] ?? null];
            if (count(array_filter($x, 'is_float')) !== 3) {
                $ok = false;
                break;
            }
            $rows[] = $x;
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'leasing']);
            return null;
        }
        $out = ['rows' => $rows];
        foreach (self::SAYILAR as $k) {
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesaj ve işlem sırası; kredi planı kredi aracının motoruyla. */
    private static function kod(array $f): array
    {
        $kontrol = [
            'bedel' => $f['bedel'] > 0 && $f['bedel'] <= self::AZAMI,
            'kdv' => $f['kdv_orani'] >= 0 && $f['kdv_orani'] <= 100,
            'faiz' => $f['faiz'] >= 0 && $f['faiz'] <= 20,
            'vade' => $f['vade'] >= 1 && $f['vade'] <= 360 && floor($f['vade']) === $f['vade'],
            'tahsis' => $f['tahsis'] >= 0 && $f['tahsis'] < $f['bedel'],
            'kira' => $f['kira'] > 0 && $f['kira'] <= self::AZAMI,
            'pesinat' => $f['pesinat'] >= 0 && $f['pesinat'] <= self::AZAMI,
            'dosya' => $f['dosya'] >= 0 && $f['dosya'] <= self::AZAMI,
            'opsiyon' => $f['opsiyon'] >= 0 && $f['opsiyon'] <= self::AZAMI,
            'leasing_kdv' => $f['leasing_kdv_orani'] >= 0 && $f['leasing_kdv_orani'] <= 100,
            'iskonto' => $f['iskonto'] >= 0 && $f['iskonto'] <= 20,
        ];
        foreach ($kontrol as $k => $gecti) {
            if (!$gecti) {
                throw new DogrulamaHatasi(self::MESAJ[$k], $k);
            }
        }
        $tuk = $f['kredi_tur'] === 'tuketici';
        $kkdf = Tax::sayiParam($tuk ? 'kkdf_tuketici' : 'kkdf_ticari', $tuk ? 15.0 : 0.0);
        $bsmv = Tax::sayiParam($tuk ? 'bsmv_tuketici' : 'bsmv_ticari', $tuk ? 15.0 : 5.0);
        $vade = (int) $f['vade'];
        // Kredi aracının motoru (taksit, ödeme planı, son taksitte kuruş farkı)
        $k = Kredi::plan($f['bedel'], $f['faiz'], $vade, $kkdf, $bsmv, null, 'ozel', 0.0);
        $taksitler = array_column($k['rows'], 'taksit');
        // Tahsis ücreti BSMV'si: tüketici kredisinde lehe alınan paralar %15 (98/11591 md. 1/1-ğ, 7345 s. CK), diğerlerinde %5
        $tahsisBsmv = $tuk ? Tax::sayiParam('bsmv_tuketici', 15.0) : Tax::sayiParam('kredi_tahsis_bsmv', 5.0);
        $tahsis = Num::round2($f['tahsis'] * (1 + $tahsisBsmv / 100));
        $krediKdv = Num::round2($f['bedel'] * $f['kdv_orani'] / 100);
        $lk = $f['leasing_kdv_orani'] / 100;
        $pesinKdv = Num::round2($f['pesinat'] * $lk);
        $dosyaKdv = Num::round2($f['dosya'] * $lk);
        $kiraKdv = Num::round2($f['kira'] * $lk);
        $opsKdv = Num::round2($f['opsiyon'] * $lk);
        $ind = $f['kdv_indirim'] == 1;
        $carpan = 1.0;
        $rows = [];
        [$kNakit, $lNakit, $kBd, $lBd] = [0.0, 0.0, 0.0, 0.0];
        for ($ay = 0; $ay <= $vade + 1; $ay++) {
            $carpan = $ay === 0 ? 1.0 : $carpan / (1 + $f['iskonto'] / 100);
            $kc = ($ay === 0 ? $krediKdv + $tahsis : 0.0) + ($ay >= 1 && $ay <= $vade ? $taksitler[$ay - 1] : 0.0) - ($ay === 1 && $ind ? $krediKdv : 0.0);
            $lc = ($ay === 0 ? $f['pesinat'] + $pesinKdv + $f['dosya'] + $dosyaKdv : 0.0) + ($ay >= 1 && $ay <= $vade ? $f['kira'] + $kiraKdv : 0.0)
                + ($ay === $vade ? $f['opsiyon'] + $opsKdv : 0.0)
                - ($ind ? ($ay === 1 ? $pesinKdv + $dosyaKdv : 0.0) + ($ay >= 2 && $ay <= $vade + 1 ? $kiraKdv : 0.0) + ($ay === $vade + 1 ? $opsKdv : 0.0) : 0.0);
            $rows[] = ['ay' => (float) $ay, 'kredi' => $kc, 'leasing' => $lc];
            $kNakit += $kc;
            $lNakit += $lc;
            $kBd += $kc * $carpan;
            $lBd += $lc * $carpan;
        }
        $kNbd = Num::round2($kBd);
        $lNbd = Num::round2($lBd);
        $sum = static function (array $a): float {
            $t = 0.0;
            foreach ($a as $x) {
                $t += $x;
            }
            return $t;
        };
        return ['rows' => $rows, 'vergiliOran' => $f['faiz'] / 100 * (1 + ($kkdf + $bsmv) / 100) * 100, 'kkdfOrani' => $kkdf, 'bsmvOrani' => $bsmv,
            'taksit' => $k['taksit'], 'krediToplamTaksit' => Num::round2($sum($taksitler)), 'krediFaiz' => Num::round2($sum(array_column($k['rows'], 'faiz'))),
            'krediKkdf' => Num::round2($sum(array_column($k['rows'], 'kkdf'))), 'krediBsmv' => Num::round2($sum(array_column($k['rows'], 'bsmv'))),
            'krediKdv' => $krediKdv, 'tahsisOdenen' => $tahsis, 'tahsisBsmvOrani' => $tahsisBsmv, 'krediNakit' => Num::round2($kNakit), 'krediNbd' => $kNbd,
            'leasingToplamKira' => Num::round2($f['kira'] * $f['vade']), 'leasingKdv' => Num::round2($pesinKdv + $dosyaKdv + $kiraKdv * $f['vade'] + $opsKdv),
            'leasingNakit' => Num::round2($lNakit), 'leasingNbd' => $lNbd, 'fark' => Num::round2($kNbd - $lNbd),
            'kiraAz' => $f['pesinat'] + $f['kira'] * $f['vade'] + $f['opsiyon'] < $f['bedel'] ? 1.0 : 0.0];
    }

    /** Nakit akışı satırları → Plan (Arac::planTablosu ile basmak için). */
    public static function plan(array $rows): Plan
    {
        return new Plan(['ay', 'kredi', 'leasing'], $rows);
    }
}
