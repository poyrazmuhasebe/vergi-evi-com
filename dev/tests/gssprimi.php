<?php
declare(strict_types=1);

/**
 * GSS primi (app/tools/gssprimi). Örnekler: docs/arastirma/yeni-araclar/gss-primi-hesaplama.md §4 (5510 md. 60/1-g, 80, 81/1-f;
 * 10602 s. CK: 01.12.2025'ten %6). Asgari ücret tablosu sabit verilir (2025: 26.005,50; 2026: 33.030).
 */

use App\Tools\Gssprimi\Calculator as Gss;

$gT = [];
for ($i = 1; $i <= 12; $i++) {
    $gT[sprintf('2025-%02d-01', $i)] = 26005.5;
}
for ($i = 1; $i <= 12; $i++) {
    $gT[sprintf('2026-%02d-01', $i)] = 33030.0;
}
$gs = static fn (string $bas, float $n = 1.0, bool $gt = false, ?float $kisi = null, ?float $gelir = null): array => Gss::hesapla($bas, $n, $gt, $kisi, $gelir, $gT);

// Kurulu parametrelerle tablo: 2025 geçmiş tablodan, 2026 asgari_ucret_brut; 2027 yayımlanmadığı için yok
$tab = Gss::asgariTablosu();
$eq('gss: kurulu tablo', [$tab['2025-01-01'] ?? null, $tab['2025-12-01'] ?? null, $tab['2026-12-01'] ?? null, isset($tab['2027-01-01']), isset($tab['2024-12-01'])],
    [26005.5, 26005.5, 33030.0, false, false]);
// Örnek 1: Aralık 2026 → 1.981,80
$r = $gs('2026-12-01');
$eq('gss ö1: Aralık 2026', [$r['ilkPrim'], $r['toplam'], $r['aySayisi'], $r['rows'][0]['oran']], [1981.8, 1981.8, 1.0, 6.0]);
// Örnek 2: 2026 yılı → 23.781,60
$r = $gs('2026-01-01', 12);
$eq('gss ö2: 2026 yılı', [$r['toplam'], $r['sonPrim'], count($r['rows'])], [23781.6, 1981.8, 12]);
// Örnek 3: gelir testi 30.000 / 3 → devlet öder
$r = $gs('2026-12-01', 1, true, 3.0, 30000.0);
$eq('gss ö3: gelir testi altında', [$r['ilkPrim'], $r['kisiBasi'], $r['ilkEsik'], $r['devletAy']], [0.0, 10000.0, 11010.0, 1.0]);
// Örnek 4: 45.000 / 4 → 11.250 ≥ 11.010 → 1.981,80
$r = $gs('2026-12-01', 1, true, 4.0, 45000.0);
$eq('gss ö4: gelir testi üstünde', [$r['ilkPrim'], $r['kisiBasi'], $r['devletAy']], [1981.8, 11250.0, 0.0]);
// Eşitlik "az değil": 33.030 / 3 = 11.010 → prim öder
$eq('gss: eşikte prim öder', $gs('2026-12-01', 1, true, 3.0, 33030.0)['ilkPrim'], 1981.8);
// Örnek 5–6: Kasım 2025 %3 → 780,17; Aralık 2025 %6 → 1.560,33
$r = $gs('2025-11-01', 2);
$eq('gss ö5-6: oran geçişi', [$r['rows'][0]['oran'], $r['ilkPrim'], $r['rows'][1]['oran'], $r['sonPrim'], $r['toplam']], [3.0, 780.17, 6.0, 1560.33, 2340.5]);
// Yıl geçişi: Kasım 2025 – Ocak 2026 (asgari ücret değişir)
$r = $gs('2025-11-01', 3);
$eq('gss: yıl geçişi', array_column($r['rows'], 'prim'), [780.17, 1560.33, 1981.8]);
// Form yolu
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '12', 'ay_sayisi' => '1'], $gT);
$eq('gss: form', [$s['hata'], $s['sonuc']['ilkPrim']], [null, 1981.8]);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '1', 'ay_sayisi' => '', 'gelir_testi' => '1', 'hane_kisi' => '3', 'hane_gelir' => '30.000'], $gT);
$eq('gss: form gelir testi (ay sayısı boş → 1)', [$s['hata'], $s['in']['ay_sayisi'], $s['sonuc']['ilkPrim']], [null, '1', 0.0]);
$eq('gss: boş form', Gss::sorgu([], $gT)['dolu'], false);
// Hatalar
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '12', 'ay_sayisi' => '2'], $gT);
$eq('gss: yayımlanmamış 2027', [$s['hata'], $s['hataAlan']], [Gss::MESAJ['kapsam'], ['bas_ay', 'bas_yil', 'ay_sayisi']]);
$s = Gss::sorgu(['bas_yil' => '2024', 'bas_ay' => '12', 'ay_sayisi' => '1'], $gT);
$eq('gss: tablo öncesi ay', $s['hata'], Gss::MESAJ['kapsam']);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '13'], $gT);
$eq('gss: geçersiz ay', [$s['hata'], $s['hataAlan']], [Gss::MESAJ['bas'], ['bas_ay', 'bas_yil']]);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '1', 'ay_sayisi' => '121'], $gT);
$eq('gss: 121 ay', [$s['hata'], $s['hataAlan']], [Gss::MESAJ['ay_sayisi'], ['ay_sayisi']]);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '1', 'gelir_testi' => '1', 'hane_kisi' => '0', 'hane_gelir' => '100'], $gT);
$eq('gss: kişi 0', [$s['hata'], $s['hataAlan']], [Gss::MESAJ['hane_kisi'], ['hane_kisi']]);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '1', 'gelir_testi' => '1', 'hane_kisi' => '2', 'hane_gelir' => ''], $gT);
$eq('gss: boş gelir', [$s['hata'], $s['hataAlan']], [Gss::MESAJ['hane_gelir'], ['hane_gelir']]);
$s = Gss::sorgu(['bas_yil' => '2026', 'bas_ay' => '1', 'gelir_testi' => '0', 'hane_kisi' => 'x', 'hane_gelir' => 'y'], $gT);
$eq('gss: gelir testi kapalıyken hane alanları yok sayılır', [$s['hata'], $s['sonuc']['ilkPrim']], [null, 1981.8]);
