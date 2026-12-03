<?php
declare(strict_types=1);

/** İşsizlik ödeneği testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err, $d). */

use App\Tools\Issizlik\Calculator as Iss;

// Sabit parametreler: asgari ücret 2026 (33.030 TL) tüm aylarda; diğerleri meta.php varsayılanları.
$ip = ['oran' => 40.0, 'tavanOrani' => 80.0, 'tablo' => [[600, 180], [900, 240], [1080, 300]], 'kesintisizGun' => 120, 'basvuruGun' => 30,
    'damgaBinde' => 7.59, 'asgari' => ['2026-01' => 33030.0]];
$iss = static fn (float $ort, int $prim = 750, string $neden = 'isveren', bool $kes = true, string $fesih = '2026-11-02', ?string $bas = null, ?array $p = null)
    => Iss::hesapla($ort * 4, $prim, $kes, $neden, $d($fesih), $bas === null ? null : $d($bas), $p ?? $ip);

// İŞKUR 2026 örnekleri (aylık ortalama → brüt / net)
$r = $iss(33030);
$near('işsizlik asgari ücret', [$r['aylikBrut'], $r['aylikDamga'], $r['aylikNet'], $r['gunlukBrut']], [13212.00, 100.28, 13111.72, 440.40]);
$r = $iss(55000);
$near('işsizlik 55.000', [$r['aylikBrut'], $r['aylikDamga'], $r['aylikNet']], [22000.00, 166.98, 21833.02]);
// İçerikteki örnek: 750 gün → 180 gün, 6 ödeme, toplam net 130.998,12
$eq('işsizlik örnek süre', [$r['hak'], $r['sureGun'], $r['kalanGun'], count($r['odemeler']), $r['gecikme']], [true, 180, 180, 6, 0]);
$near('işsizlik örnek toplam', [$r['toplamBrut'], $r['toplamDamga'], $r['toplamNet']], [132000.00, 1001.88, 130998.12]);
$r = $iss(80000);
$near('işsizlik tavan', [$r['ham'], $r['tavan'], $r['aylikBrut'], $r['aylikNet']], [32000.0, 26424.0, 26424.00, 26223.44]);
$eq('işsizlik tavan işareti', [$r['tavanUygulandi'], $iss(55000)['tavanUygulandi']], [true, false]);

// Prim günü sınırları
$sure = static fn (int $g): int => $iss(55000, $g)['sureGun'];
$eq('işsizlik süre sınırları', [$sure(0), $sure(599), $sure(600), $sure(899), $sure(900), $sure(1079), $sure(1080)], [0, 0, 180, 180, 240, 240, 300]);
$eq('işsizlik 599 hak yok', [$iss(55000, 599)['hak'], $iss(55000, 599)['nedenler']], [false, ['Son 3 yılda en az 600 gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: 599 gün).']]);
$eq('işsizlik 1080 ödeme', [count($iss(55000, 1080)['odemeler']), $iss(55000, 900)['kalanGun']], [10, 240]);

// Hak yok durumları
$r = $iss(55000, 750, 'istifa');
$eq('işsizlik istifa', [$r['hak'], count($r['nedenler']), $r['odemeler'], $r['toplamNet'], str_starts_with($r['nedenler'][0], 'İstifa eden')], [false, 1, [], 0.0, true]);
$r = $iss(55000, 750, 'ahlak');
$eq('işsizlik 25/II', [$r['hak'], str_contains($r['nedenler'][0], '25/II')], [false, true]);
$r = $iss(55000, 750, 'isveren', false);
$eq('işsizlik 120 gün', [$r['hak'], $r['nedenler']], [false, ['Fesihten önceki son 120 gün kesintisiz hizmet akdine tabi çalışmış olmak gerekir.']]);
$eq('işsizlik çoklu neden', count($iss(55000, 500, 'istifa', false)['nedenler']), 3);
foreach (['isveren', 'hakli', 'sure', 'kapanma'] as $nd) {
    $eq('işsizlik hak doğuran neden ' . $nd, $iss(55000, 750, $nd)['hak'], true);
}

