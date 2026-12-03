<?php
declare(strict_types=1);

/** Kredi kartı gecikme faizi (app/tools/kredikarti): içerik örneği, dilim/tarih kenarları, hatalar. */

use App\Tools\Kredikarti\Calculator as Kk;

$kkP = Kk::parametreler(static fn (string $k, string $d): string => $d);
$kkV = ['kkdf' => 15.0, 'bsmv' => 15.0];
$kkG = static fn (array $o = []): array => $o + ['borc' => 45000.0, 'limit' => 120000.0, 'odeme' => 10000.0, 'kesim' => '2026-11-25',
    'gun1' => 10.0, 'gun2' => 20.0, 'mod' => 'tcmb', 'akdi' => null, 'gecikme' => null, 'asgari' => null];

// İçerik örneği
$r = Kk::hesapla($kkG(), $kkP, $kkV);
$near('kredikarti örnek', [$r['asgariOran'], $r['asgari'], $r['odenmeyen'], $r['asgariEksik'], $r['akdiOran'], $r['gecikmeOran'], $r['akdi1'], $r['akdi2'], $r['gecikme'], $r['faiz'], $r['kkdf'], $r['bsmv'], $r['maliyet'], $r['sonrakiBorc']],
    [30, 13500, 35000, 3500, 3.75, 4.05, 437.50, 787.50, 94.50, 1319.50, 197.93, 197.93, 1715.36, 36715.36]);
// Aralık 2026 oranları
$r = Kk::hesapla($kkG(['kesim' => '2026-12-05']), $kkP, $kkV);
$near('kredikarti aralık', [$r['akdiOran'], $r['akdi1'], $r['akdi2'], $r['gecikme'], $r['faiz']], [3.58, 417.67, 751.80, 90.53, 1260.00]);

// Kenarlar: dilim sınırları (30.000 → 2. dilim, 180.000 → 2. dilim, 180.000,01 → 3. dilim)
$eq('kredikarti dilimler', [
    Kk::hesapla($kkG(['borc' => 29999.99]), $kkP, $kkV)['dilim'], Kk::hesapla($kkG(['borc' => 30000.0]), $kkP, $kkV)['dilim'],
    Kk::hesapla($kkG(['borc' => 180000.0]), $kkP, $kkV)['dilim'], Kk::hesapla($kkG(['borc' => 180000.01]), $kkP, $kkV)['dilim'],
], [1, 2, 2, 3]);
// Asgari oranı: 11605 öncesi (100.000 üzeri %40) ve sonrası; limit 100.000 dahil %20
$eq('kredikarti asgari tarihçe', [
    Kk::hesapla($kkG(['kesim' => '2026-11-18']), $kkP, $kkV)['asgariOran'], Kk::hesapla($kkG(['kesim' => '2026-11-19']), $kkP, $kkV)['asgariOran'],
    Kk::hesapla($kkG(['limit' => 100000.0]), $kkP, $kkV)['asgariOran'], Kk::hesapla($kkG(['limit' => 200000.01]), $kkP, $kkV)['asgariOran'],
    Kk::hesapla($kkG(['kesim' => '2026-06-10', 'limit' => 50000.01]), $kkP, $kkV)['asgariOran'],
], [40.0, 30.0, 20.0, 40.0, 40.0]);
// Tam ödeme: faiz yok; asgari ödendi: gecikme yok
$r = Kk::hesapla($kkG(['odeme' => 45000.0]), $kkP, $kkV);
$eq('kredikarti tam ödeme', [$r['tamOdeme'], $r['faiz'], $r['maliyet']], [true, 0.0, 0.0]);
$r = Kk::hesapla($kkG(['odeme' => 13500.0]), $kkP, $kkV);
$near('kredikarti asgari ödendi', [$r['gecikme'], $r['akdi1'], $r['akdi2']], [0, 393.75, 787.50]);
// Hiç ödeme yok, banka oranları, elle asgari
$r = Kk::hesapla($kkG(['odeme' => 0.0, 'mod' => 'ozel', 'akdi' => 3.0, 'gecikme' => 3.3, 'asgari' => 20.0]), $kkP, $kkV);
$near('kredikarti özel oran', [$r['asgari'], $r['akdi1'], $r['akdi2'], $r['gecikme'], $r['kaynak']], [9000, 450, 720, 198, null]);

// Hatalar
$eq('kredikarti borç yok', $err(fn () => Kk::hesapla($kkG(['borc' => 0.0]), $kkP, $kkV)), "Dönem borcunu girin (0'dan büyük, ör. 45.000,00).");
$eq('kredikarti 2026 öncesi', str_starts_with($err(fn () => Kk::hesapla($kkG(['kesim' => '2025-12-20', 'asgari' => 20.0]), $kkP, $kkV)), 'TCMB oran tablosu 01.01.2026'), true);
$eq('kredikarti gün', $err(fn () => Kk::hesapla($kkG(['gun2' => 70.0]), $kkP, $kkV)), 'Son ödeme ile sonraki hesap kesim arası gün 0 ile 62 arasında tam sayı olmalı.');
// Form ve parametre biçimi
$q = Kk::sorgu(['borc' => '45.000,00', 'limit' => '120.000', 'odeme' => '10.000', 'kesim' => '2026-11-25'], $kkP, $kkV, '2026-11-24');
$near('kredikarti sorgu', $q['sonuc']['sonrakiBorc'], 36715.36);
$eq('kredikarti sorgu hata alanı', Kk::sorgu(['borc' => '1000', 'kesim' => '2026-11-25'], $kkP, $kkV, '2026-11-24')['hataAlan'], ['limit']);
$eq('kredikarti bozuk parametre', count(Kk::parametreler(static fn (string $k, string $d): string => 'bozuk')['oran']), 2);
