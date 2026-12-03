<?php
declare(strict_types=1);

/** Engellilik indirimi testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Engelli\Calculator as En;

// Testler doğrulanmış 2026 değerleriyle açıkça çalışır; yerel ayardan bağımsızdır.
$ep = ['asgari' => 33030.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'tavan' => 33030.0 * 9, 'tutarlar' => En::VARSAYILAN_TUTARLAR, 'yil' => '2026'];
$yil = static fn (float $b): array => array_fill(0, 12, $b);
$av = static fn (array $r): array => array_column($r['rows'], 'avantaj');

// Brief: 1. derece, %15 dilimde aylık 1.800 TL fark (50.000 brüt: matrah 42.500 → 30.500; Ocak–Nisan iki senaryo da %15'te)
$r = En::hesapla($yil(50000), 1, 1, $ep);
$near('engelli 1. derece %15 1800', array_slice($av($r), 0, 4), [1800, 1800, 1800, 1800]);
$o = $r['rows'][0];
$near('engelli ocak satırı', [$o['gvMatrah'], $o['indirim'], $o['indirimliMatrah'], $o['hesA'], $o['hesB'], $o['istisna'], $o['gvA'], $o['gvB']],
    [42500, 12000, 30500, 6375, 4575, 4211.33, 2163.67, 363.67]);
// İçerikteki örnek: Mayıs 2.925, Haziran 3.925, Aralık 5.375; yıllık avantaj 36.500 = tarife(510.000) − tarife(366.000)
$near('engelli örnek aylar', [$av($r)[4], $av($r)[5], $av($r)[11]], [2925, 3925, 5375]);
$near('engelli örnek yıl', [$r['toplam']['gvMatrah'], $r['toplam']['indirimliMatrah'], $r['toplam']['gvA'], $r['toplam']['gvB'], $r['toplam']['avantaj'], $r['ortalama']],
    [510000, 366000, 42318.77, 5818.77, 36500, 3041.67]);
// Bağımsız el hesabı: tarife(510.000) = 28.500 + 42.000 + 110.000 × %27 = 100.200; tarife(366.000) = 28.500 + 176.000 × %20 = 63.700
$near('engelli yıllık bağımsız', $r['toplam']['avantaj'], 100200 - 63700);

// Bağımsız vaka 2: 3. derece, 40.000 brüt → matrah 34.000; %15'te 3.000 × %15 = 450
$r3 = En::hesapla($yil(40000), 3, 1, $ep);
$near('engelli 3. derece 450', [$r3['rows'][0]['gvA'], $r3['rows'][0]['gvB'], $r3['rows'][0]['avantaj']], [5100 - 4211.33, 4650 - 4211.33, 450]);

// Bağımsız vaka 3: 2. derece, 200.000 brüt → matrah 170.000 (SGK tavan altı)
// Ocak: 7.000 × %15 = 1.050. Şubat: indirimsiz 170.000→340.000 = 20.000×%15 + 150.000×%20 = 33.000;
// indirimli 163.000→326.000 = 27.000×%15 + 136.000×%20 = 31.250 → fark 1.750 (dilim geçişi)
$r2 = En::hesapla($yil(200000), 2, 1, $ep);
$near('engelli 2. derece ocak/şubat', [$r2['rows'][0]['avantaj'], $r2['rows'][1]['hesA'], $r2['rows'][1]['hesB'], $r2['rows'][1]['avantaj']], [1050, 33000, 31250, 1750]);

// SGK tavanı: 400.000 brüt → SGK matrahı 297.270; matrah = 400.000 − 41.617,80 − 2.972,70 = 355.409,50
$near('engelli tavan', En::hesapla($yil(400000), 1, 1, $ep)['rows'][0]['gvMatrah'], 355409.5);

// Kenar: asgari ücret — vergi istisnayla zaten sıfır, avantaj yok
$ra = En::hesapla($yil(33030), 1, 1, $ep);
$near('engelli asgari avantaj 0', [$ra['toplam']['gvA'], $ra['toplam']['gvB'], $ra['toplam']['avantaj']], [0, 0, 0]);
// Kenar: matrah indirimden küçük → matrah negatife düşmez, indirim matrah kadar
$rk = En::hesapla($yil(10000), 1, 1, $ep);
$near('engelli negatif matrah yok', [$rk['rows'][0]['gvMatrah'], $rk['rows'][0]['indirim'], $rk['rows'][0]['indirimliMatrah'], $rk['toplam']['avantaj']], [8500, 8500, 0, 0]);
// Kenar: başlangıç ayı Mart — Ocak/Şubat avantaj 0, Mart 1.800; ortalama 10 aya bölünür
$rm = En::hesapla($yil(50000), 1, 3, $ep);
$near('engelli başlangıç mart', array_slice($av($rm), 0, 3), [0, 0, 1800]);
$eq('engelli başlangıç mart indirim', $rm['rows'][1]['indirim'], 0.0);
$near('engelli başlangıç ortalama', $rm['ortalama'], round($rm['toplam']['avantaj'] / 10, 2));
// Kenar: 12 ay ayrı, çalışılmayan aylar 0
$ry = En::hesapla([0, 0, 0, 0, 0, 0, 50000, 50000, 50000, 50000, 50000, 50000], 1, 1, $ep);
$near('engelli yarım yıl', [$ry['rows'][0]['avantaj'], $ry['rows'][6]['indirim'], $ry['rows'][6]['avantaj']], [0, 12000, 42500 * 0.15 - 4537.75 - (30500 * 0.15 - 4537.75)]);

// Ortalama, indirimi > 0 olan aylara bölünür: yarım yılda 6 ay; tek indirimli ay örneğinde 1 ay (denetim bulgusu)
$eq('engelli yarım yıl ortalama ay', $ry['indirimliAy'], 6);
$near('engelli yarım yıl ortalama', $ry['ortalama'], round($ry['toplam']['avantaj'] / 6, 2));
$rt = En::hesapla([0, 0, 0, 0, 0, 0, 0, 50000, 0, 0, 0, 0], 1, 8, $ep);
$near('engelli tek ay ortalama', [$rt['indirimliAy'], $rt['toplam']['avantaj'], $rt['ortalama']], [1, $rt['rows'][7]['avantaj'], $rt['rows'][7]['avantaj']]);
$rs = En::hesapla([50000, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], 1, 6, $ep);
$near('engelli indirimli ay yok ortalama 0', [$rs['indirimliAy'], $rs['ortalama']], [0, 0]);

// Parametre JSON'u
$t = En::tutarlar('{"1":13000,"2":"x","4":5}');
$eq('engelli parametre', [$t['1'], $t['2'], isset($t['4'])], [13000.0, 7000.0, false]);
$eq('engelli parametre bozuk', En::tutarlar('bozuk'), En::VARSAYILAN_TUTARLAR);

// Hatalar
$eq('engelli derece 4', $err(fn () => En::hesapla($yil(50000), 4, 1, $ep)), En::DERECE_HATA);
$eq('engelli başlangıç 13', $err(fn () => En::hesapla($yil(50000), 1, 13, $ep)), En::BASLANGIC_HATA);
$eq('engelli hepsi 0', $err(fn () => En::hesapla($yil(0), 1, 1, $ep)), En::AY_HATA);
$eq('engelli negatif ay', $err(fn () => En::hesapla([-1] + $yil(1000), 1, 1, $ep)), En::AY_HATA);

// Form (JS kapalı yol)
$ef = static fn (array $q): array => En::form($q, $ep);
$eq('engelli form boş', [$ef([])['girdi'], $ef([])['sonuc']], [false, null]);
$eq('engelli form biçim', $ef(['brut' => '5x'])['hata'], En::BICIM_HATA);
$eq('engelli form brüt 0', $ef(['brut' => '0'])['hata'], En::BRUT_HATA);
$eq('engelli form derece', $ef(['brut' => '50.000', 'derece' => '5'])['hata'], En::DERECE_HATA);
$eq('engelli form başlangıç', $ef(['brut' => '50.000', 'baslangic' => '0'])['hata'], En::BASLANGIC_HATA);
$eq('engelli form aylık biçim', $ef(['mod' => 'aylik', 'b3' => 'abc'])['hata'], En::BICIM_HATA);
$fr = $ef(['brut' => '50.000,00', 'derece' => '1', 'baslangic' => '1']);
$near('engelli form sonuç', [$fr['hata'], $fr['sonuc']['toplam']['avantaj'] ?? null], [null, 36500]);
$fa = $ef(['mod' => 'aylik', 'b7' => '50.000', 'b8' => '50000', 'b9' => '50000', 'b10' => '50000', 'b11' => '50000', 'b12' => '50000']);
$near('engelli form aylık', $fa['sonuc']['toplam']['avantaj'] ?? null, $ry['toplam']['avantaj']);
// Aylık modda brut alanı yok sayılır
$eq('engelli form aylık brüt yok sayılır', $ef(['mod' => 'aylik', 'brut' => '50000'])['girdi'], false);

// Meta: parametre ve içerik örneği tutarlı
$em = require dirname(__DIR__, 2) . '/app/tools/engelli/meta.php';
$eq('engelli meta parametre', json_decode($em['settings'][0][1], true), ['1' => 12000, '2' => 7000, '3' => 3000]);
$eq('engelli meta örnek', str_contains($em['content'], '36.500,00 TL'), true);
$eq('engelli meta RG ve durum', [str_contains($em['content'], 'sayı 33124'), $em['status'], str_contains($em['content'], 'beta')], [true, 'live', false]);
