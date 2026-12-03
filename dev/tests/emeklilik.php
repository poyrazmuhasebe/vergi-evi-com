<?php
declare(strict_types=1);

/** Emeklilik yaşı / prim günü testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err, $d). */

use App\Tools\Emeklilik\Calculator as Emk;

$emkBugun = $d('2026-11-22');
$emkOz = static fn (array $s): array => [$s['yas'], $s['sigortaYil'], $s['gun'], $s['eksik'], $s['tarihTr']];

// İçerikteki örnek: kadın 4/a, 10.05.1977 doğum, 15.03.1995 giriş, 5200 gün
// 23.05.2002'de 7 yıl 2 ay → 5750 gün (506 geçici 81/B); kısmi: 15 yıl + 3600 gün, 24.05.2014 sonrası kadın 58
$r = Emk::hesapla('4a', 'k', $d('1977-05-10'), $d('1995-03-15'), 5200, $emkBugun);
$eq('emeklilik örnek dönem', [$r['donem'], $r['enErken']], ['once1999', 0]);
$eq('emeklilik örnek tam', $emkOz($r['secenekler'][0]), [null, 20, 5750, 550, '02.06.2028']);
$eq('emeklilik örnek kısmi', $emkOz($r['secenekler'][1]), [58, 15, 3600, 0, '10.05.2035']);

// 506 geçici 81/B tablosu: 23.05.2002'deki sigortalılık süresine göre (kadın / erkek bantları farklı)
$eq('emeklilik tam tablo kadın', [Emk::once1999TamGun('k', $d('1984-05-23')), Emk::once1999TamGun('k', $d('1985-05-23')), Emk::once1999TamGun('k', $d('1985-05-24')), Emk::once1999TamGun('k', $d('1986-05-24')), Emk::once1999TamGun('k', $d('1995-03-15')), Emk::once1999TamGun('k', $d('1997-05-23')), Emk::once1999TamGun('k', $d('1997-05-24')), Emk::once1999TamGun('k', $d('1999-09-08'))],
    [5000, 5000, 5075, 5150, 5750, 5900, 5975, 5975]);
$eq('emeklilik tam tablo erkek', [Emk::once1999TamGun('e', $d('1975-01-01')), Emk::once1999TamGun('e', $d('1980-11-23')), Emk::once1999TamGun('e', $d('1980-11-24')), Emk::once1999TamGun('e', $d('1986-10-01')), Emk::once1999TamGun('e', $d('1994-05-23')), Emk::once1999TamGun('e', $d('1998-11-23')), Emk::once1999TamGun('e', $d('1998-11-24'))],
    [5000, 5000, 5075, 5300, 5675, 5900, 5975]);
// 506 geçici 81/C yaş tablosu (şartların tamamlandığı tarihe göre)
$eq('emeklilik kısmi yaş', [
    Emk::once1999KismiYas('k', $d('1950-01-01'), $d('2002-05-23')), Emk::once1999KismiYas('e', $d('1940-01-01'), $d('2003-01-01')),
    Emk::once1999KismiYas('k', $d('1940-01-01'), $d('2009-06-01')), Emk::once1999KismiYas('e', $d('1940-01-01'), $d('2012-01-01')),
    Emk::once1999KismiYas('e', $d('1940-01-01'), $d('2014-05-24')), Emk::once1999KismiYas('k', $d('1977-05-10'), $d('2026-11-22')),
    // Şart 2002'de tamam ama yaş 52 ancak 2006'da doluyor → 2005–2008 bandı (54) da sağlanmaz mı? 54 yaş 2008-01-01 ≤ 2008-05-23 → 54
    Emk::once1999KismiYas('k', $d('1954-01-01'), $d('2002-01-01')),
], [50, 56, 56, 59, 60, 58, 54]);
// Dönem sınırları (5510 geçici md. 9: tüm statülerde 30.04.2008)
$eq('emeklilik dönem', [Emk::donem('4a', $d('1999-09-08')), Emk::donem('4a', $d('1999-09-09')), Emk::donem('4a', $d('2008-04-30')), Emk::donem('4a', $d('2008-05-01')), Emk::donem('4b', $d('2008-04-30')), Emk::donem('4b', $d('2008-06-01')), Emk::donem('4c', $d('2008-09-30'))],
    ['once1999', '1999_2008', '1999_2008', 'sonra2008', '1999_2008', 'sonra2008', 'sonra2008']);
// 2036 sonrası yaş kademesi
$eq('emeklilik yaş kademe', [Emk::kademeYas('k', 2035), Emk::kademeYas('k', 2036), Emk::kademeYas('e', 2039), Emk::kademeYas('e', 2044), Emk::kademeYas('e', 2047), Emk::kademeYas('k', 2047), Emk::kademeYas('k', 2050)], [58, 59, 62, 65, 65, 64, 65]);
// 5510 geçici md. 6: 5400 gün kademesi ilk sigortalılık yılına göre
$eq('emeklilik 2008 sonrası kısmi gün', [Emk::sonra2008KismiGun($d('2008-05-01')), Emk::sonra2008KismiGun($d('2010-01-01')), Emk::sonra2008KismiGun($d('2015-12-31')), Emk::sonra2008KismiGun($d('2016-01-01')), Emk::sonra2008KismiGun($d('2020-01-01'))], [4600, 4800, 5300, 5400, 5400]);

