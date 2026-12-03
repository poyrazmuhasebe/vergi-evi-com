<?php
declare(strict_types=1);

/** KDV tevkifatı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err kullanılır). */

use App\Tools\Kdvtevkifat\Calculator as Tev;

$pick = static fn (array $r): array => [$r['matrah'], $r['kdv'], $r['tevkifat'], $r['saticiKdv'], $r['toplam'], $r['odenecek']];

// İçerikteki örnek: temizlik (612, 9/10), 50.000 TL + %20
$kod = Tev::kodlar()['612'];
$eq('kdvtev kod 612 oranı', $kod['oran'], 9);
$eq('kdvtev içerik örneği', $pick(Tev::hesapla(50000, false, 20, $kod['oran'], 12000, true)), [50000.0, 10000.0, 9000.0, 1000.0, 60000.0, 51000.0]);
// KDV dahil giriş aynı sonucu verir
$eq('kdvtev dahil giriş', $pick(Tev::hesapla(60000, true, 20, 9, 12000, true)), [50000.0, 10000.0, 9000.0, 1000.0, 60000.0, 51000.0]);
// İçerikteki 2. örnek: yük taşımacılığı (624, 2/10) 8.000 + %20 = 9.600 ≤ 12.000 → tevkifat yok
$r = Tev::hesapla(8000, false, 20, Tev::kodlar()['624']['oran'], 12000, true);
$eq('kdvtev alt sınır altı', [$r['sinirAlti'], $r['tevkifat'], $r['odenecek']], [true, 0.0, 9600.0]);
// Alt sınır kontrolü kapalıysa 2/10 uygulanır: 1.600 × 2/10 = 320
$eq('kdvtev sınır kapalı', Tev::hesapla(8000, false, 20, 2, 12000, false)['tevkifat'], 320.0);
// Tam tevkifatta (10/10) alt sınır aranmaz
$r = Tev::hesapla(1000, false, 20, 10, 12000, true);
$eq('kdvtev tam tevkifat', [$r['sinirAlti'], $r['tevkifat'], $r['saticiKdv'], $r['odenecek']], [false, 200.0, 0.0, 1000.0]);
// Sınır tam eşitse ("aşmıyorsa") tevkifat yok; 1 kuruş fazlasında uygulanır
$eq('kdvtev sınıra eşit', Tev::hesapla(12000, true, 20, 9, 12000, true)['sinirAlti'], true);
$eq('kdvtev sınırı aşan', Tev::hesapla(12000.01, true, 20, 9, 12000, true)['sinirAlti'], false);
// Kuruş yuvarlama: 1.234,57 dahil %10, 7/10 → matrah 1.122,34, KDV 112,23, tevkifat 78,56
$r = Tev::hesapla(1234.57, true, 10, 7);
$eq('kdvtev kuruş', [$r['matrah'], $r['kdv'], $r['tevkifat'], $r['toplam'], $r['odenecek']], [1122.34, 112.23, 78.56, 1234.57, 1156.01]);
// Hatalar
$eq('kdvtev sıfır tutar', $err(fn () => Tev::hesapla(0, false, 20, 9)), 'Tutarı girin (0\'dan büyük olmalı).');
$eq('kdvtev oran', $err(fn () => Tev::hesapla(100, false, 18, 9)), 'KDV oranı %1, %10 veya %20 olmalıdır.');
$eq('kdvtev pay', $err(fn () => Tev::hesapla(100, false, 20, 11)), 'Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.');
// 8xx "Tam Tevkifat" kodları isteğe bağlı tam tevkifattır (KDVGUT I/C-2.1.2.5): hepsi 10/10, alt sınır uygulanmaz.
// 2.1.2.5'in hariç tuttuğu I/C-2.1.3.2.13 (616) ve I/C-2.1.3.3.7 (626) işlemlerinin 8xx karşılığı yoktur.
$sekizler = array_filter(Tev::kodlar(), static fn ($k) => str_starts_with((string) $k, '8'), ARRAY_FILTER_USE_KEY);
$eq('kdvtev 8xx hepsi 10/10', array_unique(array_column($sekizler, 'oran')), [10]);
$eq('kdvtev 8xx sayısı (616 ve 626 hariç)', count($sekizler), 25);
$r = Tev::hesapla(5000, false, 20, Tev::kodlar()['812']['oran'], 12000, true);
$eq('kdvtev 812 sınır altı tam tevkifat', [$r['sinirAlti'], $r['tevkifat'], $r['odenecek']], [false, 1000.0, 5000.0]);
// URL'den gelen geçersiz oran/pay (tool.php artık 0'a çevirip Calculator'a iletir) Türkçe hata verir, varsayılana dönmez
$eq('kdvtev oran 0', $err(fn () => Tev::hesapla(100, false, 0, 9)), 'KDV oranı %1, %10 veya %20 olmalıdır.');
$eq('kdvtev pay 0', $err(fn () => Tev::hesapla(100, false, 20, 0)), 'Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.');
