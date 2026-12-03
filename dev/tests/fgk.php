<?php
declare(strict_types=1);

/** Finansman gider kısıtlaması testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). */

use App\Tools\Fgk\Calculator as Fgk;

// İçerikteki örnek: YK 85.000.000, ÖK 34.000.000, gider 12.600.000 (1.600.000 yatırım maliyetinde)
$r = Fgk::hesapla(85000000, 34000000, 12600000, 1600000, 10);
$near('fgk örnek', [$r['asan'], $r['asimOrani'], $r['netGider'], $r['konu'], $r['kkeg']], [51000000, 0.6, 11000000, 6600000, 660000]);
$eq('fgk örnek durum', [$r['kisitYok'], $r['kapsamDisi']], [false, false]);
// Form yolu (POST metinleri)
$fo = Fgk::form(['yabanci' => '85.000.000,00', 'ozkaynak' => '34.000.000', 'gider' => '12.600.000,00', 'yatirim' => '1.600.000'], 10);
$near('fgk form', $fo['sonuc']['kkeg'], 660000);

// Kenar: negatif öz kaynak → yabancı kaynağın tamamı aşan kısım
$n = Fgk::form(['yabanci' => '20.000.000', 'ozkaynak' => '-2.000.000', 'gider' => '3.000.000'], 10);
$near('fgk negatif öz kaynak', [$n['sonuc']['asimOrani'], $n['sonuc']['kkeg']], [1, 300000]);
// Kenar: öz kaynak ≥ yabancı kaynak → kısıtlama yok
$y = Fgk::hesapla(10000000, 12000000, 900000, 0, 10);
$eq('fgk aşım yok', [$y['kisitYok'], $y['kkeg']], [true, 0.0]);
// Kenar: kredi/finans kuruluşu kapsam dışı
$k = Fgk::form(['yabanci' => '100', 'ozkaynak' => '10', 'gider' => '50', 'kapsam' => 'finans'], 10);
$eq('fgk kapsam dışı', [$k['sonuc']['kapsamDisi'], $k['sonuc']['kkeg']], [true, 0.0]);
// Oran parametresi okunuyor
$eq('fgk oran parametresi', Fgk::oran(), 10.0);

// Hatalar
$eq('fgk hata yatırım', $err(fn () => Fgk::hesapla(100, 10, 50, 60, 10)), 'Yatırım maliyetine eklenen tutar 0 ile finansman giderleri arasında olmalıdır.');
$eq('fgk hata eksik', Fgk::form(['yabanci' => '100', 'gider' => '50'], 10)['hata'], 'Yabancı kaynak, öz kaynak ve finansman gideri tutarlarını girin.');
$eq('fgk hata biçim', Fgk::form(['yabanci' => '1x', 'ozkaynak' => '1', 'gider' => '1'], 10)['hataAlan'], ['yabanci']);
