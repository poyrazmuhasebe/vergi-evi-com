<?php
declare(strict_types=1);

/**
 * Geçici Vergi Hesaplama (app/tools/gecicivergi): araştırma örneği (kurum %25, kümülatif 1,0M/2,5M/2,0M/4,0M), gerçek kişi %15
 * (tarifeden türetilir), asgari kurumlar vergisinin devreye girmesi, geçmiş yıl zararı (asgari matrahtan düşülür / düşülmez),
 * zararlı dönem, stopaj mahsubu, son ödeme günleri (VUK md. 18), form doğrulaması ve alan işaretleme.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\Tax;
use App\Tools\Gecicivergi\Calculator as Gvc;

$gvP = Gvc::params(2026);
$gvBos = ['ticari' => 0.0, 'kkeg' => 0.0, 'istisna' => 0.0, 'zarar' => 0.0, 'stopaj' => 0.0, 'ihracat' => 0.0, 'uretim' => 0.0, 'asgariDus' => 0.0];
$gvG = static function (array $donemler, array $x = []) use ($gvBos): array {
    $d = [];
    foreach (array_values($donemler) as $i => $r) {
        $d[$i + 1] = (is_array($r) ? $r : ['ticari' => (float) $r]) + $gvBos;
    }
    return $x + ['mukellef' => 'kurum', 'kurum' => 'genel', 'ceyrek' => count($d), 'halkaArz' => false, 'muaf' => false, 'zararAsgari' => true, 'donemler' => $d];
};
$gvCol = static fn (array $r, string $k): array => array_values(array_map(static fn (array $s) => $s[$k], $r['satirlar']));

// Parametreler: gerçek kişi oranı tarifenin ilk dilim oranı; kurum oranları kurumlar vergisi aracından
$eq('gv gerçek kişi oranı = tarife 1. dilim', $gvP['gercek'], (float) Tax::tariff('diger')[0][1]);
$near('gv 2026 oranlar', [$gvP['gercek'], $gvP['kv']['genel'], $gvP['kv']['finans'], $gvP['kv']['asgari']], [15, 25, 30, 10]);
$near('gv 2025 gerçek kişi oranı', Gvc::params(2025)['gercek'], 15);
$eq('gv yıllar', Gvc::yillar(), [2025, 2026, 2027]);
// 2027: 1. dönem 17.05.2027 Kurban Bayramı 2. günü → 4. gün (19 Mayıs) sonrası 20.05.2027; 4. dönem 17.02.2028 Perşembe
$eq('gv 2027 son günler', Gvc::params(2027)['sonGunler'], [1 => '20.05.2027', 2 => '17.08.2027', 3 => '17.11.2027', 4 => '17.02.2028']);
$near('gv 2027 oranlar', [Gvc::params(2027)['gercek'], Gvc::params(2027)['kv']['genel'], Gvc::params(2027)['kv']['finans'], Gvc::params(2027)['kv']['asgari']], [15, 25, 30, 10]);

// Son ödeme günleri (izleyen 2. ayın 17'si, VUK md. 18 kaydırması)
$eq('gv 2026 son günler', Gvc::params(2026)['sonGunler'], [1 => '18.05.2026', 2 => '17.08.2026', 3 => '17.11.2026', 4 => '17.02.2027']);
$eq('gv 2025 son günler', Gvc::params(2025)['sonGunler'], [1 => '20.05.2025', 2 => '18.08.2025', 3 => '17.11.2025', 4 => '17.02.2026']);
$eq('gv 2026 1. dönem kayma notu', str_contains(Gvc::params(2026)['kaymaNotlari'][1], 'hafta sonu'), true);
$eq('gv 2026 2. dönem kayma yok', Gvc::params(2026)['kaymaNotlari'][2], '');

// Varsayılan dönem: sona ermiş son dönem
$eq('gv varsayılan 23.11.2026', Gvc::varsayilan(new DateTimeImmutable('2026-11-23')), [2026, 3]);
$eq('gv varsayılan 10.02.2027', Gvc::varsayilan(new DateTimeImmutable('2027-02-10')), [2026, 4]);
$eq('gv varsayılan 2024 → uç', Gvc::varsayilan(new DateTimeImmutable('2024-06-01')), [2025, 1]);
$eq('gv varsayılan 2028 → uç', Gvc::varsayilan(new DateTimeImmutable('2028-08-01')), [2027, 4]);
$eq('gv varsayılan 01.06.2027', Gvc::varsayilan(new DateTimeImmutable('2027-06-01')), [2027, 1]);

// Araştırma / içerik örneği: kurum %25, kümülatif matrah 1,0M / 2,5M / 2,0M / 4,0M
$r = Gvc::hesapla($gvG([1000000, 2500000, 2000000, 4000000]), $gvP);
$near('gv örnek hesaplanan', $gvCol($r, 'hesaplanan'), [250000, 625000, 500000, 1000000]);
$near('gv örnek önceki ödenen', $gvCol($r, 'onceki'), [0, 250000, 625000, 625000]);
$near('gv örnek ödenecek', $gvCol($r, 'odenecek'), [250000, 375000, 0, 375000]);
$near('gv örnek 3. dönem fazla', $r['satirlar'][3]['fazla'], 125000);
$eq('gv örnek son günler', $gvCol($r, 'sonGun'), ['18.05.2026', '17.08.2026', '17.11.2026', '17.02.2027']);
$eq('gv örnek asgari devrede değil', $gvCol($r, 'asgariFark'), [0.0, 0.0, 0.0, 0.0]);
// 3. dönem seçiliyse fazla ödeme notu
$r3 = Gvc::hesapla($gvG([1000000, 2500000, 2000000]), $gvP);
$eq('gv 3. dönem fazla notu', (bool) array_filter($r3['notlar'], static fn (string $n): bool => str_contains($n, '125.000,00 TL aşıyor')), true);

// Gerçek kişi: 600.000 → 90.000; 1.400.000 → 210.000 − 90.000 = 120.000
$r = Gvc::hesapla($gvG([600000, 1400000], ['mukellef' => 'gercek']), $gvP);
$near('gv gerçek kişi', [$gvCol($r, 'hesaplanan'), $gvCol($r, 'odenecek'), $r['oran']], [[90000, 210000], [90000, 120000], 15]);
// Gerçek kişide artan oranlı tarife uygulanmaz ve asgari vergi yoktur (yüksek istisna)
$r = Gvc::hesapla($gvG([['ticari' => 3000000.0, 'istisna' => 2000000.0]], ['mukellef' => 'gercek']), $gvP);
$near('gv gerçek kişi asgari yok', [$r['son']['matrah'], $r['son']['hesaplanan'], $r['son']['asgariFark']], [1000000, 150000, 0]);
// Stopaj (kümülatif): 30.000 / 50.000 → 60.000 / 100.000
$r = Gvc::hesapla($gvG([['ticari' => 600000.0, 'stopaj' => 30000.0], ['ticari' => 1400000.0, 'stopaj' => 50000.0]], ['mukellef' => 'gercek']), $gvP);
$near('gv stopaj', $gvCol($r, 'odenecek'), [60000, 100000]);
// Stopaj hesaplanandan fazla: ödeme yok, fark iade edilmez; azalan stopaj uyarısı
$r = Gvc::hesapla($gvG([['ticari' => 100000.0, 'stopaj' => 20000.0], ['ticari' => 200000.0, 'stopaj' => 10000.0]], ['mukellef' => 'gercek']), $gvP);
$near('gv stopaj fazlası', [$gvCol($r, 'odenecek'), $r['son']['fazla']], [[0, 20000], 0]);
$eq('gv azalan stopaj notu', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_contains($n, 'kümülatif) tutarı yazın')), true);
$r = Gvc::hesapla($gvG([['ticari' => 100000.0, 'stopaj' => 40000.0]], ['mukellef' => 'gercek']), $gvP);
$near('gv stopaj fazla tek dönem', [$r['son']['odenecek'], $r['son']['fazla']], [0, 25000]);

// Asgari KV devreye girer (içerik örneği): 3.000.000 kâr, 2.000.000 asgariden düşülemeyen istisna → 250.000 yerine 300.000
$r = Gvc::hesapla($gvG([['ticari' => 3000000.0, 'istisna' => 2000000.0]]), $gvP);
$near('gv asgari devrede', [$r['son']['matrah'], $r['son']['normal'], $r['son']['asgari'], $r['son']['asgariFark'], $r['son']['odenecek']], [1000000, 250000, 300000, 50000, 300000]);
$eq('gv asgari notu', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_starts_with($n, '1. dönemde hesaplanan geçici vergi asgari')), true);
// Asgari matrahtan düşülebilen tutar girilirse asgari devreden çıkar
$r = Gvc::hesapla($gvG([['ticari' => 3000000.0, 'istisna' => 2000000.0, 'asgariDus' => 2000000.0]]), $gvP);
$near('gv asgariden düşülebilen', [$r['son']['asgariMatrah'], $r['son']['hesaplanan']], [1000000, 250000]);
// Muafiyet
$near('gv asgari muaf', Gvc::hesapla($gvG([['ticari' => 3000000.0, 'istisna' => 2000000.0]], ['muaf' => true]), $gvP)['son']['hesaplanan'], 250000);

// Geçmiş yıl zararı: 10.000.000 kâr, 8.000.000 zarar → matrah 2.000.000, %25 = 500.000
$gvZ = [['ticari' => 10000000.0, 'zarar' => 8000000.0]];
$r = Gvc::hesapla($gvG($gvZ), $gvP);
$near('gv zarar asgariden düşülür', [$r['son']['matrah'], $r['son']['asgariMatrah'], $r['son']['asgari'], $r['son']['hesaplanan']], [2000000, 2000000, 200000, 500000]);
$eq('gv Danıştay notu', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_contains($n, 'E.2024/5700 K.2025/4831')), true);
$r = Gvc::hesapla($gvG($gvZ, ['zararAsgari' => false]), $gvP);
$near('gv zarar asgariden düşülmez', [$r['son']['asgariMatrah'], $r['son']['asgari'], $r['son']['asgariFark'], $r['son']['hesaplanan']], [10000000, 1000000, 500000, 1000000]);

// Zararlı dönem: 1. dönem zarar, 2. dönemde kümülatif kâr
$r = Gvc::hesapla($gvG([-400000, 1000000]), $gvP);
$near('gv zararlı 1. dönem', [$gvCol($r, 'matrah'), $gvCol($r, 'odenecek')], [[0, 1000000], [0, 250000]]);
$r = Gvc::hesapla($gvG([-400000]), $gvP);
$eq('gv zarar notu', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_contains($n, 'zarar olduğu için')), true);
$near('gv zarar + KKEG gerçek kişi', Gvc::hesapla($gvG([['ticari' => -100000.0, 'kkeg' => 300000.0]], ['mukellef' => 'gercek']), $gvP)['son']['hesaplanan'], 30000);

// Kurum türleri ve indirimli oranlar
$near('gv finansal %30', Gvc::hesapla($gvG([1000000], ['kurum' => 'finans', 'halkaArz' => true]), $gvP)['son']['hesaplanan'], 300000);
$near('gv YİD halka arz', Gvc::hesapla($gvG([1000000], ['kurum' => 'yid', 'halkaArz' => true]), $gvP)['son']['hesaplanan'], 280000);
$r = Gvc::hesapla($gvG([['ticari' => 2000000.0, 'ihracat' => 1000000.0, 'uretim' => 500000.0]]), $gvP);
$near('gv ihracat + üretim', [$r['son']['vazgecilen'], $r['son']['hesaplanan']], [55000, 445000]);

// Form: metin girdileri, varsayılanlar, hatalar
$gvF = ['mukellef' => 'kurum', 'ceyrek' => '4', 'ticari_1' => '1.000.000', 'ticari_2' => '2.500.000', 'ticari_3' => '2.000.000', 'ticari_4' => '4.000.000'];
$f = Gvc::form($gvF, $gvP);
$near('gv form örnek', $f['sonuc'] ? $gvCol($f['sonuc'], 'odenecek') : null, [250000, 375000, 0, 375000]);
$f = Gvc::form(['mukellef' => 'gercek', 'ceyrek' => '2', 'ticari_1' => '600.000', 'ticari_2' => '1.400.000', 'ihracat_1' => 'abc'], $gvP);
$near('gv form gerçek kişi kurum alanı yok sayılır', $f['sonuc']['son']['odenecek'] ?? null, 120000);
$f = Gvc::form(['ceyrek' => '2', 'ticari_1' => '1.000.000', 'ticari_2' => '1.500.000', 'ticari_3' => 'x'], $gvP);
$eq('gv form seçilen dönem dışı yok sayılır', $f['hata'], null);
$f = Gvc::form(['ceyrek' => '3', 'ticari_1' => '1.000.000', 'ticari_3' => '2.000.000'], $gvP);
$eq('gv form eksik ticari', [$f['hata'], $f['hataAlan']], ['Seçilen döneme kadar her dönem için kümülatif ticari kârı ya da zararı girin (zarar için eksi işaretiyle, ör. -250.000).', ['ticari_2']]);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '1.000.000', 'kkeg_1' => '-5'], $gvP);
$eq('gv form negatif', [$f['hata'], $f['hataAlan']], ['Ticari kâr dışındaki tutarlar negatif olamaz; zararı ticari kâr satırına eksi işaretiyle yazın.', ['kkeg_1']]);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '1,2,3', 'stopaj_1' => 'abc'], $gvP);
$eq('gv form geçersiz', [$f['hata'], $f['hataAlan']], ['Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', ['ticari_1', 'stopaj_1']]);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '-20000000000000'], $gvP);
$eq('gv form büyük tutar', $f['hataAlan'], ['ticari_1']);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '-250.000'], $gvP);
$near('gv form zarar eksi işaretli', $f['sonuc']['son']['matrah'] ?? null, 0);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '10.000.000', 'zarar_1' => '8.000.000'], $gvP);
$near('gv form zarar asgari varsayılan (alan yok)', $f['sonuc']['son']['asgariMatrah'] ?? null, 2000000);
$f = Gvc::form(['ceyrek' => '1', 'ticari_1' => '10.000.000', 'zarar_1' => '8.000.000', 'zarar_asgari' => '0'], $gvP);
$near('gv form zarar asgari kapalı', $f['sonuc']['son']['asgariMatrah'] ?? null, 10000000);
// 2027: kurum üretim kazancı 12,5 puan (KVK md. 32/8, 7582 s.K.; 26 Seri No. KVGT), geçici vergi dönemlerinde de (md. 32/2 cari dönem oranı)
$gvP27 = Gvc::params(2027);
// S6 elle: 1. dönem kâr 1.000.000, üretim payı 600.000 → 250.000 − 75.000 = 175.000 (asgari 100.000 − 75.000 = 25.000);
// 2. dönem kâr 2.000.000 + KKEG 100.000, üretim payı 1.500.000 → 525.000 − 187.500 = 337.500; ödenecek 337.500 − 175.000 = 162.500
$r = Gvc::form(['ceyrek' => '2', 'ticari_1' => '1.000.000', 'uretim_1' => '600.000', 'ticari_2' => '2.000.000', 'kkeg_2' => '100.000', 'uretim_2' => '1.500.000'], $gvP27);
$near('gv27 S6 üretim 2 dönem', [$r['hata'], ...$gvCol($r['sonuc'], 'hesaplanan'), ...$gvCol($r['sonuc'], 'odenecek'), ...$gvCol($r['sonuc'], 'asgari')],
    [null, 175000, 337500, 175000, 162500, 25000, 22500]);
$eq('gv27 S6 üretim notu', str_contains(implode(' ', $r['sonuc']['notlar']), 'Üretim kazancı payına kurumlar vergisi oranı 12,5 puan indirimli uygulandı'), true);
$eq('gv 2027 YİD kurum üretim → hata', Gvc::form(['ceyrek' => '2', 'kurum' => 'yid', 'ticari_1' => '1.000.000', 'ticari_2' => '2.000.000', 'uretim_2' => '300.000'], $gvP27),
    ['sonuc' => null, 'hata' => App\Tools\Kurumlarvergisi\Calculator::HATA_URETIM, 'hataAlan' => ['uretim_2']]);
$near('gv 2027 kurum üretimsiz', Gvc::form(['ceyrek' => '1', 'ticari_1' => '1.000.000'], $gvP27)['sonuc']['son']['hesaplanan'] ?? null, 250000);
$near('gv 2027 gerçek kişi (üretim alanı yok sayılır)', Gvc::form(['mukellef' => 'gercek', 'kurum' => 'finans', 'ceyrek' => '1', 'ticari_1' => '1.000.000', 'uretim_1' => '5'], $gvP27)['sonuc']['son']['hesaplanan'] ?? null, 150000);
$eq('gv 2026 kurum üretim hesaplanır', Gvc::form(['ceyrek' => '1', 'ticari_1' => '1.000.000', 'uretim_1' => '300.000'], $gvP)['hata'], null);

// Yıl/dönem seçimi: tabloda olmayan değer sessizce varsayılana dönmez (Türkçe hata + işaretlenecek alan)
$gvB = new DateTimeImmutable('2026-11-23');
$eq('gv seçim boş → varsayılan', Gvc::secim('', '', $gvB), ['yil' => 2026, 'ceyrek' => 3, 'hata' => null, 'hataAlan' => []]);
$eq('gv seçim yıl verilmiş, dönem boş → 4', Gvc::secim('2025', '', $gvB), ['yil' => 2025, 'ceyrek' => 4, 'hata' => null, 'hataAlan' => []]);
$eq('gv seçim geçerli', Gvc::secim('2026', '2', $gvB), ['yil' => 2026, 'ceyrek' => 2, 'hata' => null, 'hataAlan' => []]);
$eq('gv seçim yil=2030', Gvc::secim('2030', '2', $gvB), ['yil' => 2026, 'ceyrek' => 2, 'hata' => 'Seçilen yıl (2030) için geçici vergi hesaplanamıyor; 2025–2027 arasında bir yıl seçin.', 'hataAlan' => ['yil']]);
$eq('gv seçim yil=2024', Gvc::secim('2024', '', $gvB)['hataAlan'], ['yil']);
$eq('gv seçim ceyrek=9', Gvc::secim('2026', '9', $gvB), ['yil' => 2026, 'ceyrek' => 4, 'hata' => 'Geçici vergi dönemi 1 ile 4 arasında olmalıdır (seçilen: 9).', 'hataAlan' => ['ceyrek']]);
$eq('gv seçim ikisi de geçersiz', Gvc::secim('abc', '0', $gvB)['hataAlan'], ['yil', 'ceyrek']);
// Tutar alanı dolu, ticari kâr boş → "ticari kârı girin" (dolu kontrolü yalnız ticari_* alanına bakmaz)
$eq('gv dolu: yalnız KKEG', Gvc::dolu(['kkeg_1' => '50.000'], 1, true), true);
$eq('gv dolu: gerçek kişide kurum alanı sayılmaz', Gvc::dolu(['ihracat_1' => '50.000'], 1, false), false);
$eq('gv dolu: seçilen dönem dışı sayılmaz', Gvc::dolu(['stopaj_3' => '5'], 2, true), false);
$eq('gv dolu: hepsi boş', Gvc::dolu([], 4, true), false);
$f = Gvc::form(['ceyrek' => '1', 'kkeg_1' => '50.000'], $gvP);
$eq('gv form ticari boş, KKEG dolu', [$f['hata'], $f['hataAlan']], ['Seçilen döneme kadar her dönem için kümülatif ticari kârı ya da zararı girin (zarar için eksi işaretiyle, ör. -250.000).', ['ticari_1']]);

// Bağımsız denetim vakaları (2026)
// Gerçek kişi: ticari −200.000 / 300.000 (zarar 100.000, stopaj 10.000) / 900.000 (KKEG 50.000, zarar 100.000, stopaj 30.000)
$r = Gvc::hesapla($gvG([['ticari' => -200000.0], ['ticari' => 300000.0, 'zarar' => 100000.0, 'stopaj' => 10000.0],
    ['ticari' => 900000.0, 'kkeg' => 50000.0, 'zarar' => 100000.0, 'stopaj' => 30000.0]], ['mukellef' => 'gercek']), $gvP);
$near('gv denetim gerçek kişi matrah', $gvCol($r, 'matrah'), [0, 200000, 850000]);
$near('gv denetim gerçek kişi ödenecek', $gvCol($r, 'odenecek'), [0, 20000, 77500]);
$f = Gvc::form(['mukellef' => 'gercek', 'ceyrek' => '3', 'ticari_1' => '-200.000', 'ticari_2' => '300.000', 'zarar_2' => '100.000', 'stopaj_2' => '10.000',
    'ticari_3' => '900.000', 'kkeg_3' => '50.000', 'zarar_3' => '100.000', 'stopaj_3' => '30.000'], $gvP);
$near('gv denetim gerçek kişi (form)', $f['sonuc'] ? $gvCol($f['sonuc'], 'odenecek') : null, [0, 20000, 77500]);
// Kurum: ticari 4.000.000 (istisna 3.000.000) / 8.000.000 (istisna 3.000.000) → 1. dönem asgari 400.000; 2. dönem 1.250.000 − 400.000 = 850.000
$r = Gvc::hesapla($gvG([['ticari' => 4000000.0, 'istisna' => 3000000.0], ['ticari' => 8000000.0, 'istisna' => 3000000.0]]), $gvP);
$near('gv denetim kurum asgari', [$gvCol($r, 'asgari'), $gvCol($r, 'hesaplanan'), $gvCol($r, 'odenecek')], [[400000, 800000], [400000, 1250000], [400000, 850000]]);
// Kurum: ticari 2.000.000, ihracat 1.000.000, halka arz → 500.000 − 50.000 − 40.000 = 410.000
$near('gv denetim ihracat + halka arz', Gvc::hesapla($gvG([['ticari' => 2000000.0, 'ihracat' => 1000000.0]], ['halkaArz' => true]), $gvP)['son']['odenecek'], 410000);
$near('gv denetim ihracat + halka arz (form)', Gvc::form(['ceyrek' => '1', 'ticari_1' => '2.000.000', 'ihracat_1' => '1.000.000', 'halka_arz' => '1'], $gvP)['sonuc']['son']['odenecek'] ?? null, 410000);
