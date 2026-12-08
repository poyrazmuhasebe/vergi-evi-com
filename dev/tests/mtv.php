<?php
declare(strict_types=1);

/** MTV hesaplama testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err, $d kullanılır). */

use App\Core\Tax;
use App\Tools\Mtv\Calculator as Mtv;

Tax::setDate(new DateTimeImmutable('2026-12-31'));
$mp = Mtv::params();
Tax::setDate(null);
$mtv = static fn (array $in, int $yil = 2026): array => Mtv::hesapla($in + ['elektrik' => false], $mp, $yil);
$oto = static fn (float $cc, int $model, string $tescil, ?float $deger = null, array $ek = []): array
    => $mtv(['tur' => 'otomobil', 'cc' => $cc, 'model' => $model, 'tescil' => $d($tescil), 'deger' => $deger] + $ek);
$pick = static fn (array $r): array => [$r['satir'], $r['yas'], $r['yillik'], $r['ocak'], $r['temmuz']];

// Parametreler: 2026 dönemi meta.php değerleriyle aynı (Seri No: 58 tebliği)
$eq('mtv param 1. satır', $mp['t1']['gruplar'][0]['satirlar'][0], [5750, 4010, 2238, 1689, 593]);
$eq('mtv param 20. satır', $mp['t1']['gruplar'][8]['satirlar'][1], [274415, 205781, 121873, 54769, 21251]);
$eq('mtv param 2026 sınırları', $mp['sinir']['2026'][8], [3683200]);
$eq('mtv param elektrikli oranı', $mp['eOran'], 25.0);

// İçerik örneği 1: 1.598 cm³, 2024 model, 10.05.2024 tescil, 450.000 TL → 2024 sınırı 316.400 aşıldı → 6. satır, 1–3 yaş
$r = $oto(1598, 2024, '2024-05-10', 450000);
$near('mtv içerik örneği 1', $pick($r), [6, 3, 12028, 6014, 6014]);
$eq('mtv içerik örneği 1 vadeler', [$r['vadeOcak'], $r['vadeTemmuz'], $r['notlar']], ['31.01.2026', '31.07.2026', []]);
// Aynı taşıt 2026'da tescil edilseydi 2026 sınırlarıyla 5. satır (309.100–541.500)
$near('mtv tescil yılı sınırı farkı', $oto(1598, 2026, '2026-01-15', 450000)['yillik'], 11023);
// İçerik örneği 2: 2015 model 1.461 cm³ dizel, I/A, 12 yaş → 3.077, taksit 1.538,50
$r = $oto(1461, 2015, '2015-04-01');
$near('mtv içerik örneği 2', [$r['satir'], $r['yas'], $r['yillik'], $r['ocak'], $r['temmuz']], [2, 12, 3077, 1538.5, 1538.5]);
$eq('mtv I/A tarifesi', str_starts_with($r['tarife'], '(I/A)'), true);
// İçerik örneği 3: elektrikli 160 kW, 2025 model/tescil, 1.500.000 TL → 13. satır × %25 = 16.043,75
$r = $mtv(['tur' => 'otomobil', 'elektrik' => true, 'kw' => 160, 'model' => 2025, 'tescil' => $d('2025-02-20'), 'deger' => 1500000]);
$near('mtv içerik örneği 3 elektrikli', [$r['satir'], $r['tarifeTutari'], $r['yillik'], $r['ocak'], $r['temmuz']], [13, 64175, 16043.75, 8021.88, 8021.87]);

