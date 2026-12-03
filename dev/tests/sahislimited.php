<?php
declare(strict_types=1);

/**
 * Şahıs mı Limited mi (app/tools/sahislimited): mevzuat dosyasındaki çözülmüş örnekler
 * (docs/arastirma/yeni-araclar/sahis-limited-karsilastirma.md §4), Bağ-Kur ön doldurma, kenar durumlar ve hatalar.
 */

use App\Tools\Sahislimited\Calculator as Sl;

$eq('sahislimited parametreleri (2026)', Sl::params(), ['kurumlarvergisi_genel_oran' => 25.0, 'kardagitimi_stopaj_orani' => 15.0, 'kar_payi_istisna_orani' => 50.0]);
$slS = static fn (array $q): array => Sl::sorgu($q + ['bagkur' => '0']);
$slV = static fn (array $r): array => [$r['sahis_gv'], $r['kv'], $r['toplam_stopaj'], $r['ortak_beyan_gv'], $r['limited_toplam'], round($r['sahis_efektif'], 2), round($r['limited_efektif'], 2)];

// Örnek 1–3: tek ortak, tam dağıtım
$s = $slS(['kar' => '1.000.000']);
$near('sahislimited örnek 1', $slV($s['sonuc']), [232500, 250000, 112500, 0, 362500, 23.25, 36.25]);
$near('sahislimited örnek 1 net ve beyan', [$s['sonuc']['ortak_istisna_sonrasi'], $s['sonuc']['beyan'], $s['sonuc']['ortaklara_net'], $s['sonuc']['beyan_siniri']], [375000, 0, 637500, 400000]);
$s = $slS(['kar' => '5.000.000']);
$near('sahislimited örnek 2', $slV($s['sonuc']), [1632500, 1250000, 562500, 538750, 1788750, 32.65, 35.78]);
$near('sahislimited örnek 2 iade', $s['sonuc']['ortak_fark'], -23750);
$eq('sahislimited örnek 2 iade notu', str_contains($s['notlar'][1], '23.750,00 TL fazla stopaj'), true);
$s = $slS(['kar' => '10.000.000']);
$near('sahislimited örnek 3', $slV($s['sonuc']), [3617500, 2500000, 1125000, 1195000, 3695000, 36.18, 36.95]);
$near('sahislimited örnek 3 ödenecek', $s['sonuc']['ortak_fark'], 70000);
// Örnek 4: dağıtım %0
$s = $slS(['kar' => '5.000.000', 'dagitim' => '0']);
$near('sahislimited örnek 4', [$s['sonuc']['limited_toplam'], $s['sonuc']['limited_efektif'], $s['sonuc']['sirkette_kalan']], [1250000, 25, 3750000]);
// Örnek 5: 2 ortak
$s = $slS(['kar' => '5.000.000', 'ortak' => '2']);
$near('sahislimited örnek 5', [$s['sonuc']['ortak_brut'], $s['sonuc']['ortak_istisna_sonrasi'], $s['sonuc']['ortak_beyan_gv'], $s['sonuc']['ortaklar_vergi'],
    $s['sonuc']['limited_toplam'], round($s['sonuc']['limited_efektif'], 2)], [1875000, 937500, 215625, 431250, 1681250, 33.63]);
// Bağ-Kur: gönderilmemişse asgari kazançla indirimli prim (2026: 33.030 × %30,75 = 10.156,73) ön dolu; boş gönderilirse 0
$s = Sl::sorgu(['kar' => '1.000.000', 'ortak' => '2']);
$eq('sahislimited Bağ-Kur ön dolu', $s['in']['bagkur'], '10.156,73');
$near('sahislimited Bağ-Kur', [$s['sonuc']['bagkur_yillik'], $s['sonuc']['limited_bagkur'], $s['sonuc']['sahis_toplam_bk'], $s['sonuc']['limited_toplam_bk']],
    [121880.76, 243761.52, 354380.76, 606261.52]);
$near('sahislimited Bağ-Kur boş', Sl::sorgu(['kar' => '1.000.000', 'bagkur' => ''])['sonuc']['bagkur_yillik'], 0);
// Kenar: 3 ortakta kuruş bölünmesi; boş ortak/dağıtım varsayılanı
$s = $slS(['kar' => '1.000.000', 'ortak' => '3']);
$near('sahislimited 3 ortak', [$s['sonuc']['ortak_brut'], $s['sonuc']['ortak_stopaj'], $s['sonuc']['toplam_stopaj']], [250000, 37500, 112500]);
$s = $slS(['kar' => '1.000', 'ortak' => '', 'dagitim' => '']);
$eq('sahislimited varsayılanlar', [$s['in']['ortak'], $s['in']['dagitim'], $s['sonuc']['dagitilan']], ['1', '100', 750.0]);
// Hatalar
$eq('sahislimited hata: zarar', [$slS(['kar' => '-5'])['hata'], $slS(['kar' => '-5'])['hataAlan']], ['Yıllık vergi öncesi kârı girin (0\'dan büyük; zararda vergi yükü doğmaz).', 'kar']);
$eq('sahislimited hata: ortak', $slS(['kar' => '100', 'ortak' => '1,5'])['hata'], 'Ortak sayısı 1 ile 50 arasında tam sayı olmalı.');
$eq('sahislimited hata: ortak 51', $slS(['kar' => '100', 'ortak' => '51'])['hataAlan'], 'ortak');
$eq('sahislimited hata: dağıtım', $slS(['kar' => '100', 'dagitim' => '101'])['hataAlan'], 'dagitim');
$eq('sahislimited hata: Bağ-Kur', $slS(['kar' => '100', 'bagkur' => 'x'])['hata'], 'Aylık Bağ-Kur primi 0 veya daha büyük olmalı.');
$eq('sahislimited girdisiz açılış', [Sl::sorgu([])['sonuc'], Sl::sorgu([])['hata']], [null, null]);
