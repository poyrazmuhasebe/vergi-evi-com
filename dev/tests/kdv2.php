<?php
declare(strict_types=1);

/**
 * KDV-2 ve yurt dışı hizmet stopajı (app/tools/kdv2): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/kdv2-sorumlu-sifatiyla-hesaplama.md §4),
 * kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Kdv2\Calculator as K2;

$eq('kdv2 parametreleri', K2::params(), K2::VARSAYILANLAR);
$k2S = static fn (array $q): array => K2::sorgu($q + ['tur' => 'gh_kurum', 'kdv' => '20', 'faydalanma' => '1']);
$k2R = static fn (array $q): ?array => $k2S($q)['sonuc'];

$r = $k2R(['tutar' => '10.000', 'kur' => '42,50']);
$near('k2 örnek 1 lisans brüt USD', [$r['tutar_tl'], $r['brut'], $r['stopaj'], $r['karsi_tarafa'], $r['kdv2'], $r['toplam_odeme']], [425000, 425000, 85000, 340000, 85000, 510000]);
$r = $k2R(['tutar' => '340.000', 'tutar_turu' => 'net']);
$near('k2 örnek 2 net → brüt', [$r['brut'], $r['stopaj'], $r['karsi_tarafa'], $r['kdv2']], [425000, 85000, 340000, 85000]);
$r = $k2R(['tur' => 'reklam_kurum', 'tutar' => '50.000', 'tutar_turu' => 'net']);
$near('k2 örnek 3 reklam net', [$r['stopaj_orani'], $r['brut'], $r['stopaj'], $r['karsi_tarafa'], $r['kdv2'], $r['toplam_odeme']], [15, 58823.53, 8823.53, 50000, 11764.71, 70588.24]);
$r = $k2R(['tur' => 'reklam_kurum', 'tutar' => '50.000']);
$near('k2 örnek 4 reklam brüt', [$r['stopaj'], $r['karsi_tarafa'], $r['kdv2']], [7500, 42500, 10000]);
$r = $k2R(['tur' => 'sm_gercek', 'tutar' => '100.000']);
$near('k2 örnek 5 gerçek kişi', [$r['stopaj'], $r['kdv2']], [20000, 20000]);
$s = $k2S(['tutar' => '425.000', 'stopaj' => '10']);
$near('k2 örnek 6 ÇVÖA %10', [$s['sonuc']['tablo_orani'], $s['sonuc']['stopaj_orani'], $s['sonuc']['stopaj'], $s['sonuc']['kdv2']], [20, 10, 42500, 85000]);
$eq('k2 örnek 6 mukimlik notu', $s['notlar'], ['Anlaşma (ÇVÖA) oranı için karşı tarafın mukimlik belgesi gerekir.']);
$s = $k2S(['tutar' => '1.000', 'faydalanma' => '']);
$near('k2 örnek 7 yurt dışında yararlanma', [$s['sonuc']['kdv2'], $s['sonuc']['stopaj']], [0, 200]);
$eq('k2 örnek 7 not', count($s['notlar']), 1);
// Kenarlar
$r = $k2R(['tur' => 'diger', 'tutar' => '1.000', 'tutar_turu' => 'net']);
$near('k2 diğer hizmet: stopaj yok, net = brüt', [$r['brut'], $r['stopaj'], $r['kdv2']], [1000, 0, 200]);
$r = $k2R(['tur' => 'ozel', 'tutar' => '1.000', 'stopaj' => '5']);
$near('k2 özel oran %5', [$r['stopaj_orani'], $r['stopaj']], [5, 50]);
$r = $k2R(['tutar' => '1.000', 'stopaj' => '0']);
$near('k2 oran 0 girilebilir', $r['stopaj'], 0);
$eq('k2 yüksek oran notu', count($k2S(['tutar' => '1.000', 'stopaj' => '25'])['notlar']), 1);
$r = $k2R(['tutar' => '1.000', 'kdv' => '10']);
$near('k2 KDV %10', $r['kdv2'], 100);
$eq('k2 ilk açılışta yararlanma işaretli', K2::sorgu([])['in']['faydalanma'], '1');
// Net → brüt sağlaması: karşı tarafa ödenen = net
$bozuk = 0;
for ($i = 1; $i <= 2000; $i++) {
    $n = round($i * 13.37, 2);
    $r = $k2R(['tutar' => (string) $n, 'tutar_turu' => 'net', 'stopaj' => (string) ($i % 40)]);
    $bozuk += abs($r['karsi_tarafa'] - $n) > 1e-6 ? 1 : 0;
}
$eq('k2 net: 2.000 tutarda karşı tarafa ödenen = net', $bozuk, 0);
// Hatalar
$eq('k2 hata: özel oran boş', [$k2S(['tur' => 'ozel', 'tutar' => '1'])['hata'], $k2S(['tur' => 'ozel', 'tutar' => '1'])['hataAlan']], ['Stopaj oranını girin (anlaşma veya özel oran).', 'stopaj']);
$eq('k2 hata: oran 100', $k2S(['tutar' => '1', 'stopaj' => '100'])['hata'], 'Stopaj oranı %0 ile %99,99 arasında olmalı.');
$eq('k2 hata: oran metin', $k2S(['tutar' => '1', 'stopaj' => 'x'])['hataAlan'], 'stopaj');
$eq('k2 hata: kur 0', $k2S(['tutar' => '1', 'kur' => '0'])['hataAlan'], 'kur');
$eq('k2 hata: tutar metin', $k2S(['tutar' => 'abc'])['hata'], 'Tutarı girin; 0\'dan büyük olmalı.');
$eq('k2 hata: KDV 18', $k2S(['tutar' => '1', 'kdv' => '18'])['hataAlan'], 'kdv');
$eq('k2 girdisiz açılış', [$k2S([])['sonuc'], $k2S([])['hata']], [null, null]);
$near('k2 kod() parametreyle', K2::kod(K2::girdi(['tur' => 'reklam_kurum', 'tutar' => '100', 'kdv' => '20', 'faydalanma' => '1']), ['kdv2_stopaj_reklam_kurum' => 10.0] + K2::VARSAYILANLAR)['stopaj'], 10);
