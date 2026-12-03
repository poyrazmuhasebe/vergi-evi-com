<?php
declare(strict_types=1);

/** BES devlet katkısı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). Beklenen değerler elle hesaplandı. */

use App\Tools\Besdevlet\Calculator as Bes;

// 2026 sabit paket: asgari 33.030, oran %20 → sınır 79.272, sınıra ulaşan yıllık katkı 396.360
$p26 = Bes::paket(2026, array_fill(0, 12, 33030.0), array_fill(0, 12, 20.0));
$eq('bes sınır 2026', [$p26['sinir'], $p26['sinirKatki'], $p26['sabit']], [79272.0, 396360.0, true]);

// Parametrelerden okunan 2026 değerleri (temel yıl)
$pp = Bes::params(2026);
$eq('bes params 2026', [$pp['sinir'], $pp['sinirKatki']], [79272.0, 396360.0]);

// 1) Sınır altı: 5.000 × 12 → 12.000; kalan hak 67.272
$r = Bes::hesapla(5000, 1, 12, $p26);
$eq('bes sınır altı', [$r['toplamKatki'], $r['devlet'], $r['kesilen'], $r['kalanSinir'], $r['sinirAyi']], [60000.0, 12000.0, 0.0, 67272.0, null]);

// 2) Sınır üstü: 40.000/ay → 8.000/ay; Ocak–Eylül 72.000, Ekim 7.272, Kasım–Aralık 0
$r = Bes::hesapla(40000, 1, 12, $p26);
$eq('bes sınır üstü', [$r['hesaplanan'], $r['devlet'], $r['kesilen'], $r['sinirAyi'], $r['rows'][9]['yatan'], $r['rows'][10]['yatan'], $r['rows'][11]['kumulatif']],
    [96000.0, 79272.0, 16728.0, 10, 7272.0, 0.0, 79272.0]);

// 3) Yıl ortası başlangıç: Temmuz'dan 6 ay
$r = Bes::hesapla(50000, 7, 6, $p26);
$eq('bes yıl ortası sınır altı', [$r['devlet'], $r['sinirAyi'], count($r['rows']), $r['rows'][0]['ay'], $r['sinirAylik']], [60000.0, null, 6, 7, 66060.0]);
$r = Bes::hesapla(70000, 7, 6, $p26);
$eq('bes yıl ortası sınır üstü', [$r['devlet'], $r['sinirAyi'], $r['rows'][5]['yatan'], $r['kesilen']], [79272.0, 12, 9272.0, 4728.0]);

// Tam sınır: aylık 33.030 × 12 → tam 79.272, kesinti yok
$r = Bes::hesapla(33030, 1, 12, $p26);
$eq('bes tam sınır', [$r['devlet'], $r['kesilen'], $r['sinirAyi']], [79272.0, 0.0, null]);

// Yıl içinde oran değişimi (kurgu): Ocak–Haziran %30, Temmuz–Aralık %20; asgari 26.005,50
$pm = Bes::paket(2025, array_fill(0, 12, 26005.5), array_merge(array_fill(0, 6, 30.0), array_fill(0, 6, 20.0)));
$eq('bes karma oran', [$pm['sinir'], $pm['sabit'], $pm['sinirKatki']], [78016.5, false, null]); // 26.005,5×6×0,3 + 26.005,5×6×0,2
$r = Bes::hesapla(1000, 6, 2, $pm);
$eq('bes karma oran aylar', [$r['rows'][0]['yatan'], $r['rows'][1]['yatan'], $r['devlet'], $r['sinirAylik']], [300.0, 200.0, 500.0, null]);

// Kuruş yuvarlama: 1.234,56 × %20 = 246,912 → 246,91
$eq('bes yuvarlama', Bes::hesapla(1234.56, 12, 1, $p26)['devlet'], 246.91);

