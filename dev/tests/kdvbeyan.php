<?php
declare(strict_types=1);

/**
 * KDV Beyannamesi Hesaplama (app/tools/kdvbeyan). Çözülmüş örnekler: docs/arastirma/yeni-araclar/kdv-beyannamesi-hesaplama.md §4
 * (KDVK md. 29 ve beyanname yapısı; kendi hesap).
 */

use App\Tools\Kdvbeyan\Calculator as Kb;

$kbM = static fn (float $a1, float $a10, float $a20): array => [['oran' => 1.0, 'matrah' => $a1], ['oran' => 10.0, 'matrah' => $a10], ['oran' => 20.0, 'matrah' => $a20]];
$kbH = static fn (array $m, array $t = [], array $tek = []): array => Kb::hesapla($m, $t, $tek, 12000.0);
$kbOz = static fn (array $r): array => [$r['hesaplanan'], $r['indirimler'], $r['odenecek'], $r['devredenSonraki']];

// Örnek 1: ödenecek 25.000
$eq('kdvbeyan ö1: ödenecek', $kbOz($kbH($kbM(0, 100000, 500000), [], ['devreden' => 15000.0, 'indirilecek' => 70000.0])), [110000.0, 85000.0, 25000.0, 0.0]);
// Örnek 2: devreden 15.000
$eq('kdvbeyan ö2: devreden', $kbOz($kbH($kbM(0, 0, 200000), [], ['devreden' => 25000.0, 'indirilecek' => 30000.0])), [40000.0, 55000.0, 0.0, 15000.0]);
// Örnek 3: kısmi tevkifatlı satış 4/10 — beyan 24.000, tevkif 16.000, ödenecek 14.000
$r = $kbH($kbM(0, 0, 50000), [['matrah' => 200000.0, 'oran' => 20.0, 'pay' => 4.0]], ['indirilecek' => 20000.0]);
$eq('kdvbeyan ö3: tevkifatlı', [$r['tevkifatSatirlari'][0]['beyan'], $r['tevkifEdilen'], $r['hesaplanan'], $r['odenecek'], $r['matrahToplami']], [24000.0, 16000.0, 34000.0, 14000.0, 250000.0]);
// Örnek 4: tevkifatlı alım (alıcı): D2 24.000 + D3 16.000, hesaplanan 50.000 → ödenecek 10.000
$eq('kdvbeyan ö4: alıcı', $kbOz($kbH($kbM(0, 0, 250000), [], ['indirilecek' => 24000.0, 'sorumlu' => 16000.0])), [50000.0, 40000.0, 10000.0, 0.0]);
// Örnek 5: satır bazında kuruş: 33,333 → 33,33; 0,01 → H1 = 33,34
$r = $kbH($kbM(0, 333.33, 0.05));
$eq('kdvbeyan ö5: kuruş', [$r['satirlar'][1]['kdv'], $r['satirlar'][2]['kdv'], $r['odenecek']], [33.33, 0.01, 33.34]);
// Örnek 6: tam tevkifat 10/10: beyan 0
$r = $kbH($kbM(0, 0, 0), [['matrah' => 100000.0, 'oran' => 20.0, 'pay' => 10.0]]);
$eq('kdvbeyan ö6: tam tevkifat', [$r['tevkifatSatirlari'][0]['beyan'], $r['odenecek'], $r['devredenSonraki'], $r['sinirAlti']], [0.0, 0.0, 0.0, 0]);
// Alt sınır: KDV dahil 10.800 ve 12.000 (eşit, aşmıyor) uyarı; 12.000,01 uyarı yok
$r = $kbH($kbM(0, 0, 0), [['matrah' => 9000.0, 'oran' => 20.0, 'pay' => 5.0], ['matrah' => 10000.0, 'oran' => 20.0, 'pay' => 5.0], ['matrah' => 10000.01, 'oran' => 20.0, 'pay' => 5.0]]);
$eq('kdvbeyan: alt sınır uyarısı', $r['sinirAlti'], 2);
// İlave KDV ve tüm indirim türleri
$r = $kbH($kbM(1000, 0, 0), [], ['ilave' => 500.0, 'ithalat' => 100.0, 'diger' => 50.5]);
$eq('kdvbeyan: ilave ve diğer indirimler', [$r['toplamKdv'], $r['indirimler'], $r['odenecek']], [510.0, 150.5, 359.5]);

// Form yolu
$kbQ = static fn (array $q): array => Kb::sorgu($q, [1.0, 10.0, 20.0], 12000.0);
$s = $kbQ(['m_20' => '500.000', 'm_10' => '100.000', 'devreden' => '15.000', 'indirilecek' => '70.000,00']);
$eq('kdvbeyan: form ödenecek', [$s['hata'], $s['sonuc']['odenecek']], [null, 25000.0]);
$s = $kbQ(['m_20' => '50.000', 'tm' => ['200.000', '', '', ''], 'to' => ['20', '20', '20', '20'], 'tp' => ['4', '5', '5', '5'], 'indirilecek' => '20000']);
$eq('kdvbeyan: form tevkifatlı satır', [$s['hata'], count($s['sonuc']['tevkifatSatirlari']), $s['sonuc']['odenecek']], [null, 1, 14000.0]);
$eq('kdvbeyan: boş form', $kbQ([])['dolu'], false);
$s = $kbQ(['m_20' => '-5']);
$eq('kdvbeyan: negatif matrah', [$s['hata'], $s['hataAlan']], ['Matrah tutarları 0 veya daha büyük olmalıdır (ör. 250.000,00).', ['matrah']]);
$s = $kbQ(['m_20' => 'abc']);
$eq('kdvbeyan: sayı olmayan matrah', $s['hataAlan'], ['matrah']);
$s = $kbQ(['tm' => ['1000'], 'to' => ['18'], 'tp' => ['5']]);
$eq('kdvbeyan: listede olmayan oran (%18)', [$s['hata'], $s['hataAlan']], ['Tevkifatlı satırda geçerli bir KDV oranı seçin.', ['to']]);
$s = $kbQ(['tm' => ['1000'], 'to' => ['20'], 'tp' => ['12']]);
$eq('kdvbeyan: tevkifat payı 12/10', [$s['hata'], $s['hataAlan']], ['Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.', ['tp']]);
$s = $kbQ(['m_20' => '0', 'indirilecek' => '0']);
$eq('kdvbeyan: hepsi sıfır', $s['hata'], 'En az bir tutar girin.');
$s = $kbQ(['m_20' => '1000', 'sorumlu' => '-1']);
$eq('kdvbeyan: negatif sorumlu', [$s['hata'], $s['hataAlan']], ['Sorumlu sıfatıyla ödenen KDV 0 veya daha büyük bir tutar olmalıdır.', ['sorumlu']]);
$eq('kdvbeyan: alan adı', [Kb::alanAdi(20.0), Kb::alanAdi(0.5)], ['m_20', 'm_0_5']);
