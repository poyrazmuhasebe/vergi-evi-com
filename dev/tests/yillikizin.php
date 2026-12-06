<?php
declare(strict_types=1);

/** Yıllık izin testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Isgunu\Calculator as YiIg;
use App\Tools\Kidem\Calculator as YiKidem;
use App\Tools\Yillikizin\Calculator as Yi;

// $d başka test dosyalarınca ezilebildiği için kendi tarih yardımcısı.
$yiD = static fn (string $s): DateTimeImmutable => new DateTimeImmutable($s, new DateTimeZone('Europe/Istanbul'));
$yiB = YiIg::bayramlar(YiIg::VARSAYILAN_BAYRAMLAR);
$yiMeta = require dirname(__DIR__, 2) . '/app/tools/yillikizin/meta.php';
$yiHak = static fn (string $g, string $h, ?string $dg = null, bool $ya = false, ?float $kul = null): array => Yi::hak($yiD($g), $yiD($h), $dg ? $yiD($dg) : null, $ya, $kul);

// İçerikteki örnek 1: 15.03.2012 giriş, 10.06.1977 doğum, 23.11.2026, 180 gün kullanılmış
$r = $yiHak('2012-03-15', '2026-11-23', '1977-06-10', false, 180.0);
$eq('yi örnek süre', [$r['sure']['yil'], $r['sure']['ay'], $r['sure']['gun']], [14, 8, 9]);
$eq('yi örnek toplam', [$r['tamYil'], $r['toplam'], $r['kalan']], [14, 250, 70.0]);
$eq('yi örnek bu yıl', [$r['buYil']['n'], $r['buYil']['gun'], $r['buYil']['son'], $r['sonraki']], [15, 26, '14.03.2027', null]);
$eq('yi örnek yıllar', array_column($r['yillar'], 'gun'), [14, 14, 14, 14, 14, 20, 20, 20, 20, 20, 20, 20, 20, 20]);
$eq('yi örnek 1. yıl', [$r['yillar'][0]['bas'], $r['yillar'][0]['son'], $r['yillar'][0]['yas']], ['15.03.2012', '14.03.2013', 35]);
$eq('yi içerik örnekleri', [str_contains($yiMeta['content'], '<strong>250 gün</strong>'), str_contains($yiMeta['content'], '<strong>54 gündür</strong>'),
    str_contains($yiMeta['content'], '<strong>11.06.2026 Perşembe</strong>'), str_contains($yiMeta['content'], '<strong>12.103,38 TL</strong>')], [true, true, true, true]);

// İçerikteki örnek 2: 50 yaş kuralı (yılın dolduğu tarihteki yaş)
$r = $yiHak('2023-02-01', '2026-11-23', '1975-01-20');
$eq('yi 50 yaş yıllar', array_map(static fn (array $y): array => [$y['son'], $y['yas'], $y['gun']], $r['yillar']), [['31.01.2024', 49, 14], ['31.01.2025', 50, 20], ['31.01.2026', 51, 20]]);
$eq('yi 50 yaş toplam', [$r['toplam'], $r['buYil']['gun'], $r['sonraki']], [54, 20, ['n' => 15, 'gun' => 26, 'bas' => '01.02.2037', 'son' => '31.01.2038']]);
// 50. doğum günü yılın son gününe denk gelirse kural uygulanır
$eq('yi 50 yaş sınır', $yiHak('2025-02-01', '2026-01-31', '1976-01-31')['yillar'][0]['gun'], 20);
$eq('yi 49 yaş sınır', $yiHak('2025-02-01', '2026-01-31', '1976-02-01')['yillar'][0]['gun'], 14);

// Kademe sınırları: tam 5 yıl → 14, 5 yıl + 1 gün → 20, tam 15 yıl → 26
$r = $yiHak('2021-01-01', '2025-12-31');
$eq('yi tam 5 yıl', [$r['sure']['yil'], $r['sure']['ay'], $r['sure']['gun'], $r['buYil']['gun'], $r['buYil']['n'], $r['toplam']], [5, 0, 0, 14, 5, 70]);
$eq('yi tam 5 yıl sonraki', $r['sonraki'], ['n' => 6, 'gun' => 20, 'bas' => '01.01.2026', 'son' => '31.12.2026']);
$r = $yiHak('2021-01-01', '2026-01-01');
$eq('yi 5 yıl 1 gün', [$r['sure']['gun'], $r['buYil']['gun'], $r['buYil']['n'], $r['toplam'], $r['sonraki']['n'], $r['sonraki']['gun']], [1, 20, 6, 70, 15, 26]);
$r = $yiHak('2021-01-01', '2035-12-31');
$eq('yi tam 15 yıl', [$r['tamYil'], $r['buYil']['gun'], $r['toplam'], $r['sonraki']], [15, 26, 5 * 14 + 9 * 20 + 26, null]);
$eq('yi 15 yıl 1 gün eksik', [$yiHak('2021-01-01', '2035-12-30')['tamYil'], $yiHak('2021-01-01', '2035-12-30')['buYil']['gun']], [14, 26]);
$eq('yi kademe', [Yi::kademe(1), Yi::kademe(5), Yi::kademe(6), Yi::kademe(14), Yi::kademe(15), Yi::kademe(40)], [14, 14, 20, 20, 26, 26]);

// 18 yaş ve altı: 18 dahil, 19'da 14'e döner; sonraki değişiklik 6. yılda 20
$r = $yiHak('2024-09-01', '2026-11-23', '2008-03-10');
$eq('yi 18 yaş', [array_column($r['yillar'], 'yas'), array_column($r['yillar'], 'gun'), $r['buYil']['gun'], $r['sonraki']['n'], $r['sonraki']['gun']], [[17, 18], [20, 20], 14, 6, 20]);

// Yer altı: her yıla +4 (yaş kuralından sonra)
$eq('yi yer altı 15 yıl', $yiHak('2021-01-01', '2035-12-31', null, true)['toplam'], 5 * 18 + 9 * 24 + 30);
$eq('yi yer altı 50 yaş', $yiHak('2025-02-01', '2026-01-31', '1976-01-31', true)['yillar'][0], ['n' => 1, 'bas' => '01.02.2025', 'son' => '31.01.2026', 'yas' => 50, 'gun' => 24, 'neden' => '1–5 yıl, 50 yaş ve üstü (en az 20), yer altı +4']);

// 29 Şubat: giriş yıldönümü 28 Şubat'a çekilir (Ihbar::addMonths ile aynı); doğum günü 1 Mart'ta
$r = $yiHak('2024-02-29', '2026-11-23');
$eq('yi 29 şubat giriş', array_column($r['yillar'], 'son'), ['27.02.2025', '27.02.2026']);
$eq('yi 29 şubat 1 yıl', [$yiHak('2024-02-29', '2025-02-27')['tamYil'], $yiHak('2024-02-29', '2025-02-26')['tamYil']], [1, 0]);
$eq('yi 29 şubat 4. yıl', $yiHak('2024-02-29', '2028-02-28')['yillar'][3]['son'], '28.02.2028');
$eq('yi 29 şubat yaş', [Yi::yas($yiD('2008-02-29'), $yiD('2026-02-28')), Yi::yas($yiD('2008-02-29'), $yiD('2026-03-01')), Yi::yas($yiD('2008-02-29'), $yiD('2028-02-29'))], [17, 18, 20]);
// 1 yıl dolmadan hak yok
$r = $yiHak('2026-03-01', '2026-11-23');
$eq('yi 1 yıl dolmadı', [$r['tamYil'], $r['toplam'], $r['buYil']['n'], $r['buYil']['son'], $r['yillar']], [0, 0, 1, '28.02.2027', []]);
// Kullanılan izin hak edileni aşabilir (kalan negatif) ve ondalık olabilir
$eq('yi kalan negatif', $yiHak('2024-01-01', '2026-11-23', null, false, 30.5)['kalan'], -2.5);

// İzin planı — içerikteki örnek: 2026 Kurban Bayramı (arife 26.05, 27–30.05)
$p = Yi::plan($yiD('2026-05-25'), 10, 5, false, $yiB);
$eq('yi plan kurban 5 gün', [$p['fiiliBas'], $p['bitis'], $p['donus'], $p['donusGun'], $p['takvim'], $p['pazar'], $p['cumartesi'], $p['tatil']],
    ['25.05.2026', '10.06.2026', '11.06.2026', 'Perşembe', 17, 2, 2, 3]);
$eq('yi plan kurban liste', array_column($p['liste'], 'etki'), ['İzin günü sayıldı (yarım gün tatil)', 'İzinden sayılmadı, izin uzadı', 'İzinden sayılmadı, izin uzadı', 'İzinden sayılmadı, izin uzadı', 'Cumartesiye denk geliyor']);
$p = Yi::plan($yiD('2026-05-25'), 10, 6, false, $yiB);
$eq('yi plan kurban 6 gün', [$p['bitis'], $p['donus'], $p['takvim'], $p['pazar'], $p['cumartesi'], $p['tatil']], ['09.06.2026', '10.06.2026', 16, 2, 0, 4]);
$p = Yi::plan($yiD('2026-05-25'), 10, 5, true, $yiB);
$eq('yi plan 5 gün cumartesi sayılır', [$p['bitis'], $p['donus'], $p['cumartesi']], ['09.06.2026', '10.06.2026', 0]);
$eq('yi plan takvim = gün + atlanan', $p['takvim'], 10 + $p['pazar'] + $p['cumartesi'] + $p['tatil']);
// Bayramda başlayan izin ilk sayılan günde başlar
$p = Yi::plan($yiD('2026-05-27'), 1, 5, false, $yiB);
$eq('yi plan bayramda başlangıç', [$p['fiiliBas'], $p['bitis'], $p['donus'], $p['takvim'], $p['tatil'], $p['liste'][0]['etki']], ['01.06.2026', '01.06.2026', '02.06.2026', 1, 0, 'İzin başlamadan önce']);
// Bayramdan hemen önce biten izin: arife işe dönüş günü, arifede biten izinde dönüş bayram sonrası
$p = Yi::plan($yiD('2026-05-25'), 1, 5, false, $yiB);
$eq('yi plan arife dönüş', [$p['donus'], $p['liste'][count($p['liste']) - 1]['etki']], ['26.05.2026', 'İşe dönüş günü (yarım gün tatil)']);
$p = Yi::plan($yiD('2026-05-25'), 2, 5, false, $yiB);
$eq('yi plan bayram sonrası dönüş', [$p['bitis'], $p['donus'], count($p['liste'])], ['26.05.2026', '01.06.2026', 5]);
// Yıl geçişi: 2026 sonu → 2027 (1 Ocak tatil); 2031 bayramları tanımsız uyarısı (tanımlı yıllar 2024–2030)
$p = Yi::plan($yiD('2026-12-28'), 5, 5, false, $yiB);
$eq('yi plan yılbaşı', [$p['bitis'], $p['donus'], $p['tatil'], $p['eksikYillar']], ['04.01.2027', '05.01.2027', 1, []]);
$eq('yi plan eksik yıl', Yi::plan($yiD('2030-12-27'), 5, 6, false, $yiB)['eksikYillar'], [2031]);

// Kullanılmayan izin ücreti — içerikteki örnek ve kıdem aracıyla aynı sonuç
$u = Yi::ucret(45000, 12, 344250, 0, $yiD('2026-11-23'));
$eq('yi ücret örnek', [$u['gunluk'], $u['brut'], $u['sgk'], $u['matrah'], $u['gv'], $u['damga'], $u['net']], [1500.0, 18000.0, 2700.0, 15300.0, 3060.0, 136.62, 12103.38]);
$k = YiKidem::hesapla(['giris' => $yiD('2020-01-01'), 'cikis' => $yiD('2026-03-31'), 'brut' => 30000, 'neden' => 'isci_hakli', 'ek' => true, 'izin' => 10]);
$eq('yi ücret = kıdem izin kalemi', array_diff_key(Yi::ucret(30000, 10, 0, 0, $yiD('2026-03-31')), ['gunluk' => 1]), $k['izin']);
$u = Yi::ucret(60000, 20, 0, 280000, $yiD('2026-11-23'));
$near('yi ücret sgk tavan', [$u['brut'], $u['sgkMatrah'], $u['sgk'], $u['sgkTavanUygulandi']], [40000, 17270, 2590.5, true]);

// Hatalar
$eq('yi hata hesap tarihi', $err(fn () => $yiHak('2026-01-01', '2025-12-31')), 'Hesap tarihi işe giriş tarihinden önce olamaz.');
$eq('yi hata doğum', $err(fn () => $yiHak('2026-01-01', '2026-06-01', '2026-01-01')), 'Doğum tarihi işe giriş tarihinden önce olmalıdır.');
$eq('yi hata 60 yıl', $err(fn () => $yiHak('1950-01-01', '2026-06-01')), 'Hizmet süresi en fazla 60 yıl olabilir.');
$eq('yi hata kullanılan', $err(fn () => $yiHak('2020-01-01', '2026-06-01', null, false, -1.0)), 'Kullanılan izin günü 0 ile 10.000 arasında olmalıdır.');
$eq('yi hata kullanılan 10.000 üstü', [$err(fn () => $yiHak('2020-01-01', '2026-06-01', null, false, 10000.5)), $yiHak('2020-01-01', '2026-06-01', null, false, 10000.0)['kullanilan']],
    ['Kullanılan izin günü 0 ile 10.000 arasında olmalıdır.', 10000.0]);
$eq('yi hata plan gün', [$err(fn () => Yi::plan($yiD('2026-01-05'), 0, 5, false, $yiB)), $err(fn () => Yi::plan($yiD('2026-01-05'), 121, 5, false, $yiB))],
    ['İzin gün sayısı 1 ile 120 arasında tam sayı olmalıdır.', 'İzin gün sayısı 1 ile 120 arasında tam sayı olmalıdır.']);
$eq('yi hata çalışma', $err(fn () => Yi::plan($yiD('2026-01-05'), 5, 7, false, $yiB)), 'Haftalık çalışma gününü seçin: 6 gün ya da 5 gün.');
$eq('yi hata ücret gün', $err(fn () => Yi::ucret(30000, 0, 0, 0, $yiD('2026-01-05'))), 'Kullanılmayan izin gününü girin (0\'dan büyük olmalı).');
$eq('yi hata ücret 366', $err(fn () => Yi::ucret(30000, 366, 0, 0, $yiD('2026-01-05'))), 'Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.');

// JS kapalıyken sorgu okuma (Calculator::sorgu): hata mesajı ve işaretlenecek alanlar
$yiBugun = $yiD('2026-11-23');
$s = Yi::sorgu([], $yiBugun, $yiB);
$eq('yi sorgu boş', [$s['girdi'], $s['sonuc'], $s['hata'], $s['islem'], $s['in']['hesap'], $s['in']['calisma']], [false, null, null, 'hak', '2026-11-23', '5']);
$s = Yi::sorgu(['islem' => 'hak', 'giris' => '2012-03-15', 'hesap' => '2026-11-23', 'dogum' => '1977-06-10', 'kullanilan' => '180'], $yiBugun, $yiB);
$eq('yi sorgu hak', [$s['hata'], $s['sonuc']['toplam'], $s['sonuc']['kalan']], [null, 250, 70.0]);
$s = Yi::sorgu(['islem' => 'plan', 'bas' => '2026-05-25', 'gun' => '10', 'calisma' => '5'], $yiBugun, $yiB);
$eq('yi sorgu plan', [$s['hata'], $s['sonuc']['donus']], [null, '11.06.2026']);
$s = Yi::sorgu(['islem' => 'ucret', 'brut' => '45.000,00', 'izinGun' => '12', 'kum' => '344.250,00', 'sgkAy' => ''], $yiBugun, $yiB);
$eq('yi sorgu ücret', [$s['hata'], $s['sonuc']['net']], [null, 12103.38]);
$yiH = static fn (array $q): array => array_values(array_slice(Yi::sorgu($q, $yiBugun, $yiB), 3, 2));
$eq('yi sorgu hata giriş', $yiH(['islem' => 'hak', 'giris' => '']), ['İşe giriş tarihini seçin.', ['giris']]);
$eq('yi sorgu hata doğum', $yiH(['islem' => 'hak', 'giris' => '2020-01-01', 'dogum' => '2000-02-30']), ['Doğum tarihini geçerli biçimde seçin ya da boş bırakın.', ['dogum']]);
$eq('yi sorgu hata sıra', $yiH(['islem' => 'hak', 'giris' => '2027-01-01', 'hesap' => '2026-01-01'])[1], ['giris', 'hesap']);
$eq('yi sorgu hata kullanılan', $yiH(['islem' => 'hak', 'giris' => '2020-01-01', 'kullanilan' => 'abc'])[1], ['kullanilan']);
$eq('yi sorgu hata kullanılan 10.001', $yiH(['islem' => 'hak', 'giris' => '2020-01-01', 'kullanilan' => '10001']), ['Kullanılan izin günü 0 ile 10.000 arasında olmalıdır.', ['kullanilan']]);
$eq('yi sorgu hata gün', $yiH(['islem' => 'plan', 'bas' => '2026-05-25', 'gun' => '2,5']), ['İzin gün sayısı 1 ile 120 arasında tam sayı olmalıdır.', ['gun']]);
$eq('yi sorgu hata çalışma', $yiH(['islem' => 'plan', 'bas' => '2026-05-25', 'gun' => '5', 'calisma' => '4'])[1], ['calisma']);
$eq('yi sorgu hata brüt', $yiH(['islem' => 'ucret', 'brut' => 'abc', 'izinGun' => '5']), ['Aylık brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', ['brut']]);
$eq('yi sorgu hata izin', $yiH(['islem' => 'ucret', 'brut' => '30000', 'izinGun' => '400'])[1], ['izinGun']);
$eq('yi sorgu hata kümülatif', $yiH(['islem' => 'ucret', 'brut' => '30000', 'izinGun' => '5', 'kum' => '-1'])[1], ['kum']);
$eq('yi sorgu hata işlem', $yiH(['islem' => 'xyz']), ['Hesap türünü seçin: hak edilen izin, izin planı ya da kullanılmayan izin ücreti.', ['islem']]);

// İzin ücretinin SGK sınırı: çıkış ayının prim günü × günlük üst sınır (5510 md. 82); prim günü boşsa 30 (aylık tavan, eski davranış)
$u = Yi::ucret(250000, 20, 1275000, 83333.33, $yiD('2026-07-10'), 10.0);
$eq('yi ücret prim günü 10', [$u['brut'], $u['sgkGun'], $u['sgkSinir'], $u['sgkMatrah'], $u['sgkTavanUygulandi'], $u['sgk'], $u['matrah']], [166666.67, 10.0, 99090.0, 15756.67, true, 2363.5, 164303.17]);
$u = Yi::ucret(250000, 20, 1275000, 83333.33, $yiD('2026-07-10'));
$eq('yi ücret prim günü boş = 30', [$u['sgkGun'], $u['sgkSinir'], $u['sgkMatrah'], $u['sgkTavanUygulandi'], $u['sgk']], [30.0, 297270.0, 166666.67, false, 25000.0]);
$eq('yi ücret prim günü 0', Yi::ucret(30000, 10, 0, 0, $yiD('2026-07-10'), 0.0)['sgk'], 0.0);
$eq('yi hata prim günü 31', $err(fn () => Yi::ucret(30000, 10, 0, 0, $yiD('2026-07-10'), 31.0)), 'Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.');
$s = Yi::sorgu(['islem' => 'ucret', 'brut' => '250.000', 'izinGun' => '20', 'kum' => '1.275.000', 'sgkAy' => '83.333,33', 'sgkGun' => '10'], $yiBugun, $yiB);
$eq('yi sorgu prim günü', [$s['hata'], $s['sonuc']['sgk'], $s['in']['sgkGun']], [null, 2363.5, '10']);
$eq('yi sorgu hata prim günü', $yiH(['islem' => 'ucret', 'brut' => '30000', 'izinGun' => '5', 'sgkGun' => '31']), ['Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.', ['sgkGun']]);
$eq('yi sorgu hata prim günü biçim', $yiH(['islem' => 'ucret', 'brut' => '30000', 'izinGun' => '5', 'sgkGun' => 'abc']), ['Çıkış ayının prim gününü yalnızca rakamla girin (ör. 30).', ['sgkGun']]);
