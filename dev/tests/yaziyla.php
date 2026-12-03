<?php
declare(strict_types=1);

/** Tutarı yazıya çevirme testleri (dev/test-araclar.php yükler: $eq, $err). */

use App\Tools\Yaziyla\Converter as Yz;

$yz = static fn (string $s, array $o = []): string => Yz::cevir($s, $o);
$kel = static fn (int $n): string => implode(' ', Yz::kelimeler($n));

// İçerikteki örnekler
$eq('yz 1.234,50', $yz('1.234,50'), 'Yalnız bin iki yüz otuz dört Türk lirası elli kuruş');
$eq('yz 100', $yz('100'), 'Yalnız yüz Türk lirası');
$eq('yz 1.001.000', $yz('1.001.000,00'), 'Yalnız bir milyon bin Türk lirası');
$eq('yz 47.380,05', $yz('47.380,05'), 'Yalnız kırk yedi bin üç yüz seksen Türk lirası beş kuruş');
$eq('yz 2,5 milyar', $yz('2.500.000.000'), 'Yalnız iki milyar beş yüz milyon Türk lirası');
$eq('yz 0,75', $yz('0,75'), 'Yalnız yetmiş beş kuruş');
$eq('yz 500,00', $yz('500,00'), 'Yalnız beş yüz Türk lirası');
$eq('yz birleşik', $yz('1.234,50', ['bitisik' => true]), 'YalnızBinİkiYüzOtuzDörtTürkLirasıElliKuruş');
$eq('yz büyük', $yz('1.234,50', ['buyuk' => true]), 'YALNIZ BİN İKİ YÜZ OTUZ DÖRT TÜRK LİRASI ELLİ KURUŞ');
$eq('yz birleşik büyük', $yz('1.234,50', ['bitisik' => true, 'buyuk' => true]), 'YALNIZBİNİKİYÜZOTUZDÖRTTÜRKLİRASIELLİKURUŞ');
$eq('yz kısa', $yz('1.234,50', ['birim' => 'kisa']), 'Yalnız bin iki yüz otuz dört TL elli Kr.');
$eq('yz yalnızsız', $yz('1.234,50', ['yalniz' => false]), 'Bin iki yüz otuz dört Türk lirası elli kuruş');
$eq('yz yalnızsız ı', $yz('61', ['yalniz' => false, 'buyuk' => true]), 'ALTMIŞ BİR TÜRK LİRASI');
$eq('yz yalnızsız ilk ı', $yz('6', ['yalniz' => false]), 'Altı Türk lirası');

// Sayı kelimeleri
$eq('yz kel 0', $kel(0), 'sıfır');
$eq('yz kel 1', $kel(1), 'bir');
$eq('yz kel 10', $kel(10), 'on');
$eq('yz kel 11', $kel(11), 'on bir');
$eq('yz kel 99', $kel(99), 'doksan dokuz');
$eq('yz kel 101', $kel(101), 'yüz bir');
$eq('yz kel 110', $kel(110), 'yüz on');
$eq('yz kel 999', $kel(999), 'dokuz yüz doksan dokuz');
$eq('yz kel 1000', $kel(1000), 'bin');
$eq('yz kel 1001', $kel(1001), 'bin bir');
$eq('yz kel 1100', $kel(1100), 'bin yüz');
$eq('yz kel 2000', $kel(2000), 'iki bin');
$eq('yz kel 10000', $kel(10000), 'on bin');
$eq('yz kel 11000', $kel(11000), 'on bir bin');
$eq('yz kel 100000', $kel(100000), 'yüz bin');
$eq('yz kel 101000', $kel(101000), 'yüz bir bin');
$eq('yz kel 1000000', $kel(1000000), 'bir milyon');
$eq('yz kel 1000001', $kel(1000001), 'bir milyon bir');
$eq('yz kel 1001001', $kel(1001001), 'bir milyon bin bir');
$eq('yz kel 1000000000', $kel(1000000000), 'bir milyar');
$eq('yz kel 1000000000000', $kel(1000000000000), 'bir trilyon');
$eq('yz kel 1001000000000', $kel(1001000000000), 'bir trilyon bir milyar');
$eq('yz kel 1000000001000', $kel(1000000001000), 'bir trilyon bin');
$eq('yz kel max', $kel(999999999999999), 'dokuz yüz doksan dokuz trilyon dokuz yüz doksan dokuz milyar dokuz yüz doksan dokuz milyon dokuz yüz doksan dokuz bin dokuz yüz doksan dokuz');
$eq('yz kel 123456789', $kel(123456789), 'yüz yirmi üç milyon dört yüz elli altı bin yedi yüz seksen dokuz');

