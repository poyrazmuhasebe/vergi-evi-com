<?php
declare(strict_types=1);

/**
 * Binek Oto Gider Kısıtlaması (app/tools/binekoto): GİB Yayın 566 (Temmuz 2025) Örnek 1, 2, 5, 6, 7, 8, 9; içerikteki 2026
 * örnekleri; sınır kenarları; günlük kira; 2025/2026 edinim farkı; kısıtlama dışı faaliyet; form doğrulaması.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Binekoto\Calculator as Bo;

$boT = Bo::table(Bo::defaultJson());
$boPick = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);
$boIn = static fn (array $x): array => $x + ['yil' => '2026', 'muaf' => '', 'kiraya' => '', 'kira_tur' => 'aylik', 'ay_sayisi' => '12', 'gun' => '', 'kira_ay' => '1',
    'kdv_orani' => '20', 'kdv_istisna' => '', 'edinim' => '', 'vergi' => 'maliyet', 'ikinci_el' => '', 'omur' => '5', 'yontem' => 'normal',
    'kira' => '', 'maliyet' => '', 'otv' => '', 'kdv' => '', 'yakit' => '', 'bakim' => '', 'sigorta' => '', 'otopark' => '', 'otoyol' => '',
    'faiz' => '', 'diger' => '', 'mtv' => ''];
$boForm = static fn (array $x): array => Bo::form($boIn($x), $boT, 70.0);

// Sınır tablosu ve ayarlar
$eq('bo tablo yılları', array_keys($boT), [2020, 2021, 2022, 2023, 2024, 2025, 2026]);
$near('bo 2025 sınırları', array_values($boT[2025]), [37000, 990000, 1100000, 2100000]);
$near('bo 2026 sınırları', array_values($boT[2026]), [46000, 1200000, 1380000, 2600000]);
$near('bo 2024 sınırları', array_values($boT[2024]), [26000, 690000, 790000, 1500000]);
$eq('bo bozuk JSON → varsayılan', array_keys(Bo::table('{bozuk')), [2020, 2021, 2022, 2023, 2024, 2025, 2026]);
$eq('bo eksik alanlı yıl atlanır', array_keys(Bo::parse('{"2027": {"kira": 1}, "2026": {"kira": 46000, "otvkdv": 1, "amort": 1, "amortVergili": 1}}')), [2026]);
$near('bo gider oranı', Bo::giderOrani(), 70);
$eq('bo ay gün', [Bo::ayGun(2025, 4), Bo::ayGun(2024, 2), Bo::ayGun(2026, 2)], [30, 29, 28]);

// Örnek 1 (2025): aylık 42.000 KDV hariç, 1 ay → gider 37.000, indirilebilir KDV 7.400, indirilemeyen 1.000, KKEG 6.000
$r = Bo::kira(['tur' => 'aylik', 'tutar' => 42000.0, 'ay' => 1, 'gun' => 0, 'ayGun' => 31, 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2025]);
$near('bo örnek 1 kira', $boPick($r, ['gider', 'asan', 'indKdv', 'kdvKkeg', 'kkeg']), [37000, 5000, 7400, 1000, 6000]);
// Örnek 2: banka, KDV dahil 60.000 (50.000 + %20) → 37.000 gider, 23.000 KKEG
$r = Bo::kira(['tur' => 'aylik', 'tutar' => 50000.0, 'ay' => 1, 'gun' => 0, 'ayGun' => 30, 'kdv' => 20.0, 'kdvIstisna' => true, 'muaf' => false], $boT[2025]);
$near('bo örnek 2 banka', $boPick($r, ['toplam', 'gider', 'kkeg', 'indKdv', 'kdvKkeg']), [60000, 37000, 23000, 0, 0]);
// Örnek 5: günlük 10.000 × 20 gün, Nisan 2025 → günlük sınır 1.233,33; gider 24.666,66; aşan 175.333,34
$r = Bo::kira(['tur' => 'gunluk', 'tutar' => 10000.0, 'ay' => 0, 'gun' => 20, 'ayGun' => 30, 'kdv' => 0.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2025]);
$near('bo örnek 5 günlük', $boPick($r, ['toplam', 'sinirGunluk', 'sinir', 'gider', 'asan', 'kkeg']), [200000, 1233.33, 24666.66, 24666.66, 175333.34, 175333.34]);
// Örnek 6: aylık 45.000 × 12 ay (2025) → 444.000 gider, 96.000 aşan
$r = Bo::kira(['tur' => 'aylik', 'tutar' => 45000.0, 'ay' => 12, 'gun' => 0, 'ayGun' => 30, 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2025]);
$near('bo örnek 6 peşin yıllık', [$r['gider'], $r['asan']], [444000, 96000]);
// Kenar: sınıra tam eşit kira → KKEG yok; 1 kuruş fazla → 0,01 aşan
$kenar = static fn (float $t): array => Bo::kira(['tur' => 'aylik', 'tutar' => $t, 'ay' => 1, 'gun' => 0, 'ayGun' => 30, 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2026]);
$near('bo kira sınıra eşit', $boPick($kenar(46000.0), ['gider', 'asan', 'kkeg']), [46000, 0, 0]);
$near('bo kira sınır + 0,01', $boPick($kenar(46000.01), ['gider', 'asan']), [46000, 0.01]);
// Günlük: sınırın altındaki günlük kira tamamen gider; Şubat 2024 (29 gün) bölen
$r = Bo::kira(['tur' => 'gunluk', 'tutar' => 1000.0, 'ay' => 0, 'gun' => 10, 'ayGun' => 30, 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2026]);
$near('bo günlük sınır altı', [$r['gider'], $r['kkeg']], [10000, 0]);
$r = Bo::kira(['tur' => 'gunluk', 'tutar' => 5000.0, 'ay' => 0, 'gun' => 3, 'ayGun' => Bo::ayGun(2024, 2), 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2024]);
$near('bo günlük Şubat 2024', [$r['sinirGunluk'], $r['sinir'], $r['gider'], $r['asan'], $r['kdvKkeg']], [896.55, 2689.65, 2689.65, 12310.35, 2462.07]);
// SSS: Nisan 2026, 10 gün → 46.000 × 10 ÷ 30 = 15.333,33
$near('bo SSS günlük 2026', Bo::kira(['tur' => 'gunluk', 'tutar' => 3000.0, 'ay' => 0, 'gun' => 10, 'ayGun' => 30, 'kdv' => 20.0, 'kdvIstisna' => false, 'muaf' => false], $boT[2026])['sinir'], 15333.33);

// İçerik 2026 kira örneği: 55.000 × 12 → 552.000 gider, 108.000 aşan, 21.600 KDV, 129.600 KKEG (form üzerinden)
$f = $boForm(['kira' => '55.000']);
$near('bo içerik 2026 kira', $boPick($f['sonuc']['kira'], ['gider', 'asan', 'kdvKkeg', 'kkeg', 'indKdv']), [552000, 108000, 21600, 129600, 110400]);
$near('bo içerik 2026 özet', [$f['sonuc']['ozet']['toplam']['gider'], $f['sonuc']['ozet']['toplam']['kkeg']], [552000, 129600]);

// Örnek 7 (2025): ÖTV 800.000 + KDV 360.000 gider yazılır → 990.000 gider, 170.000 KKEG
$boA = static fn (array $x): array => $x + ['yil' => 2025, 'ay' => 6, 'maliyet' => 1000000.0, 'otv' => 0.0, 'kdv' => 0.0, 'vergi' => 'maliyet',
    'ikinciEl' => false, 'omur' => 5, 'yontem' => 'normal', 'muaf' => false];
$r = Bo::amortisman($boA(['otv' => 800000.0, 'kdv' => 360000.0, 'vergi' => 'gider']), $boT[2025], 2025);
$near('bo örnek 7 ÖTV+KDV', [$r['vergiTop'], $r['vergiGider'], $r['vergiKkeg'], $r['esas'], $r['sinirTutar']], [1160000, 990000, 170000, 1000000, 1100000]);

// Örnek 9 (2025): 2.600.000 vergiler maliyette, 14.06.2025 → sınır 2.100.000; 245.000 / 420.000 ×3 / 595.000
$r = Bo::amortisman($boA(['maliyet' => 2600000.0 - 1160000.0, 'otv' => 800000.0, 'kdv' => 360000.0]), $boT[2025], 2025);
$near('bo örnek 9 esas', [$r['esas'], $r['sinirTutar'], $r['sinirEsas'], $r['kistAy']], [2600000, 2100000, 2100000, 7]);
$near('bo örnek 9 gider', array_column($r['rows'], 'gider'), [245000, 420000, 420000, 420000, 595000]);
$eq('bo örnek 9 yıllar', array_column($r['rows'], 'yil'), [2025, 2026, 2027, 2028, 2029]);
$near('bo örnek 9 ayrılan', array_column($r['rows'], 'amortisman'), [303333.33, 520000, 520000, 520000, 736666.67]);
$near('bo örnek 9 KKEG', array_column($r['rows'], 'kkeg'), [58333.33, 100000, 100000, 100000, 141666.67]);
$near('bo örnek 9 toplam', [$r['toplamAmortisman'], $r['toplamGider'], $r['toplamKkeg']], [2600000, 2100000, 500000]);
// Aynı örnek form üzerinden, hesap yılı 2026 → özet amortisman 420.000 gider, 100.000 KKEG
$f = $boForm(['yil' => '2026', 'edinim' => '2025-06-14', 'maliyet' => '1.440.000', 'otv' => '800.000', 'kdv' => '360.000']);
$near('bo örnek 9 form 2026', [$f['sonuc']['ozet']['amort']['gider'], $f['sonuc']['ozet']['amort']['kkeg'], $f['sonuc']['ozet']['vergi']['gider']], [420000, 100000, 0]);
// İkinci el: vergisiz bedel de yüksek sınıra tabi
$r = Bo::amortisman($boA(['maliyet' => 2600000.0, 'ikinciEl' => true]), $boT[2025], 2025);
$near('bo ikinci el sınır', [$r['sinirTutar'], $r['sinirEsas'], $r['rows'][0]['gider']], [2100000, 2100000, 245000]);

// 2025 / 2026 edinim farkı: aynı araç (2.000.000 vergiler hariç, vergiler gider), Ocak alımı
$r25 = Bo::amortisman($boA(['yil' => 2025, 'ay' => 1, 'maliyet' => 2000000.0, 'otv' => 500000.0, 'kdv' => 500000.0, 'vergi' => 'gider']), $boT[2025], 2026);
$r26 = Bo::amortisman($boA(['yil' => 2026, 'ay' => 1, 'maliyet' => 2000000.0, 'otv' => 500000.0, 'kdv' => 500000.0, 'vergi' => 'gider']), $boT[2026], 2026);
$near('bo edinim 2025 → sınır 1.100.000', [$r25['sinirEsas'], $r25['hesap']['gider'], $r25['hesap']['kkeg'], $r25['vergiGider'], $r25['vergiKkeg']], [1100000, 220000, 180000, 990000, 10000]);
$near('bo edinim 2026 → sınır 1.380.000', [$r26['sinirEsas'], $r26['hesap']['gider'], $r26['hesap']['kkeg'], $r26['vergiGider'], $r26['vergiKkeg']], [1380000, 276000, 124000, 1000000, 0]);
// Hesap yılı 2026, edinim 2025 → ÖTV+KDV gideri 2026 özetine girmez
$f = $boForm(['yil' => '2026', 'edinim' => '2025-01-10', 'maliyet' => '2.000.000', 'otv' => '500.000', 'kdv' => '500.000', 'vergi' => 'gider']);
$near('bo ÖTV+KDV başka yıl özeti', [$f['sonuc']['ozet']['vergi']['gider'], $f['sonuc']['ozet']['amort']['gider']], [0, 220000]);
$eq('bo ÖTV+KDV başka yıl notu', in_array('ÖTV ve KDV gideri edinim yılı olan 2025 hesap döneminde dikkate alınır; 2026 özetine eklenmedi.', $f['sonuc']['notlar'], true), true);

// İçerik 2026 amortisman örneği: Mart 2026, 1.800.000 vergiler hariç → ilk yıl 300.000 ayrılan, 230.000 gider, 70.000 KKEG
$f = $boForm(['edinim' => '2026-03-05', 'maliyet' => '1.800.000', 'vergi' => 'gider']);
$near('bo içerik 2026 amortisman', [$f['sonuc']['amort']['rows'][0]['amortisman'], $f['sonuc']['ozet']['amort']['gider'], $f['sonuc']['ozet']['amort']['kkeg']], [300000, 230000, 70000]);
// Sınırın altındaki araç: KKEG yok
$r = Bo::amortisman($boA(['yil' => 2026, 'ay' => 12, 'maliyet' => 1000000.0]), $boT[2026], 2026);
$near('bo sınır altı amortisman', [$r['rows'][0]['gider'], $r['rows'][0]['kkeg'], $r['toplamKkeg'], $r['kistAy']], [16666.67, 0, 0, 1]);
// Azalan bakiyeler (%40) sınırla: 2026 Ocak, 2.000.000 vergiler hariç → 1.380.000 × %40 = 552.000 gider
$r = Bo::amortisman($boA(['yil' => 2026, 'ay' => 1, 'maliyet' => 2000000.0, 'vergi' => 'gider', 'yontem' => 'azalan']), $boT[2026], 2026);
$near('bo azalan bakiyeler', [$r['oran'], $r['rows'][0]['amortisman'], $r['rows'][0]['gider'], $r['rows'][0]['kkeg'], $r['toplamGider']], [40, 800000, 552000, 248000, 1380000]);

// Örnek 8 (2025): cari giderler → 480.200 gider, 235.800 KKEG (sigorta 75.000 + kasko 30.000 tek alanda)
$f = $boForm(['yil' => '2025', 'yakit' => '300.000', 'sigorta' => '105.000', 'bakim' => '60.000', 'otoyol' => '15.000', 'otopark' => '6.000', 'mtv' => '30.000', 'faiz' => '200.000']);
$near('bo örnek 8 cari', $boPick($f['sonuc']['cari'], ['tutar', 'gider', 'kkeg']), [716000, 480200, 235800]);
$near('bo örnek 8 MTV', array_values($f['sonuc']['cari']['satirlar']['mtv']), [30000, 0, 30000]);
$near('bo örnek 8 yakıt', array_values($f['sonuc']['cari']['satirlar']['yakit']), [300000, 210000, 90000]);
$near('bo örnek 8 özet', [$f['sonuc']['ozet']['toplam']['gider'], $f['sonuc']['ozet']['toplam']['kkeg']], [480200, 235800]);

// Kısıtlama yok (kiralama faaliyeti): tüm giderler indirilebilir, kıst yok
$f = $boForm(['muaf' => '1', 'kira' => '60.000', 'ay_sayisi' => '1', 'edinim' => '2026-06-01', 'maliyet' => '3.000.000', 'yakit' => '10.000', 'mtv' => '5.000']);
$near('bo muaf', [$f['sonuc']['kira']['gider'], $f['sonuc']['kira']['kkeg'], $f['sonuc']['amort']['rows'][0]['gider'], $f['sonuc']['amort']['kistAy'],
    $f['sonuc']['cari']['gider'], $f['sonuc']['ozet']['toplam']['kkeg']], [60000, 0, 600000, 12, 10000, 5000]);
// MTV (197 s. Kanun md. 14): muafta (taksi, sürücü kursu) da KKEG; yalnız kiraya verilen (rent a car) araçta gider
$near('bo muaf MTV KKEG', array_values($f['sonuc']['cari']['satirlar']['mtv']), [5000, 0, 5000]);
$eq('bo muaf MTV notu', in_array('Kısıtlama uygulanmayan faaliyette de motorlu taşıtlar vergisi gider yazılamaz; tamamı kanunen kabul edilmeyen giderdir. Yalnız araç kiralama işletmesinin kiraya verdiği araçların vergisi gider yazılır.', $f['sonuc']['notlar'], true), true);
$f = $boForm(['muaf' => '1', 'kiraya' => '1', 'yakit' => '10.000', 'mtv' => '5.000']);
$near('bo rent a car MTV gider', [$f['sonuc']['cari']['satirlar']['mtv']['gider'], $f['sonuc']['cari']['gider'], $f['sonuc']['ozet']['toplam']['kkeg']], [5000, 15000, 0]);
// Kiraya veriliyor işaretliyse muaf işaretlenmemiş olsa da kısıtlama yok
$f = $boForm(['kiraya' => '1', 'kira' => '60.000', 'ay_sayisi' => '1', 'yakit' => '10.000', 'mtv' => '5.000']);
$near('bo rent a car muaf sayılır', [$f['sonuc']['kira']['kkeg'], $f['sonuc']['cari']['gider'], $f['sonuc']['ozet']['toplam']['kkeg']], [0, 15000, 0]);
$eq('bo rent a car bayrak', [$f['sonuc']['muaf'], $f['sonuc']['kiraya']], [true, true]);
// Kısıtlamalı araçta kiraya işaretsiz: MTV KKEG, %70 geçerli
$r = Bo::cari(['yakit' => 1000.0, 'mtv' => 500.0], 70.0, false, false);
$near('bo cari MTV kısıtlı', [$r['gider'], $r['kkeg']], [700, 800]);

// Tümü birlikte (2026): kira + amortisman + cari → toplam
$f = $boForm(['kira' => '50.000', 'ay_sayisi' => '6', 'edinim' => '2026-01-15', 'maliyet' => '1.000.000', 'otv' => '400.000', 'kdv' => '280.000', 'vergi' => 'gider', 'yakit' => '100.000', 'mtv' => '10.000']);
$o = $f['sonuc']['ozet'];
$near('bo toplu özet', [$o['kira']['gider'], $o['kira']['kkeg'], $o['vergi']['gider'], $o['amort']['gider'], $o['cari']['gider'], $o['cari']['kkeg'], $o['toplam']['gider'], $o['toplam']['kkeg']],
    [276000, 28800, 680000, 200000, 70000, 40000, 1226000, 68800]);

// Form doğrulaması
$eq('bo boş form', $boForm([]), ['sonuc' => null, 'hata' => null, 'hataAlan' => []]);
$eq('bo hatalı tutar', $boForm(['kira' => '12a'])['hataAlan'], ['kira']);
$eq('bo negatif', $boForm(['yakit' => '-5'])['hata'], 'Tutarlar negatif olamaz.');
$eq('bo ay sayısı', $boForm(['kira' => '40.000', 'ay_sayisi' => '13'])['hata'], 'Kira ödenen ay sayısı 1 ile 12 arasında bir tam sayı olmalıdır.');
$eq('bo gün yok', $boForm(['kira' => '2.000', 'kira_tur' => 'gunluk', 'gun' => ''])['hataAlan'], ['gun']);
$eq('bo kdv oranı', $boForm(['kira' => '40.000', 'kdv_orani' => '120'])['hataAlan'], ['kdv_orani']);
$eq('bo maliyet yok', $boForm(['otv' => '100.000'])['hataAlan'], ['maliyet']);
$eq('bo tarih yok', $boForm(['maliyet' => '1.000.000'])['hata'], 'Edinim tarihini GG.AA.YYYY biçiminde girin.');
$eq('bo tarih GG.AA.YYYY', $boForm(['maliyet' => '1.000.000', 'edinim' => '14.06.2025'])['sonuc']['amort']['kistAy'], 7);
$eq('bo tablo dışı yıl', $boForm(['yil' => '2023', 'maliyet' => '1.000.000', 'edinim' => '2019-05-01'])['hata'], '2019 yılında edinilen araçlar için sınır tablosunda değer yok; tablodaki yıllar: 2020–2026.');

// Hesap dönemi listesi: 2020 – 2030 (son tablo yılı + EK_YIL)
$eq('bo hesap yılları', [Bo::yillar($boT)[0], Bo::yillar($boT)[count(Bo::yillar($boT)) - 1], count(Bo::yillar($boT))], [2020, 2030, 11]);
$eq('bo hesap yılı 2031', $boForm(['yil' => '2031', 'yakit' => '1'])['hata'], 'Hesap dönemini listeden seçin.');
// 2030: 2026'da edinilen aracın son amortisman yılı; kira bölümü bu yılda hesaplanmaz
$f = $boForm(['yil' => '2030', 'edinim' => '2026-03-05', 'maliyet' => '1.800.000', 'vergi' => 'gider', 'yakit' => '10.000']);
$near('bo 2030 amortisman', [$f['sonuc']['ozet']['amort']['gider'], $f['sonuc']['ozet']['amort']['kkeg'], $f['sonuc']['ozet']['vergi']['gider'], $f['sonuc']['ozet']['cari']['gider']],
    [276000 + 46000, 84000 + 14000, 0, 7000]);
$eq('bo 2027 kira yok', $boForm(['yil' => '2027', 'kira' => '40.000']),
    ['sonuc' => null, 'hata' => '2027 yılı kira sınırı sınır tablosunda yok; kira bölümü yalnız 2020–2026 hesap dönemlerinde hesaplanır. Kira bedelini boş bırakın ya da bu yıllardan birini seçin.', 'hataAlan' => ['kira', 'yil']]);

// 2020–2022 sınırları (310, 313, 317 Seri No.lu GV Genel Tebliğleri; 2020 kira GVK metni)
$near('bo 2020 sınırları', array_values($boT[2020]), [5500, 140000, 160000, 300000]);
$near('bo 2021 sınırları', array_values($boT[2021]), [6000, 150000, 170000, 320000]);
$near('bo 2022 sınırları', array_values($boT[2022]), [8000, 200000, 230000, 430000]);
// 2021 kira 8.000 × 12: 72.000 gider, 24.000 aşan, 4.800 KDV
$f = $boForm(['yil' => '2021', 'kira' => '8.000']);
$near('bo 2021 kira', $boPick($f['sonuc']['kira'], ['gider', 'asan', 'kdvKkeg', 'kkeg']), [72000, 24000, 4800, 28800]);
// 2022 Temmuz edinim, vergiler maliyette 500.000 → sınır 430.000; 2022 kıst 6/12 → 43.000 gider; hesap yılı 2024
$f = $boForm(['yil' => '2024', 'edinim' => '2022-07-01', 'maliyet' => '300.000', 'otv' => '120.000', 'kdv' => '80.000']);
$near('bo 2022 edinim 2024 hesap', [$f['sonuc']['amort']['sinirTutar'], $f['sonuc']['amort']['rows'][0]['gider'], $f['sonuc']['ozet']['amort']['gider'], $f['sonuc']['ozet']['amort']['kkeg']],
    [430000, 43000, 86000, 14000]);
$eq('bo ömür', $boForm(['maliyet' => '1.000.000', 'edinim' => '2026-05-01', 'omur' => '0'])['hataAlan'], ['omur']);
$eq('bo hesap yılı', $boForm(['yil' => '2019', 'yakit' => '1'])['hataAlan'], ['yil']);
