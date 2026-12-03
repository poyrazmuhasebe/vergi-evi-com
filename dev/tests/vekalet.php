<?php
declare(strict_types=1);

/** Vekalet ücreti (app/tools/vekalet): mevzuat dosyasındaki çözülmüş örnekler E1–E16 (docs/arastirma/yeni-araclar/vekalet-ucreti-hesaplama.md §4), tarife seçimi, hatalar. */

use App\Tools\Vekalet\Calculator as Vk;

$vkT = Vk::tarifeler(Vk::varsayilanJson());
$vkK = Vk::katsayilar('');
$vk27 = Vk::tarifeAt($vkT, '2026-11-15');
$vk26 = Vk::tarifeAt($vkT, '2026-10-20');
$eq('vekalet tarife seçimi', [$vk27['rg'], $vk26['rg'], Vk::tarifeAt($vkT, '2026-11-03')['rg'], Vk::tarifeAt($vkT, '2026-11-02')['rg'], Vk::tarifeAt($vkT, '2025-11-03')],
    ['03.11.2026/33419', '04.11.2025/33067', '03.11.2026/33419', '04.11.2025/33067', null]);
$vkU = static fn (array $t, array $g): array => (static function (array $r): array { unset($r['dilimler']); return $r; })(Vk::hesapla($g, $t, $vkK));
$dava = ['tur' => 'dava', 'mahkeme' => 'asliye', 'red' => 0.0];

