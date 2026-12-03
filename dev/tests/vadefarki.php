<?php
declare(strict_types=1);

/** Vade farkı testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Vadefarki\Calculator as Vf;

// İçerikteki örnek 1: 100.000 TL, aylık %4, 45 gün, %20 KDV
$r = Vf::hesap(100000, 4, 'aylik', 45, 'ekle', 20);
$near('vf aylık', [$r['vf'], $r['donemOrani'], $r['kdv'], $r['fatura'], $r['toplam']], [6000, 6, 1200, 7200, 107200]);
// Örnek 2: 250.000 TL, yıllık %48, 31.10.2026 → 15.12.2026 (45 gün)
$eq('vf gün', Vf::gunFarki('2026-10-31', '2026-12-15'), 45);
$r = Vf::hesap(250000, 48, 'yillik', 45, 'ekle', 20);
$near('vf yıllık', [$r['vf'], $r['kdv'], $r['fatura']], [14794.52, 2958.90, 17753.42]);
// Örnek 3: KDV dahil kabul
$r = Vf::hesap(100000, 4, 'aylik', 45, 'dahil', 20);
$near('vf kdv dahil', [$r['matrah'], $r['kdv'], $r['fatura']], [5000, 1000, 6000]);
// Kenar: artık yıl, 1 gün, eski %18 oranı, %0
$eq('vf artık yıl', Vf::gunFarki('2028-02-28', '2028-03-01'), 2);
$near('vf 1 gün', Vf::hesap(3650, 10, 'yillik', 1, 'ekle', 0)['fatura'], 1.0);
$near('vf %18', Vf::hesap(1000, 3, 'aylik', 30, 'ekle', 18)['kdv'], 5.4);
// Hatalar
$eq('vf erken ödeme', $err(fn () => Vf::gunFarki('2026-12-15', '2026-12-15')), 'Ödeme tarihi vade tarihinden sonra olmalıdır; erken ödemede vade farkı doğmaz.');
$eq('vf tarih geçersiz', $err(fn () => Vf::gunFarki('2026-02-30', '2026-03-10')), 'Vade tarihini seçin.');
$eq('vf oran 0', $err(fn () => Vf::hesap(1000, 0, 'aylik', 30)), 'Vade farkı oranını girin (0\'dan büyük, en fazla %1.000).');
$eq('vf gün yok', $err(fn () => Vf::hesap(1000, 2, 'aylik', null)), 'Gün sayısını 1 ile 36.500 arasında tam sayı olarak girin.');
$eq('vf kdv 5', $err(fn () => Vf::hesap(1000, 2, 'aylik', 10, 'ekle', 5)), 'KDV oranı %0, %1, %8, %10, %18 veya %20 olmalıdır.');
// Sorgu (JS kapalı)
$r = Vf::sorgu(['tutar' => '250.000', 'oran' => '48', 'tip' => 'yillik', 'sure' => 'tarih', 'vade' => '2026-10-31', 'odeme' => '2026-12-15', 'kdv' => 'ekle', 'kdvoran' => '20']);
$near('vf sorgu tarih', [$r['sonuc']['gun'], $r['sonuc']['fatura']], [45, 17753.42]);
$eq('vf sorgu gün ondalık', Vf::sorgu(['tutar' => '1000', 'oran' => '2', 'sure' => 'gun', 'gun' => '4,5'])['hata'], 'Gün sayısını 1 ile 36.500 arasında tam sayı olarak girin.');
$eq('vf sorgu gizli tarih', Vf::sorgu(['tutar' => '1000', 'oran' => '2', 'sure' => 'gun', 'gun' => '30', 'vade' => 'x'])['hata'], null);
$eq('vf sorgu tip geçersiz', Vf::sorgu(['tutar' => '1000', 'oran' => '2', 'tip' => 'x', 'gun' => '30'])['hata'], 'Oranın aylık mı yıllık mı olduğunu seçin.');
$eq('vf sorgu boş', Vf::sorgu([])['dolu'], false);
