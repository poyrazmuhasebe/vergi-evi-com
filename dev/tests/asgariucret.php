<?php
declare(strict_types=1);

/** Asgari ücret dökümü (App\Tools\Asgariucret\Asgari). */

use App\Tools\Asgariucret\Asgari;
use App\Core\Num;
use App\Tools\Maas\Bordro;

$bp = Bordro::params();
$bp21 = ['sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0] + $bp;   // doğrulanmış 2026 işveren oranı (7566 s.K.)
$a = Asgari::dokum($bp, 5);
$eq('asgari döküm', [$a['brut'], $a['sgk'], $a['issizlik'], $a['gv'], $a['damga'], $a['net']], [33030.0, 4624.2, 330.3, 0.0, 0.0, 28075.5]);
$eq('asgari günlük/saatlik', [$a['gunlukBrut'], $a['gunlukNet'], $a['saatlikBrut'], $a['saatlikNet']], [1101.0, 935.85, 146.8, 124.78]);
$a21 = Asgari::dokum($bp21, 5);
$eq('asgari maliyet imalat', [$a21['sgkIsverenTesvikli'], $a21['sgkIsverenTesviksiz'], $a21['issizlikIsveren'], $a21['maliyetTesvikli'], $a21['maliyetTesviksiz']], [5532.53, 7184.03, 660.6, 39223.13, 40874.63]);
$a21 = Asgari::dokum($bp21, 2);
$eq('asgari maliyet imalat dışı', [$a21['sgkIsverenTesvikli'], $a21['maliyetTesvikli'], Num::round2($a21['maliyetTesvikli'] * 12)], [6523.43, 40214.03, 482568.36]);
$eq('asgari yıllık imalat', Num::round2(Asgari::dokum($bp21, 5)['maliyetTesvikli'] * 12), 470677.56);
// İçerikteki kısmi ay örneği: 15 gün (16.515 TL), imalat dışı
$r = Bordro::ay(16515, 1, 0, $bp21, 2);
$eq('asgari kısmi ay', [$r['sgk'], $r['issizlik'], $r['hesGv'], $r['gv'], $r['hesDv'], $r['damga'], $r['net'], $r['sgkIsveren'], $r['issizlikIsveren'], $r['maliyet']], [2312.1, 165.15, 2105.66, 0.0, 125.35, 0.0, 14037.75, 3261.71, 330.3, 20107.01]);
$eq('asgari istisna tablosu', array_column($a['aylar'], 'gvIstisna'), [4211.33, 4211.33, 4211.33, 4211.33, 4211.33, 4211.33, 4537.75, 5615.1, 5615.1, 5615.1, 5615.1, 5615.1]);
$eq('asgari aralık kümülatif', $a['aylar'][11]['kumulatif'], 336906.0);
// Kenar: teşvik 0 → iki maliyet eşit; teşvik 2 puan
$a = Asgari::dokum($bp, 0);
$eq('asgari teşvik 0', $a['maliyetTesvikli'], $a['maliyetTesviksiz']);
$eq('asgari teşvik 2 (eski oranla formül)', Asgari::dokum(['sgkIsveren' => 20.75] + $bp, 2)['sgkIsverenTesvikli'], 6193.13);
// Geçersiz puanda görünüm teşvikli sütunu boş basar; teşviksiz döküm puandan bağımsızdır
$eq('asgari puandan bağımsız', [Asgari::dokum($bp, 0.0)['net'], Asgari::dokum($bp, 0.0)['maliyetTesviksiz']], [Asgari::dokum($bp, 5)['net'], Asgari::dokum($bp, 5)['maliyetTesviksiz']]);
// Hata
$eq('asgari teşvik hatalı', $err(fn () => Asgari::dokum($bp, 25)), 'Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
