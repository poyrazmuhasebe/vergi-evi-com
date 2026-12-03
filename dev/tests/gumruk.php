<?php
declare(strict_types=1);

/**
 * Gümrük Vergisi Hesaplama (app/tools/gumruk): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/gumruk-vergisi-hesaplama.md §4),
 * kenar durumlar ve hatalar. Parametreler sabitlenerek (2026 değerleri) koddaki hesap doğrudan da denenir. dev/test-araclar.php yükler.
 */

use App\Tools\Gumruk\Calculator as Gm;

$gmP = ['gumruk_posta_emsal_navlun_eur' => 3.0, 'gumruk_posta_kitap_oran' => 0.0, 'gumruk_kkdf_vadeli_ithalat' => 6.0, 'gumruk_damga_beyanname' => 1605.8, 'gumruk_damga_posta_liste' => 8.3, 'gumruk_posta_ilac_ab_oran' => 30.0,
    'gumruk_posta_ilac_diger_oran' => 60.0, 'gumruk_posta_otv4_ilave' => 20.0, 'gumruk_posta_limit_eur' => 1500.0];
$eq('gümrük parametreleri (2026)', Gm::params(), array_merge(array_fill_keys(Gm::PARAMETRELER, 0.0), $gmP));
$gmQ = static fn (array $q): array => Gm::girdi($q + ['kip' => 'normal', 'odeme' => 'pesin', 'kdv' => '20', 'damga' => 'beyanname']);

// Örnek 1: Çin, mal mukabili, FOB 10.000 + navlun 800 + sigorta 50 USD, kur 40, GV %10, İGV %20
$r = Gm::hesapla($gmQ(['bedel' => '10.000', 'navlun' => '800', 'sigorta' => '50', 'kur' => '40', 'gv' => '10', 'igv' => '20', 'odeme' => 'mal_mukabili']));
$near('gm örnek 1', [$r['kiymet'], $r['gv'], $r['igv'], $r['kkdf'], $r['damga_vergisi'], $r['kdv_matrahi'], $r['kdv'], $r['toplam_vergi'], $r['maliyet_kdv_haric']],
    [434000, 43400, 86800, 26040, 1605.8, 591845.8, 118369.16, 276214.96, 591845.8]);