// Form: boş süre → yıl sonuna kadar; hata eşlemesi
$f = Bes::form(['katki' => '5.000,00', 'ay' => '4', 'sure' => ''], $p26);
$eq('bes form süre boş', [$f['sonuc']['sure'], $f['sonuc']['devlet'], $f['hata']], [9, 9000.0, null]);
$eq('bes form süre taşma', [Bes::form(['katki' => '5000', 'ay' => '10', 'sure' => '4'], $p26)['hata'], Bes::form(['katki' => '5000', 'ay' => '10', 'sure' => '4'], $p26)['hataAlan']], [Bes::H_SURE, ['ay', 'sure']]);
$eq('bes form biçim', Bes::form(['katki' => 'abc', 'ay' => '1', 'sure' => ''], $p26)['hata'], Bes::H_BICIM);
$eq('bes form eksi', Bes::form(['katki' => '-5', 'ay' => '1', 'sure' => ''], $p26)['hata'], Bes::H_BICIM);
$eq('bes form sıfır', Bes::form(['katki' => '0', 'ay' => '1', 'sure' => ''], $p26)['hataAlan'], ['katki']);
$eq('bes form ay', Bes::form(['katki' => '5000', 'ay' => '13', 'sure' => ''], $p26)['hata'], Bes::H_AY);
$eq('bes azami', $err(fn () => Bes::hesapla(2e9, 1, 12, $p26)), Bes::H_AZAMI);
$eq('bes süre 0', $err(fn () => Bes::hesapla(1000, 1, 0, $p26)), Bes::H_SURE);

// Yıl listesi: temel yıl her zaman var
$eq('bes yıllar temel', in_array(\App\Core\Tax::baseYear(), Bes::yillar(), true), true);

// Denetim: sınırı aşan katkı payı sözleşme sürüyorsa izleyen yıla devreder (Yönetmelik md. 7); "verilmez" ifadesi kalmamalı
$r = Bes::hesapla(40000, 1, 12, $p26);
$m = Bes::sinirMesaj($r);
$eq('bes sınır mesajı devir', [str_contains($m, 'Ekim ayında'), str_contains($m, '16.728,00 TL devlet katkısı bu yıl yatmaz'), str_contains($m, 'izleyen yılın ilk günü'), str_contains($m, 'sona ererse devretmez')], [true, true, true, true]);
$eq('bes sınır mesajı altı', str_starts_with(Bes::sinirMesaj(Bes::hesapla(5000, 1, 12, $p26)), 'Yıllık üst sınıra ulaşılmadı; bu yıl için kalan devlet katkısı hakkı 67.272,00 TL. '), true);
$eq('bes kesilen metni', [Bes::kesilenMetin(0.0), Bes::kesilenMetin(16728.0)], ['0,00 TL', '−16.728,00 TL']);
$bm = require dirname(__DIR__, 2) . '/app/tools/besdevlet/meta.php';
$bmMetin = $bm['content'] . json_encode($bm['faq'], JSON_UNESCAPED_UNICODE);
$eq('bes meta devir/kaynak', [str_contains($bmMetin, 'devlet katkısı verilmez'), str_contains($bmMetin, 'devlet katkısı yatırılmaz'), str_contains($bmMetin, 'devreden katkı payı'), str_contains($bmMetin, '10811 sayılı'), str_contains($bmMetin, '33130'), $bm['status'], str_contains($bm['content'], 'beta')],
    [false, false, true, true, true, 'live', false]);

// İkinci tur denetim: önceki yıldan devreden katkı payı (Yönetmelik md. 7/1: 1 Ocak'ta ödenmiş sayılır, sınırı önce o kullanır)
// Devreden 100.000 × %20 = 20.000 (1 Ocak); kalan sınır 59.272. 40.000/ay → 8.000/ay: Ocak–Temmuz 56.000, Ağustos 3.272 → sınır Ağustos'ta
$r = Bes::hesapla(40000, 1, 12, $p26, 100000);
$eq('bes devir', [$r['devirYatan'], $r['devlet'], $r['sinirAyi'], $r['rows'][7]['yatan'], $r['rows'][7]['kumulatif'], $r['hesaplanan'], $r['kesilen'], $r['kalanSinir']],
    [20000.0, 79272.0, 8, 3272.0, 79272.0, 116000.0, 36728.0, 0.0]);
