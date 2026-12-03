<?php
declare(strict_types=1);

/** Kısa çalışma ödeneği (App\Tools\Kisacalisma\KisaCalisma) — dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Kisacalisma\KisaCalisma as Kc;

$kp = ['asgari' => 33030.0, 'oran' => 60.0, 'tavanOrani' => 150.0, 'primGun' => 450, 'hizmetGun' => 120, 'azamiAy' => 3, 'uzatmaAy' => 6, 'damgaBinde' => 7.59];
// İçerikteki örnek: 480.000 / 360, faaliyet tamamen durdu, 3 ay
$k = Kc::hesapla(480000, 360, 45, 0, 3, 900, true, $kp);
$near('kısa çalışma örnek', [$k['ortalama'], $k['gunluk'], $k['aylikBrut'], $k['aylikDamga'], $k['aylikNet'], $k['toplamNet']], [1333.33, 800, 24000, 182.16, 23817.84, 71453.52]);
// İçerikteki 45 → 30 saat (1/3 azalma)
$k = Kc::hesapla(480000, 360, 45, 30, 1, null, true, $kp);
$near('kısa çalışma üçte bir', [$k['hak'], $k['odenekGun'], $k['aylikBrut'], $k['aylikNet']], [true, 10, 8000, 7939.28]);
// Kenar: üst sınır 49.545 (2026)
$k = Kc::hesapla(1200000, 360, 45, 0, 1, null, true, $kp);
$near('kısa çalışma tavan', [$k['gunluk'], $k['aylikBrut'], $k['aylikDamga'], $k['aylikNet'], $k['tavanUygulandi']], [1651.5, 49545, 376.05, 49168.95, true]);
// Kenar: azalma üçte birden az ve 449 gün prim → hak yok
$k = Kc::hesapla(480000, 360, 45, 31, 1, 449, true, $kp);
$eq('kısa çalışma hak yok', [$k['hak'], count($k['nedenler']), $k['toplamNet']], [false, 2, 0.0]);
// Kenar: 4 ay → uzatma uyarısı
$eq('kısa çalışma uzatma', Kc::hesapla(480000, 360, 45, 0, 4, null, true, $kp)['uzatma'], true);
// Hatalar
$eq('kısa çalışma 7 ay', $err(fn () => Kc::hesapla(480000, 360, 45, 0, 7, null, true, $kp)), 'Kısa çalışma süresi 1 ile 6 ay arasında olmalıdır.');
$eq('kısa çalışma süre', $err(fn () => Kc::hesapla(480000, 360, 45, 45, 1, null, true, $kp)), 'Kısa çalışmadaki haftalık süre 0 ile normal süre arasında olmalıdır (0 = faaliyet durdu).');
$km = require dirname(__DIR__, 2) . '/app/tools/kisacalisma/meta.php';
$eq('kısa çalışma meta', [$km['slug'], str_contains($km['content'], '71.453,52'), str_contains($km['content'], '49.168,95')], ['kisa-calisma-odenegi-hesaplama', true, true]);
