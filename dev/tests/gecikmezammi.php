<?php
declare(strict_types=1);

/** Gecikme zammı (6183 md. 51) testleri. dev/test-araclar.php içinden yüklenir: $eq, $err, $d kullanılır. */

use App\Tools\Gecikmezammi\Calculator as Gz;

$gzR = Gz::rates();
// İçerikteki örnek: 10.000 TL, vade 26.03.2025, ödeme 15.01.2026
$gz = Gz::hesapla(10000, $d('2025-03-26'), $d('2026-01-15'), $gzR);
$eq('gz örnek dönemler', array_map(static fn ($r) => [$r['baslangic'], $r['bitis'], $r['ay'], $r['gun'], $r['uygulanan'], $r['zam']], $gz['rows']), [
    ['27.03.2025', '12.11.2025', 7, 17, 34.05, 3405.0],
    ['13.11.2025', '15.01.2026', 2, 3, 7.7702, 777.02],
]);
$eq('gz örnek toplam', [$gz['toplamZam'], $gz['odenecek'], $gz['toplamGun']], [4182.02, 14182.02, 295]);
// Tek gün gecikme (güncel oran)
$gz = Gz::hesapla(1000, $d('2026-01-31'), $d('2026-02-01'), $gzR);
$eq('gz bir gün', [count($gz['rows']), $gz['rows'][0]['ay'], $gz['rows'][0]['gun'], $gz['toplamZam']], [1, 0, 1, 1.23]);
// Ay sonu kırpma: 31.01 → 28.02 tam bir ay
$eq('gz ay sonu', Gz::span($d('2026-01-31'), $d('2026-02-28')), [1, 0]);
$eq('gz ay sonu 2', Gz::span($d('2026-01-31'), $d('2026-03-30')), [1, 30]);
// Üç dönem: vade 31.03.2024 (%3,5 → %4,5 → %3,7)
$gz = Gz::hesapla(10000, $d('2024-03-31'), $d('2026-01-15'), $gzR);
$eq('gz üç dönem', array_map(static fn ($r) => [$r['ay'], $r['gun'], $r['zam']], $gz['rows']), [[1, 20, 583.4], [17, 23, 7995.0], [2, 3, 777.02]]);
$eq('gz üç dönem toplam', $gz['toplamZam'], 9355.42);
// Bozuk JSON → varsayılan
$eq('gz bozuk tarihçe', Gz::rates('bozuk'), $gzR);
// Hatalar
$eq('gz tarih sırası', $err(fn () => Gz::hesapla(1000, $d('2026-02-01'), $d('2026-02-01'), $gzR)), 'Ödeme tarihi vade tarihinden sonra olmalıdır; vadesinde yapılan ödemeye gecikme zammı uygulanmaz.');
$eq('gz eski vade', $err(fn () => Gz::hesapla(1000, $d('2005-01-01'), $d('2026-02-01'), $gzR)), 'Oran tablosu 19.11.2009 tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.');
$eq('gz sıfır tutar', $err(fn () => Gz::hesapla(0, $d('2026-01-01'), $d('2026-02-01'), $gzR)), 'Borç tutarını girin (0\'dan büyük olmalı).');

