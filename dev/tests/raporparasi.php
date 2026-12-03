<?php
declare(strict_types=1);

/** Rapor parası (App\Tools\Raporparasi\RaporParasi) — dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Raporparasi\RaporParasi as Rp;

// Sabit 2026 parametreleri (meta.php varsayılanları, asgari ücret 33.030, tavan katsayısı 9)
$rp = ['asgari' => 33030.0, 'tavanKatsayi' => 9.0, 'primSarti' => 90, 'sinirGun' => 180, 'beklemeGun' => 2, 'analikTekil' => 168, 'analikCogul' => 182];
// İçerikteki örnekler: 540.000 / 360 = 1.500
$r = Rp::hesapla('hastalik', 540000, 360, 0, 10, 'ayakta', false, $rp);
$near('rapor hastalık 10 ayakta', [$r['gk'], $r['gunlukAyakta'], $r['bekleme'], $r['ayaktaGun'], $r['toplam']], [1500, 1000, 2, 8, 8000]);
$r = Rp::hesapla('hastalik', 540000, 360, 5, 10, 'yatarak', false, $rp);
$near('rapor hastalık yatarak başlangıç', [$r['gunlukYatarak'], $r['yatarakGun'], $r['ayaktaGun'], $r['toplam']], [750, 3, 10, 12250]);
$near('rapor iş kazası', Rp::hesapla('iskazasi', 540000, 360, 0, 10, 'ayakta', false, $rp)['toplam'], 10000);
$near('rapor analık tekil/çoğul', [Rp::hesapla('analik', 540000, 360, 0, 0, 'ayakta', false, $rp)['toplam'], Rp::hesapla('analik', 540000, 360, 0, 0, 'ayakta', true, $rp)['toplam']], [168000, 182000]);
// 180 gün kuralı: 450.000 / 150 = 3.000 → 2 × 1.101 = 2.202
$r = Rp::hesapla('hastalik', 450000, 150, 0, 3, 'ayakta', false, $rp);
$near('rapor 180 gün sınırı', [$r['gk'], $r['gunlukAyakta'], $r['sinir']], [2202, 1468, '180']);
// Kenar: üst ve alt sınır (2026: 9.909 / 1.101)
$r = Rp::hesapla('iskazasi', 4000000, 360, 1, 1, 'ayakta', false, $rp);
$near('rapor üst sınır', [$r['gk'], $r['gunlukAyakta'], $r['gunlukYatarak'], $r['sinir']], [9909, 6606, 4954.5, 'ust']);
$near('rapor alt sınır', Rp::hesapla('iskazasi', 100000, 360, 0, 1, 'ayakta', false, $rp)['gunlukAyakta'], 734);
// Kenar: hastalıkta 90 gün şartı; iş kazasında aranmaz
$r = Rp::hesapla('hastalik', 89 * 1500, 89, 0, 10, 'ayakta', false, $rp);
$eq('rapor 90 gün şartı', [$r['hak'], $r['toplam'], Rp::hesapla('iskazasi', 89 * 1500, 89, 0, 10, 'ayakta', false, $rp)['hak']], [false, 0.0, true]);
// Kenar: 2 günlük hastalık raporunda ödenek yok
$eq('rapor 2 gün', Rp::hesapla('hastalik', 540000, 360, 0, 2, 'ayakta', false, $rp)['toplam'], 0.0);
// Hatalar
$eq('rapor gün yok', $err(fn () => Rp::hesapla('hastalik', 540000, 360, 0, 0, 'ayakta', false, $rp)), 'Yatarak ya da ayakta tedavi gün sayısını girin.');
$eq('rapor prim 0', $err(fn () => Rp::hesapla('hastalik', 540000, 0, 0, 5, 'ayakta', false, $rp)), 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.');
$rm = require dirname(__DIR__, 2) . '/app/tools/raporparasi/meta.php';
$eq('rapor meta', [$rm['slug'], str_contains($rm['content'], '12.250,00'), str_contains($rm['content'], '7537')], ['rapor-parasi-hesaplama', true, true]);
