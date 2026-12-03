<?php
declare(strict_types=1);

/**
 * Kur Farkı Hesaplama (app/tools/kurfarki): içerik örnekleri (KDV TL ayrıca / KDV dahil döviz / değerleme),
 * Tebliğ örneği, aleyhte durumlar, hatalar. dev/test-araclar.php tarafından yüklenir.
 */

use App\Tools\Kurfarki\Calculator as Kf;

// İçerik örneği 1: 10.000 USD, 38,50 → 41,20, KDV TL ayrıca, %20
$r = Kf::hesapla('alacak', 'tahsil', 10000.0, 38.5, 41.2, 'haric', 20.0);
$near('kf haric', [$r['eski'], $r['yeni'], $r['fark'], $r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [385000, 412000, 27000, 27000, 5400, 32400]);
$eq('kf haric lehte', [$r['lehte'], $r['fatura']['yon'], $r['kayitlar'][0][1][2]], [true, 'kesilir', ['391 Hesaplanan KDV', 0.0, 5400.0]]);
$eq('kf haric KDV notu', $r['notlar'][0], 'Kur farkı faturasındaki 5.400,00 TL KDV, döviz tutarına dahil olmadığından alıcıdan ayrıca tahsil edilir.');
// İçerik örneği 2: 12.000 USD KDV dahil → fark 32.400, matrah 27.000, KDV 5.400
$r = Kf::hesapla('alacak', 'tahsil', 12000.0, 38.5, 41.2, 'dahil', 20.0);
$near('kf dahil', [$r['fark'], $r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [32400, 27000, 5400, 32400]);
// Tebliğ örneği (Seri No: 25): 1.000 $ bedel + 180 $ KDV, 4 → 4,40, %18 → matrah 400, KDV 72
$r = Kf::hesapla('alacak', 'tahsil', 1180.0, 4.0, 4.4, 'dahil', 18.0);
$near('kf tebliğ örneği', [$r['fatura']['matrah'], $r['fatura']['kdv']], [400, 72]);
// İçerik örneği 3: 5.000 EUR borç, 44,00 → 42,10 değerleme → lehte 9.500, fatura yok
$r = Kf::hesapla('borc', 'degerleme', 5000.0, 44.0, 42.1, 'haric', 20.0);
$eq('kf değerleme', [$r['tutar'], $r['lehte'], $r['fatura'], $r['kayitlar'][0][1]], [9500.0, true, null, [['320 Satıcılar', 9500.0, 0.0], ['646 Kambiyo Kârları', 0.0, 9500.0]]]);

// Kenar: alacakta kur düşüşü → aleyhte, fatura yok; borçta kur artışı → alınan fatura 656 + 191
// Alıcı lehine fark (KDV GUT III/A-5.3): fatura alıcı tarafından düzenlenir. Alacak 1.000 $, 40 → 38, KDV TL ayrıca, %20
$r = Kf::hesapla('alacak', 'tahsil', 1000.0, 40.0, 38.0, 'haric', 20.0);
$near('kf alıcı lehine tutarlar', [$r['tutar'], $r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [2000, 2000, 400, 2400]);
$eq('kf alıcı lehine alacak', [$r['lehte'], $r['fatura']['yon'], $r['fatura']['baslik'], $r['kayitlar']],
    [false, 'alinir', 'Alıcıdan alınacak kur farkı faturası', [
        ['Kur farkı faturası (alınan)', [['656 Kambiyo Zararları', 2000.0, 0.0], ['191 İndirilecek KDV', 400.0, 0.0], ['120 Alıcılar', 0.0, 2400.0]]],
        ['Tahsilat', [['102 Bankalar', 38000.0, 0.0], ['120 Alıcılar', 0.0, 38000.0]]],
    ]]);
$eq('kf alıcı lehine KDV notu', $r['notlar'][0], 'Kur farkı faturasındaki 400,00 TL KDV, döviz tutarına dahil olmadığından alıcıya ayrıca ödenir veya mahsup edilir.');
// Alacak 1.180 $ KDV dahil, 4,40 → 4, %18 → 400 / 72 / 472
$r = Kf::hesapla('alacak', 'tahsil', 1180.0, 4.4, 4.0, 'dahil', 18.0);
$near('kf alıcı lehine dahil', [$r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [400, 72, 472]);
// Borç (biz alıcı) aynı vaka → satıcıya düzenlenecek fatura: 320 (B) / 646 (A) + 391 (A)
$r = Kf::hesapla('borc', 'tahsil', 1000.0, 40.0, 38.0, 'haric', 20.0);
$eq('kf alıcı lehine borç', [$r['lehte'], $r['fatura']['yon'], $r['fatura']['baslik'], $r['kayitlar']],
    [true, 'kesilir', 'Satıcıya düzenlenecek kur farkı faturası', [
        ['Kur farkı faturası (düzenlenen)', [['320 Satıcılar', 2400.0, 0.0], ['646 Kambiyo Kârları', 0.0, 2000.0], ['391 Hesaplanan KDV', 0.0, 400.0]]],
        ['Ödeme', [['320 Satıcılar', 38000.0, 0.0], ['102 Bankalar', 0.0, 38000.0]]],
    ]]);
// İstisna işlemde alıcı lehine fark: faturasız, 656
$r = Kf::hesapla('alacak', 'tahsil', 1000.0, 40.0, 39.5, 'yok', null);
$eq('kf istisna aleyhte', [$r['fatura'], $r['kayitlar'][0][1]], [null, [['102 Bankalar', 39500.0, 0.0], ['656 Kambiyo Zararları', 500.0, 0.0], ['120 Alıcılar', 0.0, 40000.0]]]);
$r = Kf::hesapla('borc', 'tahsil', 1000.0, 40.0, 41.0, 'haric', 10.0);
$eq('kf borç alınan fatura', [$r['lehte'], $r['fatura']['yon'], $r['kayitlar'][0][1]], [false, 'alinir', [['656 Kambiyo Zararları', 1000.0, 0.0], ['191 İndirilecek KDV', 100.0, 0.0], ['320 Satıcılar', 0.0, 1100.0]]]);
// Kenar: istisna (KDV yok) ve eşit kur
$r = Kf::hesapla('alacak', 'tahsil', 1000.0, 40.0, 41.0, 'yok', null);
$eq('kf istisna', [$r['fatura'], $r['kayitlar'][0][1][2]], [null, ['646 Kambiyo Kârları', 0.0, 1000.0]]);
$r = Kf::hesapla('alacak', 'tahsil', 1000.0, 40.0, 40.0, 'haric', 20.0);
$eq('kf fark yok', [$r['lehte'], $r['kayitlar']], [null, []]);

// Hatalar
$q = Kf::sorgu(['tutar' => '10.000', 'eskiKur' => '38,50', 'yeniKur' => ''], '20');
$eq('kf yeni kur hatası', [$q['hata'], $q['hataAlan']], ['Tahsil / ödeme kurunu girin (ör. 41,2000).', ['yeniKur']]);
$eq('kf kdv hatası', Kf::sorgu(['tutar' => '10.000', 'eskiKur' => '38,5', 'yeniKur' => '41,2', 'kdv' => '150'], '20')['hata'], 'KDV oranı 0 ile 100 arasında olmalıdır (teslim tarihindeki oran).');
$eq('kf POST boş tutar', Kf::sorgu(['tutar' => ''], '20')['hata'], "Döviz tutarını girin (0'dan büyük, ör. 10.000,00).");
$eq('kf parametresiz açılış', Kf::sorgu(['tutar' => null], '20')['hata'], null);
$near('kf sorgu',Kf::sorgu(['tutar' => '10.000,00', 'eskiKur' => '38,5000', 'yeniKur' => '41,2000'], '20')['sonuc']['fatura']['toplam'], 32400);
