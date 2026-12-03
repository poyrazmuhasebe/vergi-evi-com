<?php
declare(strict_types=1);

namespace App\Tools\Nbd;

use App\Core\Num;

/**
 * Net bugünkü değer (NBD), iç verim oranı (İVO), geri ödeme süresi ve kârlılık endeksi.
 *
 *   c0 = −I0 (başlangıç yatırımı), ct = t. dönem sonu nakit akışı (t = 1..n)
 *   NBD = Σ ct / (1 + r)^t − I0                     (Excel: NPV(r; c1..cn) + c0)
 *   İVO: Σ ct / (1 + i)^t = 0 olan i                 (Excel: IRR(c0..cn))
 *        −%99 … %10.000 aralığı sabit ızgarada taranır, işaret değişen her aralık ikiye bölmeyle daraltılır;
 *        ızgarada kök bulunamazsa Newton yöntemi yedek olarak denenir. Akışların işareti birden çok kez
 *        değişiyorsa birden fazla İVO olabilir (Descartes işaret kuralı) ve uyarı verilir.
 *   Geri ödeme: kümülatif akışın ilk kez sıfıra ulaştığı dönem, doğrusal ara değerle kesirli.
 *   İskontolu geri ödeme: aynısı bugünkü değerlerle. Kârlılık endeksi = (NBD + I0) / I0.
 *   Aylık dönemde iskonto oranı yıllık girilir, aylık eşdeğer bileşik orana çevrilir: (1 + R)^(1/12) − 1.
 * Ara değerler yuvarlanmaz; yuvarlama yalnızca gösterimde. Aynı hesap assets/js/tools/nbd.js içinde tekrarlanır.
 */
final class Calculator
{
    public const YATIRIM_HATA = 'Başlangıç yatırımını girin (0 veya daha büyük bir tutar, ör. 40.000,00).';
    public const ORAN_HATA = 'İskonto oranını girin (yıllık, %0 ile %1.000 arasında, ör. 8 ya da 12,5).';
    public const AKIS_YOK_HATA = 'Dönem nakit akışlarını girin: her satıra bir dönemin tutarı (1. dönemden başlayarak).';
    public const AKIS_FAZLA_HATA = 'En fazla 600 dönem girilebilir.';
    public const AKIS_SINIR_HATA = 'Nakit akışı tutarları 10 trilyon TL\'yi aşamaz.';
    public const SIFIR_HATA = 'Yatırım ve nakit akışlarının tamamı sıfır; hesaplanacak bir akış yok.';
    /** Satır hatası: "{n}. satırdaki …" ile başlar. */
    public const SATIR_HATA = '. satırdaki nakit akışı okunamadı: "%s". Her satıra bir tutar yazın (ör. 12.500,00 ya da -3.000).';

