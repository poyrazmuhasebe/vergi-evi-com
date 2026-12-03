<?php
declare(strict_types=1);

/**
 * Zam ve İndirim (app/tools/zam): içerik örnekleri, kenar durumlar, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Zam\Calculator as Zm;

// İçerik tablosu
$r = Zm::uygula(45000.0, [10.0, 5.0, null, null, null], 'zam');
$near('zam ardışık maaş', [$r['son'], $r['toplamOran'], $r['fark'], count($r['rows']), $r['rows'][0]['sonra']], [51975, 15.5, 6975, 2, 49500]);
$near('zam iki kez 12,5', [Zm::uygula(38000.0, [12.5, 12.5], 'zam')['son'], Zm::uygula(38000.0, [12.5, 12.5], 'zam')['toplamOran']], [48093.75, 26.5625]);
$r = Zm::uygula(2000.0, [20.0, 10.0], 'indirim');
$near('zam ardışık indirim', [$r['son'], $r['toplamOran'], $r['fark']], [1440, -28, -560]);
$near('zam oran bul', Zm::oran(1250.0, 1400.0)['oran'], 12);
$near('zam eski fiyat', Zm::eski(1380.0, 15.0, 'zam')['eski'], 1200);
$near('zam indirimli eski fiyat', Zm::eski(1440.0, 28.0, 'indirim')['eski'], 2000);
// Simetri: 100 → %50 zam 150 → %50 indirim 75; geri dönüş indirimi %33,33
$near('zam simetri', [Zm::uygula(150.0, [50.0], 'indirim')['son'], -Zm::oran(150.0, 100.0)['oran']], [75, 33.3333], 0.0001);

// Kenar: boş ara oran atlanır; %0 zam; %100 indirim → 0; fiyat düşüşü negatif oran
$r = Zm::uygula(1000.0, [null, 10.0, null, 10.0, null], 'zam');
$near('zam boş ara oran', [$r['son'], count($r['rows']), $r['rows'][1]['no']], [1210, 2, 2]);
$near('zam sıfır', Zm::uygula(1000.0, [0.0], 'zam')['son'], 1000);
$near('zam %100 indirim', Zm::uygula(1000.0, [100.0], 'indirim')['son'], 0);
$near('zam fiyat düştü', [Zm::oran(1000.0, 800.0)['oran'], Zm::oran(1000.0, 0.0)['oran']], [-20, -100]);

// Hatalar
$zmE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('zam tutar hatası', $zmE(fn () => Zm::uygula(0.0, [10.0], 'zam')), "Tutarı girin (0'dan büyük, ondalık için virgül: 12.500,00).");
$eq('zam indirim > 100', $zmE(fn () => Zm::uygula(100.0, [10.0, 120.0], 'indirim')), '2. indirim oranı 0 ile 100 arasında olmalıdır.');
$eq('zam oran yok', $zmE(fn () => Zm::uygula(100.0, [null, null], 'zam')), 'En az bir zam oranı girin.');
$eq('zam eski %100 indirim', $zmE(fn () => Zm::eski(100.0, 100.0, 'indirim')), 'İndirim oranı 0 ile 100 arasında olmalıdır (%100 hariç).');
// Form çözümleme
$q = Zm::sorgu(['mod' => 'zam', 'tutar' => '45.000,00', 'o1' => '10', 'o2' => '5']);
$near('zam sorgu', $q['sonuc']['son'], 51975);
$eq('zam sorgu hata alanı', Zm::sorgu(['mod' => 'zam', 'tutar' => '100', 'o1' => '5', 'o3' => 'abc'])['hataAlan'], ['o3']);
$eq('zam parametresiz açılış', [Zm::sorgu([])['hata'], Zm::sorgu([])['dolu']], [null, false]);
$eq('zam NaN oran mesajı', $zmE(fn () => Zm::uygula(100.0, [5.0, null, NAN], 'zam')), '3. zam oranını sayı olarak girin (ör. 7,25).');
