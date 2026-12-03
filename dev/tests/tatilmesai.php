<?php
declare(strict_types=1);

/** Resmî tatil ve bayram mesaisi (App\Tools\Tatilmesai\TatilMesai) — dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Maas\Bordro;
use App\Tools\Tatilmesai\TatilMesai;

$bp = Bordro::params();
$tg = TatilMesai::gunler(2026);
// Tatil listesi App\Core\Takvim'den: 17 gün, arifeler ve 28 Ekim yarım gün
$eq('tatil 2026 liste', [count($tg), $tg['2026-05-26'][1], $tg['2026-05-27'][1], $tg['2026-10-28'][1], $tg['2026-08-30'][2]], [17, 0.5, 1.0, 0.5, 'Pazar']);
// İçerikteki örnek: 45.000 brüt, Mayıs bordrosu, 4 tam gün + 1 arife
$t = TatilMesai::hesapla(45000, ['2026-05-01', '2026-05-19', '2026-05-26', '2026-05-27', '2026-05-28'], 0, 5, null, $tg, $bp);
$near('tatil örnek', [$t['gunluk'], $t['gunSayisi'], $t['brut'], $t['kumulatif'], $t['sgk'], $t['issizlik'], $t['gv'], $t['damga'], $t['net']],
    [1500, 4.5, 6750, 153000, 945, 67.5, 1147.5, 51.23, 4538.77]);
// İçerikteki kısmi çalışma: 4 saat
$t = TatilMesai::hesapla(45000, [], 4, 10, null, $tg, $bp);
$near('tatil kısmi saat', [$t['saatlik'], $t['brut']], [200, 800]);
// Kenar: listede olmayan tarih yok sayılır, tekrarlar bir kez sayılır
$t = TatilMesai::hesapla(45000, ['2026-05-01', '2026-05-01', '2026-06-15'], 0, 5, 0, $tg, $bp);
$eq('tatil geçersiz tarih', [$t['tam'], $t['yarim'], $t['liste']], [1, 0, ['2026-05-01']]);
// Kenar: SGK tavanı üstü maaşta prim kesilmez
$t = TatilMesai::hesapla(300000, ['2026-10-29'], 0, 10, null, $tg, $bp);
$near('tatil tavan üstü', [$t['brut'], $t['sgk'], $t['issizlik'], $t['damga']], [10000, 0, 0, 75.9]);
// Hatalar
$eq('tatil gün yok', $err(fn () => TatilMesai::hesapla(45000, [], 0, 5, null, $tg, $bp)), 'Çalıştığınız tatil gününü seçin ya da kısmi çalışma saatini girin.');
$eq('tatil brüt yok', $err(fn () => TatilMesai::hesapla(0, ['2026-01-01'], 0, 1, null, $tg, $bp)), 'Aylık brüt ücreti girin (0\'dan büyük olmalı).');
$tm = require dirname(__DIR__, 2) . '/app/tools/tatilmesai/meta.php';
$eq('tatil meta', [$tm['slug'], $tm['status'], str_contains($tm['content'], '4.538,77'), count($tm['faq']) >= 3], ['resmi-tatil-mesaisi-hesaplama', 'live', true, true]);