// 2019 dönemleri (1266 sayılı CK: 01.07.2019 %2,5; 1592 sayılı CK: 02.10.2019 %2; 1947 sayılı CK: 30.12.2019 %1,6)
$eq('gz tarihçe 2019', array_values(array_filter($gzR, static fn ($r) => str_starts_with($r[0], '2019'))), [['2019-07-01', 2.5], ['2019-10-02', 2.0], ['2019-12-30', 1.6]]);
$gz = Gz::hesapla(10000, $d('2019-06-30'), $d('2019-12-31'), $gzR);
$eq('gz 2019 dönemleri', array_map(static fn ($r) => [$r['baslangic'], $r['bitis'], $r['ay'], $r['gun'], $r['oran'], $r['zam']], $gz['rows']), [
    ['01.07.2019', '01.10.2019', 3, 1, 2.5, 758.34],
    ['02.10.2019', '29.12.2019', 2, 28, 2.0, 586.76],
    ['30.12.2019', '31.12.2019', 0, 2, 1.6, 10.68],
]);
$eq('gz 2019 toplam', $gz['toplamZam'], 1355.78);
// 05.09.2018 başlangıçlı %2 (62 sayılı CK): 04.09.2018 vadeli borcun ilk günü %2 döneminde
$gz = Gz::hesapla(1000, $d('2018-09-04'), $d('2018-10-04'), $gzR);
$eq('gz 2018 %2', [$gz['rows'][0]['oran'], $gz['rows'][0]['ay'], $gz['rows'][0]['gun'], $gz['toplamZam']], [2.0, 1, 0, 20.0]);
// Tarihçenin son satırı ortak gecikme_zammi_aylik ile uyumlu
$eq('gz ortak parametre uyumu', [Gz::uyumlu($gzR, 3.2), Gz::uyumlu($gzR, 3.7), Gz::uyumlu([], 3.2)], [true, false, false]);
// Ortak parametre: temel değer 3,7 (Tax::DEFAULTS / Site Ayarları), 27.11.2026'dan itibaren dönemli değer 3,2 (param-donemleri.php)
$eq('gz ortak parametre tarihli', [App\Core\Tax::getAt('gecikme_zammi_aylik', $d('2026-11-26')), App\Core\Tax::getAt('gecikme_zammi_aylik', $d('2026-11-27'))], ['3.7', '3.2']);
$eq('gz varsayılan = ortak (bugün)', Gz::uyumlu($gzR, (float) App\Core\Tax::getAt('gecikme_zammi_aylik', $d('2026-12-01'))), true);

// 12028 sayılı CK (RG 27.11.2026): aylık %3,2, günlük 3,2 / 30 = 0,10666… → %0,1067. Sınır günü: 26.11 eski, 27.11 yeni oran.
$eq('gz 3,2 günlük', Gz::gunlukOran(3.2), 0.1067);
$eq('gz oranAt 12028', [Gz::oranAt($gzR, $d('2026-11-26')), Gz::oranAt($gzR, $d('2026-11-27'))], [3.7, 3.2]);
$gz = Gz::hesapla(10000, $d('2026-11-25'), $d('2026-11-26'), $gzR);
$eq('gz sınır 26.11 (eski oran)', [count($gz['rows']), $gz['rows'][0]['oran'], $gz['toplamZam']], [1, 3.7, 12.34]);
$gz = Gz::hesapla(10000, $d('2026-11-26'), $d('2026-11-27'), $gzR);
$eq('gz sınır 27.11 (yeni oran)', [count($gz['rows']), $gz['rows'][0]['oran'], $gz['toplamZam']], [1, 3.2, 10.67]);
// İçerik örneği: vade 15.10.2026, ödeme 15.12.2026 → 1 ay 11 gün %3,7 (505,74) + 19 gün %3,2 (202,73) = 708,47 (önceki tek oranla 740,00)
$gz = Gz::hesapla(10000, $d('2026-10-15'), $d('2026-12-15'), $gzR);
$eq('gz 12028 geçişli örnek', [[$gz['rows'][0]['ay'], $gz['rows'][0]['gun'], $gz['rows'][0]['zam']], [$gz['rows'][1]['baslangic'], $gz['rows'][1]['ay'], $gz['rows'][1]['gun'], $gz['rows'][1]['zam']], $gz['toplamZam']], [[1, 11, 505.74], ['27.11.2026', 0, 19, 202.73], 708.47]);
// Değişiklik sonrası vade: tam ay %3,2
$eq('gz 12028 sonrası tam ay', Gz::hesapla(10000, $d('2026-11-26'), $d('2026-12-26'), $gzR)['toplamZam'], 320.0);