// KKDF istisnası işaretliyse KKDF yok
$r = Gm::hesapla($gmQ(['bedel' => '10.000', 'navlun' => '800', 'sigorta' => '50', 'kur' => '40', 'gv' => '10', 'igv' => '20', 'odeme' => 'mal_mukabili', 'kkdf_istisna' => '1']));
$near('gm KKDF istisnası', [$r['kkdf'], $r['kkdf_orani']], [0, 0]);
// Örnek 2: AB menşeli, CIF 5.000 EUR, kur 45, peşin
$r = Gm::hesapla($gmQ(['bedel' => '5.000', 'kur' => '45']));
$near('gm örnek 2', [$r['kiymet'], $r['kkdf'], $r['kdv_matrahi'], $r['kdv'], $r['toplam_vergi']], [225000, 0, 226605.8, 45321.16, 46926.96]);
// Örnek 3: ÖTV %25
$r = Gm::hesapla($gmQ(['bedel' => '2.000', 'kur' => '40', 'gv' => '5', 'otv' => '25']));
$near('gm örnek 3', [$r['otv_matrahi'], $r['otv'], $r['kdv_matrahi'], $r['kdv'], $r['toplam_vergi']], [85605.8, 21401.45, 107007.25, 21401.45, 48408.7]);
// Örnek 4: reçeteli ilaç 200 € + 20 € kargo, kur 45 → ABD %60: 5.940; AB %30: 2.970; ÖTV IV ile %80
$r = Gm::hesapla($gmQ(['kip' => 'ilac', 'bedel' => '200', 'navlun' => '20', 'kur' => '45']));
$near('gm örnek 4 ABD', [$r['kiymet'], $r['tek_vergi'], $r['kdv'], $r['gv'], $r['toplam_vergi'], $r['maliyet_kdv_dahil']], [9900, 5940, 0, 0, 5940, 15840]);
$r = Gm::hesapla($gmQ(['kip' => 'ilac', 'bedel' => '200', 'navlun' => '20', 'kur' => '45', 'mense' => 'ab']));
$near('gm örnek 4 AB', $r['tek_vergi'], 2970);
$r = Gm::hesapla($gmQ(['kip' => 'ilac', 'bedel' => '200', 'navlun' => '20', 'kur' => '45', 'otv4' => '1']));
$near('gm ilaç ÖTV IV (%80)', [$r['ilac_orani'], $r['tek_vergi']], [80, 7920]);
// Örnek 5: bireysel e-ticaret 25 € + 5 € kargo, kur 45, GV %20, İGV %20 — ödeme şekli ne olursa olsun posta kipinde KKDF yok
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '25', 'navlun' => '5', 'kur' => '45', 'gv' => '20', 'igv' => '20', 'odeme' => 'mal_mukabili']));
$near('gm örnek 5', [$r['kiymet'], $r['gv'], $r['igv'], $r['kkdf'], $r['kdv_matrahi'], $r['kdv'], $r['toplam_vergi']], [1350, 270, 270, 0, 3495.8, 699.16, 2844.96]);
// Posta liste beyanı damgası (8,30) ve damga hariç
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '25', 'navlun' => '5', 'kur' => '45', 'damga' => 'liste']));
$near('gm posta liste damga', [$r['damga_vergisi'], $r['kdv_matrahi']], [8.3, 1358.3]);
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '25', 'kur' => '45', 'damga' => 'yok']));
$near('gm damga yok (3 € emsal navlunla)', [$r['damga_vergisi'], $r['kdv']], [0, 252]);
// Kenar: posta sınırı tam 1.500 € geçer, 1.500,01 € hata
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '1.480', 'navlun' => '20', 'kur' => '45']));
$near('gm posta sınırında', $r['kiymet'], 67500);
$eq('gm posta sınırı aşıldı', $err(static fn () => Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '1.480', 'navlun' => '20,01', 'kur' => '45']))), 'Kıymet posta ve hızlı kargo sınırını aşıyor; normal ithalat kipini kullanın.');
// Diğer giderler ÖTV ve KDV matrahına girer
$r = Gm::hesapla($gmQ(['bedel' => '1.000', 'kur' => '40', 'diger' => '1.000', 'damga' => 'yok']));
$near('gm diğer gider matraha', [$r['kdv_matrahi'], $r['kdv'], $r['maliyet_kdv_haric']], [41000, 8200, 41000]);
// %0 (istisna) KDV seçilebilir; listede olmayan oran hata
$r = Gm::hesapla($gmQ(['bedel' => '1.000', 'kur' => '40', 'kdv' => '0']));
$near('gm KDV istisna', $r['kdv'], 0);
// Hatalar ve hata alanları (sorgu: JS kapalı yol)
$gmS = static fn (array $q): array => Gm::sorgu($q + ['kip' => 'normal', 'kdv' => '20']);
$eq('gm hata: kur boş', [$gmS(['bedel' => '1.000', 'kur' => ''])['hata'], $gmS(['bedel' => '1.000', 'kur' => ''])['hataAlan']], ['Döviz kurunu girin (ör. 42,1500); 0\'dan büyük olmalı.', 'kur']);
$eq('gm hata: bedel sayı değil', $gmS(['bedel' => 'abc', 'kur' => '40'])['hataAlan'], 'bedel');
$eq('gm hata: GV 600', $gmS(['bedel' => '1.000', 'kur' => '40', 'gv' => '600'])['hata'], 'Gümrük vergisi oranı %0 ile %500 arasında olmalı.');
$eq('gm hata: İGV negatif', $gmS(['bedel' => '1.000', 'kur' => '40', 'igv' => '-5'])['hataAlan'], 'igv');
$eq('gm hata: KDV oranı 18', $gmS(['bedel' => '1.000', 'kur' => '40', 'kdv' => '18'])['hata'], 'KDV oranını listeden seçin.');
$eq('gm hata: navlun negatif', $gmS(['bedel' => '1.000', 'kur' => '40', 'navlun' => '-1'])['hataAlan'], 'navlun');
$eq('gm ilaç kipinde oranlar denetlenmez', $gmS(['kip' => 'ilac', 'bedel' => '100', 'kur' => '45', 'gv' => '900', 'kdv' => 'x'])['hata'], null);
$eq('gm girdisiz açılış', [$gmS([])['sonuc'], $gmS([])['hata']], [null, null]);
$eq('gm gönderilmiş boş bedel', Gm::sorgu(['bedel' => ''])['hata'], 'Eşya bedelini (fatura tutarını) girin; 0\'dan büyük olmalı.');
// Notlar
$eq('gm not posta (emsal navlun notu dahil)', count(Gm::sorgu(['kip' => 'posta', 'bedel' => '25', 'kur' => '45', 'gv' => '20', 'kdv' => '20'])['notlar']), 4);
// Koddaki yedek hesap = sabitlenmiş parametrelerle doğrudan
$near('gm kod() örnek 1', Gm::kod($gmQ(['bedel' => '10.000', 'navlun' => '800', 'sigorta' => '50', 'kur' => '40', 'gv' => '10', 'igv' => '20', 'odeme' => 'vadeli_akreditif']), $gmP)['toplam_vergi'], 276214.96);