    public const IVO_MESAJ = [
        'coklu' => 'Nakit akışlarının işareti birden fazla kez değişiyor; bu durumda birden fazla İVO olabilir ve İVO tek başına karar ölçütü olarak kullanılmamalıdır. Kararı NBD\'ye göre verin.',
        'yok' => 'Bu nakit akışları için −%99 ile %10.000 arasında iç verim oranı bulunamadı: NBD hiçbir iskonto oranında sıfır olmuyor.',
        'isaret' => 'Nakit akışlarının tamamı aynı işarette olduğu için iç verim oranı hesaplanamaz; İVO için en az bir negatif (yatırım) ve bir pozitif (getiri) akış gerekir.',
    ];
    public const YORUM = [
        'pozitif' => 'NBD sıfırdan büyük: nakit akışları yatırımı geri ödüyor, iskonto oranı kadar getiriyi sağlıyor ve bunun üzerinde bugünkü değerle ek değer yaratıyor. NBD ölçütüne göre yatırım kabul edilebilir.',
        'sifir' => 'NBD sıfır: yatırım tam olarak iskonto oranı kadar getiri sağlıyor; ek değer yaratmıyor, değer kaybettirmiyor.',
        'negatif' => 'NBD sıfırdan küçük: nakit akışları iskonto oranı kadar getiriyi karşılamıyor. NBD ölçütüne göre yatırım reddedilmeli ya da varsayımlar gözden geçirilmelidir.',
    ];
    public const HATA_ALAN = [
        'Başlangıç yatırımını' => ['yatirim'],
        'İskonto oranını' => ['oran'],
        'Dönem nakit' => ['akislar'],
        'En fazla 600' => ['akislar'],
        'Nakit akışı tutarları' => ['akislar', 'yatirim'],
        'Yatırım ve nakit' => ['yatirim', 'akislar'],
    ];
    public const ALANLAR = ['yatirim', 'akislar', 'oran', 'donem'];
    public const AZAMI_DONEM = 600;
    private const AZAMI = 1e13;

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q): array
    {
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = is_scalar($q[$k] ?? null) ? trim((string) $q[$k]) : '';
        }
        $in['akislar'] = mb_substr($in['akislar'], 0, 30000);
        foreach (['yatirim', 'oran'] as $k) {
            $in[$k] = mb_substr($in[$k], 0, 40);
        }
        $in['donem'] = $in['donem'] === 'ay' ? 'ay' : 'yil';
        $girdi = $in['yatirim'] !== '' || $in['akislar'] !== '' || $in['oran'] !== '';
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $akislar = self::akislar($in['akislar']);
                $sonuc = self::hesapla(self::sayi($in['yatirim']), $akislar, self::sayi($in['oran']), $in['donem']);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * Tek hücre: "TL"/"₺", boşluklar atılır; "(3.000)" ve "−3.000" negatif sayılır. Boş → null, geçersiz → NAN.
     * JS: nbd.js → sayi().
     */
    public static function sayi(string $s): ?float
    {
        $s = preg_replace('/TL|₺|\s|\x{00A0}/u', '', $s) ?? '';
        $s = str_replace("\u{2212}", '-', $s);
        if (preg_match('/^\((.+)\)$/', $s, $m)) {
            $s = '-' . $m[1];
        }
        return Num::parse($s);
    }

    /**
     * Excel'den yapıştırılan liste: her satır bir dönem. Satırda sekme ya da noktalı virgülle ayrılmış birden çok hücre
     * varsa ("1. yıl ⇥ 8.000") son dolu hücre tutar sayılır. Boş satırlar atlanır.
     * @return list<float>
     * @throws \InvalidArgumentException
     */
    public static function akislar(string $text): array
    {
        $out = [];
        $no = 0;
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            $no++;
            $cells = array_values(array_filter(array_map('trim', preg_split('/\t|;/', $line) ?: []), static fn (string $c): bool => $c !== ''));
            $cell = $cells[count($cells) - 1] ?? '';
            $x = self::sayi($cell);
            if ($x === null || is_nan($x)) {
                throw new \InvalidArgumentException($no . sprintf(self::SATIR_HATA, mb_substr($cell, 0, 30)));
            }
            $out[] = $x;
            if (count($out) > self::AZAMI_DONEM) {
                throw new \InvalidArgumentException(self::AKIS_FAZLA_HATA);
            }
        }
        return $out;
    }

    /**
     * @param list<float> $akislar 1. dönemden başlayarak dönem sonu nakit akışları
     * @param float|null $oran yıllık iskonto oranı (%)
     * @param string $donem 'yil' | 'ay'
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(?float $yatirim, array $akislar, ?float $oran, string $donem = 'yil'): array
    {
        if (!Num::valid($yatirim, 0, self::AZAMI)) {
            throw new \InvalidArgumentException(self::YATIRIM_HATA);
        }
        if ($akislar === []) {
            throw new \InvalidArgumentException(self::AKIS_YOK_HATA);
        }
        if (count($akislar) > self::AZAMI_DONEM) {
            throw new \InvalidArgumentException(self::AKIS_FAZLA_HATA);
        }
        foreach ($akislar as $x) {
            if (!Num::valid($x, -self::AZAMI, self::AZAMI)) {
                throw new \InvalidArgumentException(self::AKIS_SINIR_HATA);
            }
        }
        if (!Num::valid($oran, 0, 1000)) {
            throw new \InvalidArgumentException(self::ORAN_HATA);
        }
        $ay = $donem === 'ay';
        $c = array_merge([$yatirim == 0 ? 0.0 : -$yatirim], array_map('floatval', $akislar));
        $hepsiSifir = true;
        foreach ($c as $x) {
            if ($x != 0) {
                $hepsiSifir = false;
                break;
            }
        }
        if ($hepsiSifir) {
            throw new \InvalidArgumentException(self::SIFIR_HATA);
        }

        $r = $ay ? (1 + $oran / 100) ** (1 / 12) - 1 : $oran / 100;
        $rows = [];
        $kum = 0.0;
        $kumBd = 0.0;
        $bdGelecek = 0.0;
        foreach ($c as $t => $x) {
            $faktor = 1 / (1 + $r) ** $t;
            $bd = $x * $faktor;
            $kum += $x;
            $kumBd += $bd;
            if ($t > 0) {
                $bdGelecek += $bd;
            }
            $rows[] = ['t' => $t, 'akis' => $x, 'faktor' => $faktor, 'bd' => $bd, 'kum' => $kum, 'kumBd' => $kumBd];
        }
        $nbd = $kumBd;
        $isaret = self::isaretDegisimi($c);
        $kokler = $isaret > 0 ? self::ivo($c) : [];
        $ivoDurum = $isaret === 0 ? 'isaret' : ($kokler === [] ? 'yok' : ($isaret > 1 ? 'coklu' : 'tek'));
        $ivo = array_map(static fn (float $i): float => $i * 100, $kokler);

        return [
            'oranDonem' => $r * 100,
            'rows' => $rows,
            'nbd' => $nbd,
            'bdGelecek' => $bdGelecek,
            'toplamAkis' => $kum,
            'ke' => $yatirim > 0 ? $bdGelecek / $yatirim : null,
            'geri' => $yatirim > 0 ? self::geriOdeme(array_column($rows, 'akis')) : null,
            'iGeri' => $yatirim > 0 ? self::geriOdeme(array_column($rows, 'bd')) : null,
            'isaret' => $isaret,
            'ivoDurum' => $ivoDurum,
            'ivo' => $ivo,
            'ivoYillik' => $ay ? array_map(static fn (float $i): float => ((1 + $i) ** 12 - 1) * 100, $kokler) : $ivo,
            'yorum' => abs($nbd) < 0.005 ? 'sifir' : ($nbd > 0 ? 'pozitif' : 'negatif'),
        ];
    }

    /** Sıfırlar atlanarak ardışık akışlar arasındaki işaret değişimi sayısı. */
    public static function isaretDegisimi(array $c): int
    {
        $n = 0;
        $onceki = 0;
        foreach ($c as $x) {
            $s = $x > 0 ? 1 : ($x < 0 ? -1 : 0);
            if ($s === 0) {
                continue;
            }
            if ($onceki !== 0 && $s !== $onceki) {
                $n++;
            }
            $onceki = $s;
        }
        return $n;
    }

    /** Σ ct / (1 + i)^t (t = 0..n). */
    public static function nbdAt(array $c, float $i): float
    {
        $s = 0.0;
        foreach ($c as $t => $x) {
            $s += $x / (1 + $i) ** $t;
        }
        return $s;
    }

    /**
     * Tarama ızgarası (oran, ondalık): −0,99…−0,5 adım 0,01; −0,5…1 adım 0,0025; 1…10 adım 0,02; 10…100 adım 0,5.
     * @return list<float>
     */
    public static function izgara(): array
    {
        $g = [];
        for ($k = 0; $k < 49; $k++) {
            $g[] = -0.99 + $k * 0.01;
        }
        for ($k = 0; $k < 600; $k++) {
            $g[] = -0.5 + $k * 0.0025;
        }
        for ($k = 0; $k < 450; $k++) {
            $g[] = 1 + $k * 0.02;
        }
        for ($k = 0; $k <= 180; $k++) {
            $g[] = 10 + $k * 0.5;
        }
        return $g;
    }

    /**
     * İç verim oran(lar)ı, ondalık ve artan sırada. Bulunamazsa boş dizi.
     * @return list<float>
     */
    public static function ivo(array $c): array
    {
        $kokler = [];
        $ekle = static function (float $x) use (&$kokler): void {
            foreach ($kokler as $k) {
                if (abs($k - $x) < 1e-7) {
                    return;
                }
            }
            $kokler[] = $x;
        };
        $pr = null;
        $pf = null;
        foreach (self::izgara() as $r) {
            $f = self::nbdAt($c, $r);
            if (!is_finite($f)) {
                $pr = null;
                continue;
            }
            if ($f == 0) {
                $ekle($r);
            } elseif ($pr !== null && ($pf < 0) !== ($f < 0) && $pf != 0) {
                $ekle(self::ikiyeBol($c, $pr, $r, $pf));
            }
            $pr = $r;
            $pf = $f;
        }
        if ($kokler === []) {
            $olcek = 0.0;
            foreach ($c as $x) {
                $olcek += abs($x);
            }
            foreach ([0.1, 0.0, -0.5, 1.0, 10.0] as $g) {
                $x = self::newton($c, $g, $olcek);
                if ($x !== null) {
                    $ekle($x);
                }
            }
        }
        sort($kokler);
        return $kokler;
    }

    private static function ikiyeBol(array $c, float $lo, float $hi, float $flo): float
    {
        for ($k = 0; $k < 200; $k++) {
            $m = ($lo + $hi) / 2;
            if ($m <= $lo || $m >= $hi) {
                break;
            }
            $fm = self::nbdAt($c, $m);
            if ($fm == 0) {
                return $m;
            }
            if (($flo < 0) === ($fm < 0)) {
                $lo = $m;
                $flo = $fm;
            } else {
                $hi = $m;
            }
        }
        return ($lo + $hi) / 2;
    }

    /** Newton yedeği (ızgarada işaret değişimi yakalanamayan dokunan/çok yakın kökler için). */
    private static function newton(array $c, float $r, float $olcek): ?float
    {
        for ($k = 0; $k < 100; $k++) {
            $f = 0.0;
            $d = 0.0;
            foreach ($c as $t => $x) {
                $f += $x / (1 + $r) ** $t;
                $d -= $t * $x / (1 + $r) ** ($t + 1);
            }
            if (!is_finite($f) || !is_finite($d) || $d == 0) {
                return null;
            }
            $nr = $r - $f / $d;
            if (!is_finite($nr) || $nr <= -0.99 || $nr > 100) {
                return null;
            }
            if (abs($nr - $r) < 1e-12) {
                return abs(self::nbdAt($c, $nr)) <= 1e-9 * max(1.0, $olcek) ? $nr : null;
            }
            $r = $nr;
        }
        return null;
    }

    /**
     * Kümülatif değerin ilk kez sıfıra ulaştığı kesirli dönem; ulaşmıyorsa null.
     * @param list<float> $v v[0] = −I0 (negatif)
     */
    public static function geriOdeme(array $v): ?float
    {
        $kum = $v[0];
        if ($kum >= 0) {
            return 0.0;
        }
        $n = count($v);
        for ($t = 1; $t < $n; $t++) {
            $once = $kum;
            $kum += $v[$t];
            if ($kum >= 0 && $v[$t] > 0) {
                return $t - 1 + (-$once) / $v[$t];
            }
        }
        return null;
    }
}
