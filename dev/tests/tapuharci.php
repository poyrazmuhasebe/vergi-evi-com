<?php
declare(strict_types=1);

/**
 * Tapu Harcı (app/tools/tapuharci): içerik örnekleri, matrah kenarları, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Tapuharci\Calculator as Th;

$thP = Th::VARSAYILAN;
$thV = static fn (array $r): array => [$r['matrah'], $r['alici'], $r['satici'], $r['harc'], $r['doner'], $r['aliciToplam'], $r['toplam']];
// İçerik örneği: 3.000.000 TL, EVD 2.400.000, katsayı 1,50 → 60.000 + 60.000 + 3.340,50 = 123.340,50
$r = Th::hesapla(3000000.0, 2400000.0, 1.5, $thP);
$near('tapuharci örnek', $thV($r), [3000000, 60000, 60000, 120000, 3340.50, 63340.50, 123340.50]);
$eq('tapuharci bedel esas', $r['evdEsas'], false);
// Düşük beyan: 1.500.000 bedel, EVD 1.800.000 → matrah EVD, her taraf 36.000
$r = Th::hesapla(1500000.0, 1800000.0, null, $thP);
$near('tapuharci EVD esas', [$r['matrah'], $r['alici'], $r['harc'], $r['toplam']], [1800000, 36000, 72000, 72000]);
$eq('tapuharci EVD uyarısı ve döner yok', [$r['evdEsas'], $r['doner']], [true, null]);

// Kenar: EVD bedele eşit (bedel esas), EVD boş; kuruşlu bedel yuvarlama
$eq('tapuharci EVD eşit', Th::hesapla(1000000.0, 1000000.0, null, $thP)['evdEsas'], false);
$near('tapuharci kuruş', Th::hesapla(1234567.89, null, 1.0, $thP)['alici'], 24691.36);
$near('tapuharci katsayı 1', Th::hesapla(100000.0, null, 1.0, $thP)['doner'], 2227);
// Parametre okuma
$eq('tapuharci parametre', Th::parametreler(static fn (string $k, string $d): string => ['tapuharci_binde' => '20', 'tapuharci_doner_gosterge' => 'abc'][$k] ?? $d), $thP);

// Hatalar
$thE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('tapuharci bedel hatası', $thE(fn () => Th::hesapla(0.0, null, null, $thP)), "Satış bedelini girin (0'dan büyük, ondalık için virgül: 3.000.000,00).");
$eq('tapuharci katsayı hatası', $thE(fn () => Th::hesapla(1000.0, null, 6.0, $thP)), "Yöresel katsayı 0'dan büyük ve en fazla 5 olmalıdır (boş bırakılabilir).");
// Form çözümleme
$q = Th::sorgu(['bedel' => '3.000.000,00', 'evd' => '2.400.000', 'katsayi' => '1,5'], $thP);
$near('tapuharci sorgu', $q['sonuc']['toplam'], 123340.50);
$eq('tapuharci sorgu hata alanı', Th::sorgu(['bedel' => '1000', 'evd' => 'x'], $thP)['hataAlan'], ['evd']);
$eq('tapuharci parametresiz açılış', [Th::sorgu([], $thP)['hata'], Th::sorgu([], $thP)['dolu']], [null, false]);
// Parametre biçimi: "2.227" binlik ayırıcı (2227), "2227.50" ondalık, "20" binde
$eq('tapuharci parametre biçimi', Th::parametreler(static fn (string $k, string $d): string => ['tapuharci_binde' => '20', 'tapuharci_doner_gosterge' => '2.227'][$k] ?? $d), ['binde' => 20.0, 'gosterge' => 2227.0]);
$eq('tapuharci parametre ondalık', Th::parametreler(static fn (string $k, string $d): string => ['tapuharci_doner_gosterge' => '2227.50'][$k] ?? $d)['gosterge'], 2227.5);