// 1999–2008: erkek, 7000 gün ve 25 yıl seçenekleri aynı yaş tarihinde
$r = Emk::hesapla('4a', 'e', $d('1985-01-20'), $d('2005-06-01'), 6000, $emkBugun);
$eq('emeklilik 1999-2008', [$emkOz($r['secenekler'][0]), $emkOz($r['secenekler'][1])], [[60, null, 7000, 1000, '20.01.2045'], [60, 25, 4500, 0, '20.01.2045']]);
// 2008 sonrası: tam aylıkta prim 2038'de dolduğu için kadında yaş 60; kısmi aylıkta 25 yıl şartı yok (5510 md. 28/3),
// 5000 gün 2032'de dolar → 58 + 3 = 61
$r = Emk::hesapla('4a', 'k', $d('1990-06-15'), $d('2012-02-01'), 3000, $emkBugun);
$eq('emeklilik 2008 sonrası', [$emkOz($r['secenekler'][0]), $emkOz($r['secenekler'][1])], [[60, null, 7200, 4200, '15.06.2050'], [61, null, 5000, 2000, '15.06.2051']]);
// 4/b 2008 sonrası 9000 gün; 4/b 2008-06 girişi artık 2008 sonrası dönemde
// 4/b yaştan aylık (md. 28/3): 5400 gün sabit; eksik 400 gün 02.01.2028'de dolar → 60 + 3 = 63
$r = Emk::hesapla('4b', 'e', $d('1980-01-01'), $d('2010-01-01'), 5000, $emkBugun);
$eq('emeklilik 4b', [count($r['secenekler']), $emkOz($r['secenekler'][0]), $emkOz($r['secenekler'][1])],
    [2, [61, null, 9000, 4000, '01.01.2041'], [63, null, 5400, 400, '01.01.2043']]);
$r = Emk::hesapla('4b', 'k', $d('1980-01-01'), $d('2008-06-01'), 5000, $emkBugun);
$eq('emeklilik 4b 2008 ortası', [$r['donem'], count($r['secenekler']), $r['secenekler'][1]['gun']], ['sonra2008', 2, 5400]);
// 4/c yaştan aylık: 5400 gün bugün tamam → 2026 yılı, erkek 60 + 3 = 63; tam aylık 9000 gün 2036'da → 61
$r = Emk::hesapla('4c', 'e', $d('1975-03-10'), $d('2009-02-01'), 5400, $emkBugun);
$eq('emeklilik 4c yaştan', [$emkOz($r['secenekler'][0]), $emkOz($r['secenekler'][1]), $r['enErken']],
    [[61, null, 9000, 3600, '19.11.2036'], [63, null, 5400, 0, '10.03.2038'], 0]);
// 4/c 01.05.2008 başlangıcı: md. 28 (Tahsis Tebliği md. 8) — 9000 gün tam, 5400 gün yaştan; tebliğ notu
$r = Emk::hesapla('4c', 'k', $d('1985-01-01'), $d('2008-07-01'), 5000, $emkBugun);
$eq('emeklilik 4c 2008', [$r['donem'], $emkOz($r['secenekler'][0]), $emkOz($r['secenekler'][1]), count($r['notlar']), str_contains(end($r['notlar']), 'Tahsis Tebliği, RG 27019 md. 8')],
    ['sonra2008', [59, null, 9000, 4000, '01.01.2044'], [61, null, 5400, 400, '01.01.2046'], 3, true]);