// Değer dilimi sınırları ("aşmayanlar" dahil): 2026 tescil, 1300 cm³, 1 yaş
$near('mtv değer sınırına eşit', $oto(1300, 2026, '2026-01-10', 309100)['satir'], 1);
$near('mtv değer sınırını 1 kuruş aşan', $oto(1300, 2026, '2026-01-10', 309100.01)['satir'], 2);
$near('mtv üst dilim', [$oto(1300, 2026, '2026-01-10', 541500.01)['satir'], $oto(1300, 2026, '2026-01-10', 541500)['satir']], [3, 2]);
// cc sınırları: 1300 → 1. grup, 1301 → 2. grup (4. satır); 4000 → 17. satır, 4001 → 19. satır
$near('mtv cc 1300/1301', [$oto(1300, 2026, '2026-01-10', 100000)['yillik'], $oto(1301, 2026, '2026-01-10', 100000)['yillik']], [5750, 10016]);
$near('mtv cc 4000/4001', [$oto(4000, 2026, '2026-01-10', 100000)['satir'], $oto(4001, 2026, '2026-01-10', 100000)['satir']], [17, 19]);
// Yaş geçişleri (model yılında 1 yaş): 2023 model 2026'da 4 → 4–6 sütunu; 2024 → 3; 2011 → 16; 2012 → 15
$near('mtv yaş 3/4', [$oto(1598, 2024, '2024-05-10', 450000)['yillik'], $oto(1598, 2023, '2024-05-10', 450000)['yillik']], [12028, 9012]);
$near('mtv yaş 15/16 (I/A)', [$oto(1598, 2012, '2012-03-01')['yillik'], $oto(1598, 2011, '2012-03-01')['yillik']], [3077, 1181]);
$eq('mtv gelecek model yılı 1 yaş', $oto(1598, 2027, '2026-03-01', 450000)['yas'], 1);
// 2018 öncesi/sonrası ayrımı: 31.12.2017 → I/A (1601–1800, 1–3: 17.705 değil yaş 9 → 8.145); 01.01.2018 → I tarife (2018 sınırı 100.000)
$near('mtv 31.12.2017 tescil', $oto(1750, 2018, '2017-12-31')['yillik'], 8145);
$near('mtv 01.01.2018 tescil', [$oto(1750, 2018, '2018-01-01', 100000)['satir'], $oto(1750, 2018, '2018-01-01', 100001)['satir']], [7, 8]);
// Kasko kuralı (I/A): 1301–1600, 1–3 yaş değil; 2016 model 11 yaş → 4.354; kasko 80.000 × %5 = 4.000 < 4.354 → önceki satır 2.238
$r = $oto(1461, 2016, '2016-06-01', null, ['kasko' => 80000]);
$near('mtv kasko %5 kuralı', [$r['satir'], $r['yillik']], [1, 2238]);
$near('mtv kasko eşik altı', $oto(1461, 2016, '2016-06-01', null, ['kasko' => 100000])['yillik'], 4354);
// Motosiklet: 250 → 1. satır, 251 → 2.; 99 cm³ kapsam dışı; elektrikli 15 kW → 1. satır × %25
$near('mtv motosiklet 250/251', [$mtv(['tur' => 'motosiklet', 'cc' => 250, 'model' => 2025, 'tescil' => $d('2025-03-01')])['yillik'], $mtv(['tur' => 'motosiklet', 'cc' => 251, 'model' => 2025, 'tescil' => $d('2025-03-01')])['yillik']], [1069, 2214]);
$r = $mtv(['tur' => 'motosiklet', 'cc' => 99, 'model' => 2025, 'tescil' => $d('2025-03-01')]);
$eq('mtv motosiklet 100 cm³ altı', [$r['yillik'], $r['kapsamDisi'] !== null], [0.0, true]);
$near('mtv elektrikli motosiklet', $mtv(['tur' => 'motosiklet', 'elektrik' => true, 'kw' => 15, 'model' => 2025, 'tescil' => $d('2025-03-01')])['yillik'], 267.25);
// (II) sayılı tarife: panelvan 1.900 / 1.901 cm³ (1–6 yaş); kamyonet 3.500 kg, 7 yaş; elektrikli panelvan 116 kW
$near('mtv panelvan 1900/1901', [$mtv(['tur' => 'panelvan', 'cc' => 1900, 'model' => 2021, 'tescil' => $d('2021-05-05')])['yillik'], $mtv(['tur' => 'panelvan', 'cc' => 1901, 'model' => 2021, 'tescil' => $d('2021-05-05')])['yillik']], [9167, 13876]);
$near('mtv kamyonet 3.500 kg 7 yaş', $mtv(['tur' => 'kamyonet', 'kg' => 3500, 'model' => 2020, 'tescil' => $d('2020-02-01')])['yillik'], 7234);
$near('mtv elektrikli panelvan', $mtv(['tur' => 'panelvan', 'elektrik' => true, 'kw' => 116, 'model' => 2024, 'tescil' => $d('2024-02-01')])['yillik'], 3469);
$near('mtv otobüs 46 kişi 16 yaş', $mtv(['tur' => 'otobus', 'koltuk' => 46, 'model' => 2010, 'tescil' => $d('2010-02-01')])['yillik'], 13876);
// Yıl içinde ilk tescil: Ağustos → yalnızca Temmuz taksiti; Mart → tamamı, Ocak taksiti 1 ay içinde
$r = $oto(1598, 2026, '2026-08-15', 450000);
$near('mtv ikinci yarı tescil', [$r['yillik'], $r['ocak'], $r['temmuz'], $r['buYil']], [11023, 0, 5511.5, 5511.5]);
$eq('mtv ilk yarı tescil vade', $oto(1598, 2026, '2026-03-15', 450000)['vadeOcak'], 'Tescilden itibaren 1 ay içinde');

// Hatalar
$eq('mtv değer eksik', $err(fn () => $oto(1598, 2024, '2024-05-10')), 'Taşıt değerini girin (KDV hariç ilk iktisap bedeli); 2018 ve sonrası tescilli otomobillerde zorunludur.');
$eq('mtv tescil vergi yılından sonra', $err(fn () => $oto(1598, 2026, '2027-01-05', 450000)), 'İlk tescil tarihi seçilen vergi yılından (2026) sonra olamaz.');
$eq('mtv model yılı', $err(fn () => $oto(1598, 2028, '2026-01-05', 450000)), 'Model yılı 1900 ile 2027 arasında olmalıdır.');
$eq('mtv sınırı tanımsız yıl', $err(fn () => Mtv::hesapla(['tur' => 'otomobil', 'cc' => 1598, 'model' => 2027, 'tescil' => $d('2027-02-01'), 'deger' => 1], $mp, 2027)), '2027 yılında tescil edilen otomobillerin taşıt değeri dilim sınırları henüz sitede yok; bu taşıtın vergisi hesaplanamıyor.');
$eq('mtv form: geçersiz cc', $err(fn () => Mtv::formdan(['tur' => 'otomobil', 'cc' => '1,5,9', 'model' => '2024', 'tescil' => '2024-05-10'], $mp, 2026)), 'Motor silindir hacmini cm³ olarak girin (ör. 1.598).');
$eq('mtv form: geçersiz tarih', $err(fn () => Mtv::formdan(['tur' => 'otomobil', 'cc' => '1598', 'model' => '2024', 'tescil' => '2024-02-30'], $mp, 2026)), 'İlk tescil tarihi geçerli bir tarih olmalıdır.');
$eq('mtv form: tür', $err(fn () => Mtv::formdan(['tur' => 'traktor', 'model' => '2024'], $mp, 2026)), 'Taşıt türünü listeden seçin.');
$near('mtv form: Türkçe sayı', Mtv::formdan(['tur' => 'otomobil', 'motor' => 'icten', 'cc' => '1.598', 'model' => '2024', 'tescil' => '2024-05-10', 'deger' => '450.000,00'], $mp, 2026)['yillik'], 12028);
