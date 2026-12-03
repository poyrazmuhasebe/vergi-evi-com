<?php
declare(strict_types=1);

/** Netten brüte maaş (App\Tools\Maas\Bordro::nettenYil). */

use App\Tools\Maas\Bordro;

$bp = Bordro::params();
$bp21 = ['sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0] + $bp;   // doğrulanmış 2026 işveren oranı (7566 s.K.)
// Asgari ücret neti → 33.030 brüt her ay
$n = Bordro::nettenYil(array_fill(0, 12, 28075.5), $bp, 5);
$eq('nb asgari brüt', array_values(array_unique(array_column($n['rows'], 'brut'))), [33030.0]);
// Bir kuruş eksik brüt hedefe ulaşmaz (en küçük brüt bulunuyor)
$eq('nb en küçük', Bordro::ay(33029.99, 1, 0, $bp)['net'] < 28075.5, true);

// İçerikteki örnek: 50.000 TL net
$n = Bordro::nettenYil(array_fill(0, 12, 50000.0), $bp, 5);
$r = $n['rows'][0];
$eq('nb 50k ocak', [$r['brut'], $r['sgk'], $r['issizlik'], $r['gv'], $r['damga'], $r['net']], [63697.48, 8917.65, 636.97, 3910.1, 232.76, 50000.0]);
$eq('nb 50k maliyet 5/2/0 puan', [Bordro::nettenAy(50000, 1, 0, $bp21, 5)['maliyet'], Bordro::nettenAy(50000, 1, 0, $bp21, 2)['maliyet'], Bordro::nettenAy(50000, 1, 0, $bp21, 0)['maliyet']], [75640.76, 77551.68, 78825.63]);
$eq('nb 50k aralık', [$n['rows'][11]['brut'], $n['rows'][11]['net']], [72007.64, 50000.0]);
$eq('nb 50k yıllık', [$n['toplam']['brut'], $n['toplam']['net']], [818407.85, 600000.0]);
$eq('nb 50k yıllık maliyet 5/2 puan', [Bordro::nettenYil(array_fill(0, 12, 50000.0), $bp21, 5)['toplam']['maliyet'], Bordro::nettenYil(array_fill(0, 12, 50000.0), $bp21, 2)['toplam']['maliyet']], [971859.33, 996411.56]);
// İçerikteki ikinci örnek: 250.000 TL net, SGK tavanı aşılır
$n = Bordro::nettenYil(array_fill(0, 12, 250000.0), $bp, 5);
$r = $n['rows'][0];
$eq('nb 250k ocak', [$r['brut'], $r['sgkMatrah'], $r['sgk'], $r['issizlik'], $r['gvMatrah'], $r['hesGv'], $r['gv'], $r['damga'], $r['net']], [342891.14, 297270.0, 41617.8, 2972.7, 298300.64, 50160.13, 45948.8, 2351.84, 250000.0]);
$eq('nb 250k haziran/aralık', [$n['rows'][5]['brut'], $n['rows'][11]['brut'], max(array_column($n['rows'], 'brut'))], [427331.13, 425145.97, 427331.13]);
// Taban uyarısı: asgari netin altındaki hedefte bulunan brüt tabanın altında kalır
$eq('nb taban altı', Bordro::tabanAlti(Bordro::nettenYil([20000.0, 28075.5], $bp, 5)['rows'], $bp), [1]);
// Tutarlılık: her ay ulaşılan net hedefin 0–2 kuruş üstünde
$n = Bordro::nettenYil(array_fill(0, 12, 123456.78), $bp, 5);
$ok2 = true;
foreach ($n['rows'] as $r) {
    $ok2 = $ok2 && $r['net'] >= 123456.78 && $r['net'] - 123456.78 <= 0.02;
}
$eq('nb tutarlılık', $ok2, true);
// Kenar: tavan üstü yüksek net
$r = Bordro::nettenYil([400000.0], $bp, 5)['rows'][0];
$eq('nb tavan üstü', [$r['sgkMatrah'], $r['net'] >= 400000.0, $r['net'] - 400000.0 <= 0.02], [297270.0, true, true]);
// Hatalar
$eq('nb sıfır', $err(fn () => Bordro::nettenYil([0.0], $bp)), 'Net ücreti girin (0\'dan büyük olmalı).');
$eq('nb çok büyük', $err(fn () => Bordro::nettenYil([2e8], $bp)), 'Net ücret en fazla 100.000.000 TL olabilir.');
