<?php
declare(strict_types=1);

/** Stopaj Hesaplama (GVK 94) testleri (dev/test-araclar.php yükler: $eq, $near, $err). Beklenenler elle hesaplanmıştır. */

use App\Tools\Stopaj\Calculator as St;

$or = St::oranlar('', 20.0, 20.0);
$h = static fn (string $tur, string $yon, float $t, float $kdv = 0.0, ?float $oz = null): array => St::hesapla($tur, $yon, $t, $or, $oz, $kdv);
$p = static fn (array $r): array => [$r['brut'], $r['stopaj'], $r['net'], $r['kdv'], $r['odenecek']];

// Varsayılan oran tablosu
$eq('stopaj oranlar', $or, ['smm' => 20.0, 'telif' => 17.0, 'kira' => 20.0, 'yillara_yaygin' => 5.0, 'yillara_yaygin_ozel' => 1.0, 'kar_payi' => 15.0, 'internet_reklam' => 15.0]);

// Her ödeme türü, brütten nete (içerikteki örnekler dahil)
$eq('smm brüt KDV 20', $p($h('smm', 'brut', 10000, 20)), [10000.0, 2000.0, 8000.0, 2000.0, 10000.0]);
$eq('smm brüt KDVsiz', $p($h('smm', 'brut', 10000)), [10000.0, 2000.0, 8000.0, 0.0, 8000.0]);
$eq('telif brüt', $p($h('telif', 'brut', 5000)), [5000.0, 850.0, 4150.0, 0.0, 4150.0]);
$eq('kira brüt KDV 20', $p($h('kira', 'brut', 25000, 20)), [25000.0, 5000.0, 20000.0, 5000.0, 25000.0]);
$eq('yıllara yaygın brüt', $p($h('yillara_yaygin', 'brut', 1000000)), [1000000.0, 50000.0, 950000.0, 0.0, 950000.0]);
$eq('yıllara yaygın özel brüt', $p($h('yillara_yaygin_ozel', 'brut', 200000)), [200000.0, 2000.0, 198000.0, 0.0, 198000.0]);
$eq('kâr payı brüt', $p($h('kar_payi', 'brut', 40000)), [40000.0, 6000.0, 34000.0, 0.0, 34000.0]);
$eq('internet reklam brüt', $p($h('internet_reklam', 'brut', 12345.67)), [12345.67, 1851.85, 10493.82, 0.0, 10493.82]);
$eq('diğer %12', $p($h('diger', 'brut', 1000, 0, 12.0)), [1000.0, 120.0, 880.0, 0.0, 880.0]);

// Netten brüte
$eq('smm netten', $p($h('smm', 'net', 8000)), [10000.0, 2000.0, 8000.0, 0.0, 8000.0]);
$eq('telif netten', $p($h('telif', 'net', 8300)), [10000.0, 1700.0, 8300.0, 0.0, 8300.0]);
$eq('kira netten KDV 20', $p($h('kira', 'net', 18000, 20)), [22500.0, 4500.0, 18000.0, 4500.0, 22500.0]);
$eq('yıllara yaygın netten', $p($h('yillara_yaygin', 'net', 950000)), [1000000.0, 50000.0, 950000.0, 0.0, 950000.0]);
$eq('yıllara yaygın özel netten', $p($h('yillara_yaygin_ozel', 'net', 99000)), [100000.0, 1000.0, 99000.0, 0.0, 99000.0]);
$eq('kâr payı netten', $p($h('kar_payi', 'net', 85000)), [100000.0, 15000.0, 85000.0, 0.0, 85000.0]);
$eq('internet reklam netten', $p($h('internet_reklam', 'net', 8500)), [10000.0, 1500.0, 8500.0, 0.0, 8500.0]);
// Kuruş: 1.000,01 / 0,83 = 1.204,831… → 1.204,83; stopaj 204,82
$eq('telif netten kuruş', $p($h('telif', 'net', 1000.01)), [1204.83, 204.82, 1000.01, 0.0, 1000.01]);

// Kenar: KDV'ye uygun olmayan türde KDV yok sayılır; oran 0
$eq('kâr payı KDV yok sayılır', $h('kar_payi', 'brut', 1000, 20)['kdv'], 0.0);
$eq('diğer oran 0', $p($h('diger', 'net', 500, 10, 0.0)), [500.0, 0.0, 500.0, 50.0, 550.0]);

