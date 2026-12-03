<?php
declare(strict_types=1);

/**
 * Pazaryeri Kâr Hesaplama (app/tools/pazaryeri): mevzuat dosyasındaki örnekler (docs/arastirma/yeni-araclar/pazaryeri-kar-hesaplama.md §4:
 * GV GT Seri 330 resmî örnekleri 1–2 ve kendi hesap örnekleri 4–6), kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Pazaryeri\Calculator as Py;

$eq('pazaryeri parametreleri (2026)', Py::params(), ['eticaret_stopaj_orani' => 1.0, 'kdv_genel' => 20.0]);
$pyQ = static fn (array $q): array => Py::girdi($q + ['kip' => 'kar', 'satici' => 'gercek', 'satis_kdv' => '20', 'alis_kdv' => '20', 'alis_kdv_durumu' => 'haric',
    'komisyon_baz' => 'dahil', 'diger_kdv' => '20']);
$ornek = ['satis' => '1.200', 'alis' => '600', 'komisyon' => '15', 'kargo' => '50', 'hizmet' => '10'];

// Örnek 4: gerçek usul
$r = Py::hesapla($pyQ($ornek));
$near('py örnek 4', [$r['satis_matrahi'], $r['satis_kdv_tutari'], $r['komisyon_tutari'], $r['komisyon_kdv'], $r['odenecek_kdv'], $r['stopaj'], $r['kar'], $r['kar_marji'], $r['maliyet_uzeri'], $r['hesaba_gecen']],
    [1000, 200, 180, 36, 32, 10, 160, 16, 26.67, 902]);
// Örnek 5: basit usul (stopaj yok, kâr aynı)
$r = Py::hesapla($pyQ(['satici' => 'basit'] + $ornek));
$near('py örnek 5 basit usul', [$r['stopaj'], $r['kar'], $r['hesaba_gecen']], [0, 160, 912]);
// Esnaf muafiyeti: KDV'ler maliyet
$r = Py::hesapla($pyQ(['satici' => 'muaf', 'satis_kdv' => 'x'] + $ornek));
$near('py esnaf muafiyeti', [$r['satis_matrahi'], $r['satis_kdv_tutari'], $r['odenecek_kdv'], $r['toplam_gider'], $r['kar'], $r['hesaba_gecen']], [1200, 0, 0, 1008, 192, 912]);
// Örnek 6: ters hesap 160 TL hedef → 1.200 TL; marj %16 → 1.200 TL
$r = Py::hesapla($pyQ(['kip' => 'fiyat', 'hedef' => '160'] + $ornek));
$near('py örnek 6 ters hesap', [$r['satis_fiyati'], $r['kar']], [1200, 160]);
$r = Py::hesapla($pyQ(['kip' => 'fiyat', 'hedef_tur' => 'marj', 'hedef' => '16'] + $ornek));
$near('py marj hedefi', [$r['satis_fiyati'], $r['kar_marji']], [1200, 16]);
// Muaf satıcıda ters hesap gidiş-dönüş: hedef 192 → 1.200
$r = Py::hesapla($pyQ(['kip' => 'fiyat', 'hedef' => '192', 'satici' => 'muaf'] + $ornek));
$near('py muaf ters hesap', $r['satis_fiyati'], 1200);
// Resmî örnek 1 (Tebliğ 330): %10, KDV dahil 440.000 → matrah 400.000, stopaj 4.000; komisyon %5 matrahı değiştirmez
$r = Py::hesapla($pyQ(['satis' => '440.000', 'satis_kdv' => '10', 'alis' => '0', 'komisyon' => '5']));
$near('py Tebliğ örnek 1', [$r['satis_matrahi'], $r['stopaj'], $r['komisyon_tutari']], [400000, 4000, 22000]);
// Resmî örnek 2: restoran 33.000, %10 → stopaj 300
$r = Py::hesapla($pyQ(['satis' => '33.000', 'satis_kdv' => '10', 'alis' => '0', 'komisyon' => '0']));
$near('py Tebliğ örnek 2', $r['stopaj'], 300);
// Komisyon KDV hariç tabandan: 1.000 × %15 = 150
$r = Py::hesapla($pyQ(['komisyon_baz' => 'haric'] + $ornek));
$near('py komisyon KDV hariç taban', [$r['komisyon_tutari'], $r['kar']], [150, 190]);
// Alış KDV dahil 720 → 600 + 120
$r = Py::hesapla($pyQ(['alis_kdv_durumu' => 'dahil', 'alis' => '720'] + array_diff_key($ornek, ['alis' => 1])));
$near('py alış KDV dahil', [$r['alis_haric'], $r['alis_kdv_tutari'], $r['kar']], [600, 120, 160]);
// İndirimli oran: %1 KDV'li üründe devreden KDV notu
$s = Py::sorgu(['kip' => 'kar', 'satici' => 'gercek', 'satis_kdv' => '1', 'alis_kdv' => '1'] + $ornek);
$eq('py devreden KDV notu', [$s['sonuc']['odenecek_kdv'] < 0, in_array('Yüklenilen KDV satış KDV\'sini aşıyor; fark devreden KDV olarak sonraki dönemlere aktarılır.', $s['notlar'], true)], [true, true]);
// Kenar: alış 0 → maliyet üzerine kâr tanımsız
$r = Py::hesapla($pyQ(['satis' => '100', 'alis' => '0', 'komisyon' => '0']));
$eq('py alış 0: maliyet üzeri tanımsız', $r['maliyet_uzeri'], null);
// Hatalar
$pyS = static fn (array $q): array => Py::sorgu($q + ['kip' => 'kar', 'satici' => 'gercek', 'satis_kdv' => '20', 'alis_kdv' => '20', 'diger_kdv' => '20']);
$eq('py hata: komisyon 100', [$pyS(['komisyon' => '100'] + $ornek)['hata'], $pyS(['komisyon' => '100'] + $ornek)['hataAlan']], ['Komisyon oranını girin; %0 ile %100 arasında olmalı.', 'komisyon']);
$eq('py hata: komisyon boş', $pyS(['komisyon' => ''] + $ornek)['hataAlan'], 'komisyon');
$eq('py hata: alış boş', $pyS(['alis' => ''] + $ornek)['hata'], 'Ürün alış maliyetini girin (0 veya daha büyük).');
$eq('py hata: KDV 18', $pyS(['satis_kdv' => '18'] + $ornek)['hata'], 'Satış KDV oranını listeden seçin.');
$eq('py hata: kargo negatif', $pyS(['kargo' => '-5'] + $ornek)['hataAlan'], 'kargo');
$eq('py hata: hedef karşılanamaz', $pyS(['kip' => 'fiyat', 'hedef_tur' => 'marj', 'hedef' => '90'] + $ornek)['hata'],
    'Bu komisyon ve hedefle satış fiyatı bulunamaz: komisyon ile hedef marj fiyatın tamamını aşıyor.');
$eq('py hata: marj 100', $pyS(['kip' => 'fiyat', 'hedef_tur' => 'marj', 'hedef' => '100'] + $ornek)['hata'], 'Hedef kâr marjı %0 ile %100 arasında olmalı.');
$eq('py hata: sıfır fiyat', $pyS(['kip' => 'fiyat', 'hedef' => '0', 'alis' => '0', 'komisyon' => '0'])['hata'], 'Satış fiyatı hesaplanamadı; hedef kâr, gider ve komisyon değerlerini kontrol edin.');
$eq('py girdisiz açılış', [$pyS([])['sonuc'], $pyS([])['hata']], [null, null]);
$eq('py gönderilmiş boş satış', Py::sorgu(['satis' => ''])['hata'], 'Satış fiyatını girin (KDV dahil, 0\'dan büyük).');