$near('vekalet E1', $vkU($vk27, ['kabul' => 1000000.0] + $dava)['ucret'], 158000);
$near('vekalet E2 (2026 tarifesi)', $vkU($vk26, ['kabul' => 1000000.0] + $dava)['ucret'], 156000);
$r = $vkU($vk27, ['kabul' => 200000.0] + $dava);
$near('vekalet E3 maktu taban', [$r['nispi'], $r['ucret'], $r['uygulanan']], [32000, 62000, 2]);
$r = $vkU($vk27, ['kabul' => 950000.0, 'red' => 50000.0] + $dava);
$near('vekalet E4 kısmen', [$r['ucret'], $r['nispi_red'], $r['davali_ucret']], [150500, 8000, 50000]);
$r = $vkU($vk27, ['kabul' => 600000.0, 'red' => 400000.0, 'maddi' => true] + $dava);
$near('vekalet E5 maddi', [$r['ucret'], $r['davali_ucret']], [96000, 64000]);
$near('vekalet E6 erken', $vkU($vk27, ['kabul' => 1000000.0, 'erken' => true] + $dava)['ucret'], 79000);
$near('vekalet E7 tahliye', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tahliye', 'aylik' => 30000.0])['ucret'], 57600);
$near('vekalet E8 kira tespiti', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tespit', 'aylik' => 35000.0, 'eski_kira' => 20000.0])['ucret'], 40000);
$near('vekalet E9 icra maktu', [$vkU($vk27, ['tur' => 'icra', 'takip' => 50000.0])['ucret'], $vkU($vk27, ['tur' => 'icra', 'takip' => 50000.0, 'odeme' => true])['ucret']], [12500, 9375]);
$near('vekalet E10 kesinleşen sınırı', $vkU($vk27, ['tur' => 'icra', 'takip' => 8000.0, 'kesinlesen' => 8000.0])['ucret'], 8000);
$near('vekalet E11 icra nispi', [$vkU($vk27, ['tur' => 'icra', 'takip' => 300000.0])['ucret'], $vkU($vk27, ['tur' => 'icra', 'takip' => 300000.0, 'odeme' => true])['ucret']], [48000, 36000]);
$near('vekalet E12 tahliye takibi', [$vkU($vk27, ['tur' => 'icra', 'tahliye' => true])['ucret'], $vkU($vk27, ['tur' => 'icra', 'tahliye' => true, 'odeme' => true])['ucret']], [26000, 19500]);
$near('vekalet E13/E14 son dilim', [$vkU($vk27, ['kabul' => 30000000.0] + $dava)['ucret'], $vkU($vk26, ['kabul' => 30000000.0] + $dava)['ucret']], [1708000, 1356000]);
$r = $vkU($vk27, ['kabul' => 123456.78] + $dava);
$near('vekalet E15 kuruş', [$r['nispi'], $r['ucret']], [19753.08, 62000]);
$near('vekalet E16 maktu iş', $vkU($vk27, ['tur' => 'maktu', 'mahkeme' => 'asliye'])['ucret'], 62000);
// Kenarlar: eşik tam sınırda (maktu), 2026'da eşik 56.250; birinci bölüm işi konusu para olsa da maktu; maddi tazminat tamamen ret → maktu
$near('vekalet eşik sınırı', [$vkU($vk27, ['tur' => 'icra', 'takip' => 78125.0])['ucret'], $vkU($vk27, ['tur' => 'icra', 'takip' => 78125.01])['ucret'], $vkU($vk26, ['tur' => 'icra', 'takip' => 56250.0])['ucret']], [12500, 12500, 9000]);
$near('vekalet birinci bölüm', $vkU($vk27, ['mahkeme' => 'ortakligin_giderilmesi', 'kabul' => 5000000.0] + $dava)['ucret'], 52000);
$near('vekalet maddi tamamen ret', $vkU($vk27, ['kabul' => 0.0, 'red' => 1000000.0, 'maddi' => true] + $dava)['davali_ucret'], 62000);
$eq('vekalet dilim dökümü', count(Vk::hesapla(['kabul' => 1000000.0] + $dava, $vk27, $vkK)['dilimler']), 2);
// Hatalar
$eq('vekalet tür', $err(fn () => Vk::hesapla(['tur' => 'x'], $vk27, $vkK)), 'Hesap türünü seçin.');
$eq('vekalet tutar yok', $err(fn () => Vk::hesapla(['kabul' => 0.0] + $dava, $vk27, $vkK)), 'Kabul edilen ya da reddedilen tutarı girin.');
$eq('vekalet kesinleşen', $err(fn () => Vk::hesapla(['tur' => 'icra', 'takip' => 100.0, 'kesinlesen' => 200.0], $vk27, $vkK)), "Kesinleşen miktar 0'dan büyük ve takip tutarından fazla olmamalı.");
$eq('vekalet tespit', $err(fn () => Vk::hesapla(['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tespit', 'aylik' => 10.0, 'eski_kira' => 20.0], $vk27, $vkK)), 'Tespit edilen kira, eski kiradan büyük olmalı.');
// Form yolu: tarih, eski tarih, biçim
$q = Vk::sorgu(['tur' => 'dava', 'mahkeme' => 'asliye', 'tarih' => '2026-10-20', 'kabul' => '1.000.000'], $vkT, $vkK, '2026-12-02');
$near('vekalet sorgu 2026', $q['sonuc']['ucret'], 156000);
$eq('vekalet sorgu eski tarih', Vk::sorgu(['tur' => 'dava', 'tarih' => '2025-01-01', 'kabul' => '1'], $vkT, $vkK, '2026-12-02')['hata'], Vk::EN_ESKI_HATA);
$eq('vekalet sorgu tarih biçimi', Vk::sorgu(['tur' => 'dava', 'tarih' => '2026-02-30', 'kabul' => '1'], $vkT, $vkK, '2026-12-02')['hataAlan'], ['tarih']);
$eq('vekalet boş açılış', Vk::sorgu([], $vkT, $vkK, '2026-12-02')['dolu'], false);
$eq('vekalet bozuk tarife → varsayılan', count(Vk::tarifeler('[{"yururluk":"x"}]')), 2);
$eq('vekalet icraUcreti (ortak giriş)', Vk::icraUcreti(300000.0, null, false, '2026-12-02')['ucret'] ?? null, 48000.0);
// Denetim A (M1): kira, tahliye, nafaka — md. 9/1 maktu taban, yıllık tutar tavanı yok
$near('vekalet M1 2026 tahliye 2.000', $vkU($vk26, ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tahliye', 'aylik' => 2000.0])['ucret'], 30000);
$near('vekalet M1 2027 kira tespiti 11.000/10.000', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tespit', 'aylik' => 11000.0, 'eski_kira' => 10000.0])['ucret'], 40000);
$near('vekalet M1 2027 nafaka 3.000 aile', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'asliye', 'kira_tur' => 'nafaka', 'aylik' => 3000.0])['ucret'], 62000);
$eq('vekalet M1 uygulanan maktu taban', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'asliye', 'kira_tur' => 'nafaka', 'aylik' => 3000.0])['uygulanan'], 2.0);
$near('vekalet M1 erken yarısı', $vkU($vk27, ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'kira_tur' => 'tahliye', 'aylik' => 2000.0, 'erken' => true])['ucret'], 20000);
// Denetim A (m1): eksik seçim JS ile aynı hata
$eq('vekalet sorgu tür eksik', Vk::sorgu(['kabul' => '1.000'], $vkT, $vkK, '2026-12-02')['hata'], 'Hesap türünü seçin.');
