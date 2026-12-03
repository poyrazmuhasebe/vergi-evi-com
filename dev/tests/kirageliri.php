<?php
declare(strict_types=1);

/**
 * Kira Geliri Vergisi Hesaplama (app/tools/kirageliri). GİB "Kira Geliri Elde Eden Mükellefler İçin Vergi Rehberi" (Şubat 2026,
 * 2025 gelirleri) örnekleri çevrimdışı 2025 parametreleriyle; 2026 örnekleri yerel parametrelerle.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\Tax;
use App\Tools\Kirageliri\Calculator as Kira;

Tax::setDate(null);
$kP25 = [
    'yil' => 2025, 'konutIstisna' => 47000.0, 'stopajsizSinir' => 18000.0, 'stopajOran' => 20.0, 'gelirSiniri' => 1200000.0,
    'stopajliSinir' => 330000.0, 'goturu' => 15.0, 'tarife' => [[158000.0, 15.0], [330000.0, 20.0], [800000.0, 27.0], [4300000.0, 35.0], [null, 40.0]],
    'taksit1' => '31.03.2026', 'taksit2' => '31.07.2026',
];
$kG = static fn (array $x): array => $x + ['konut' => 0.0, 'isyeri' => 0.0, 'stopajli' => true, 'stopaj' => null, 'gider' => 'goturu', 'gercekGider' => 0.0,
    'ticari' => false, 'digerGayrisafi' => 0.0, 'digerBeyan' => 0.0, 'digerKesinti' => 0.0];
$kPick = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);

// GİB örnek 1: 45.000 konut (istisna altında), 290.000 stopajlı işyeri, 1.220.000 mevduat faizi → beyan yok
$r = Kira::hesapla($kG(['konut' => 45000.0, 'isyeri' => 290000.0, 'digerGayrisafi' => 1220000.0]), $kP25);
$eq('kira GİB ör.1 beyan yok', $r['beyan'], false);
$near('kira GİB ör.1 vergi 0', $r['odenecek'], 0);

// GİB örnek 2: 420.000 konut, gerçek gider 330.000 → indirilebilir 293.071,43; matrah 79.928,57; vergi 11.989,29
$r = Kira::hesapla($kG(['konut' => 420000.0, 'gider' => 'gercek', 'gercekGider' => 330000.0]), $kP25);
$near('kira GİB ör.2 gider/matrah/vergi', $kPick($r, ['gider', 'matrah', 'hesaplanan', 'odenecek']), [293071.43, 79928.57, 11989.29, 11989.29]);

// GİB örnek 3: 432.000 konut + 720.000 stopajlı işyeri (144.000 stopaj), götürü → matrah 939.250; vergi 233.737,50; ödenecek 89.737,50
$r = Kira::hesapla($kG(['konut' => 432000.0, 'isyeri' => 720000.0, 'stopaj' => 144000.0]), $kP25);
$eq('kira GİB ör.3 beyan', $r['beyan'], true);
$near('kira GİB ör.3', $kPick($r, ['hasilat', 'istisna', 'vergiyeTabi', 'gider', 'matrah', 'hesaplanan', 'mahsup', 'odenecek']),
    [1152000, 47000, 1105000, 165750, 939250, 233737.5, 144000, 89737.5]);
$near('kira GİB ör.3 taksitler', [$r['taksit1'], $r['taksit2']], [44868.75, 44868.75]);
// Stopaj boş → %20 hesaplanır (aynı sonuç)
$near('kira stopaj otomatik', Kira::hesapla($kG(['konut' => 432000.0, 'isyeri' => 720000.0]), $kP25)['odenecek'], 89737.5);

// GİB örnek 5 (E): 108.000 konut payı + 240.000 stopajlı işyeri; 240.000 + 61.000 = 301.000 ≤ 330.000 → işyeri beyana girmez
$r = Kira::hesapla($kG(['konut' => 108000.0, 'isyeri' => 240000.0]), $kP25);
$near('kira GİB ör.5 E', $kPick($r, ['isyeriDahil', 'vergiyeTabi', 'gider', 'matrah', 'hesaplanan', 'mahsup']), [0, 61000, 9150, 51850, 7777.5, 0]);
// GİB örnek 5 (F): serbest meslek erbabı → istisna yok; 2.350.000 SMK ile birlikte, 470.000 kesinti
$r = Kira::hesapla($kG(['konut' => 108000.0, 'ticari' => true, 'digerBeyan' => 2350000.0, 'digerKesinti' => 470000.0]), $kP25);
$near('kira GİB ör.5 F', $kPick($r, ['istisna', 'gider', 'safi', 'matrah', 'hesaplanan', 'odenecek']), [0, 16200, 91800, 2441800, 759630, 289630]);

// GİB örnek 7: basit usul kiracı, stopajsız 40.000 işyeri > 18.000 → beyan; vergi 5.100
$r = Kira::hesapla($kG(['isyeri' => 40000.0, 'stopajli' => false]), $kP25);
$near('kira GİB ör.7', [$r['beyan'] ? 1 : 0, $r['matrah'], $r['hesaplanan']], [1, 34000, 5100]);

// GİB örnek 9: istisna sınırı aşımı (gelir toplamı 1.990.000 > 1.200.000) → istisna yok; matrah 408.000; vergi 79.160
$r = Kira::hesapla($kG(['konut' => 480000.0, 'digerGayrisafi' => 1510000.0]), $kP25);
$near('kira GİB ör.9', $kPick($r, ['istisna', 'gider', 'matrah', 'hesaplanan']), [0, 72000, 408000, 79160]);
$eq('kira GİB ör.9 not', str_contains($r['notlar'][0], '1.990.000,00 TL'), true);

// GİB örnek 12: gerçek gider 140.000, vergiye tabi hasılata isabet eden 123.550; safi irat 229.450 (indirimler araç dışı)
$r = Kira::hesapla($kG(['konut' => 400000.0, 'digerGayrisafi' => 360000.0, 'gider' => 'gercek', 'gercekGider' => 140000.0]), $kP25);
$near('kira GİB ör.12', [$r['gider'], $r['safi']], [123550, 229450]);

$kP26 = Kira::params(2026);
// GVK 86/1 kontrol örneği (YMM E. Kurşunlu, alomaliye 12.03.2026, 2025 gelirleri): 96.000 konut, 120.000 stopajlı işyeri,
// 12.000 stopajsız işyeri, götürü → yalnız konut beyan; 12.000 beyan dışı; 86/1-c kontrolü 169.000 < 330.000
$r = Kira::hesapla($kG(['konut' => 96000.0, 'isyeri' => 120000.0, 'stopajsiz' => 12000.0]), $kP25);
$eq('kira 86/1 ör. beyan', $r['beyan'], true);
$near('kira 86/1 ör.', $kPick($r, ['konutDahil', 'isyeriDahil', 'stopajsizDahil', 'istisna', 'vergiyeTabi', 'gider', 'matrah', 'kontrol', 'mahsup']),
    [96000, 0, 0, 47000, 49000, 7350, 41650, 169000, 0]);
$eq('kira 86/1 ör. stopajsız notu', str_contains(implode(' ', $r['notlar']), 'Stopaj kesilmeyen işyeri kirası (12.000,00 TL) 18.000,00 TL beyan sınırını aşmadığı'), true);
// Aynı örnek form üzerinden (yeni alan)
$f = Kira::form(['konut' => '96.000', 'isyeri' => '120.000', 'isyeri_stopajsiz' => '12.000'], $kP25);
$near('kira 86/1 ör. form', $f['sonuc']['matrah'] ?? null, 41650);
// Başka beyan olsa bile sınır altı stopajsız kira beyana girmez (diğer gelir 200.000)
$r = Kira::hesapla($kG(['isyeri' => 15000.0, 'stopajli' => false, 'digerBeyan' => 200000.0]), $kP26);
$near('kira stopajsız sınır altı + diğer beyan', [$r['beyan'] ? 1 : 0, $r['isyeriDahil'], $r['matrah']], [0, 0, 0]);
// Sınırı aşan stopajsız kira 86/1-c kontrolüne girer: 300.000 stopajlı + 30.001 stopajsız (2025) → 330.001 > 330.000
$r = Kira::hesapla($kG(['isyeri' => 300000.0, 'stopajsiz' => 30001.0]), $kP25);
$near('kira stopajsız sınır üstü kontrole girer', [$r['kontrol'], $r['isyeriDahil']], [330001, 330001]);
// Gerçek gider, konut + işyeri birlikte: toplam hasılat paydası korunur, uyarı notu
$r = Kira::hesapla($kG(['konut' => 200000.0, 'isyeri' => 500000.0, 'gider' => 'gercek', 'gercekGider' => 70000.0]), $kP26);
$near('kira gerçek gider karma oranlama', $r['gider'], 70000 * 642000 / 700000);
$eq('kira gerçek gider karma notu', str_contains(implode(' ', $r['notlar']), 'toplam hasılata göre oranlandı'), true);
$eq('kira gerçek gider yalnız konut: not yok', str_contains(implode(' ', Kira::hesapla($kG(['konut' => 200000.0, 'gider' => 'gercek', 'gercekGider' => 50000.0]), $kP26)['notlar']), 'oranlandı'), false);
// Ticari kazançlı, küçük konut kirası: mevcut davranış (beyana dahil) + belirsizlik notu
$r = Kira::hesapla($kG(['konut' => 10000.0, 'ticari' => true, 'digerBeyan' => 500000.0]), $kP26);
$near('kira ticari küçük konut dahil', [$r['konutDahil'], $r['istisna']], [10000, 0]);
$eq('kira ticari belirsizlik notu', str_contains(implode(' ', $r['notlar']), '86/1-d) kapsamında değerlendirilip'), true);
$eq('kira ticari büyük konut: not yok', str_contains(implode(' ', Kira::hesapla($kG(['konut' => 108000.0, 'ticari' => true]), $kP26)['notlar']), '86/1-d) kapsamında'), false);

// 2026 (yerel parametreler; içerikteki örnek): 300.000 konut + 480.000 stopajlı işyeri, götürü
$near('kira 2026 türetilen eşikler', $kPick($kP26, ['konutIstisna', 'gelirSiniri', 'stopajliSinir', 'stopajsizSinir', 'stopajOran']), [58000, 1500000, 400000, 22000, 20]);
$r = Kira::hesapla($kG(['konut' => 300000.0, 'isyeri' => 480000.0]), $kP26);
$near('kira 2026 örnek', $kPick($r, ['stopaj', 'vergiyeTabi', 'gider', 'matrah', 'hesaplanan', 'odenecek', 'taksit1', 'taksit2']),
    [96000, 722000, 108300, 613700, 128199, 32199, 16099.5, 16099.5]);
$eq('kira 2026 taksit günleri', [$kP26['taksit1'], $kP26['taksit2']], ['31.03.2027', '02.08.2027']);
$eq('kira 2025 taksit günleri', Kira::taksitTarihleri(2025), ['31.03.2026', '31.07.2026']);

// İstisna sınırı kenarı (2026): toplam tam 1.500.000 → istisna var; 1 TL fazlası → yok
$near('kira sınır eşit: istisna var', Kira::hesapla($kG(['konut' => 100000.0, 'digerGayrisafi' => 1400000.0]), $kP26)['istisna'], 58000);
$r = Kira::hesapla($kG(['konut' => 100000.0, 'digerGayrisafi' => 1400001.0]), $kP26);
$near('kira sınır aşımı: istisna yok', [$r['istisna'], $r['matrah'], $r['hesaplanan']], [0, 85000, 12750]);

// Götürü ve gerçek gider karşılaştırması (2026, 200.000 konut)
$near('kira götürü', Kira::hesapla($kG(['konut' => 200000.0]), $kP26)['matrah'], 120700);
$near('kira gerçek gider oranlaması', Kira::hesapla($kG(['konut' => 200000.0, 'gider' => 'gercek', 'gercekGider' => 50000.0]), $kP26)['gider'], 35500);
// Gider fazlası: safi irat 0, not
$r = Kira::hesapla($kG(['konut' => 100000.0, 'gider' => 'gercek', 'gercekGider' => 200000.0]), $kP26);
$near('kira gider fazlası', [$r['safi'], $r['hesaplanan']], [0, 0]);
// Stopajsız küçük işyeri (2026): 15.000 ≤ 22.000 → beyan yok
$eq('kira stopajsız sınır altı', Kira::hesapla($kG(['isyeri' => 15000.0, 'stopajli' => false]), $kP26)['beyan'], false);
// İade: stopajlı işyeri sınırı aşan, götürü giderle vergi < stopaj (kira stopajı aracı içeriğindeki örnek)
$r = Kira::hesapla($kG(['isyeri' => 480000.0]), $kP26);
$near('kira stopaj iadesi', [$r['matrah'], $r['hesaplanan'], $r['odenecek'], $r['iade']], [408000, 72660, 0, 23340]);

// Form doğrulaması (hata metni + alan)
$f = Kira::form(['konut' => '12a', 'isyeri' => ''], $kP26);
$eq('kira hata biçim', [$f['hata'], $f['hataAlan']], ['Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 240.000,00).', ['konut']]);
$f = Kira::form(['konut' => '0', 'isyeri' => ''], $kP26);
$eq('kira hata boş gelir', $f['hataAlan'], ['konut', 'isyeri', 'isyeri_stopajsiz']);
// Eski bağlantı biçimi (stopaj_durum=yok): tool.php eşlemesi işyeri alanını stopajsız alana taşır, stopajı siler
$in = Kira::eskiBaglanti(['isyeri' => '40.000', 'isyeri_stopajsiz' => '', 'stopaj' => '8.000'], 'yok');
$eq('kira eski bağlantı eşlemesi', [$in['isyeri'], $in['isyeri_stopajsiz'], $in['stopaj']], ['', '40.000', '']);
$near('kira eski bağlantı → hesap', Kira::form($in, $kP25)['sonuc']['matrah'] ?? null, 34000);
$eq('kira eski bağlantı: yeni alan doluysa dokunulmaz', Kira::eskiBaglanti(['isyeri' => '1', 'isyeri_stopajsiz' => '2'], 'yok'), ['isyeri' => '1', 'isyeri_stopajsiz' => '2']);
$eq('kira eski bağlantı: stopaj_durum yoksa dokunulmaz', Kira::eskiBaglanti(['isyeri' => '1', 'isyeri_stopajsiz' => ''], ''), ['isyeri' => '1', 'isyeri_stopajsiz' => '']);
// stopaj_durum artık form() tarafından okunmaz: işyeri alanı her zaman stopajlıdır
$eq('kira form stopaj_durum yok sayılır', Kira::form(['isyeri' => '40.000', 'stopaj_durum' => 'yok'], $kP25)['sonuc']['beyan'] ?? null, false);
$f = Kira::form(['isyeri' => '100.000', 'stopaj' => '150.000'], $kP26);
$eq('kira hata stopaj büyük', $f['hataAlan'], ['stopaj']);
$f = Kira::form(['konut' => '100.000', 'isyeri_stopajsiz' => '30.000', 'stopaj' => '5.000'], $kP26);
$eq('kira hata stopajlı kira yokken stopaj', [$f['hata'], $f['hataAlan']], ['Kesilen stopaj yalnız stopajlı işyeri kirası için girilir.', ['stopaj']]);
$eq('kira stopaj 0, stopajlı kira yok: hata yok', Kira::form(['konut' => '100.000', 'stopaj' => '0'], $kP26)['hata'], null);

// 86/1-d toplamı: stopajsız işyeri kirası + stopajsız menkul sermaye iradı (2026, sınır 22.000)
$r = Kira::hesapla($kG(['stopajsiz' => 15000.0, 'msi' => 10000.0]), $kP26);
$eq('kira 86/1-d 15.000 + 10.000 → beyan', $r['beyan'], true);
$near('kira 86/1-d 15.000 + 10.000', $kPick($r, ['isyeriDahil', 'stopajsizDahil', 'msiDahil', 'vergiyeTabi', 'gider', 'safi', 'matrah', 'hesaplanan']),
    [15000, 15000, 10000, 15000, 2250, 12750, 22750, 3412.5]);
$eq('kira 86/1-d toplam notu', str_contains(implode(' ', $r['notlar']), 'işyeri kirası ile menkul sermaye iradının toplamı (25.000,00 TL) 2026 beyan sınırı'), true);
$r = Kira::hesapla($kG(['stopajsiz' => 10000.0, 'msi' => 10000.0]), $kP26);
$near('kira 86/1-d 10.000 + 10.000 → beyan dışı', [$r['beyan'] ? 1 : 0, $r['isyeriDahil'], $r['msiDahil'], $r['matrah']], [0, 0, 0, 0]);
$r = Kira::hesapla($kG(['stopajsiz' => 12000.0, 'msi' => 10000.0]), $kP26);
$eq('kira 86/1-d tam 22.000 sınır → beyan dışı', $r['beyan'], false);
$eq('kira 86/1-d 22.000,01 → beyan', Kira::hesapla($kG(['stopajsiz' => 12000.0, 'msi' => 10000.01]), $kP26)['beyan'], true);
// Sınırı aşan 86/1-d toplamı 86/1-c kontrolüne girer: 370.000 stopajlı + 20.000 stopajsız kira + 10.001 MSİ = 400.001 > 400.000
$r = Kira::hesapla($kG(['isyeri' => 370000.0, 'stopajsiz' => 20000.0, 'msi' => 10001.0]), $kP26);
$near('kira 86/1-d toplamı 86/1-c kontrolüne', [$r['kontrol'], $r['isyeriDahil'], $r['msiDahil']], [400001, 390000, 10001]);
// Yalnız MSİ sınırı aşıyor, kira beyan dışı: MSİ beyan edilir, mesaj bunu söyler; stopajlı kira kontrolüne girer
$r = Kira::hesapla($kG(['konut' => 30000.0, 'msi' => 30000.0]), $kP26);
$near('kira yalnız MSİ beyan', [$r['beyan'] ? 1 : 0, $r['konutDahil'], $r['msiDahil'], $r['matrah'], $r['hesaplanan']], [1, 0, 30000, 30000, 4500]);
$eq('kira yalnız MSİ mesajı', str_contains($r['mesaj'], 'kira gelirleriniz beyan dışında kalır, ancak stopaj kesilmeyen menkul sermaye iradınızı 2027'), true);
// Form üzerinden aynı hesap
$f = Kira::form(['isyeri_stopajsiz' => '15.000', 'msi_stopajsiz' => '10.000'], $kP26);
$near('kira form MSİ', $f['sonuc']['matrah'] ?? null, 22750);
$f = Kira::form(['konut' => '100.000', 'gider' => 'gercek'], $kP26);
$eq('kira hata gerçek gider boş', $f['hataAlan'], ['gercek_gider']);
$f = Kira::form(['konut' => '432.000', 'isyeri' => '720.000,00', 'stopaj' => '144.000'], $kP25);
$near('kira form → hesap', $f['sonuc']['odenecek'] ?? null, 89737.5);

// Dönem altyapısı: 2025 kayıtları 2026 temel değerlerini bozmamalı (diğer araçlar)
Tax::setDate(null);
$eq('kira: 2026 ücret dışı tarife 3. dilim', Tax::tariff('diger')[2][0], 1000000.0);
$eq('kira: 2026 ücret tarifesi 3. dilim', Tax::tariff('ucret')[2][0], 1500000.0);
$near('kira: Tax::incomeTax 2026 değişmedi', Tax::incomeTax(613700, 'diger'), 128199);
$eq('kira: dönem listesi 2025 içermez', in_array(2025, Tax::periods(), true), false);
if (Tax::hasValueInYear('gv_tarife_diger', 2025)) {
    $kP = Kira::params(2025);
    $eq('kira: 2025 yılı seçilebilir', in_array(2025, Kira::yillar(), true), true);
    $near('kira: 2025 parametreleri (dönem kaydı)', $kPick($kP, ['konutIstisna', 'gelirSiniri', 'stopajliSinir', 'stopajsizSinir']), [47000, 1200000, 330000, 18000]);
    $near('kira: 2025 parametreleriyle GİB ör.3', Kira::hesapla($kG(['konut' => 432000.0, 'isyeri' => 720000.0, 'stopaj' => 144000.0]), $kP)['odenecek'], 89737.5);
    $near('kira: 2026 ortası tarife (koruyucu kayıt)', json_decode(Tax::getAt('gv_tarife_diger', new DateTimeImmutable('2026-06-30')), true)[0][0], 190000);
}
$eq('kira: 2026 her zaman seçilebilir', in_array(Tax::baseYear(), Kira::yillar(), true), true);
$eq('kira: varsayılan yıl (Şubat → önceki yıl)', Kira::varsayilanYil(new DateTimeImmutable('2027-02-10')), max(array_filter(Kira::yillar(), static fn ($y) => $y <= 2026)));

// Bağımsız denetim vakaları (2026, yerel parametreler)
Tax::setDate(null);
$kP26 = Kira::params(2026);
$r = Kira::hesapla($kG(['konut' => 240000.0]), $kP26);
$near('kira denetim konut 240.000 götürü', $kPick($r, ['matrah', 'hesaplanan', 'odenecek', 'taksit1', 'taksit2']), [154700, 23205, 23205, 11602.5, 11602.5]);
$r = Kira::hesapla($kG(['konut' => 100000.0, 'isyeri' => 500000.0]), $kP26);
$near('kira denetim konut + stopajlı işyeri', $kPick($r, ['matrah', 'hesaplanan', 'mahsup', 'odenecek', 'iade']), [460700, 86889, 100000, 0, 13111]);
$f = Kira::form(['konut' => '100.000', 'isyeri' => '500.000'], $kP26);
$near('kira denetim konut + stopajlı işyeri (form)', [$f['sonuc']['hesaplanan'] ?? null, $f['sonuc']['iade'] ?? null], [86889, 13111]);
$r = Kira::hesapla($kG(['konut' => 100000.0, 'digerGayrisafi' => 1600000.0]), $kP26);
$near('kira denetim ücret gayrisafi 1.600.000 → istisna yok', [$r['istisna'], $r['hesaplanan']], [0, 12750]);
$r = Kira::hesapla($kG(['konut' => 58001.0, 'digerGayrisafi' => 1500000.0]), $kP26);
$near('kira denetim konut 58.001 + diğer 1.500.000', [$r['istisna'], $r['hesaplanan']], [0, 7395.13]);
$r = Kira::hesapla($kG(['isyeri' => 350000.0]), $kP26);
$near('kira denetim stopajlı işyeri 350.000 → beyan yok', [$r['beyan'] ? 1 : 0, $r['matrah'], $r['hesaplanan']], [0, 0, 0]);
$r = Kira::hesapla($kG(['konut' => 200000.0, 'gider' => 'gercek', 'gercekGider' => 50000.0]), $kP26);
$near('kira denetim gerçek gider 50.000', [$r['gider'], $r['matrah'], $r['hesaplanan']], [35500, 106500, 15975]);
