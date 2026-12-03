<?php
declare(strict_types=1);

/** İskonto testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Iskonto\Calculator as Isk;

// İçerikteki örnek: 10.000 TL, %10+%5+%2, %20 KDV
$r = Isk::hesap('zincir', 10000, Isk::oranlar('10+5+2'), null, 20);
$near('isk zincir adımlar', array_map(static fn ($a) => [$a['iskonto'], $a['kalan']], $r['adimlar']), [[1000, 9000], [450, 8550], [171, 8379]]);
$near('isk zincir sonuç', [$r['net'], $r['iskonto'], $r['etkin'], $r['kdv'], $r['kdvDahil']], [8379, 1621, 16.21, 1675.80, 10054.80]);
// Hedef: 10.000 → 8.000 = %20; %10+%5 uygulanmışken ek %6,43
$near('isk hedef', Isk::hesap('hedef', 10000, [], 8000)['gereken'], 20.0);
$r = Isk::hesap('hedef', 10000, Isk::oranlar('%10 + %5'), 8000);
$near('isk hedef ek', [$r['gereken'], $r['etkin'], $r['adimlar'][2]['iskonto']], [6.43, 20.0, 550.0], 0.005);
// Sıra bağımsızlığı ve SSS: %10+%5 = %14,5
$near('isk sıra', [Isk::hesap('zincir', 100, [10, 5])['net'], Isk::hesap('zincir', 100, [5, 10])['net']], [85.5, 85.5]);
// Kenar: ondalıklı oran, %0 ve %100 iskonto, hedef = liste
$eq('isk oran ayrıştırma', Isk::oranlar(' 10 + 2,5;1 / 0 '), [10.0, 2.5, 1.0, 0.0]);
$near('isk %100', [Isk::hesap('zincir', 500, [100])['net'], Isk::hesap('zincir', 500, [100])['etkin']], [0, 100]);
$near('isk hedef eşit', Isk::hesap('hedef', 500, [], 500)['gereken'], 0.0);
$eq('isk kdv yok', [Isk::hesap('zincir', 2400, [25])['kdv'], Isk::hesap('zincir', 2400, [25])['kdvDahil']], [0.0, 1800.0]);
// Hatalar
$eq('isk oran >100', $err(fn () => Isk::oranlar('10+120')), Isk::ORAN_HATA);
$eq('isk oran harf', $err(fn () => Isk::oranlar('10+a')), Isk::ORAN_HATA);
$eq('isk 11 oran', $err(fn () => Isk::oranlar('1+1+1+1+1+1+1+1+1+1+1')), 'En fazla 10 iskonto oranı girilebilir.');
$eq('isk hedef büyük', $err(fn () => Isk::hesap('hedef', 1000, [], 1200)), 'Hedef net fiyat liste fiyatından büyük olamaz.');
$eq('isk hedef sıfırlanmış', $err(fn () => Isk::hesap('hedef', 1000, [100], 10)), 'Uygulanmış iskontolar fiyatı sıfırlıyor; hedef fiyat için ek iskonto hesaplanamaz.');
$eq('isk oran yok', $err(fn () => Isk::hesap('zincir', 1000, [])), 'En az bir iskonto oranı girin (ör. 10 veya 10+5+2).');
$eq('isk kdv 18', $err(fn () => Isk::hesap('zincir', 1000, [10], null, 18)), 'KDV oranı %0, %1, %10 veya %20 olmalıdır.');
// JS kapalıyken sorgu
$r = Isk::sorgu(['mod' => 'zincir', 'liste' => '10.000', 'oranlar' => '10+5+2', 'kdv' => 'ekle', 'oran' => '20']);
$near('isk sorgu', [$r['sonuc']['net'], $r['sonuc']['kdvDahil']], [8379, 10054.80]);
$eq('isk sorgu hata', Isk::sorgu(['mod' => 'zincir', 'liste' => '1x', 'oranlar' => '10'])['hata'], 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
$eq('isk sorgu gizli hedef', Isk::sorgu(['mod' => 'zincir', 'liste' => '100', 'oranlar' => '10', 'hedef' => 'abc'])['hata'], null);
$eq('isk sorgu boş', [Isk::sorgu([])['dolu'], Isk::sorgu([])['sonuc']], [false, null]);
