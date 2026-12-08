<?php
declare(strict_types=1);

/** SGK primi (App\Tools\Sgkprimi\Prim). $eq, $near, $err kullanılır. */

use App\Tools\Sgkprimi\Prim;

// Doğrulanmış 2026 değerleriyle açıkça çalışır (yerel ayardan bağımsız).
$spp = ['asgari' => 33030.0, 'katsayi' => 9.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0,
    'myoIsci' => 9.0, 'myoIsveren' => 12.0, 'gssIsveren' => 7.5, 'puanImalat' => 5.0, 'puanDiger' => 2.0] + Prim::params();
$kal = static fn (array $r): array => array_map(static fn ($k) => [$k['isci'], $k['isveren']], $r['kalemler']);
$sp = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);

$near('sp parametreler', array_map(fn ($k) => Prim::params()[$k], ['myoIsci', 'myoIsveren', 'gssIsveren', 'puanImalat', 'puanDiger']), [9, 12, 7.5, 5, 2]);

// İçerik örneği: asgari ücret, 30 gün, imalat dışı
$r = Prim::hesapla(33030, 30, 'diger', $spp);
$near('sp asgari kalemler', $kal($r), [[2972.7, 3963.6], [1651.5, 2477.25], [0, 743.18], [330.3, 660.6]]);
$near('sp asgari toplamlar', $sp($r, ['pek', 'gunluk', 'isci', 'isverenOnce', 'tesvik', 'isveren', 'toplam']), [33030, 1101, 4954.5, 7844.63, 660.6, 7184.03, 12138.53]);
$near('sp oranlar kalandan', array_map(fn ($k) => [$k['oranIsci'], $k['oranIsveren']], $r['kalemler']), [[9, 12], [5, 7.5], [0, 2.25], [1, 2]]);

// İçerik örneği: 50.000 TL, 30 gün, imalat dışı / imalat / teşviksiz
$r = Prim::hesapla(50000, 30, 'diger', $spp);
$near('sp 50k kalemler', $kal($r), [[4500, 6000], [2500, 3750], [0, 1125], [500, 1000]]);
$near('sp 50k imalat dışı', $sp($r, ['isci', 'isverenOnce', 'tesvik', 'isveren', 'toplam']), [7500, 11875, 1000, 10875, 18375]);
$ri = Prim::hesapla(50000, 30, 'imalat', $spp);
$near('sp 50k imalat / teşviksiz', [$ri['tesvik'], $ri['isveren'], $ri['toplam'], Prim::hesapla(50000, 30, 'yok', $spp)['toplam']], [2500, 9375, 16875, 19375]);
$near('sp imalat farkı', $r['isveren'] - $ri['isveren'], 1500);

// Eksik gün + taban: 20 gün, 20.000 TL → PEK 22.020
$r = Prim::hesapla(20000, 20, 'diger', $spp);
$eq('sp taban uyarısı', $r['tabanAlti'], true);
$near('sp 20 gün taban', $sp($r, ['taban', 'tavan', 'pek', 'isci', 'isveren']), [22020, 198180, 22020, 3303, 4789.35]);
$near('sp 15 gün sınırlar', $sp(Prim::hesapla(10000, 15, 'diger', $spp), ['taban', 'tavan', 'pek']), [16515, 148635, 16515]);
// Tavan: 30 gün 400.000 → PEK 297.270; 10 gün 200.000 → PEK 99.090, aşım 100.910
$r = Prim::hesapla(400000, 30, 'diger', $spp);
$near('sp tavan 30 gün', $sp($r, ['pek', 'isci', 'isverenOnce', 'tavanAsimi']), [297270, 44590.5, 70601.63, 102730]);
$near('sp tavan 10 gün', $sp(Prim::hesapla(200000, 10, 'imalat', $spp), ['tavan', 'pek', 'tavanAsimi', 'tesvik']), [99090, 99090, 100910, 4954.5]);
$r = Prim::hesapla(50000, 30, 'diger', $spp);
$eq('sp sınır içinde uyarı yok', [$r['tabanAlti'], $r['tavanAsimi']], [false, 0.0]);
// Kalemlerin toplamı toplam satırına kuruşu kuruşuna eşit (kalan yöntemi)
$r = Prim::hesapla(33333.33, 29, 'diger', $spp);
$near('sp kalem toplamı = toplam', [array_sum(array_column($r['kalemler'], 'isci')), array_sum(array_column($r['kalemler'], 'isveren'))], [$r['isci'], $r['isverenOnce']]);

// Form ve hatalar
$near('sp form', Prim::formdan(['brut' => '50.000,00', 'gun' => '30', 'isyeri' => 'imalat'], $spp)['toplam'], 16875);
$eq('sp hata boş', $err(fn () => Prim::formdan(['brut' => ''], $spp)), 'Aylık brüt ücreti girin (0\'dan büyük olmalı).');
$eq('sp hata metin', $err(fn () => Prim::formdan(['brut' => '12a'], $spp)), 'Brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
$eq('sp hata 31 gün', $err(fn () => Prim::formdan(['brut' => '1000', 'gun' => '31'], $spp)), 'Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
$eq('sp hata 0 gün', $err(fn () => Prim::hesapla(1000, 0, 'diger', $spp)), 'Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
$eq('sp hata işyeri', $err(fn () => Prim::hesapla(1000, 30, 'kamu', $spp)), 'İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
$eq('sp hata tutarsız parametre', $err(fn () => Prim::hesapla(1000, 30, 'diger', ['myoIsci' => 20.0] + $spp)), 'SGK prim oranları eksik ya da birbiriyle uyumsuz; prim hesaplanamadı. Sorunu Hata bildirin bağlantısından iletin.');
