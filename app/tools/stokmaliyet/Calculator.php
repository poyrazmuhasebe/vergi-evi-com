<?php
declare(strict_types=1);

namespace App\Tools\Stokmaliyet;

use App\Core\Num;
use InvalidArgumentException;

/**
 * Stok maliyeti (VUK md. 274–275): hareketli ağırlıklı ortalama, dönem sonu ağırlıklı ortalama ve FIFO.
 * İstemci karşılığı: assets/js/tools/stokmaliyet.js (birebir aynı hesap ve hata metinleri).
 *
 * Kuruş kuralı: giriş tutarı = round2(miktar × birim maliyet); her çıkış maliyeti Num::round2 ile kuruşa yuvarlanır;
 * kalan stok değeri, girişlerden çıkış maliyetleri düşülerek bulunur. Stok sıfırlanırken (ortalama) ya da bir FIFO
 * katmanı bitirilirken kuruş artığı o çıkışa yazılır. Böylece her yöntemde SMM + kalan = toplam giriş (kuruşu kuruşuna).
 * Ortalama birim maliyet yuvarlanmadan kullanılır. Miktarlar 6 ondalığa yuvarlanarak toplanır.
 */
final class Calculator
{
    public const AZAMI = 60;
    /** Formdan kabul edilen en çok satır (boşlar dahil) ve alan başına en çok karakter; aşımda hata verilir, kırpılmaz. */
    public const SATIR_SINIR = self::AZAMI + 20;
    public const UZUNLUK = 40;
    /** Uzunluk aşımı mesajları (alan → metin); görünümdeki alan eşlemesi ilk kelimeye bakar. */
    private const UZUN_MESAJ = [
        'tarih' => 'tarih en çok %d karakter olabilir.',
        'tur' => 'işlem türü en çok %d karakter olabilir.',
        'miktar' => 'miktarı en çok %d karakterle girin.',
        'birim' => 'giriş birim maliyetini en çok %d karakterle girin.',
    ];
    public const YONTEMLER = [
        'hao' => 'Hareketli ağırlıklı ortalama',
        'dsao' => 'Dönem sonu ağırlıklı ortalama',
        'fifo' => 'FIFO (ilk giren ilk çıkar)',
    ];

    private static function q(float $n): float
    {
        return round($n, 6);
    }

