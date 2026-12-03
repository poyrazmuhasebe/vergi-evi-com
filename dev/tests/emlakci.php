<?php
declare(strict_types=1);

/**
 * Emlakçı Komisyonu (app/tools/emlakci): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/emlakci-komisyonu-hesaplama.md §4),
 * kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Emlakci\Calculator as Em;

$eq('emlakci parametreleri (2026)', Em::params(), ['emlak_komisyon_satis_azami' => 4.0, 'emlak_komisyon_kira_azami_ay' => 1.0]);
$emQ = static fn (array $q): array => Em::girdi($q + ['islem' => 'satis', 'yontem' => 'azami', 'kdv' => '20', 'alici_pay' => '50']);
$emV = static fn (array $r): array => [$r['hizmet_bedeli'], $r['kdv_tutari'], $r['toplam'], $r['alici_bedel'], $r['alici_kdv'], $r['alici_toplam'], $r['satici_bedel'], $r['satici_kdv'], $r['satici_toplam']];

// Örnek 1: satış 5.000.000, azami, eşit
$near('emlakci örnek 1', $emV(Em::hesapla($emQ(['bedel' => '5.000.000']))), [200000, 40000, 240000, 100000, 20000, 120000, 100000, 20000, 120000]);
// Örnek 2: kira 25.000
$near('emlakci örnek 2', $emV(Em::hesapla($emQ(['islem' => 'kira', 'bedel' => '25.000']))), [25000, 5000, 30000, 12500, 2500, 15000, 12500, 2500, 15000]);
// Örnek 3: %2, yalnız alıcı
$r = Em::hesapla($emQ(['bedel' => '3.250.000', 'yontem' => 'oran', 'oran' => '2', 'alici_pay' => '100']));
$near('emlakci örnek 3', [$r['hizmet_bedeli'], $r['kdv_tutari'], $r['alici_toplam'], $r['satici_toplam'], $r['sinir_asildi']], [65000, 13000, 78000, 0, 0]);
// Örnek 4: %5 → %4'e çekilir, uyarı
$s = Em::sorgu(['islem' => 'satis', 'bedel' => '2.000.000', 'yontem' => 'oran', 'oran' => '5', 'kdv' => '20']);
$near('emlakci örnek 4', [$s['sonuc']['istenen_bedel'], $s['sonuc']['hizmet_bedeli'], $s['sonuc']['sinir_asildi'], $s['sonuc']['uygulanan_oran']], [100000, 80000, 1, 4]);
$eq('emlakci örnek 4 uyarısı', str_starts_with($s['notlar'][0], 'Anlaşılan bedel (100.000,00 TL) yönetmelikteki sınırı aşıyor'), true);
// Örnek 5: işyeri kirası 40.000 + KDV → sınır KDV hariç 40.000; 45.000 tutar istenirse 40.000
$r = Em::hesapla($emQ(['islem' => 'kira', 'bedel' => '40.000', 'yontem' => 'tutar', 'tutar' => '45.000']));
$near('emlakci örnek 5', [$r['azami_bedel'], $r['hizmet_bedeli'], $r['toplam']], [40000, 40000, 48000]);
// Kenar: kuruş farkı satıcıda; KDV %0; alıcı payı boş → %50
$r = Em::hesapla($emQ(['bedel' => '1000,25']));
$near('emlakci kuruş farkı', [$r['hizmet_bedeli'], $r['alici_bedel'], $r['satici_bedel']], [40.01, 20.01, 20.0]);
$r = Em::hesapla($emQ(['bedel' => '100.000', 'kdv' => '0', 'alici_pay' => '']));
$near('emlakci KDV yok, boş pay', [$r['kdv_tutari'], $r['alici_bedel']], [0, 2000]);
$eq('emlakci boş pay girdide 50', Em::sorgu(['bedel' => '100.000', 'alici_pay' => ''])['in']['alici_pay'], '50');
// Hatalar
$eq('emlakci hata: bedel 0', [Em::sorgu(['bedel' => '0'])['hata'], Em::sorgu(['bedel' => '0'])['hataAlan']], ['Satış bedelini ya da aylık kirayı girin (KDV hariç, 0\'dan büyük).', 'bedel']);
$eq('emlakci hata: oran boş', Em::sorgu(['bedel' => '100', 'yontem' => 'oran', 'oran' => ''])['hataAlan'], 'oran');
$eq('emlakci hata: oran 101', Em::sorgu(['bedel' => '100', 'yontem' => 'oran', 'oran' => '101'])['hata'], 'Anlaşılan oranı girin (%0\'dan büyük, en çok %100).');
$eq('emlakci hata: tutar', Em::sorgu(['bedel' => '100', 'yontem' => 'tutar', 'tutar' => 'x'])['hata'], 'Anlaşılan hizmet bedelini girin (KDV hariç, 0\'dan büyük).');
$eq('emlakci hata: KDV 18', Em::sorgu(['bedel' => '100', 'kdv' => '18'])['hataAlan'], 'kdv');
$eq('emlakci hata: pay -1', Em::sorgu(['bedel' => '100', 'alici_pay' => '-1'])['hata'], 'Alıcının (kiracının) payı %0 ile %100 arasında olmalı.');
$eq('emlakci girdisiz açılış', [Em::sorgu([])['sonuc'], Em::sorgu([])['hata']], [null, null]);
$eq('emlakci gönderilmiş boş bedel', Em::sorgu(['bedel' => ''])['hata'], 'Satış bedelini ya da aylık kirayı girin (KDV hariç, 0\'dan büyük).');
