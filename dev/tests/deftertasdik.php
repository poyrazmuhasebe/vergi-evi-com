<?php
declare(strict_types=1);

/** Defter tasdik ücreti (app/tools/deftertasdik): TNB fiyat tablosu, defter türleri, basamak ipucu, form, tablolar, 2027 taslağı. */

use App\Core\TutarTablolari;
use App\Tools\Deftertasdik\Calculator as Dt;

$dtP = Dt::parametreler(static fn (string $k, string $d): string => $d);
$dtV = static fn (array $r): array => [$r['harc'], $r['ucret'], $r['yazi'], $r['onay'], $r['kdv'], $r['toplam']];

// TNB 25.11.2026 tablosu (bilanço esası, açılış): "ilk sayfa;son sayfa;toplam"; aralığın iki ucu ve ortası
$dtSatir = file(__DIR__ . '/deftertasdik-fikstur/tnb-2026-bilanco-acilis.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$dtFark = [];
$dtBasamak = [];
foreach ($dtSatir as $s) {
    [$a, $b, $t] = explode(';', $s);
    foreach (array_unique([(int) $a, intdiv((int) $a + (int) $b, 2), (int) $b]) as $n) {
        $g = Dt::hesapla('bilanco', 'acilis', (float) $n, $dtP)['toplam'];
        if (abs($g - (float) $t) > 0.001) {
            $dtFark[] = [$n, $g, $t];
        }
        if (Dt::basamak($n) !== [(int) $a, (int) $b]) {
            $dtBasamak[] = $n;
        }
    }
}
$eq('defter tasdik: TNB tablosu 898 satır', [count($dtSatir), array_slice($dtFark, 0, 3)], [898, []]);
$eq('defter tasdik: ücret basamakları TNB aralıklarıyla aynı', array_slice($dtBasamak, 0, 3), []);

$near('defter tasdik: bilanço 100', $dtV(Dt::hesapla('bilanco', 'acilis', 100.0, $dtP)), [919.40, 275.82, 322.72, 25.21, 124.75, 1667.90]);
$near('defter tasdik: içerik örneği 300 (envanter)', $dtV(Dt::hesapla('bilanco', 'acilis', 300.0, $dtP)), [1669.00, 500.70, 322.72, 44.11, 173.51, 2710.04]);
$near('defter tasdik: ara', $dtV(Dt::hesapla('bilanco', 'ara', null, $dtP)), [732, 219.60, 322.72, 9.45, 110.35, 1394.12]);
$near('defter tasdik: kapanış', $dtV(Dt::hesapla('bilanco', 'kapanis', 5000.0, $dtP)), [732, 219.60, 161.36, 9.45, 78.08, 1200.49]);
$near('defter tasdik: serbest = bilanço', Dt::hesapla('serbest', 'acilis', 750.0, $dtP)['toplam'], Dt::hesapla('bilanco', 'acilis', 750.0, $dtP)['toplam']);
$near('defter tasdik: işletme 100', $dtV(Dt::hesapla('isletme', 'acilis', 100.0, $dtP)), [774.80, 232.44, 322.72, 25.21, 116.07, 1471.24]);

// Kooperatif: harçtan muaf; yazı ve onaylama ücreti ile KDV (asgari noter ücreti de uygulanmaz). Sayfa basamağı onaylama ücretinden gelir.
$near('defter tasdik: kooperatif', [$dtV(Dt::hesapla('kooperatif', 'acilis', 100.0, $dtP)), $dtV(Dt::hesapla('kooperatif', 'ara', null, $dtP)), $dtV(Dt::hesapla('kooperatif', 'kapanis', null, $dtP))],
    [[0, 0, 322.72, 25.21, 69.59, 417.52], [0, 0, 322.72, 9.45, 66.43, 398.60], [0, 0, 161.36, 9.45, 34.16, 204.97]]);
$dtBasamak = [];
for ($n = 1; $n <= 1200; $n++) {
    [$a, $b] = Dt::basamak($n, 'kooperatif');
    $t = static fn (int $s): float => Dt::hesapla('kooperatif', 'acilis', (float) $s, $dtP)['toplam'];
    if ($n < $a || $n > $b || $t($a) !== $t($n) || $t($b) !== $t($n) || $t($b + 1) <= $t($n) || ($a > 1 && $t($a - 1) >= $t($n))) {
        $dtBasamak[] = $n;
    }
}
$eq('defter tasdik: kooperatif basamakları', $dtBasamak, []);
$eq('defter tasdik: kooperatif ipucu', [Dt::ipucu('kooperatif', 101, 1, $dtP), Dt::ipucu('kooperatif', 150, 1, $dtP)],
    ['149 sayfaya kadar (149 dahil) tutar aynıdır.', '150 sayfa yerine 149 sayfalık defterde 11,34 TL daha az ödenir. Aynı tutarla 249 sayfaya kadar tasdik yapılır.']);

// Hatalar
$eq('defter tasdik: sayfa sınırı', array_map(static fn (?float $s) => $err(fn () => Dt::hesapla('bilanco', 'acilis', $s, $dtP)), [null, 0.0, 30001.0, 10.5, NAN]), array_fill(0, 5, Dt::HATA_SAYFA));
$eq('defter tasdik: bilinmeyen tür', $err(fn () => Dt::hesapla('x', 'acilis', 100.0, $dtP)), 'Defter ve tasdik türünü seçin.');

// Sayfa ipucu
$eq('defter tasdik: ipucu 101', Dt::ipucu('bilanco', 101, 1, $dtP), '101 sayfa yerine 100 sayfalık defterde 254,86 TL daha az ödenir. Aynı tutarla 149 sayfaya kadar tasdik yapılır.');
$eq('defter tasdik: ipucu 100', Dt::ipucu('bilanco', 100, 1, $dtP), '');

// Form
$dtQ = Dt::sorgu([], $dtP);
$eq('defter tasdik: boş açılış örnek hesap', [$dtQ['dolu'], count($dtQ['satirlar']), $dtQ['sonuc']['toplam']['toplam']], [false, 1, 1667.90]);
$dtQ = Dt::sorgu(['tur' => ['bilanco', 'isletme'], 'tasdik' => ['acilis', 'kapanis'], 'sayfa' => ['1.000', 'abc'], 'adet' => ['2', '3']], $dtP);
$near('defter tasdik: iki satır, adetli', [$dtQ['hata'], $dtQ['sonuc']['adet'], $dtQ['sonuc']['toplam']['toplam'], array_column($dtQ['sonuc']['satirlar'], 'tutar')],
    [null, 5, 2 * 6357.51 + 3 * Dt::hesapla('isletme', 'kapanis', null, $dtP)['toplam'], [12715.02, 3 * Dt::hesapla('isletme', 'kapanis', null, $dtP)['toplam']]]);
$dtT = $dtQ['sonuc']['toplam'];
$near('defter tasdik: kalemler toplamı verir', $dtT['harc'] + $dtT['ucret'] + $dtT['yazi'] + $dtT['onay'] + $dtT['kdv'], $dtT['toplam']);
$dtQ = Dt::sorgu(['tur' => ['bilanco', 'bilanco'], 'tasdik' => ['acilis', 'acilis'], 'sayfa' => ['100', ''], 'adet' => ['1', '1']], $dtP);
$eq('defter tasdik: satır numaralı hata', [$dtQ['hata'], $dtQ['hataAlan'], $dtQ['sonuc']], ['2. defter: ' . Dt::HATA_SAYFA, 'sayfa:1', null]);
$dtQ = Dt::sorgu(['tur' => ['bilanco'], 'adet' => ['0']], $dtP);
$eq('defter tasdik: adet hatası', [$dtQ['hata'], $dtQ['hataAlan']], [Dt::HATA_ADET, 'adet:0']);
$eq('defter tasdik: ekle satır açar', count(Dt::sorgu(['tur' => ['bilanco'], 'ekle' => '1'], $dtP)['satirlar']), 2);
$dtQ = Dt::sorgu(['tur' => array_fill(0, 60, 'bilanco')], $dtP);
$eq('defter tasdik: çok satır', [$dtQ['hata'], count($dtQ['satirlar'])], [Dt::HATA_SATIR, Dt::AZAMI_SATIR]);
$eq('defter tasdik: dizi olmayan ve bozuk girdi', Dt::sorgu(['tur' => 'x', 'sayfa' => [['a']], 'tasdik' => ['<b>']], $dtP)['satirlar'], [Dt::VARSAYILAN_SATIR]);
$eq('defter tasdik: bozuk parametre', Dt::parametreler(static fn (string $k, string $d): string => 'x'), ['harc' => Dt::VARSAYILAN_HARC, 'onay' => Dt::VARSAYILAN_ONAY, 'ucret' => Dt::VARSAYILAN_UCRET, 'kdv' => 20.0]);

// Kod varsayılanları = meta.php ayarları
$dtAyar = array_column((require APP_PATH . '/tools/deftertasdik/meta.php')['settings'], 1, 0);
$near('defter tasdik: meta ayarları = kod varsayılanı', [json_decode($dtAyar['defter_tasdik_harci'], true), json_decode($dtAyar['defter_onaylama_ucreti'], true)], [Dt::VARSAYILAN_HARC, Dt::VARSAYILAN_ONAY]);

// 2027 taslağı: onaylama ücreti (tarife md. 9) ile noter_ucret_tarifesi aynı dönemde; harç satırı yok (ilan edilmedi)
$dtDonem = [];
foreach (require ROOT_PATH . '/database/content/param-donemleri.php' as $p) {
    $dtDonem[$p[1]][$p[0]] = $p;
}
$near('defter tasdik: 2027 onaylama ücreti', json_decode($dtDonem['2027-01-01']['defter_onaylama_ucreti'][2], true), ['ilk' => 33.28, 'ek' => 12.47, 'ara' => 12.47]);

// Sayfadaki tablolar hesap sınıfından
$eq('defter tasdik: sayfa tabloları', TutarTablolari::MODUL['deftertasdik'], ['defter-acilis', 'defter-ara-kapanis', 'defter-ceza']);
$dtTab = ['defter-acilis-tablosu' => TutarTablolari::tablo('defter-acilis'), 'defter-ara-kapanis-tablosu' => TutarTablolari::tablo('defter-ara-kapanis')];
$near('defter tasdik: açılış tablosu', array_map(static fn (array $r): float => $r['degerler']['bilanco'], array_slice($dtTab['defter-acilis-tablosu']['satirlar'], 0, 2)), [1667.90, 1934.10]);
$near('defter tasdik: ara/kapanış tablosu', [$dtTab['defter-ara-kapanis-tablosu']['satirlar'][0]['degerler']['ara'], $dtTab['defter-ara-kapanis-tablosu']['satirlar'][0]['degerler']['kapanis']], [1394.12, 1200.49]);
$dtCeza = TutarTablolari::tablo('defter-ceza');
$near('defter tasdik: ceza tablosu (VUK 352)', array_map(static fn (array $r): array => [$r['degerler']['ikinci'], $r['degerler']['birinci'], $r['degerler']['resen']], $dtCeza['satirlar']), [[17000, 35000, 70000], [8700, 17000, 34000], [6000, 8700, 17400]]);