    /** "2026-01-15" → "15.01.2026"; geçersizse null. */
    public static function dmy(string $iso): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            || (int) $m[1] < 1900 || (int) $m[1] > 2200) {
            return null;
        }
        return $m[3] . '.' . $m[2] . '.' . $m[1];
    }

    /** Birim maliyet gösterimi: kuruşluysa 2 hane ("12,00"), değilse en çok 4 hane ("11,3333"). */
    public static function birimTxt(float $b): string
    {
        return abs($b - Num::round2($b)) < 1e-9 ? Num::tl($b) : Num::format($b, 4);
    }

    /**
     * Form satırlarını doğrular. Miktarı ve birim maliyeti boş satırlar atlanır.
     * @return list<array{no:int,tarih:string,tur:string,miktar:float,birim:?float}>
     */
    public static function satirlar(array $tarih, array $tur, array $miktar, array $birim): array
    {
        $n = max(count($tarih), count($tur), count($miktar), count($birim));
        if ($n > self::SATIR_SINIR) {
            throw new InvalidArgumentException('En fazla ' . self::SATIR_SINIR . ' satır gönderilebilir; boş satırları silin.');
        }
        $out = [];
        $son = '';
        $stok = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $s = static fn (array $a): string => is_string($a[$i] ?? null) ? trim($a[$i]) : '';
            $t = $s($tarih);
            $tr = $s($tur);
            $m = $s($miktar);
            $b = $s($birim);
            $no = $i + 1;
            foreach (['tarih' => $t, 'tur' => $tr, 'miktar' => $m, 'birim' => $b] as $alan => $deger) {
                if (mb_strlen($deger) > self::UZUNLUK) {
                    throw new InvalidArgumentException($no . '. satır: ' . sprintf(self::UZUN_MESAJ[$alan], self::UZUNLUK));
                }
            }
            if ($m === '' && $b === '') {
                continue;
            }
            if (count($out) >= self::AZAMI) {
                throw new InvalidArgumentException('En fazla ' . self::AZAMI . ' hareket girilebilir.');
            }
            if ($tr !== 'giris' && $tr !== 'cikis') {
                throw new InvalidArgumentException($no . '. satır: işlem türünü (giriş/çıkış) seçin.');
            }
            if ($t !== '') {
                if (self::dmy($t) === null) {
                    throw new InvalidArgumentException($no . '. satır: tarih geçersiz.');
                }
                if ($son !== '' && $t < $son) {
                    throw new InvalidArgumentException($no . '. satır: tarih bir önceki hareketten önce; hareketleri tarih sırasıyla girin.');
                }
                $son = $t;
            }
            $mn = Num::parse($m);
            if (!Num::valid($mn, 0.000001, 1e9)) {
                throw new InvalidArgumentException($no . ". satır: miktarı 0'dan büyük bir sayı olarak girin (ör. 150 veya 12,5).");
            }
            $mn = self::q($mn);
            $bn = null;
            if ($tr === 'giris') {
                $bn = Num::parse($b);
                if (!Num::valid($bn, 0, 1e9)) {
                    throw new InvalidArgumentException($no . '. satır: giriş için birim maliyeti girin (ör. 12,50).');
                }
                $stok = self::q($stok + $mn);
            } else {
                if ($mn > $stok) {
                    throw new InvalidArgumentException($no . '. satır: çıkış miktarı (' . Num::format($mn, 6) . ') eldeki stoktan ('
                        . Num::format($stok, 6) . ') fazla. Stok eksiye düşemez; eksik girişi ekleyin veya hareketleri tarih sırasıyla girin.');
                }
                $stok = self::q($stok - $mn);
            }
            $out[] = ['no' => $no, 'tarih' => $t, 'tur' => $tr, 'miktar' => $mn, 'birim' => $bn];
        }
        if (!$out) {
            throw new InvalidArgumentException('En az bir giriş hareketi girin (miktar ve birim maliyet).');
        }
        return $out;
    }

    /** Hareketli ağırlıklı ortalama: her çıkış, o anki stok değeri / stok miktarı ile maliyetlenir. */
    public static function hao(array $h): array
    {
        $m = 0.0;
        $t = 0.0;
        $rows = [];
        foreach ($h as $x) {
            if ($x['tur'] === 'giris') {
                $tutar = Num::round2($x['miktar'] * $x['birim']);
                $m = self::q($m + $x['miktar']);
                $t = Num::round2($t + $tutar);
                $birim = $x['birim'];
            } else {
                $ort = $t / $m;
                $tutar = $x['miktar'] === $m ? $t : Num::round2($x['miktar'] * $ort);
                $m = self::q($m - $x['miktar']);
                $t = Num::round2($t - $tutar);
                $birim = $ort;
            }
            $rows[] = $x + ['bm' => $birim, 'tutar' => $tutar, 'kalanMiktar' => $m, 'kalanTutar' => $t,
                'aciklama' => $m > 0 ? 'Ort. ' . self::birimTxt($t / $m) : 'Stok sıfır'];
        }
        return self::ozet($h, $rows, $m, $t, []);
    }

    /** Dönem sonu ağırlıklı ortalama: tüm çıkışlar dönemin toplam giriş tutarı / toplam giriş miktarı ile maliyetlenir. */
    public static function dsao(array $h): array
    {
        $gm = 0.0;
        $gt = 0.0;
        $cm = 0.0;
        foreach ($h as $x) {
            if ($x['tur'] === 'giris') {
                $gm = self::q($gm + $x['miktar']);
                $gt = Num::round2($gt + Num::round2($x['miktar'] * $x['birim']));
            } else {
                $cm = self::q($cm + $x['miktar']);
            }
        }
        $ort = $gt / $gm;
        $kalanM = self::q($gm - $cm);
        $smm = $kalanM == 0 ? $gt : Num::round2($cm * $ort);
        $kalanT = Num::round2($gt - $smm);
        $sonCikis = null;
        foreach ($h as $i => $x) {
            if ($x['tur'] === 'cikis') {
                $sonCikis = $i;
            }
        }
        $rows = [];
        $m = 0.0;
        $dagitilan = 0.0;
        foreach ($h as $i => $x) {
            if ($x['tur'] === 'giris') {
                $tutar = Num::round2($x['miktar'] * $x['birim']);
                $m = self::q($m + $x['miktar']);
                $birim = $x['birim'];
            } else {
                // Son çıkış, SMM toplamına kuruş artığını alır.
                $tutar = $i === $sonCikis ? Num::round2($smm - $dagitilan) : Num::round2($x['miktar'] * $ort);
                $dagitilan = Num::round2($dagitilan + $tutar);
                $m = self::q($m - $x['miktar']);
                $birim = $ort;
            }
            $son = $i === array_key_last($h);
            $rows[] = $x + ['bm' => $birim, 'tutar' => $tutar, 'kalanMiktar' => $m, 'kalanTutar' => $son ? $kalanT : null,
                'aciklama' => $x['tur'] === 'cikis' ? 'Dönem ort. ' . self::birimTxt($ort) : ''];
        }
        return self::ozet($h, $rows, $kalanM, $kalanT, []);
    }

    /** FIFO: çıkışlar en eski giriş katmanından başlayarak karşılanır. */
    public static function fifo(array $h): array
    {
        $k = []; // [miktar, birim, tutar]
        $m = 0.0;
        $t = 0.0;
        $rows = [];
        foreach ($h as $x) {
            if ($x['tur'] === 'giris') {
                $tutar = Num::round2($x['miktar'] * $x['birim']);
                $k[] = [$x['miktar'], $x['birim'], $tutar];
                $m = self::q($m + $x['miktar']);
                $t = Num::round2($t + $tutar);
                $rows[] = $x + ['bm' => $x['birim'], 'tutar' => $tutar, 'kalanMiktar' => $m, 'kalanTutar' => $t, 'aciklama' => 'Yeni katman'];
                continue;
            }
            $kalan = $x['miktar'];
            $tutar = 0.0;
            $parca = [];
            while ($kalan > 0 && $k) {
                $al = min($kalan, $k[0][0]);
                if ($al === $k[0][0]) {
                    $c = $k[0][2];
                    $parca[] = Num::format($al, 6) . ' × ' . self::birimTxt($k[0][1]);
                    array_shift($k);
                } else {
                    $c = Num::round2($al * $k[0][1]);
                    $parca[] = Num::format($al, 6) . ' × ' . self::birimTxt($k[0][1]);
                    $k[0][0] = self::q($k[0][0] - $al);
                    $k[0][2] = Num::round2($k[0][2] - $c);
                }
                $tutar = Num::round2($tutar + $c);
                $kalan = self::q($kalan - $al);
            }
            $m = self::q($m - $x['miktar']);
            $t = Num::round2($t - $tutar);
            $rows[] = $x + ['bm' => $tutar / $x['miktar'], 'tutar' => $tutar, 'kalanMiktar' => $m, 'kalanTutar' => $t, 'aciklama' => implode(' + ', $parca)];
        }
        $katman = array_map(static fn (array $y): array => ['miktar' => $y[0], 'birim' => $y[1], 'tutar' => $y[2]], $k);
        return self::ozet($h, $rows, $m, $t, $katman);
    }

    private static function ozet(array $h, array $rows, float $kalanM, float $kalanT, array $katman): array
    {
        $gm = 0.0;
        $gt = 0.0;
        $cm = 0.0;
        $smm = 0.0;
        foreach ($rows as $r) {
            if ($r['tur'] === 'giris') {
                $gm = self::q($gm + $r['miktar']);
                $gt = Num::round2($gt + $r['tutar']);
            } else {
                $cm = self::q($cm + $r['miktar']);
                $smm = Num::round2($smm + $r['tutar']);
            }
        }
        return ['rows' => $rows, 'girisMiktar' => $gm, 'girisTutar' => $gt, 'cikisMiktar' => $cm, 'smm' => $smm,
            'kalanMiktar' => $kalanM, 'kalanTutar' => $kalanT, 'kalanBirim' => $kalanM > 0 ? $kalanT / $kalanM : null, 'katman' => $katman];
    }

    /** Üç yöntem birlikte; $yontem seçili olanı belirler. */
    public static function hesapla(array $h, string $yontem): array
    {
        $hepsi = ['hao' => self::hao($h), 'dsao' => self::dsao($h), 'fifo' => self::fifo($h)];
        return ['yontem' => $yontem, 'secili' => $hepsi[$yontem], 'hepsi' => $hepsi];
    }

    /**
     * Sorgu dizisinden (JS kapalı POST ya da paylaşılan bağlantı) girdi + sonuç.
     * Bellek için diziler SATIR_SINIR + 1, değerler UZUNLUK + 1 karakterle sınırlanır; bir fazlası satirlar()'ın sınır hatasını tetikler.
     */
    public static function sorgu(array $q): array
    {
        $arr = static fn ($v): array => is_array($v) ? array_values(array_map(static fn ($x) => is_string($x) ? mb_substr(trim($x), 0, self::UZUNLUK + 1) : '', array_slice($v, 0, self::SATIR_SINIR + 1))) : [];
        $yontem = is_string($q['yontem'] ?? null) && isset(self::YONTEMLER[$q['yontem']]) ? $q['yontem'] : 'hao';
        $in = ['yontem' => $yontem, 'satirlar' => []];
        $tarih = $arr($q['tarih'] ?? null);
        $tur = $arr($q['tur'] ?? null);
        $miktar = $arr($q['miktar'] ?? null);
        $birim = $arr($q['birim'] ?? null);
        $n = max(count($tarih), count($tur), count($miktar), count($birim));
        for ($i = 0; $i < $n; $i++) {
            $in['satirlar'][] = ['tarih' => $tarih[$i] ?? '', 'tur' => ($tur[$i] ?? '') === 'cikis' ? 'cikis' : 'giris', 'miktar' => $miktar[$i] ?? '', 'birim' => $birim[$i] ?? ''];
        }
        $girdi = isset($q['miktar']);
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            $dolu = array_filter($miktar, static fn ($x) => trim($x) !== '') || array_filter($birim, static fn ($x) => trim($x) !== '');
            if ($dolu) {
                try {
                    $sonuc = self::hesapla(self::satirlar($tarih, $tur, $miktar, $birim), $yontem);
                } catch (InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        return compact('in', 'sonuc', 'hata', 'girdi');
    }
}
