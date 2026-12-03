<?php
declare(strict_types=1);

/** Toplu KDV (app/tools/toplukdv): içerik örneği, ayrıştırma kenarları, hatalar. */

use App\Tools\Toplukdv\Calculator as Tk;

// İçerik örneği: KDV hariç liste, ilk satır varsayılan %20
$r = Tk::hesapla("Ürün\tTutar\tOran\nOfis koltuğu\t4.250,00\nEkmek\t12,50\t%1\nLokanta hizmeti\t1.840,00\t%10", 'haric', 20.0, false);
$near('toplukdv örnek toplam', $r['toplam'], ['matrah' => 6102.50, 'kdv' => 1034.13, 'toplam' => 7136.63]);
$near('toplukdv örnek ekmek', [$r['rows'][1]['kdv'], $r['rows'][1]['toplam']], [0.13, 12.63]);
$eq('toplukdv başlık atlandı', [$r['baslik'], $r['gecerli'], $r['hatali'], array_column($r['gruplar'], 'oran')], [true, 3, 0, [1.0, 10.0, 20.0]]);
$eq('toplukdv ad', $r['rows'][2]['ad'], 'Lokanta hizmeti');
// KDV dahil → hariç: 1.199,90 %20 → 999,92 + 199,98
$near('toplukdv dahil', Tk::satir(1199.90, 20, 'dahil'), ['matrah' => 999.92, 'kdv' => 199.98, 'toplam' => 1199.90]);
$near('toplukdv dahil 120', Tk::satir(120, 20, 'dahil'), ['matrah' => 100, 'kdv' => 20, 'toplam' => 120]);

// Ayrıştırma kenarları
$p = Tk::parseLine('Kalem 3;99,90;1', false);
$eq('toplukdv noktalı virgül 3 sütun', [$p['ad'], $p['tutar'], $p['oran']], ['Kalem 3', 99.9, 1.0]);
$p = Tk::parseLine("1001\t20", false); // iki sütun, % yok: oran sayılmaz (ürün kodu + tutar)
$eq('toplukdv iki sütun otomatik', [$p['ad'], $p['tutar'], $p['oran']], ['1001', 20.0, null]);
$p = Tk::parseLine("1001\t20", true);
$eq('toplukdv oran sütunu zorunlu', [$p['ad'], $p['tutar'], $p['oran']], ['', 1001.0, 20.0]);
$p = Tk::parseLine('Vida M8 1.250,50 TL', false);
$eq('toplukdv boşluk ve TL', [$p['ad'], $p['tutar']], ['Vida M8', 1250.5]);
$p = Tk::parseLine("Kod;Ürün;150", false);
$eq('toplukdv 3 sütun tanınmayan oran', [$p['ad'], $p['tutar'], $p['oran']], ['Kod Ürün', 150.0, null]);
$p = Tk::parseLine("Eski\t100\t18%", false);
$eq('toplukdv eski oran', $p['oran'], 18.0);
$p = Tk::parseLine("A\t₺ 1 250,00\t", false);
$eq('toplukdv boş son hücre ve ₺', [$p['ad'], $p['tutar']], ['A', 1250.0]);

// Hatalı satır toplama katılmaz; 1000 satır sınırı
$r = Tk::hesapla("A\t100\nB\tabc\nC\t-5", 'haric', 10.0, false);
$eq('toplukdv hatalı satırlar', [$r['gecerli'], $r['hatali'], $r['rows'][1]['hata'], $r['rows'][2]['hata']], [1, 2, 'Tutar okunamadı (ör. 1.250,50).', 'Tutar negatif olamaz.']);
$near('toplukdv hatalı toplam', $r['toplam']['toplam'], 110);
$r = Tk::hesapla(str_repeat("x\t1\n", 1005), 'haric', 20.0, false);
$eq('toplukdv 1000 satır', [$r['gecerli'], $r['kesildi']], [1000, true]);
$near('toplukdv 1000 satır toplam', $r['toplam']['kdv'], 200.0);

// Hatalar
$eq('toplukdv boş', $err(fn () => Tk::hesapla("  \n ", 'haric', 20.0, false)), 'En az bir satır girin (her satırda ürün adı ve tutar).');
$eq('toplukdv geçersiz', str_starts_with($err(fn () => Tk::hesapla("1\tabc\n2\txyz", 'haric', 20.0, false)), 'Hiçbir satırda'), true);
$eq('toplukdv oran sınırı', $err(fn () => Tk::hesapla('A 1', 'haric', 120.0, false)), 'Varsayılan KDV oranı 0 ile 100 arasında olmalı.');

// Karakter sınırı: yarım satır işlenmez, uyarı verilir (her satır ~250 karakter, 900 satır > 200.000)
$tkUzun = str_repeat(str_repeat('x', 236) . "\t1.250,50\r\n", 900);
$r = Tk::hesapla($tkUzun, 'haric', 20.0, false);
$eq('toplukdv kısaltma', [$r['kisaltildi'], $r['hatali'], $r['gecerli'] < 900, $r['gecerli'] > 700], [true, 0, true, true]);
$near('toplukdv kısaltma son satır', end($r['rows'])['matrah'], 1250.50);
$eq('toplukdv kısaltma yok', Tk::hesapla(str_repeat("Kalem\t1.250,50\n", 1000), 'haric', 20.0, false)['kisaltildi'], false);
$eq('toplukdv 1000 satır tam', Tk::hesapla(str_repeat("Kalem uzun bir ürün adı\t1.250,50\n", 1000), 'haric', 20.0, false)['gecerli'], 1000);
// NBSP: "Ürün 100" + NBSP (PHP ve JS aynı)
$p = Tk::parseLine("Ürün 100\u{00A0}", false);
$eq('toplukdv NBSP', [$p['ad'], $p['tutar'], $p['hata']], ['Ürün', 100.0, null]);
$eq('toplukdv tanınan oranlar', in_array(18.0, Tk::taninan(), true) && in_array(20.0, Tk::taninan(), true), true);
