<?php
declare(strict_types=1);

/**
 * Reeskont Hesaplama (app/tools/reeskont): içerik örneği (250.000 TL, 74 gün, %36,75; metindeki tutarlar hesap sınıfıyla üretilir), oran tarihçesi seçimi, kenar ve hata durumları.
 * dev/test-araclar.php tarafından yüklenir.
 */

use App\Tools\Reeskont\Calculator as Rk;
use App\Tools\Yasalfaiz\Calculator as YfRk;

$rkT = YfRk::avansTarihce(YfRk::DEFAULT_AVANS);
$eq('rk 31.12.2026 oranı', Rk::oranSatiri($rkT, '2026-12-31'), ['2025-12-20', 38.75, 39.75]);
$eq('rk değişiklik günü dahil', Rk::oranSatiri($rkT, '2025-09-17')[1], 41.25);
$eq('rk tablo öncesi', Rk::oranSatiri($rkT, '2019-01-01'), null);
$eq('rk gün', Rk::gun('2026-12-31', '2027-03-15'), 74);

// İçerik örneği: metindeki her tutar 17.12.2026 oranıyla (%36,75; RG 17.12.2026/33463) hesap sınıfından çıkar
$rkSenet = [['tutar' => 250000.0, 'vade' => '2027-03-15']];
$rkDis = Rk::hesapla($rkSenet, '2026-12-31', 36.75, 'dis');
$rkIc = Rk::hesapla($rkSenet, '2026-12-31', 36.75, 'ic');
$rkBorc = Rk::hesapla([['tutar' => 180000.0, 'vade' => '2027-02-28']], '2026-12-31', 36.75, 'dis', 360, 'borc');
$rkMetin = (string) ((array) require APP_PATH . '/tools/reeskont/meta.php')['content'];
$eq('rk içerik örneği hesap sınıfıyla aynı', array_values(array_filter([$rkDis['reeskont'], $rkDis['deger'], $rkIc['reeskont'], $rkIc['deger'],
    Rk::hesapla($rkSenet, '2026-12-31', 36.75, 'dis', 365)['reeskont'], $rkBorc['reeskont'], round($rkDis['reeskont'] - $rkBorc['reeskont'], 2)],
    static fn (float $t): bool => !str_contains($rkMetin, number_format($t, 2, ',', '.') . ' TL'))), []);
$eq('rk içerik örneğinde eski oran kalmadı', str_contains($rkMetin, '38,75'), false);

// Önceki oranla aynı senetler
$r = Rk::hesapla([['tutar' => 250000.0, 'vade' => '2027-03-15']], '2026-12-31', 38.75, 'dis');
$eq('rk dış iskonto', [$r['rows'][0]['gun'], $r['reeskont'], $r['deger']], [74, 19913.19, 230086.81]);
$r = Rk::hesapla([['tutar' => 250000.0, 'vade' => '2027-03-15']], '2026-12-31', 38.75, 'ic');
$eq('rk iç iskonto', [$r['reeskont'], $r['deger']], [18444.07, 231555.93]);
$eq('rk 365 esası', Rk::hesapla([['tutar' => 250000.0, 'vade' => '2027-03-15']], '2026-12-31', 38.75, 'dis', 365)['reeskont'], 19640.41);
$eq('rk borç senedi', Rk::hesapla([['tutar' => 180000.0, 'vade' => '2027-02-28']], '2026-12-31', 38.75, 'dis', 360, 'borc')['reeskont'], 11431.25);
$eq('rk kayıt alacak', Rk::kayitlar('alacak', 19913.19, '2026-12-31')[0], ['Değerleme günü (31.12.2026)', '657 Reeskont Faiz Giderleri', '122 Alacak Senetleri Reeskontu', 19913.19]);
$eq('rk kayıt borç ters', Rk::kayitlar('borc', 1.0, '2026-12-31')[1][0], 'İzleyen dönem başı ters kayıt (01.01.2027)');

