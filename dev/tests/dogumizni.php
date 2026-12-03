<?php
declare(strict_types=1);

/** Doğum izni testleri — dev/test-araclar.php yükler. Örnekler: docs/arastirma/yeni-araclar/dogum-izni-hesaplama.md §4. */

use App\Tools\Dogumizni\Calculator as Di;

$di = static fn (array $q): array => Di::sorgu($q);
$k = static fn (array $r, array $alan): array => array_map(static fn (string $a) => $r['sonuc'][$a] ?? ($r['hata'] ?? null), $alan);
// Örnek 1: tekil, standart
$eq('dogumizni örnek 1', $k($di(['tahmini' => '2027-03-15']), ['izinBaslangic', 'izinBitis', 'iseDonus', 'toplamGun', 'yarimGun', 'yarimBitis', 'babalikGun']),
    ['2027-01-18', '2027-07-04', '2027-07-05', 168.0, 60.0, '2027-09-02', 10.0]);
// Örnek 2: erken doğum — aktarılan 14 gün, toplam değişmez
$eq('dogumizni örnek 2', $k($di(['tahmini' => '2027-03-15', 'gercek' => '2027-03-01']), ['kullanilanOncesi', 'aktarilan', 'sonrasiGun', 'izinBitis', 'toplamGun']),
    [42.0, 14.0, 126.0, '2027-07-04', 168.0]);
// Örnek 3: doktor onayıyla doğuma 2 hafta kalana kadar çalışma
$eq('dogumizni örnek 3', $k($di(['tahmini' => '2027-03-15', 'baslama' => '2027-03-01']), ['aktarilan', 'sonrasiGun', 'izinBitis', 'iseDonus']),
    [42.0, 154.0, '2027-08-15', '2027-08-16']);
// Örnek 4: çoğul
$eq('dogumizni örnek 4', $k($di(['tahmini' => '2027-03-15', 'cogul' => '1']), ['izinBaslangic', 'izinBitis', 'toplamGun', 'yarimGun']),
    ['2027-01-04', '2027-07-04', 182.0, 90.0]);
// Örnek 5: analık ödeneği (rapor parası motoruyla aynı)
$eq('dogumizni örnek 5 tekil', $k($di(['tahmini' => '2027-03-15', 'pek' => '396.360', 'prim' => '360']), ['gunlukKazanc', 'gunlukOdenek', 'odenekGun', 'analikOdenegi']),
    [1101.0, 734.0, 168.0, 123312.0]);
$eq('dogumizni örnek 5 çoğul', $di(['tahmini' => '2027-03-15', 'cogul' => '1', 'pek' => '396360', 'prim' => '360'])['sonuc']['analikOdenegi'], 133588.0);
$rp = App\Tools\Raporparasi\RaporParasi::hesapla('analik', 250000.0, 200, 0, 0, 'ayakta', false, App\Tools\Raporparasi\RaporParasi::params());
$eq('dogumizni ödenek = rapor parası', $di(['tahmini' => '2027-03-15', 'pek' => '250000', 'prim' => '200'])['sonuc']['analikOdenegi'], $rp['toplam']);
// Örnek 6: yarım çalışma ödeneği
$eq('dogumizni örnek 6', $k($di(['tahmini' => '2027-03-15']), ['yarimOdenekGun', 'yarimOdenekBrut', 'yarimOdenekDamga', 'yarimOdenekNet']), [30.0, 33030.0, 250.7, 32779.3]);
// Uç durumlar
$eq('dogumizni geç doğum', $k($di(['tahmini' => '2027-03-15', 'gercek' => '2027-03-25']), ['kullanilanOncesi', 'uzayan', 'sonrasiGun', 'izinBitis']), [66.0, 10.0, 112.0, '2027-07-14']);
$eq('dogumizni izin öncesi doğum', $k($di(['tahmini' => '2027-03-15', 'gercek' => '2027-01-10']), ['izinBaslangic', 'aktarilan', 'izinBitis', 'toplamGun']), ['2027-01-10', 56.0, '2027-06-26', 168.0]);
$eq('dogumizni sıra/engelli', [$di(['tahmini' => '2027-03-15', 'sira' => '2'])['sonuc']['yarimGun'], $di(['tahmini' => '2027-03-15', 'sira' => '3', 'cogul' => '1'])['sonuc']['yarimGun'],
    $di(['tahmini' => '2027-03-15', 'engelli' => '1', 'cogul' => '1'])['sonuc']['yarimGun']], [120.0, 210.0, 360.0]);
$eq('dogumizni eski kural', [$di(['tahmini' => '2026-04-30'])['sonuc']['eskiKural'], $di(['tahmini' => '2026-05-01'])['sonuc']['eskiKural']], [1.0, 0.0]);
$eq('dogumizni prim şartı', $k($di(['tahmini' => '2027-03-15', 'pek' => '100000', 'prim' => '60']), ['odenekHakki', 'analikOdenegi']), [0.0, 0.0]);
$eq('dogumizni ücretsiz izin', $di(['tahmini' => '2027-08-31'])['sonuc']['ucretsizBitis'], '2028-06-20');
// Hatalar
$eq('dogumizni boş', $di([])['dolu'], false);
$eq('dogumizni geç başlama', $k($di(['tahmini' => '2027-03-15', 'baslama' => '2027-03-05']), ['x']), ['Doktor onayıyla en geç tahmini doğumdan 2 hafta önce izne çıkılır.']);
$eq('dogumizni erken başlama', $di(['tahmini' => '2027-03-15', 'baslama' => '2027-01-01'])['hataAlan'], ['baslama']);
$eq('dogumizni sapma', $di(['tahmini' => '2027-03-15', 'gercek' => '2026-03-01'])['hataAlan'], ['gercek']);
$eq('dogumizni prim günü', $di(['tahmini' => '2027-03-15', 'pek' => '1000', 'prim' => '0'])['hata'], 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.');
$eq('dogumizni pek', $di(['tahmini' => '2027-03-15', 'pek' => '0', 'prim' => '0'])['hata'], 'Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).');
$eq('dogumizni tarih', $di(['tahmini' => '2027-02-30'])['hataAlan'], ['tahmini']);
$eq('dogumizni biçim', $di(['tahmini' => '2027-03-15', 'pek' => 'x'])['hata'], 'Sayıları yalnızca rakamla girin (ondalık için virgül).');
