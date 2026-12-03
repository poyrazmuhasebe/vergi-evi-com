<?php
declare(strict_types=1);

/** Fazla mesai (App\Tools\Fazlamesai\FazlaMesai). */

use App\Tools\Fazlamesai\FazlaMesai;
use App\Tools\Maas\Bordro;

$bp = Bordro::params();
// İçerikteki örnek: 45.000 brüt, 10 saat %50 + 4 saat %25, Ocak
$f = FazlaMesai::hesapla(45000, 10, 4, null, $bp);
$eq('fm örnek', [$f['saatlik'], $f['fazlaCalisma'], $f['fazlaSure'], $f['brut'], $f['kumulatif'], $f['sgk'], $f['issizlik'], $f['gv'], $f['damga'], $f['net']],
    [200.0, 3000.0, 1000.0, 4000.0, 38250.0, 560.0, 40.0, 510.0, 30.36, 2859.64]);
// İçerikteki dilim geçişi: kümülatif 398.000
$f = FazlaMesai::hesapla(45000, 10, 4, 398000, $bp);
$eq('fm dilim geçişi', [$f['gv'], $f['net']], [778.0, 2591.64]);
// Kenar: maaş SGK tavanı üstünde → fazla mesaiden prim kesilmez
$f = FazlaMesai::hesapla(300000, 10, 0, null, $bp);
$eq('fm tavan üstü', [$f['brut'], $f['sgk'], $f['issizlik'], $f['gvMatrah']], [20000.0, 0.0, 0.0, 20000.0]);
// Kenar: tavanı kısmen aşan → yalnız tavana kadar olan kısım
$f = FazlaMesai::hesapla(290000, 10, 0, null, $bp);
$eq('fm tavan kısmi', [$f['sgkMatrah'], $f['sgk']], [7270.0, 1017.8]);
// Kenar: kesirli saat
$eq('fm kesirli saat', FazlaMesai::hesapla(33030, 7.5, 0, 0, $bp)['fazlaCalisma'], 1651.5);
// Hatalar
$eq('fm saat yok', $err(fn () => FazlaMesai::hesapla(45000, 0, 0, null, $bp)), 'Fazla çalışma ya da fazla sürelerle çalışma saatini girin.');
$eq('fm brüt yok', $err(fn () => FazlaMesai::hesapla(0, 5, 0, null, $bp)), 'Aylık brüt ücreti girin (0\'dan büyük olmalı).');
$eq('fm negatif saat', $err(fn () => FazlaMesai::hesapla(45000, -1, 0, null, $bp)), 'Saat sayıları 0 ile 1.000 arasında olmalıdır.');
// Denetim bulgusu: içerikte parametre kaynağı ve kontrol tarihi (damga binde 7,59, md. 41 oranları, 225 saat)
$fmMeta = require dirname(__DIR__, 2) . '/app/tools/fazlamesai/meta.php';
$eq('fm kaynak notu', [str_contains($fmMeta['content'], 'kontrol tarihi 22.11.2026'), str_contains($fmMeta['content'], '71 Seri No.lu Damga'), $fmMeta['status']], [true, true, 'live']);