// Çözümleme ve sıfır / kuruş durumları
$eq('yz parse binlik', Yz::parse('10.000'), [10000, 0]);
$eq('yz parse nokta ondalık', Yz::parse('1234.5'), [1234, 50]);
$eq('yz parse tek hane kuruş', Yz::parse('1234,5'), [1234, 50]);
$eq('yz parse boşluk ve TL', Yz::parse(' 1 234,50 TL '), [1234, 50]);
$eq('yz parse ₺', Yz::parse('99,99₺'), [99, 99]);
$eq('yz parse virgülle başlayan', Yz::parse(',5'), [0, 50]);
$eq('yz yuvarlama aşağı', Yz::parse('10,994'), [10, 99]);
$eq('yz yuvarlama yukarı', Yz::parse('10,995'), [11, 0]);
$eq('yz yuvarlama 0,005', Yz::parse('0,005'), [0, 1]);
$eq('yz baştaki sıfırlar', Yz::parse('000123,40'), [123, 40]);
$eq('yz sıfır', $yz('0'), 'Yalnız sıfır Türk lirası');
$eq('yz sıfır kuruşlu', $yz('0,00'), 'Yalnız sıfır Türk lirası');
$eq('yz 0,004', $yz('0,004'), 'Yalnız sıfır Türk lirası');
$eq('yz 1 kuruş', $yz('0,01'), 'Yalnız bir kuruş');
$eq('yz 1 TL 1 kuruş', $yz('1,01'), 'Yalnız bir Türk lirası bir kuruş');
$eq('yz 10,999', $yz('10,999'), 'Yalnız on bir Türk lirası');
$eq('yz kısa sadece kuruş', $yz('0,50', ['birim' => 'kisa', 'bitisik' => true]), 'YalnızElliKr.');
$eq('yz azami', Yz::parse('999.999.999.999.999,99'), [999999999999999, 99]);

// Hatalar
$eq('yz boş', $err(fn () => Yz::parse('')), 'Yazıya çevrilecek tutarı girin.');
$eq('yz negatif', $err(fn () => Yz::parse('-5')), 'Negatif tutar yazıya çevrilemez.');
$eq('yz harf', $err(fn () => Yz::parse('12a')), 'Tutarı yalnızca rakam, binlik için nokta ve kuruş için virgülle girin (ör. 1.234,50).');
$eq('yz iki virgül', $err(fn () => Yz::parse('1,2,3')), 'Tutarı yalnızca rakam, binlik için nokta ve kuruş için virgülle girin (ör. 1.234,50).');
$eq('yz 1 katrilyon', $err(fn () => Yz::parse('1.000.000.000.000.000')), 'En fazla 999 trilyon TL\'ye kadar tutarlar yazıya çevrilebilir.');
$eq('yz taşma yuvarlama', $err(fn () => Yz::parse('999.999.999.999.999,995')), 'En fazla 999 trilyon TL\'ye kadar tutarlar yazıya çevrilebilir.');

// Düzeltme turu 1
$yzView = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/yaziyla/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/yaziyla.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$yzCss = (string) file_get_contents(dirname(__DIR__, 2) . '/assets/css/main.css'); // stiller main.css "ARAÇLAR GRUP 4" bölümünde (2026-12 tasarım B)
$eq('yz stil öneki', [str_contains($yzCss, '[data-yaziyla] .yz-out{'), str_contains($yzCss, '[data-yaziyla] .yz-legend{'), preg_match('/^\.yz-/m', $yzCss), str_contains($yzView, '<style')], [true, true, 0, false]);
$eq('yz ipucu nokta kuralı', str_contains($yzView, '12.50 gibi girişler 12,50 olarak'), true);
// İpucundaki kural: noktadan sonra 3 hane binlik, 1-2 hane ondalık
$eq('yz 12.500 binlik', Yz::parse('12.500'), [12500, 0]);
$eq('yz 12.50 ondalık', Yz::parse('12.50'), [12, 50]);
// JS hata verdiğinde eski sonuç temizlenir
$eq('yz js hata temizler', str_contains($yzView, "outY.textContent = bos; outR.textContent = '—';   // önceki sonuç"), true);
// Uzun girdi kırpılmaz, hata verilir
$eq('yz uzunluk sabiti', [Yz::AZAMI_UZUNLUK, Yz::UZUNLUK_HATA], [40, 'Tutar en fazla 40 karakter olabilir.']);
// Yasal dayanak madde numaraları (mevzuat.gov.tr 6102 metni, 22.11.2026)
$yzMeta = require dirname(__DIR__, 2) . '/app/tools/yaziyla/meta.php';
$eq('yz dayanak', [str_contains($yzMeta['content'], 'md. 778/2-c'), str_contains($yzMeta['content'], 'md. 818/1-b'), str_contains($yzMeta['content'] . json_encode($yzMeta['faq'], JSON_UNESCAPED_UNICODE), 'md. 795')], [true, true, false]);