// Devreden sınırı tek başına aşıyor: 500.000 × %20 = 100.000 → 79.272 yatar; hesaplanan 100.000 + 12 × 200 = 102.400 → yatmayan 23.128, sınıra Ocak'ta ulaşılır, yıl içi ödemelere 0
$r = Bes::hesapla(1000, 1, 12, $p26, 500000);
$eq('bes devir sınır üstü', [$r['devirYatan'], $r['sinirAyi'], $r['rows'][0]['yatan'], $r['devlet'], $r['kesilen'], $r['sinirAylik']], [79272.0, 1, 0.0, 79272.0, 23128.0, 0.0]);
// Sınır altı devir: 5.000/ay + devreden 10.000 → 2.000 + 12.000 = 14.000; kalan 65.272; sınıra ulaşan aylık (396.360 − 10.000)/12
$r = Bes::hesapla(5000, 1, 12, $p26, 10000);
$eq('bes devir sınır altı', [$r['devlet'], $r['kalanSinir'], $r['sinirAylik']], [14000.0, 65272.0, 32196.67]);
$eq('bes devir yok varsayılan', [Bes::hesapla(5000, 1, 12, $p26)['devir'], Bes::hesapla(5000, 1, 12, $p26)['devirYatan']], [0.0, 0.0]);
$eq('bes devir eksi', $err(fn () => Bes::hesapla(5000, 1, 12, $p26, -1)), Bes::H_DEVIR);
// Mesaj: devir yoksa uyarı, varsa uygulandığı bilgisi
$m0 = Bes::sinirMesaj(Bes::hesapla(5000, 1, 12, $p26));
$eq('bes mesaj devir uyarısı', str_ends_with($m0, "Önceki yıldan devreden katkı payı 1 Ocak'ta ödenmiş sayılır ve yıllık sınırı önce o kullanır; devreden tutarınız varsa ilgili alana girmezseniz araç onu hesaba katmaz."), true);
$m1 = Bes::sinirMesaj(Bes::hesapla(40000, 1, 12, $p26, 100000));
$eq('bes mesaj devir uygulandı', [str_contains($m1, 'Ağustos ayında'), str_contains($m1, "Önceki yıldan devreden 100.000,00 TL katkı payı 1 Ocak'ta ödenmiş sayıldı"), str_contains($m1, '(20.000,00 TL devlet katkısı)')], [true, true, true]);
// Form (JS kapalı yol): devir alanı
$f = Bes::form(['katki' => '40.000', 'ay' => '1', 'sure' => '', 'devir' => '100.000,00'], $p26);
$eq('bes form devir', [$f['hata'], $f['sonuc']['devirYatan'], $f['sonuc']['sinirAyi']], [null, 20000.0, 8]);
$eq('bes form devir boş', Bes::form(['katki' => '5000', 'ay' => '1', 'sure' => '', 'devir' => ''], $p26)['sonuc']['devir'], 0.0);
$f = Bes::form(['katki' => '5000', 'ay' => '1', 'sure' => '', 'devir' => 'abc'], $p26);
$eq('bes form devir biçim', [$f['hata'], $f['hataAlan']], [Bes::H_DEVIR, ['devir']]);
$eq('bes form devir eksi', Bes::form(['katki' => '5000', 'ay' => '1', 'sure' => '', 'devir' => '-5'], $p26)['hata'], Bes::H_DEVIR);
$eq('bes meta devir notu', str_contains($bm['content'], 'Önceki yıldan devreden katkı payı:</strong>'), true);
