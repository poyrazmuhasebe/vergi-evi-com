<?php
declare(strict_types=1);

/**
 * Basit ve Bileşik Faiz Hesaplama (app/tools/faiz): içerikteki örnekler, kenar durumlar, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Faiz\Calculator as Fz;

// İçerik örneği: 100.000 TL, %45, 92 gün → 365: 11.342,47 · 360: 11.500 · %17,5 stopaj → 1.984,93 / net 9.357,54
$r = Fz::hesapla(100000.0, 45.0, 92.0, 'gun', 'basit', 365, 'aylik', null);
$near('faiz basit 365', [$r['brutFaiz'], $r['stopaj'], $r['vadeSonu']], [11342.47, 0, 111342.47]);
$near('faiz basit 360', Fz::hesapla(100000.0, 45.0, 92.0, 'gun', 'basit', 360, 'aylik', null)['brutFaiz'], 11500);
$r = Fz::hesapla(100000.0, 45.0, 92.0, 'gun', 'basit', 365, 'aylik', 17.5);
$near('faiz basit stopaj', [$r["stopaj"], $r["netFaiz"], $r["vadeSonu"]], [1984.93, 9357.54, 109357.54]);
// Bileşik tablo: 1 yıl, %45 — yıllık 45.000, üç aylık 53.179,30, aylık 55.545,42; efektif %55,5454
$near('faiz bileşik yıllık', Fz::hesapla(100000.0, 45.0, 1.0, 'yil', 'bilesik', 365, 'yillik', null)['brutFaiz'], 45000);
$near('faiz bileşik üç aylık', Fz::hesapla(100000.0, 45.0, 1.0, 'yil', 'bilesik', 365, 'ucaylik', null)['brutFaiz'], 53179.30);
$r = Fz::hesapla(100000.0, 45.0, 12.0, 'ay', 'bilesik', 365, 'aylik', null);
$near('faiz bileşik aylık', [$r['brutFaiz'], $r['efektif'], count($r['rows'])], [55545.42, 55.5454, 12]);
// Aylık kapitalizasyonda her ay %17,5 stopaj → net 44.141,20
$near('faiz bileşik stopajlı net', Fz::hesapla(100000.0, 45.0, 1.0, 'yil', 'bilesik', 365, 'aylik', 17.5)['netFaiz'], 44141.20);

// Kenar: kesirli dönem (100 gün, aylık, 360 esası → 3 tam + 1/3 kıst dönem)
$r = Fz::hesapla(100000.0, 36.0, 100.0, 'gun', 'bilesik', 360, 'aylik', null);
$near('faiz kıst dönem', [count($r['rows']), $r['rows'][3]['kist'] ? 1 : 0, $r['brutFaiz']], [4, 1, 100000 * pow(1.03, 3) * (1 + 0.03 / 3) - 100000]);
// Kenar: oran 0 → faiz 0; basit ay birimi = yıl/12
$near('faiz oran sıfır', Fz::hesapla(5000.0, 0.0, 3.0, 'yil', 'bilesik', 365, 'yillik', 10.0)['vadeSonu'], 5000);
$near('faiz basit ay', Fz::hesapla(120000.0, 30.0, 6.0, 'ay', 'basit', 365, 'aylik', null)['brutFaiz'], 18000);

// Hatalar
$fzE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('faiz anapara hatası', $fzE(fn () => Fz::hesapla(0.0, 45.0, 10.0, 'gun', 'basit', 365, 'aylik', null)), "Anaparayı girin (0'dan büyük, rakam ve ondalık için virgül: 100.000,00).");
$eq('faiz süre sınırı', $fzE(fn () => Fz::hesapla(1000.0, 45.0, 101.0, 'yil', 'basit', 365, 'aylik', null)), 'Süre en fazla 100 yıl (36.500 gün, 1.200 ay) olabilir.');
$eq('faiz stopaj aralığı', $fzE(fn () => Fz::hesapla(1000.0, 45.0, 10.0, 'gun', 'basit', 365, 'aylik', 120.0)), 'Stopaj oranı 0 ile 100 arasında olmalıdır (boş bırakılabilir).');
// Form çözümleme: Türkçe sayı biçimi ve alan işaretleme
$q = Fz::sorgu(['anapara' => '100.000,00', 'oran' => '45', 'sure' => '92', 'birim' => 'gun', 'yontem' => 'basit', 'esas' => '365']);
$near('faiz sorgu', $q['sonuc']['brutFaiz'], 11342.47);
$eq('faiz sorgu hata alanı', Fz::sorgu(['anapara' => '1.000', 'oran' => 'abc', 'sure' => '5'])['hataAlan'], ['oran']);
$eq('faiz POST boş anapara', Fz::sorgu(['anapara' => '', 'oran' => '45'])['hata'], "Anaparayı girin (0'dan büyük, rakam ve ondalık için virgül: 100.000,00).");
$eq('faiz parametresiz açılış', Fz::sorgu(['anapara' => null])['hata'], null);