$r = Emk::hesapla('4c', 'k', $d('1985-01-01'), $d('2008-05-01'), 5000, $emkBugun);
$eq('emeklilik 4c 01.05.2008', [$r['donem'], count($r['secenekler']), count($r['notlar'])], ['sonra2008', 2, 3]);
$r = Emk::hesapla('4c', 'k', $d('1985-01-01'), $d('2008-10-01'), 5000, $emkBugun);
$eq('emeklilik 4c 10.2008 notsuz', count($r['notlar']), 2);
// 4/a 4600 + yıllık 100 kademesi yalnız 4/a'da; 2008 girişli kadın, 4600 gün 2031'de → 58 + 3 = 61
$eq('emeklilik kısmi gün statü', [Emk::kismiGun('4a', $d('2008-05-01')), Emk::kismiGun('4a', $d('2012-02-01')), Emk::kismiGun('4b', $d('2008-05-01')), Emk::kismiGun('4c', $d('2012-02-01'))], [4600, 5000, 5400, 5400]);
$r = Emk::hesapla('4a', 'k', $d('1990-06-15'), $d('2008-05-01'), 3000, $emkBugun);
$eq('emeklilik 4a 4600 kademe', $emkOz($r['secenekler'][1]), [61, null, 4600, 1600, '15.06.2051']);
// Kenar: şartları sağlanmış (EYT) → bugün; erkek 01.10.1986 → 5300 gün
$r = Emk::hesapla('4a', 'e', $d('1968-04-04'), $d('1986-10-01'), 6100, $emkBugun);
$eq('emeklilik sağlandı', [$r['secenekler'][0]['tarihTr'], $r['secenekler'][0]['saglandi'], $r['secenekler'][0]['gun']], ['22.11.2026', true, 5300]);
// Kenar: 4/b 1999 öncesi ve 1999–2008 hesaplanmaz
$r = Emk::hesapla('4b', 'e', $d('1970-01-01'), $d('1990-01-01'), 5000, $emkBugun);
$eq('emeklilik 4b 1999 öncesi', [$r['secenekler'], $r['enErken'], str_contains($r['hesaplanamadi'], '1479 sayılı Kanun geçici md. 10'), str_contains($r['hesaplanamadi'], 'kadın 20, erkek 25 tam yıl')], [[], null, true, true]);
$r = Emk::hesapla('4c', 'k', $d('1970-01-01'), $d('1990-01-01'), 5000, $emkBugun);
$eq('emeklilik 4c 1999 öncesi', [$r['secenekler'], str_contains($r['hesaplanamadi'], '5434 sayılı Kanun geçici md. 205'), str_contains($r['hesaplanamadi'], 'kadın 20, erkek 25 fiilî hizmet')], [[], true, true]);
// 4/c 1999–2008 kısmi: 15 tam yıl + kadın ve erkek 61 yaş (5510 geçici md. 9); 4/b 60/62
$r = Emk::hesapla('4c', 'e', $d('1970-01-01'), $d('2003-01-01'), 5000, $emkBugun);
$eq('emeklilik 4c 1999-2008', [$r['secenekler'], $r['donemAd'], str_contains($r['hesaplanamadi'], '4/c\'de kadın ve erkek 61 yaş'), str_contains($r['hesaplanamadi'], 'kadın 60, erkek 61'), str_contains($r['hesaplanamadi'], '4/b\'de kadın 60, erkek 62')],
    [[], '09.09.1999 – 30.04.2008', true, false, true]);
// Yıllık gün 180: eksik 360 gün → 730 takvim günü
$r = Emk::hesapla('4a', 'k', $d('1980-01-01'), $d('2000-01-01'), 6640, $emkBugun, 180);
$eq('emeklilik yıllık 180', $r['secenekler'][0]['gunTarih'], '21.11.2028');
// Hatalar
$eq('emeklilik giriş < doğum', $err(fn () => Emk::hesapla('4a', 'k', $d('1990-01-01'), $d('1985-01-01'), 100, $emkBugun)), 'İlk sigortalılık tarihi doğum tarihinden sonra olmalıdır.');
$eq('emeklilik gelecek giriş', $err(fn () => Emk::hesapla('4a', 'k', $d('1990-01-01'), $d('2027-01-01'), 100, $emkBugun)), 'İlk sigortalılık tarihi bugünden sonra olamaz.');
$eq('emeklilik statü', $err(fn () => Emk::hesapla('4d', 'k', $d('1990-01-01'), $d('2010-01-01'), 100, $emkBugun)), 'Sigortalılık statüsünü seçin (4/a, 4/b veya 4/c).');
// Form girdisi (JS kapalı GET): geçersiz değer sessizce varsayılana dönmez
$emkQ = ['statu' => '4a', 'cins' => 'k', 'dogum' => '1977-05-10', 'giris' => '1995-03-15', 'prim' => '5200', 'yillik' => '360', 'tarih' => ''];
$g = Emk::formdan($emkQ, $emkBugun);
$eq('emeklilik form geçerli', [$g['statu'], $g['cins'], $g['prim'], $g['yillik'], $g['bugun']->format('Y-m-d')], ['4a', 'k', 5200, 360, '2026-11-22']);
$eq('emeklilik form hesap tarihi', Emk::formdan(['tarih' => '2027-01-31'] + $emkQ, $emkBugun)['bugun']->format('Y-m-d'), '2027-01-31');
$eq('emeklilik form statü', $err(fn () => Emk::formdan(['statu' => '4d'] + $emkQ, $emkBugun)), 'Sigortalılık statüsünü seçin (4/a, 4/b veya 4/c).');
$eq('emeklilik form cinsiyet', $err(fn () => Emk::formdan(['cins' => 'x'] + $emkQ, $emkBugun)), 'Cinsiyet seçin.');
$eq('emeklilik form hesap tarihi hatalı', $err(fn () => Emk::formdan(['tarih' => '2026-02-30'] + $emkQ, $emkBugun)), 'Hesap tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.');
$eq('emeklilik form doğum', $err(fn () => Emk::formdan(['dogum' => '10.05.1977'] + $emkQ, $emkBugun)), 'Doğum tarihi ve ilk sigortalılık tarihini seçin.');
$eq('emeklilik form prim', $err(fn () => Emk::formdan(['prim' => '4.500'] + $emkQ, $emkBugun)), 'Prim gün sayısını ve yıllık gün sayısını tam sayı olarak girin (ör. 4.500 yerine 4500).');