// JSON parametresi: yalnız izinli anahtarlar, geçersiz değer yok sayılır; ortak SMM / kira oranı uygulanır
$o2 = St::oranlar('{"yillara_yaygin":3,"kar_payi":"x","smm":99,"telif":120}', 18.0, null);
$eq('stopaj JSON birleşim', [$o2['yillara_yaygin'], $o2['kar_payi'], $o2['smm'], $o2['telif'], $o2['kira']], [3.0, 15.0, 18.0, 17.0, 20.0]);
$eq('stopaj JSON bozuk', St::oranlar('{bozuk', null, null), $or);

// Hatalar
$eq('stopaj tür hata', $err(fn () => $h('yok', 'brut', 100)), St::TUR_HATA);
$eq('stopaj yön hata', $err(fn () => $h('smm', 'x', 100)), St::YON_HATA);
$eq('stopaj tutar hata', $err(fn () => $h('smm', 'brut', 0)), St::TUTAR_HATA);
$eq('stopaj oran hata', $err(fn () => $h('diger', 'net', 100, 0, 100.0)), St::ORAN_HATA);

// Form (JS kapalı)
$kd = [20, 10, 1, 0];
$fm = static fn (array $q): array => St::form($q, $or, $kd);
$r = $fm(['tur' => 'smm', 'yon' => 'brut', 'tutar' => '10.000', 'kdvli' => '1', 'kdv' => '20']);
$eq('form smm KDVli', [$r['hata'], $r['sonuc']['kdv'] ?? null, $r['sonuc']['odenecek'] ?? null], [null, 2000.0, 10000.0]);
$eq('form KDV seçilmemiş', $fm(['tur' => 'smm', 'tutar' => '10.000', 'kdv' => '20'])['sonuc']['kdv'] ?? null, 0.0);
$eq('form KDV geçersiz', $fm(['tur' => 'kira', 'tutar' => '1000', 'kdvli' => '1', 'kdv' => '18'])['hata'], St::KDV_HATA);
$eq('form KDV geçersiz ama türde KDV yok', $fm(['tur' => 'telif', 'tutar' => '1000', 'kdvli' => '1', 'kdv' => '18'])['hata'], null);
$eq('form biçim', $fm(['tur' => 'smm', 'tutar' => '1x'])['hata'], St::BICIM_HATA);
$eq('form diğer oran boş', $fm(['tur' => 'diger', 'tutar' => '1000', 'oran' => ''])['hata'], St::ORAN_BOS_HATA);
$r = $fm(['tur' => 'kar_payi', 'yon' => 'net', 'tutar' => '85.000']);
$eq('form kâr payı netten', [$r['girdi'], $r['sonuc']['brut'] ?? null], [true, 100000.0]);
$eq('form girdisiz', $fm([])['girdi'], false);

// İçerik ve görünüm
$stMeta = require dirname(__DIR__, 2) . '/app/tools/stopaj/meta.php';
$eq('stopaj meta live', [$stMeta['status'], $stMeta['category']], ['live', 'vergi-hesaplamalari']);
foreach (['serbest-meslek-makbuzu-hesaplama', 'kira-stopaji-hesaplama', 'gider-pusulasi-hesaplama', 'mevduat-faizi-hesaplama'] as $lnk) {
    $eq('stopaj iç bağlantı ' . $lnk, str_contains($stMeta['content'], '/araclar/' . $lnk), true);
}
$stJson = json_decode($stMeta['settings'][0][1], true);
$eq('stopaj JSON varsayılan = sınıf', $stJson, array_intersect_key(St::VARSAYILAN_ORANLAR, array_flip(St::JSON_ANAHTARLAR)));

// Denetim: 11344 RG bilgisi, kira KDV tevkifatı notu, live durum
$sm = require dirname(__DIR__, 2) . '/app/tools/stopaj/meta.php';
$eq('stopaj meta 11344 RG', [str_contains($sm['content'], 'RG 19.05.2026, sayı 33258'), str_contains($sm['content'], "01.06.2026'dan itibaren yapılan ödemeler")], [true, true]);
$eq('stopaj meta kira KDV tevkifatı', [str_contains($sm['content'], 'sorumlu sıfatıyla tamamen (10/10) tevkif'), str_contains(\App\Tools\Stopaj\Calculator::KIRA_KDV_NOT, 'kiraya verene ödenmez')], [true, true]);
$eq('stopaj meta beta yok', [$sm['status'], str_contains($sm['content'], 'beta')], ['live', false]);
