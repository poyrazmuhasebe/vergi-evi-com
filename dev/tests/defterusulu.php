<?php
declare(strict_types=1);

/**
 * Defter Tutma Usulü ve Sınıf Tespiti (app/tools/defterusulu). Örnekler: docs/arastirma/yeni-araclar/defter-tutma-usulu-tespiti.md §4
 * (VUK 177–180; 2026 hadleri 588 Sıra No.lu VUK GT).
 */

use App\Tools\Defterusulu\Calculator as Du;

$duH = Du::parse(Du::varsayilan());
$duY = static fn (float $a, float $s, float $h): array => ['girildi' => true, 'alis' => $a, 'satis' => $s, 'hasilat' => $h];
$duN = ['girildi' => false, 'alis' => 0.0, 'satis' => 0.0, 'hasilat' => 0.0];
$du = static fn (string $t, string $s, string $f, array $y, int $yil = 2026): array => Du::hesapla($t, $s, $f, $yil, $y, $duH);

$eq('defterusulu: 2026 hadleri (resmî, teyitli)', $duH[2026], ['alis' => 2500000.0, 'satis' => 3500000.0, 'hasilat' => 1200000.0, 'karma' => 2500000.0, 'teyit' => true]);
// Örnek 1: satış 4.300.000 (1,2286 > 1,20) → 2027'den bilanço
$r = $du('gercek', 'isletme', 'alimsatim', [$duY(2400000, 4300000, 0), $duN, $duN]);
$eq('defterusulu ö1: %20 üzeri aşım', [$r['karar'], $r['uygulamaYili'], round($r['oranlar'][0], 4)], [2, 2027, 1.2286]);
// Örnek 2: hizmet 2025 1.100.000 (1,1111), 2026 1.300.000 (1,0833) → bilanço; yalnız 2026 → devam
$r = $du('gercek', 'isletme', 'hizmet', [$duY(0, 0, 1300000), $duY(0, 0, 1100000), $duN]);
$eq('defterusulu ö2: iki yıl aşım', [$r['karar'], round($r['oranlar'][0], 4), round($r['oranlar'][1], 4), $r['teyitsiz']], [3, 1.0833, 1.1111, []]);
$duH0 = Du::parse(str_replace('"2025":{"alis":2000000,"satis":2800000,"hasilat":990000,"karma":2000000,"teyit":1}', '"2025":{"alis":2000000,"satis":2800000,"hasilat":990000,"karma":2000000,"teyit":0}', Du::varsayilan()));
$eq('defterusulu: teyit 0 yılı uyarı listesinde', Du::hesapla('gercek', 'isletme', 'hizmet', 2026, [$duY(0, 0, 1300000), $duY(0, 0, 1100000), $duN], $duH0)['teyitsiz'], [2025]);
$eq('defterusulu ö2: yalnız hesap yılı', $du('gercek', 'isletme', 'hizmet', [$duY(0, 0, 1300000), $duN, $duN])['karar'], 4);
// Örnek 3: karma 5 × 250.000 + 1.500.000 = 2.750.000 → 1,10
$r = $du('gercek', 'isletme', 'karma', [$duY(0, 1500000, 250000), $duN, $duN]);
$eq('defterusulu ö3: karma oran 1,10, devam', [round($r['oranlar'][0], 4), $r['karar']], [1.1, 4]);
$eq('defterusulu ö3: karma, önceki yıl da aşım', $du('gercek', 'isletme', 'karma', [$duY(0, 1500000, 250000), $duY(0, 1500000, 150000), $duN])['karar'], 3);
// Örnek 4: eşitlik aşmaz
$r = $du('gercek', 'isletme', 'alimsatim', [$duY(2500000, 3500000, 0), $duN, $duN]);
$eq('defterusulu ö4: sınırda eşitlik', [$r['oranlar'][0], $r['karar']], [1.0, 4]);
// Örnek 5: bilanço → işletme (0,7714 < 0,80); şirket olsaydı bilanço
$eq('defterusulu ö5: ihtiyari geçiş', $du('gercek', 'bilanco', 'alimsatim', [$duY(1800000, 2700000, 0), $duN, $duN])['karar'], 7);
$eq('defterusulu ö5: ltd. şti.', $du('sirket', 'bilanco', 'alimsatim', [$duY(1800000, 2700000, 0), $duN, $duN])['karar'], 1);
// Örnek 6: A.Ş. her durumda bilanço; serbest meslek ve basit usul kapsam dışı
$eq('defterusulu ö6: şirket', [$du('sirket', 'isletme', 'hizmet', [$duN, $duN, $duN])['karar'], $du('serbest', 'isletme', 'hizmet', [$duN, $duN, $duN])['karar'],
    $du('basit', 'isletme', 'hizmet', [$duN, $duN, $duN])['karar']], [1, 5, 6]);
