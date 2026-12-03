<?php
declare(strict_types=1);

/** Kâr marjı testleri — dev/test-araclar.php içinden yüklenir ($eq, $err kullanılır). */

use App\Tools\Karmarji\Calculator as Km;

$r2 = static fn (array $r, array $keys): array => array_map(static fn ($k) => $r[$k] === null ? null : round($r[$k], 2), $keys);

// İçerikteki örnek: 800 → 1.000 TL (KDV hariç), %20 KDV
$r = Km::hesap('fiyat', 800, 1000, null, false, 20);
$eq('km fiyat', $r2($r, ['kar', 'marj', 'markup', 'satisKdvli', 'satisKdv']), [200.0, 20.0, 25.0, 1200.0, 200.0]);
// Hedef %30 marj → 1.142,86; %30 markup → 1.040 ve marj %23,08
$eq('km marj→satış', round(Km::hesap('marj', 800, null, 30)['satis'], 2), 1142.86);
$r = Km::hesap('markup', 800, null, 30);
$eq('km markup→satış', $r2($r, ['satis', 'marj']), [1040.0, 23.08]);
// KDV dahil girdi: 960 / 1.200 → 800 / 1.000
$r = Km::hesap('fiyat', 960, 1200, null, true, 20);
$eq('km kdv dahil', $r2($r, ['maliyet', 'satis', 'marj', 'markup', 'satisKdvli']), [800.0, 1000.0, 20.0, 25.0, 1200.0]);
// Satış + marj → azami maliyet
$eq('km maliyet', round(Km::hesap('maliyet', null, 1000, 20)['maliyet'], 2), 800.0);
// Kenar: zararlı satış (eksi marj), %0 marj, %100 markup = %50 marj
$eq('km zarar', $r2(Km::hesap('fiyat', 1000, 800, null), ['kar', 'marj', 'markup']), [-200.0, -25.0, -20.0]);
$eq('km %0 marj', round(Km::hesap('marj', 500, null, 0)['satis'], 2), 500.0);
$eq('km markup 100', round(Km::hesap('markup', 500, null, 100)['marj'], 2), 50.0);
// Hatalar
$eq('km marj 100', $err(fn () => Km::hesap('marj', 800, null, 100)), 'Kâr marjı %100\'ün altında olmalıdır; satış fiyatının tamamı kâr olamaz.');
$eq('km maliyet yok', $err(fn () => Km::hesap('fiyat', null, 1000, null)), 'Maliyeti girin (0\'dan büyük olmalı).');
$eq('km kdv oranı', $err(fn () => Km::hesap('fiyat', 1, 2, null, false, 18)), 'KDV oranı %0, %1, %10 veya %20 olmalıdır.');

// KDV oranları: indirimli oranlar + ortak parametre kdv_genel (Tax); varsayılan oran genel orandır
$eq('km oranlar', Km::kdvOranlari(), [0, 1, 10, (int) App\Core\Tax::float('kdv_genel')]);
$eq('km genel oran varsayılan', Km::hesap('fiyat', 800, 1000, null)['kdvOrani'], Km::genelOran());
// JS kapalıyken sorgu okuma (Calculator::sorgu)
$r = Km::sorgu(['mod' => 'fiyat', 'maliyet' => '800', 'satis' => '1.000', 'kdv' => 'haric', 'oran' => '20']);
$eq('km sorgu fiyat', [$r['hata'], round($r['sonuc']['marj'], 2), $r['dolu']], [null, 20.0, true]);
$eq('km sorgu oran 18', Km::sorgu(['mod' => 'fiyat', 'maliyet' => '800', 'satis' => '1000', 'oran' => '18'])['hata'], 'KDV oranı %0, %1, %10 veya %20 olmalıdır.');
$eq('km sorgu oran harf', Km::sorgu(['mod' => 'fiyat', 'maliyet' => '800', 'satis' => '1000', 'oran' => 'abc'])['hata'], 'KDV oranı %0, %1, %10 veya %20 olmalıdır.');
$eq('km sorgu mod geçersiz', Km::sorgu(['mod' => 'xx', 'maliyet' => '800', 'satis' => '1000'])['hata'], 'Hesaplama türünü seçin.');
$eq('km sorgu sayı geçersiz', Km::sorgu(['mod' => 'fiyat', 'maliyet' => '8a', 'satis' => '1000'])['hata'], 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
// Gizli alanlar hesaba girmez: 'marj' modunda satış alanı yok sayılır
$eq('km sorgu gizli alan', round(Km::sorgu(['mod' => 'marj', 'maliyet' => '800', 'satis' => 'abc', 'yuzde' => '30'])['sonuc']['satis'], 2), 1142.86);
$eq('km sorgu boş', [Km::sorgu([])['dolu'], Km::sorgu([])['in']['oran']], [false, Km::genelOran()]);
