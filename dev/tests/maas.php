<?php
declare(strict_types=1);

/** Brütten nete maaş (App\Tools\Maas\Bordro). dev/test-araclar.php tarafından yüklenir: $eq, $err, $d, $tz. */

use App\Tools\Maas\Bordro;

$bp = Bordro::params();
// İşveren maliyeti testleri doğrulanmış 2026 oranıyla (işveren SGK %21,75: 7566 s.K. md. 23) açıkça çalışır; yerel ayardan bağımsızdır.
$bp21 = ['sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0] + $bp;
// Asgari ücret: 33.030 brüt → 28.075,50 net (tüm aylar), istisnalar aylara göre
$y = Bordro::yil(array_fill(0, 12, 33030.0), $bp, 5);
$eq('maas asgari net', array_values(array_unique(array_column($y['rows'], 'net'))), [28075.5]);
$r = $y['rows'][0];
$eq('maas asgari ocak', [$r['sgk'], $r['issizlik'], $r['gvMatrah'], $r['hesGv'], $r['gvIstisna'], $r['gv'], $r['hesDv'], $r['damga']], [4624.2, 330.3, 28075.5, 4211.33, 4211.33, 0.0, 250.7, 0.0]);
$eq('maas istisna haz/tem/ağu', [$y['rows'][5]['gvIstisna'], $y['rows'][6]['gvIstisna'], $y['rows'][7]['gvIstisna']], [4211.33, 4537.75, 5615.1]);
$r21 = Bordro::ay(33030, 1, 0, $bp21, 5);
$eq('maas asgari maliyet', [$r21['sgkIsveren'], $r21['issizlikIsveren'], $r21['maliyet']], [5532.53, 660.6, 39223.13]);
$eq('maas asgari yıllık', [$y['toplam']['net'], $y['toplam']['gvIstisna']], [336906.0, 57881.23]);

// İçerikteki örnek: 60.000 TL brüt
$y = Bordro::yil(array_fill(0, 12, 60000.0), $bp, 5);
$r = $y['rows'][0];
$eq('maas 60k ocak', [$r['sgk'], $r['issizlik'], $r['gvMatrah'], $r['hesGv'], $r['gv'], $r['damga'], $r['net']], [8400.0, 600.0, 51000.0, 7650.0, 3438.67, 204.7, 47356.63]);
$eq('maas 60k maliyet 5/2/0 puan', [Bordro::ay(60000, 1, 0, $bp21, 5)['maliyet'], Bordro::ay(60000, 1, 0, $bp21, 2)['maliyet'], Bordro::ay(60000, 1, 0, $bp21, 0)['maliyet']], [71250.0, 73050.0, 74250.0]);
$eq('maas 60k dilim geçişleri', [$y['rows'][3]['net'], $y['rows'][7]['hesGv'], $y['rows'][8]['net']], [46656.63, 10760.0, 42640.4]);

// Kenar: SGK tavanı (297.270) üstü prim kesilmez
$r = Bordro::ay(400000, 1, 0, $bp, 0);
$eq('maas tavan', [$r['sgkMatrah'], $r['sgk'], $r['issizlik'], $r['gvMatrah']], [297270.0, 41617.8, 2972.7, 355409.5]);
// Kenar: asgari ücretin altında (kısmi süre) — istisna hesaplanan vergiyi aşmaz, vergi sıfır
$r = Bordro::ay(10000, 1, 0, $bp, 5);
$eq('maas asgari altı', [$r['gvIstisna'], $r['gv'], $r['dvIstisna'], $r['damga'], $r['net']], [1275.0, 0.0, 75.9, 0.0, 8500.0]);
// Kenar: zam ayı kümülatifi sürdürür
$y = Bordro::yil([...array_fill(0, 6, 33030.0), ...array_fill(0, 6, 50000.0)], $bp, 5);
$eq('maas zam kümülatif', $y['rows'][6]['kumulatif'], 28075.5 * 6 + 42500.0);

// SGK taban uyarısı (denetim bulgusu): asgari ücretin altındaki aylar işaretlenir, asgari ücret ve üstü işaretlenmez
$eq('maas taban altı ay', Bordro::tabanAlti(Bordro::yil([20000.0, 33030.0, 33029.99, 60000.0], $bp)['rows'], $bp), [1, 3]);
$eq('maas taban yok', Bordro::tabanAlti(Bordro::yil(array_fill(0, 12, 33030.0), $bp)['rows'], $bp), []);
$eq('maas taban uyarı metni', str_contains(Bordro::tabanUyari($bp), 'brüt asgari ücret 33.030,00 TL') && str_contains(Bordro::tabanUyari($bp), 'kısmi ay'), true);
// Taban altında hesap kısmi ay varsayımıyla: SGK matrahı brüte eşit
$eq('maas taban altı matrah', Bordro::ay(20000, 1, 0, $bp)['sgkMatrah'], 20000.0);

// Hatalar
$eq('maas sıfır brüt', $err(fn () => Bordro::yil([0.0], $bp)), 'Brüt ücreti girin (0\'dan büyük olmalı).');
$eq('maas 13 ay', $err(fn () => Bordro::yil(array_fill(0, 13, 1000.0), $bp)), '1 ile 12 ay arasında brüt ücret girilmelidir.');

// --- Kip: maaş zammı karşılaştırması (App\Tools\Maas\Zam; docs/arastirma/yeni-araclar/kip-maas-zam.md §4, teşviksiz)
$zp = ['sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0] + $bp;
$z = App\Tools\Maas\Zam::hesapla(50000, 1, 'oran', 10, 0, $zp);
$eq('maas zam %10 Ocak', [$z['ozet']['yeniBrut'], $z['ozet']['eskiNet'], $z['ozet']['yeniNet'], $z['ozet']['netFark'], $z['ozet']['netZamOrani'], $z['ozet']['maliyetFark'],
    $z['toplam']['net'], $z['ozet']['yillikNetFark']], [55000.0, 40207.53, 43782.08, 3574.55, 8.89, 6187.5, 502910.23, 36774.6]);
$eq('maas zam %10 Ocak ilk ay zamlı', $z['rows'][0]['brut'], 55000.0);
$z = App\Tools\Maas\Zam::hesapla(50000, 7, 'oran', 10, 0, $zp);
$eq('maas zam %10 Temmuz', [$z['ozet']['eskiNet'], $z['ozet']['yeniNet'], $z['ozet']['netFark'], $z['ozet']['netZamOrani'], $z['rows'][5]['brut'], $z['rows'][6]['brut']],
    [38408.95, 41771.0, 3362.05, 8.75, 50000.0, 55000.0]);
$z = App\Tools\Maas\Zam::hesapla(33030, 1, 'oran', 20, 0, $zp);
$eq('maas zam asgari %20', [$z['ozet']['yeniBrut'], $z['ozet']['eskiNet'], $z['ozet']['yeniNet'], $z['ozet']['netFark'], $z['ozet']['netZamOrani'], $z['rows'][0]['gv']],
    [39636.0, 28075.5, 32798.2, 4722.7, 16.82, 842.26]);
$z = App\Tools\Maas\Zam::hesapla(100000, 1, 'oran', 25, 0, $zp);
$eq('maas zam 100.000 %25', [$z['ozet']['netFark'], $z['ozet']['netZamOrani'], $z['karsilastirma'][11]['netFark'], $z['ozet']['yillikNetFark'], $z['ozet']['maliyetFark']],
    [17872.75, 23.53, 15322.75, 183873.0, 30937.5]);
// Tutar ve zamlı brüt girişleri aynı sonucu verir; kesinti farkı = brüt artış − net artış
$eq('maas zam tutar = brüt = oran', [App\Tools\Maas\Zam::hesapla(50000, 1, 'tutar', 5000, 0, $zp)['ozet'], App\Tools\Maas\Zam::hesapla(50000, 1, 'brut', 55000, 0, $zp)['ozet']['netFark']],
    [App\Tools\Maas\Zam::hesapla(50000, 1, 'oran', 10, 0, $zp)['ozet'], 3574.55]);
$eq('maas zam kesinti farkı', App\Tools\Maas\Zam::hesapla(50000, 1, 'oran', 10, 0, $zp)['ozet']['kesintiFark'], 1425.45);
// Hatalar
$eq('maas zam brüt küçük', $err(fn () => App\Tools\Maas\Zam::hesapla(50000, 1, 'brut', 45000, 0, $zp)), 'Zamlı brüt mevcut brütten büyük olmalıdır.');
$eq('maas zam oran 0', $err(fn () => App\Tools\Maas\Zam::hesapla(50000, 1, 'oran', 0, 0, $zp)), 'Zam oranını 0\'dan büyük girin.');
$eq('maas zam oran 1000,01', $err(fn () => App\Tools\Maas\Zam::hesapla(50000, 1, 'oran', 1000.01, 0, $zp)), 'Zam oranı en fazla %1.000 olabilir.');
$eq('maas zam tutar 0', $err(fn () => App\Tools\Maas\Zam::hesapla(50000, 1, 'tutar', 0, 0, $zp)), 'Zam tutarını 0\'dan büyük girin.');
$eq('maas zam ay 13', $err(fn () => App\Tools\Maas\Zam::hesapla(50000, 13, 'oran', 10, 0, $zp)), 'Zam ayını seçin (Ocak–Aralık).');
$eq('maas zam yeni brüt sınırı', $err(fn () => App\Tools\Maas\Zam::hesapla(99000000, 1, 'oran', 10, 0, $zp)), 'Zamlı brüt ücret en fazla 100.000.000 TL olabilir.');
$eq('maas zam brüt 0', $err(fn () => App\Tools\Maas\Zam::hesapla(0, 1, 'oran', 10, 0, $zp)), 'Brüt ücreti girin (0\'dan büyük olmalı).');
// Form
$eq('maas zam form', [App\Tools\Maas\Zam::formdan('oran', '12,5', '7'), App\Tools\Maas\Zam::formdan('tutar', '', '1')['deger'], App\Tools\Maas\Zam::formdan('brut', '55.000', 'x')['ay']],
    [['tip' => 'oran', 'deger' => 12.5, 'ay' => 7], 0.0, 0]);
$eq('maas zam form tür', $err(fn () => App\Tools\Maas\Zam::formdan('yuzde', '10', '1')), 'Zam türünü seçin (oran, tutar ya da zamlı brüt).');
$eq('maas zam form biçim', $err(fn () => App\Tools\Maas\Zam::formdan('oran', '1a', '1')), 'Zam değerini yalnızca rakam ve ondalık için virgülle girin (ör. 10 ya da 5.000,00).');
