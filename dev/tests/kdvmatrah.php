<?php
declare(strict_types=1);

/** İki/üç bilinmeyenli KDV matrah testleri — kaynak Excel dosyalarındaki değerlerle. */

use App\Tools\Kdvmatrah\Calculator as Km;

// Excel 2: genel toplam 20.000, KDV 2.658,51, %18 ve %8
$t = Km::totals('toplam', 20000, 2658.51);
$s = Km::split2($t['M'], $t['K'], 18, 8);
$eq('kdvm excel2 matrah', [$s['rows'][0]['matrah'], $s['rows'][1]['matrah']], [12711.91, 4629.58]);
$eq('kdvm excel2 kdv', [$s['rows'][0]['kdv'], $s['rows'][1]['kdv']], [2288.14, 370.37]);
$eq('kdvm excel2 toplam', [$s['rows'][0]['toplam'], $s['rows'][1]['toplam'], $s['T']], [15000.05, 4999.95, 20000.0]);

// Excel 1 (100 satır): matrah + KDV girişi, %1 ve %8
foreach ([[28.92, 1.16, 16.48, 0.16, 12.44, 1.0], [86.56, 5.82, 15.78, 0.16, 70.78, 5.66], [16.32, 0.17, 16.22, 0.16, 0.1, 0.01], [162.74, 11.91, 15.85, 0.16, 146.89, 11.75]] as $i => [$M, $K, $m1, $k1, $m2, $k2]) {
    $s = Km::split2($M, $K, 1, 8);
    $eq("kdvm excel1 satır {$i}", [$s['rows'][0]['matrah'], $s['rows'][0]['kdv'], $s['rows'][1]['matrah'], $s['rows'][1]['kdv']], [$m1, $k1, $m2, $k2]);
}

// Sağlama: her zaman toplam tutar
$s = Km::split2(12345.67, 1876.54, 10, 20);
$eq('kdvm sağlama', round($s['rows'][0]['matrah'] + $s['rows'][1]['matrah'] + $s['rows'][0]['kdv'] + $s['rows'][1]['kdv'], 2), round(12345.67 + 1876.54, 2));

// Tutarsız KDV
$eq('kdvm aralık dışı', str_contains($err(fn () => Km::split2(100, 30, 10, 20)), 'oluşamaz'), true);
$eq('kdvm aynı oran', $err(fn () => Km::split2(100, 15, 10, 10)), 'KDV oranları birbirinden farklı olmalı.');

// Üç oran: bilinen grup
$k = Km::split3Known(1000, 150, [1, 10, 20], 0, 'matrah', 100);
$eq('kdvm 3 bilinen', array_column($k['rows'], 'matrah'), [100.0, 310.0, 590.0]);
$k = Km::split3Known(1000, 150, [1, 10, 20], 0, 'toplam', 101);
$eq('kdvm 3 bilinen toplam', array_column($k['rows'], 'matrah'), [100.0, 310.0, 590.0]);
// Üç oran: aralıklar
$r = Km::ranges3(1000, 150, [1, 10, 20])['araliklar'];
$eq('kdvm 3 aralık', [[$r[0]['min'], $r[0]['max']], [$r[1]['min'], $r[1]['max']], [$r[2]['min'], $r[2]['max']]], [[0.0, 263.16], [0.0, 500.0], [500.0, 736.84]]);

// Toplu satır ayrıştırma (Excel'den yapıştırma)
$p = Km::parseLines("15.000,00\t2.000,00\n8250.40;1012.30\n\nabc 5");
$eq('kdvm satırlar', [count($p), $p[0][0], $p[0][1], $p[1][0], $p[1][1], is_nan($p[2][0])], [3, 15000.0, 2000.0, 8250.4, 1012.3, true]);