// JS kapalıyken sorgu okuma (Calculator::sorgu): boş/geçersiz ödeme tarihi bugüne dönmez
$gzT = $d('2026-11-22');
$gzQ = static fn (array $q) => Gz::sorgu($q + ['tutar' => '10.000,00', 'vade' => '2025-03-26', 'odeme' => '2026-01-15'], $gzT, $gzR);
$eq('gz sorgu geçerli', $gzQ([])['sonuc']['toplamZam'] ?? null, 4182.02);
$eq('gz sorgu ödeme boş', [$gzQ(['odeme' => ''])['sonuc'], $gzQ(['odeme' => ''])['hata']], [null, 'Vade ve ödeme tarihini seçin.']);
$eq('gz sorgu ödeme geçersiz', $gzQ(['odeme' => '2026-02-30'])['hata'], 'Vade ve ödeme tarihini seçin.');
$eq('gz sorgu tutar harf', $gzQ(['tutar' => 'abc'])['hata'], 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).');
$gzS = Gz::sorgu(['tutar' => null, 'vade' => null, 'odeme' => null], $gzT, $gzR);
$eq('gz sorgu ilk açılış', [$gzS['in']['odeme'], $gzS['sonuc'], $gzS['hata']], ['2026-11-22', null, null]);
// Görünüm: JS hata verdiğinde eski sonuç temizlenir
$gzV = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/gecikmezammi/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/gecikmezammi.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('gz görünüm fail temizler', str_contains($gzV, 'const fail = (m) => { reset();'), true);

// Günlük oran: aylık / 30, kesir olarak 6 haneye yukarı yuvarlanır (TÜRMOB pratik bilgi notu)
$eq('gz günlük oran', array_map([Gz::class, 'gunlukOran'], [3.7, 4.5, 2.5, 3.5, 2.0, 1.6]), [0.1234, 0.15, 0.0834, 0.1167, 0.0667, 0.0534]);
$eq('gz oranAt', [Gz::oranAt($gzR, $d('2025-11-12')), Gz::oranAt($gzR, $d('2025-11-13')), Gz::oranAt($gzR, $d('2009-11-18'))], [4.5, 3.7, null]);
$eq('gz görünüm günlük oran JS', str_contains($gzV, 'Math.ceil(Math.round(r * 10000 / 30 * 1e6) / 1e6) / 10000'), true);
// İçerik/SSS resmî günlük oranla
$gzM = require dirname(__DIR__, 2) . '/app/tools/gecikmezammi/meta.php';
$eq('gz içerik örnek 777,02', str_contains($gzM['content'], '777,02 TL') && str_contains($gzM['content'], '4.182,02 TL'), true);
$eq('gz SSS %1,067', str_contains(json_encode($gzM['faq'], JSON_UNESCAPED_UNICODE), '%1,067 '), true);
$eq('gz içerik 12028 örneği', str_contains($gzM['content'], '708,47 TL') && str_contains($gzM['content'], '12028 sayılı'), true);