// Kenar: bilanço esasında 0,80 tam (geçemez), üç yıl had altı, iki yıl had altı (yetmez)
$eq('defterusulu: 0,80 tam ihtiyari değil', $du('gercek', 'bilanco', 'hizmet', [$duY(0, 0, 960000), $duN, $duN])['karar'], 9);
$eq('defterusulu: üç yıl had altı', $du('gercek', 'bilanco', 'hizmet', [$duY(0, 0, 1100000), $duY(0, 0, 900000), $duY(0, 0, 600000)])['karar'], 8);
$eq('defterusulu: iki yıl had altı yetmez', $du('gercek', 'bilanco', 'hizmet', [$duY(0, 0, 1100000), $duY(0, 0, 900000), $duN])['karar'], 9);
$eq('defterusulu: 1,20 tam (zorunlu değil, ilk aşım)', $du('gercek', 'isletme', 'hizmet', [$duY(0, 0, 1440000), $duN, $duN])['karar'], 4);

// Form yolu
$duQ = static fn (array $q): array => Du::sorgu($q, $duH);
$s = $duQ(['tur' => 'gercek', 'sinif' => 'isletme', 'faaliyet' => 'alimsatim', 'yil' => '2026', 'alis_0' => '2.400.000', 'satis_0' => '4.300.000']);
$eq('defterusulu: form', [$s['hata'], $s['sonuc']['karar']], [null, 2]);
$eq('defterusulu: boş form', [$duQ([])['dolu'], $duQ([])['in']['yil']], [false, '2026']);
$s = $duQ(['tur' => 'gercek', 'yil' => '2026']);
$eq('defterusulu: hacim yok', [$s['hata'], $s['hataAlan']], ['Hesap yılının iş hacmini (alış, satış ya da hasılat) girin.', ['alis_0']]);
$s = $duQ(['tur' => 'gercek', 'yil' => '2026', 'satis_0' => '-5']);
$eq('defterusulu: negatif', [$s['hata'], $s['hataAlan']], ['Hesap yılı tutarları 0 veya daha büyük olmalıdır.', ['alis_0']]);
$s = $duQ(['tur' => 'gercek', 'yil' => '2027', 'satis_0' => '5']);
$eq('defterusulu: 2027 hadleri yok', [$s['hata'], $s['hataAlan']], ['Seçilen yılın hadleri tabloda yok (henüz yayımlanmamış olabilir).', ['yil']]);
$s = $duQ(['tur' => 'gercek', 'yil' => '2022', 'satis_0' => '5', 'satis_1' => '4']);
$eq('defterusulu: 2021 hadleri yok', [$s['hata'], $s['hataAlan']], ['Önceki yılın hadleri tabloda yok; o yılın tutarlarını boş bırakın.', ['alis_1']]);
$s = $duQ(['tur' => 'gercek', 'yil' => '2026', 'satis_0' => '5', 'hasilat_1' => 'x']);
$eq('defterusulu: önceki yıl sayı değil', $s['hata'], 'Önceki yıl tutarları 0 veya daha büyük olmalıdır.');
$eq('defterusulu: şirket tutarsız', $duQ(['tur' => 'sirket'])['sonuc']['karar'], 1);
$eq('defterusulu: bozuk ayar → varsayılan', count(Du::hadler('{"x":1}')), 5);
