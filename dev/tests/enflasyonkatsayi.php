<?php
declare(strict_types=1);

/** Enflasyon düzeltmesi katsayısı testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Core\Yiufe;
use App\Tools\Enflasyonkatsayi\Calculator as Ek;

$ekT = Yiufe::parse(Yiufe::defaultJson());
$ekF = static fn (array $q): array => Ek::form($q + ['bilanco' => '2024-12'], $ekT);

// İçerikteki örnek: 31.12.2024 bilançosu (Aralık 2024 = 3.746,52)
$r = $ekF(['ad1' => 'Makine', 'tutar1' => '1.000.000', 'ay1' => '2024-03', 'ad2' => 'Arsa', 'tutar2' => '2.000.000', 'ay2' => '2023-12', 'ad3' => 'Ticari mal', 'tutar3' => '300.000', 'ay3' => '2024-06']);
$s = $r['sonuc']['satirlar'] ?? [];
$eq('ek örnek katsayılar', array_column($s, 'katsayi'), [1.15179, 1.28525, 1.07558]);
$eq('ek örnek düzeltilmiş', array_column($s, 'duzeltilmis'), [1151790.0, 2570500.0, 322674.0]);
$eq('ek örnek farklar', array_column($s, 'fark'), [151790.0, 570500.0, 22674.0]);
$eq('ek örnek toplam', [$r['sonuc']['toplamTutar'], $r['sonuc']['toplamDuzeltilmis'], $r['sonuc']['toplamFark']], [3300000.0, 4044964.0, 744964.0]);
$eq('ek tablo değerleri', [$ekT['2024-12'], $ekT['2024-03'], $ekT['2023-12']], [3746.52, 3252.79, 2915.02]);

// Kenar durumlar
// Katsayı 5 hane: 3.746,52 / 3.252,79 = 1,1517866… → 1,15179
$eq('ek 5 hane', Ek::katsayi(3746.52, 3252.79), 1.15179);
// Aynı ay: katsayı 1, fark 0
$eq('ek aynı ay', array_column($ekF(['tutar1' => '100', 'ay1' => '2024-12'])['sonuc']['satirlar'] ?? [], 'fark'), [0.0]);
// Tabloda olmayan ay (2004-12) elle endeksle hesaplanır; boş satırlar atlanır
$r = $ekF(['tutar2' => '1.000', 'ay2' => '12.2004', 'endeks2' => '1.000']);
$eq('ek elle endeks', [$r['hata'], $r['sonuc']['satirlar'][0]['ay'] ?? null, $r['sonuc']['satirlar'][0]['katsayi'] ?? null], [null, '2004-12', 3.74652]);
// Ay biçimleri
$eq('ek ay biçimi', [Ek::ay('2024-3'), Ek::ay('03.2024'), Ek::ay('3/2024'), Ek::ay('2024-13'), Ek::ay('x')], ['2024-03', '2024-03', '2024-03', null, null]);
$eq('ek varsayılan bilanço', Ek::varsayilanBilanco($ekT), '2024-12');

// Hatalar
$eq('ek tabloda yok', $ekF(['tutar1' => '1.000', 'ay1' => '2004-12'])['hata'], 'Kalem 1: Aralık 2004 Yİ-ÜFE değeri tabloda yok; endeksi satırdaki alana elle girin.');
$r = $ekF(['ad1' => 'Makine', 'tutar1' => '1.000', 'ay1' => '2025-01']);
$eq('ek bilançodan sonra', [$r['hata'], $r['hataAlan']], ['Makine: işlem ayı (Ocak 2025) bilanço ayından (Aralık 2024) sonra olamaz.', ['ay1']]);
$eq('ek bilanço geçersiz', $ekF(['bilanco' => '1999-01', 'tutar1' => '1', 'ay1' => '2024-01'])['hata'], Ek::BILANCO_HATA);
$eq('ek biçim', $ekF(['tutar1' => '1a', 'ay1' => '2024-01'])['hataAlan'], ['tutar1']);
$eq('ek boş', $ekF([])['hata'], Ek::BOS_HATA);
// 31.12.2004'ten eski düzeltmeye esas tarih kabul edilmez (555 VUK GT md. 17/6-a)
$r = $ekF(['tutar1' => '1.000', 'ay1' => '2004-11', 'endeks1' => '100']);
$eq('ek 2004 öncesi', [$r['hataAlan'], str_contains((string) $r['hata'], 'Aralık 2004')], [['ay1'], true]);