// Kip (02.12.2026): belediye ve diğer 6183 kapsamı alacaklar
$gzA = Gz::turAyarlari();
$gzK = static fn (string $tur, float $t, string $v, string $o) => Gz::hesapla($t, $d($v), $d($o), $gzR, $gzA[$tur][0], $gzA[$tur][1]);
$gz = $gzK('belediye', 10000, '2026-01-31', '2026-04-30');
$eq('gz belediye 3 tam ay', [$gz['toplamZam'], $gz['odenecek'], $gz['rows'][0]['ay'], $gz['rows'][0]['gun'], $gz['uygulanmaz'], $gz['tekSefer']], [1110.0, 11110.0, 3, 0, false, false]);
// İçerikteki belediye örneği: birinci taksitin son günü 31.05.2026 Pazar, süre 01.06.2026 Pazartesi biter
$gz = $gzK('belediye', 10000, '2026-06-01', '2026-12-15');
$eq('gz belediye oran değişimi', [$gz['rows'][0]['ay'], $gz['rows'][0]['gun'], $gz['rows'][0]['zam'], $gz['rows'][1]['gun'], $gz['rows'][1]['zam'], $gz['toplamZam']], [5, 25, 2158.5, 19, 202.73, 2361.23]);
$eq('gz belediye örneği kaydırmalı ve kaydırmasız', [
    $gzQ(['tur' => 'belediye', 'vade' => '2026-05-31', 'odeme' => '2026-12-15', 'kaydir' => '1'])['sonuc']['toplamZam'],
    $gzQ(['tur' => 'belediye', 'vade' => '2026-05-31', 'odeme' => '2026-12-15'])['sonuc']['toplamZam'],
], [2361.23, 2373.57]);
$gz = $gzK('mahkeme_ceza', 10000, '2026-06-01', '2026-12-15');
$eq('gz mahkeme cezası yarım oran', [$gz['rows'][0]['oran'], $gz['rows'][0]['zam'], $gz['rows'][1]['oran'], $gz['rows'][1]['zam'], $gz['toplamZam'], $gz['katsayi']], [1.85, 1079.25, 1.6, 101.46, 1180.71, 0.5]);
$eq('gz yarım oranın günlüğü', [Gz::gunlukOran(1.85), Gz::gunlukOran(1.6)], [0.0617, 0.0534]);
$eq('gz belediye 2. taksit', [$gzK('belediye', 2500, '2026-11-30', '2027-01-30')['toplamZam'], $gzK('belediye', 2500, '2026-11-30', '2027-01-30')['toplamOran']], [160.0, 6.4]);
$gz = $gzK('diger_ceza', 5000, '2026-01-31', '2026-06-30');
$eq('gz diğer ceza uygulanmaz', [$gz['toplamZam'], $gz['odenecek'], $gz['rows'], $gz['uygulanmaz']], [0.0, 5000.0, [], true]);
$gz = $gzK('koy', 1000, '2026-01-31', '2026-06-30');
$eq('gz köy md. 53 tek sefer', [$gz['toplamZam'], $gz['odenecek'], $gz['toplamOran'], $gz['rows'], $gz['tekSefer']], [100.0, 1100.0, 10.0, [], true]);
$eq('gz belediye 1 ay 15 gün', $gzK('belediye', 5000, '2026-03-31', '2026-05-15')['toplamZam'], 277.55);
// Vergi / belediye / vergi ziyaı / ecrimisil aynı oran: mevcut hesapla eşit
$eq('gz tam oranlı türler aynı', array_map(static fn ($t) => $gzK($t, 10000, '2025-03-26', '2026-01-15')['toplamZam'], ['vergi', 'belediye', 'vergi_ziyai', 'ecrimisil']), [4182.02, 4182.02, 4182.02, 4182.02]);
// Form: alacak türü seçimi, bilinmeyen tür → vergi; parametreden gelen katsayılar
$eq('gz sorgu tür', [$gzQ(['tur' => 'mahkeme_ceza', 'vade' => '2026-05-31', 'odeme' => '2026-12-15', 'kaydir' => '1'])['sonuc']['toplamZam'], $gzQ(['tur' => 'xyz'])['in']['tur'], $gzQ([])['in']['tur']], [1180.71, 'vergi', 'vergi']);
$eq('gz sorgu parametre', Gz::sorgu(['tutar' => '1.000', 'vade' => '2026-01-31', 'odeme' => '2026-06-30', 'tur' => 'koy'], $gzT, $gzR, Gz::turAyarlari(0.5, 12.5))['sonuc']['toplamZam'], 125.0);
$eq('gz bozuk parametre → varsayılan', [Gz::turAyarlari(-1, 0)['mahkeme_ceza'][0], Gz::turAyarlari(2, 101)['koy'][1]], [0.5, 10.0]);
$eq('gz içerik kip', [str_contains($gzM['content'], '2464 sayılı'), str_contains($gzM['content'], '1.180,71 TL'), str_contains($gzM['content'], 'md. 53')], [true, true, true]);
// Örnek vade iş gününe düşen gerçek taksit tarihi; "kaydırma yapmaz" diyen ve okura teyit bırakan cümle yok
$gzSss = json_encode($gzM['faq'], JSON_UNESCAPED_UNICODE);
$eq('gz belediye örneği ve kaydırma cümlesi', [
    str_contains($gzM['content'], '<strong>2.361,23 TL</strong>'), str_contains($gzSss, '2.361,23 TL'), str_contains($gzM['content'] . $gzSss, '31.10.2026'),
    str_contains($gzM['content'], 'kaydırma yapmaz'), str_contains($gzM['content'], 'teyit edilmelidir'), str_contains($gzM['content'], 'kutusu işaretlenmedikçe olduğu gibi kullanılır'),
], [true, true, false, false, false, true]);
