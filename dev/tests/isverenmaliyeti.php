<?php
declare(strict_types=1);

/** İşveren maliyeti (App\Tools\Isverenmaliyeti\Maliyet, bordro motoru App\Tools\Maas\Bordro). $eq, $near, $err kullanılır. */

use App\Tools\Isverenmaliyeti\Maliyet;

// Doğrulanmış 2026 değerleriyle açıkça çalışır (yerel ayardan bağımsız).
$imp = ['asgari' => 33030.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0, 'tavan' => 297270.0,
    'damgaBinde' => 7.59, 'puanImalat' => 5.0, 'puanDiger' => 2.0] + Maliyet::params();
$im = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);

// Parametreler: meta.php varsayılanları
$near('im parametre puanları', [Maliyet::params()['puanImalat'], Maliyet::params()['puanDiger']], [5, 2]);

// İçerik örneği 1: asgari ücret, Ocak, imalat dışı / imalat / teşviksiz
$r = Maliyet::hesapla('brut', 33030, 1, null, 'diger', $imp);
$near('im asgari kesintiler', $im($r, ['sgk', 'issizlik', 'gv', 'damga', 'net']), [4624.2, 330.3, 0, 0, 28075.5]);
$near('im asgari işveren', $im($r, ['sgkIsverenTesviksiz', 'tesvik', 'sgkIsveren', 'issizlikIsveren', 'maliyet']), [7184.03, 660.6, 6523.43, 660.6, 40214.03]);
$near('im asgari imalat/teşviksiz', [Maliyet::hesapla('brut', 33030, 1, null, 'imalat', $imp)['tesvik'], Maliyet::hesapla('brut', 33030, 1, null, 'imalat', $imp)['maliyet'],
    Maliyet::hesapla('brut', 33030, 1, null, 'yok', $imp)['maliyet']], [1651.5, 39223.13, 40874.63]);

// İçerik örneği 2: 50.000 TL brüt, Ocak
$r = Maliyet::hesapla('brut', 50000, 1, null, 'diger', $imp);
$near('im 50k bordro', $im($r, ['sgk', 'issizlik', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net']),
    [7000, 500, 42500, 6375, 4211.33, 2163.67, 379.5, 250.7, 128.8, 40207.53]);
$near('im 50k imalat dışı', $im($r, ['sgkIsverenTesviksiz', 'tesvik', 'sgkIsveren', 'issizlikIsveren', 'maliyet']), [10875, 1000, 9875, 1000, 60875]);
$ri = Maliyet::hesapla('brut', 50000, 1, null, 'imalat', $imp);
$ry = Maliyet::hesapla('brut', 50000, 1, null, 'yok', $imp);
$near('im 50k imalat / teşviksiz', [$ri['tesvik'], $ri['sgkIsveren'], $ri['maliyet'], $ry['tesvik'], $ry['maliyet']], [2500, 8375, 59375, 0, 61875]);
$near('im imalat-imalat dışı farkı 3 puan', $r['maliyet'] - $ri['maliyet'], 1500);
$eq('im teşvik net ücreti değiştirmez', [$ri['net'], $ry['net']], [$r['net'], $r['net']]);

// Ay seçimi: Eylül, önceki aylar aynı ücret → kümülatif 340.000; maliyet değişmez
$r9 = Maliyet::hesapla('brut', 50000, 9, null, 'diger', $imp);
$near('im 50k eylül', $im($r9, ['oncekiKumulatif', 'hesGv', 'gvIstisna', 'gv', 'net', 'maliyet']), [340000, 8500, 5615.1, 2884.9, 39486.3, 60875]);
// Gelişmiş alan: kümülatif elle verilirse aynı sonuç
$eq('im kümülatif elle = varsayım', Maliyet::hesapla('brut', 50000, 9, 340000.0, 'diger', $imp)['net'], $r9['net']);

// Netten: 40.000 TL net, Ocak → 49.709,72 brüt, 60.521,58 maliyet
$rn = Maliyet::hesapla('net', 40000, 1, null, 'diger', $imp);
$near('im netten', $im($rn, ['brut', 'net', 'tesvik', 'maliyet']), [49709.72, 40000, 994.19, 60521.58]);
$near('im netten kümülatifli', Maliyet::hesapla('net', 39486.3, 9, 340000.0, 'diger', $imp)['brut'], 50000);

// Tavan: 350.000 TL brüt — primler 297.270 üzerinden, aşım 52.730
$rt = Maliyet::hesapla('brut', 350000, 1, null, 'diger', $imp);
$near('im tavan', $im($rt, ['sgkMatrah', 'sgk', 'sgkIsverenTesviksiz', 'tesvik', 'issizlikIsveren', 'maliyet', 'tavanAsimi']), [297270, 41617.8, 64656.23, 5945.4, 5945.4, 414656.23, 52730]);
$eq('im tavan uyarı metni', str_contains(Maliyet::tavanUyari(52730, $imp), '297.270,00 TL') && str_contains(Maliyet::tavanUyari(52730, $imp), 'Aşan 52.730,00 TL'), true);
$eq('im tavan altında uyarı yok', [$r['tavanAsimi'], $r['tabanAlti']], [0.0, false]);
// Taban: asgari ücret altı (kısmi ay) işaretlenir
$eq('im taban altı', Maliyet::hesapla('brut', 20000, 1, null, 'diger', $imp)['tabanAlti'], true);

// Form ve hatalar
$near('im form', Maliyet::formdan(['tip' => 'brut', 'tutar' => '50.000,00', 'ay' => '1', 'kum' => '', 'isyeri' => 'imalat'], $imp)['maliyet'], 59375);
$eq('im hata boş', $err(fn () => Maliyet::formdan(['tip' => 'brut', 'tutar' => ''], $imp)), 'Brüt ücreti girin (0\'dan büyük olmalı).');
$eq('im hata metin', $err(fn () => Maliyet::formdan(['tip' => 'net', 'tutar' => 'abc'], $imp)), 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
$eq('im hata ay', $err(fn () => Maliyet::formdan(['tutar' => '1000', 'ay' => '13'], $imp)), 'Ayı Ocak ile Aralık arasından seçin.');
$eq('im hata işyeri', $err(fn () => Maliyet::formdan(['tutar' => '1000', 'isyeri' => 'x'], $imp)), 'İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
$eq('im hata sıfır net', $err(fn () => Maliyet::hesapla('net', 0, 1, 0.0, 'diger', $imp)), 'Net ücreti girin (0\'dan büyük olmalı).');
$eq('im hata negatif kümülatif', $err(fn () => Maliyet::formdan(['tutar' => '1000', 'kum' => '-5'], $imp)), 'Önceki ayların kümülatif matrahı 0 ile 10.000.000.000 TL arasında olmalıdır.');
