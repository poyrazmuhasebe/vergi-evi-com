<?php
declare(strict_types=1);

/** Gelir vergisi hesaplama testleri — dev/test-araclar.php tarafından yüklenir. */

use App\Core\Tax;
use App\Tools\Gelirvergisi\Calculator as Gv;

// İçerikteki örnek: 1.200.000 TL matrah
$u = Gv::hesapla(1200000, 'ucret');
$g = Gv::hesapla(1200000, 'diger');
$eq('gv ücret 1,2M', [$u['vergi'], round($u['efektif'], 2), $u['marjinal']], [286500.0, 23.88, 27.0]);
$eq('gv ücret dışı 1,2M', [$g['vergi'], round($g['efektif'], 2), $g['marjinal']], [302500.0, 25.21, 35.0]);
$eq('gv ücret dışı döküm', array_map(static fn ($d) => [$d['tutar'], $d['vergi']], $g['dilimler']),
    [[190000.0, 28500.0], [210000.0, 42000.0], [600000.0, 162000.0], [200000.0, 70000.0]]);
$eq('gv döküm toplamı = Tax::incomeTax', array_sum(array_column($u['dilimler'], 'vergi')), Tax::incomeTax(1200000, 'ucret'));
// Kenar: dilim sınırında tam eşitlik ve en üst dilim
$eq('gv 190.000 sınırı', [Gv::hesapla(190000)['vergi'], count(Gv::hesapla(190000)['dilimler'])], [28500.0, 1]);
$r = Gv::hesapla(6000000, 'diger');
$eq('gv en üst dilim', [$r['vergi'], $r['marjinal'], $r['dilimler'][4]['ust']], [2017500.0, 40.0, null]);
$eq('gv bilinmeyen tarife ücret sayılır', Gv::hesapla(100000, 'x')['tarife'], 'ucret');
// Hata
$eq('gv sıfır matrah', $err(fn () => Gv::hesapla(0)), 'Vergi matrahını girin (0\'dan büyük olmalı).');