// Denetim A vakaları (elle2/sonuc.md) ve m5: posta emsal navlun (3 €), kitap %0
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '120', 'kur' => '49,5', 'gv' => '20', 'igv' => '30', 'damga' => 'liste']));
$near('gm denetim posta 120 € + 3 € emsal navlun', [$r['kiymet'], $r['gv'], $r['igv'], $r['kdv'], $r['toplam_vergi']], [6088.5, 1217.7, 1826.55, 1828.21, 4880.76]);
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '120', 'navlun' => '0', 'kur' => '49,5', 'gv' => '20', 'igv' => '30', 'damga' => 'liste']));
$near('gm posta navlun 0 girilmiş: emsal yok', $r['kiymet'], 5940);
$r = Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '120', 'kur' => '49,5', 'gv' => '20', 'igv' => '30', 'kitap' => '1']));
$near('gm posta kitap %0', [$r['kiymet'], $r['tek_vergi'], $r['gv'], $r['kdv'], $r['damga_vergisi'], $r['toplam_vergi']], [6088.5, 0, 0, 0, 0, 0]);
$r = Gm::hesapla($gmQ(['bedel' => '12.345,67', 'navlun' => '950', 'sigorta' => '61,73', 'kur' => '43,9876', 'gv' => '4', 'igv' => '10', 'diger' => '2.500', 'odeme' => 'mal_mukabili']));
$near('gm denetim normal mal mukabili', [$r['kiymet'], $r['kkdf'], $r['kdv_matrahi'], $r['kdv'], $r['toplam_vergi']], [587559.97, 35253.6, 709177.77, 141835.55, 260953.35]);
$r = Gm::hesapla($gmQ(['bedel' => '8.000', 'ilave' => '300', 'kur' => '50,1234', 'otv' => '20']));
$near('gm denetim ÖTV %20', [$r['kiymet'], $r['otv_matrahi'], $r['otv'], $r['kdv']], [416024.22, 417630.02, 83526.0, 100231.2]);
$r = Gm::hesapla($gmQ(['kip' => 'ilac', 'bedel' => '350', 'navlun' => '15', 'kur' => '49,5', 'mense' => 'ab', 'otv4' => '1']));
$near('gm denetim ilaç AB ÖTV IV', [$r['kiymet'], $r['ilac_orani'], $r['tek_vergi']], [18067.5, 50, 9033.75]);
$eq('gm posta emsal navlunla sınır', $err(static fn () => Gm::hesapla($gmQ(['kip' => 'posta', 'bedel' => '1.497,01', 'kur' => '45']))), 'Kıymet posta ve hızlı kargo sınırını aşıyor; normal ithalat kipini kullanın.');