// Başvuru süresi: fesih 02.11.2026 → son gün 02.12.2026 (gecikme yok), 12.12.2026 → 10 gün gecikme
$r = $iss(55000, 750, 'isveren', true, '2026-11-02', '2026-12-02');
$eq('işsizlik süresinde başvuru', [$r['sonBasvuru'], $r['gecikme'], $r['kalanGun'], $r['ilkOdeme'], $r['basvuruVarsayildi']], ['02.12.2026', 0, 180, '05.01.2027', false]);
$r = $iss(55000, 750, 'isveren', true, '2026-11-02', '2026-12-12');
$eq('işsizlik geç başvuru', [$r['gecikme'], $r['kalanGun'], count($r['odemeler']), end($r['odemeler'])['gun'], end($r['odemeler'])['tarih']], [10, 170, 6, 20, '05.06.2027']);
$near('işsizlik geç başvuru son ödeme', [end($r['odemeler'])['brut'], end($r['odemeler'])['damga'], $r['toplamBrut']], [14666.67, 111.32, 124666.67]);
$eq('işsizlik geç başvuru metni', Iss::sureMetni($r['kalanGun']), '170 gün (5 ay 20 gün)');
$r = $iss(55000, 750, 'isveren', true, '2026-01-01', '2026-08-01'); // 212 gün geçti → 182 gün gecikme > 180
$eq('işsizlik süre tükendi', [$r['hak'], $r['gecikme'], $r['nedenler']], [false, 182, ['Başvurudaki 182 günlük gecikme, 180 günlük hak süresinin tamamını tüketiyor.']]);
// Başvuru tarihi boş: fesih günü başvuru varsayılır, ilk ödeme izleyen ayın 5'i
$r = $iss(55000, 750, 'isveren', true, '2026-12-31');
$eq('işsizlik başvuru varsayımı', [$r['basvuruVarsayildi'], $r['ilkOdeme'], $r['odemeler'][5]['tarih']], [true, '05.01.2027', '05.06.2027']);

// Üst sınır ödeme tarihindeki asgari ücretle: Ocak 2027'de asgari ücret 40.000 TL olsaydı
$p2 = $ip;
$p2['asgari'] = ['2026-11' => 33030.0, '2026-12' => 33030.0, '2027-01' => 40000.0];
$r = $iss(80000, 750, 'isveren', true, '2026-11-02', '2026-11-10', $p2);
$near('işsizlik asgari değişimi', [$r['tavan'], $r['aylikBrut'], $r['odemeler'][0]['brut'], $r['odemeler'][1]['brut']], [26424.0, 26424.0, 26424.0, 32000.0]);
$eq('işsizlik asgari haritası uçlar', [Iss::asgariAt($p2['asgari'], '2025-05'), Iss::asgariAt($p2['asgari'], '2030-01')], [33030.0, 40000.0]);

// Ay ay girişle aynı sonuç (toplam / 4), kuruşlu tutar
$r = Iss::hesapla(41000.10 + 39500.55 + 40250 + 42000, 650, true, 'hakli', $d('2026-10-15'), null, $ip);
$near('işsizlik kuruşlu', [$r['aylikOrtalama'], $r['aylikBrut'], $r['aylikDamga'], $r['aylikNet']], [40687.6625, 16275.07, 123.53, 16151.54]);

// Süre tablosu ayrıştırma
$eq('işsizlik tablo', [Iss::tablo([[900, 240], [600, 180], ['x', 1]]), Iss::tablo([])], [[[600, 180], [900, 240]], [[600, 180], [900, 240], [1080, 300]]]);

// Hatalar
$eq('işsizlik kazanç 0', $err(fn () => Iss::hesapla(0, 750, true, 'isveren', $d('2026-11-02'), null, $ip)), 'Son 4 ayın brüt kazanç toplamı 0\'dan büyük olmalıdır.');
$eq('işsizlik prim 1081', $err(fn () => Iss::hesapla(1000, 1081, true, 'isveren', $d('2026-11-02'), null, $ip)), 'Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.');
$eq('işsizlik neden', $err(fn () => Iss::hesapla(1000, 750, true, 'x', $d('2026-11-02'), null, $ip)), 'Fesih nedenini seçin.');
$eq('işsizlik tarih sırası', $err(fn () => Iss::hesapla(1000, 750, true, 'isveren', $d('2026-11-02'), $d('2026-11-01'), $ip)), 'Başvuru tarihi fesih tarihinden önce olamaz.');

// Varsayılan parametreler (yönetim paneli) ve meta
$pp = Iss::params();
$eq('işsizlik parametreler', [$pp['oran'], $pp['tavanOrani'], $pp['tablo'], $pp['kesintisizGun'], $pp['basvuruGun']], [40.0, 80.0, [[600, 180], [900, 240], [1080, 300]], 120, 30]);
$eq('işsizlik 2026 asgari', Iss::asgariAt($pp['asgari'], '2026-06'), 33030.0);
$im = require dirname(__DIR__, 2) . '/app/tools/issizlik/meta.php';
$kelime = count(preg_split('/\s+/u', trim(strip_tags($im['content']))) ?: []);
$eq('işsizlik meta', [$im['slug'], $im['status'], $im['category'], $kelime >= 700, count($im['faq']) >= 3, array_column($im['settings'], 0)], [
    'issizlik-maasi-hesaplama', 'live', 'bordro-sgk-tazminat', true, true,
    ['issizlikodenek_oran', 'issizlikodenek_tavan_orani', 'issizlikodenek_sure_tablosu', 'issizlikodenek_kesintisiz_gun', 'issizlikodenek_basvuru_gun'],
]);
$eq('işsizlik meta kaynak', [str_contains($im['content'], 'https://www.iskur.gov.tr/is-arayan/issizlik-sigortasi/issizlik-odenegi/'), str_contains($im['content'], 'Son kontrol tarihi: 23.11.2026'), str_contains($im['content'], '130.998,12')], [true, true, true]);