// Kenar: çok senet, toplam yuvarlanmış satırların toplamı; 1 günlük vade
$r = Rk::hesapla([['tutar' => 1000.0, 'vade' => '2027-01-01'], ['tutar' => 333.33, 'vade' => '2027-06-30']], '2026-12-31', 38.75, 'dis');
$eq('rk çoklu', [$r['rows'][0]['gun'], $r['rows'][0]['reeskont'], $r['rows'][1]['gun'], $r['rows'][1]['reeskont'], $r['reeskont']], [1, 1.08, 181, 64.94, 66.02]);
// Kenar: form çözümleme — boş satırlar atlanır, avans seçeneği
$q = Rk::sorgu(['tutar' => ['250.000,00', '', ''], 'vade' => ['2027-03-15', '', ''], 'degerleme' => '2026-12-31', 'yontem' => 'dis'], $rkT, '2026-12-31');
$eq('rk sorgu varsayılan oran', [$q['sonuc']['oran'], $q['sonuc']['reeskont'], count($q['kayitlar'])], [38.75, 19913.19, 2]);
$q = Rk::sorgu(['tutar' => ['100.000', ''], 'vade' => ['2027-03-15', ''], 'degerleme' => '2026-12-31', 'oranTuru' => 'avans'], $rkT, '2026-12-31');
$eq('rk sorgu avans', $q['sonuc']['oran'], 39.75);

// Hatalar
$eq('rk vadesi geçmiş', Rk::sorgu(['tutar' => ['', '5.000'], 'vade' => ['', '2026-12-31'], 'degerleme' => '2026-12-31'], $rkT, '2026-12-31')['hata'],
    '2. senedin vadesi değerleme gününden sonra olmalıdır; vadesi gelmiş senet reeskonta konu olmaz.');
$eq('rk tablo dışı tarih', Rk::sorgu(['tutar' => ['5.000'], 'vade' => ['2018-06-30'], 'degerleme' => '2018-01-31'], $rkT, '2026-12-31')['hata'],
    'Değerleme günü için TCMB oran tablosunda kayıt yok; "Senetteki / özel oran" seçeneğiyle oranı girin.');
$eq('rk özel oran boş', Rk::sorgu(['tutar' => ['5.000'], 'vade' => ['2027-01-31'], 'degerleme' => '2026-12-31', 'oranTuru' => 'ozel'], $rkT, '2026-12-31')['hata'], 'Senetteki faiz oranını girin (ör. 42,5).');
$eq('rk tutar hatası', Rk::sorgu(['tutar' => ['abc'], 'vade' => ['2027-01-31'], 'degerleme' => '2026-12-31'], $rkT, '2026-12-31')['hata'], "1. senedin tutarını girin (0'dan büyük, ör. 250.000,00).");

// Ters kayıt tarihi değerleme gününün ertesi günü (geçici dönem)
$eq('rk ters kayıt ertesi gün', Rk::kayitlar('alacak', 1.0, '2026-06-30')[1][0], 'İzleyen dönem başı ters kayıt (01.07.2026)');
// Vadesi 365 günü aşan senet: uzun vadeli kısım (222 / 422)
$r = Rk::hesapla([['tutar' => 100000.0, 'vade' => '2028-01-15'], ['tutar' => 1000.0, 'vade' => '2027-01-01']], '2026-12-31', 38.75, 'dis');
$eq('rk uzun vadeli kısım', [$r['rows'][0]['gun'], $r['uzun'], $r['reeskont']], [380, 40902.78, 40903.86]);
// Form: değerleme parametresi yoksa varsayılan, boş gönderilirse hata; senetsiz POST hata, parametresiz açılış hatasız
$eq('rk değerleme varsayılan', Rk::sorgu(['degerleme' => null], $rkT, '2026-12-31')['in']['degerleme'], '2026-12-31');
$eq('rk değerleme boş', Rk::sorgu(['tutar' => ['5.000'], 'vade' => ['2027-01-31'], 'degerleme' => ''], $rkT, '2026-12-31')['hata'], 'Değerleme gününü seçin.');
$eq('rk senetsiz POST', Rk::sorgu(['tutar' => ['', ''], 'vade' => ['', ''], 'degerleme' => '2026-12-31'], $rkT, '2026-12-31')['hata'], 'En az bir senedin tutarını ve vadesini girin.');
$eq('rk parametresiz açılış', Rk::sorgu(['tutar' => null], $rkT, '2026-12-31')['hata'], null);
