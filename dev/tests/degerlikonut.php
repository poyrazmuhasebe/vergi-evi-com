<?php
declare(strict_types=1);

/** Değerli konut vergisi testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Degerlikonut\Calculator as Dkv;

$dp = Dkv::VARSAYILAN;

// EVK GT Seri No: 88 örnekleri (konutun tamamı için vergi)
$near('dkv tebliğ 20 milyon', Dkv::vergi(20000000, $dp), 6867);
$near('dkv tebliğ 30 milyon', Dkv::vergi(30000000, $dp), 47166);
$near('dkv tebliğ 40 milyon', Dkv::vergi(40000000, $dp), 125466);
// Dilim geçiş tutarları kanun metniyle aynı (26.568 ve 79.716 TL)
$near('dkv dilim geçişleri', [Dkv::vergi(26567000, $dp), Dkv::vergi(35425000, $dp)], [26568, 79716]);

// GİB rehberi Örnek 3: dört konut, en düşük değerli biri muaf, toplam 156.905 TL
$r = Dkv::hesapla([[26352000, 100], [26352000, 100], [26980000, 100], [37647000, 100]], true, $dp);
$near('dkv örnek 3 satırlar', array_column($r['satirlar'], 'odenecek'), [0, 25923, 29046, 101936]);
$near('dkv örnek 3 toplam ve taksit', [$r['toplam'], $r['taksit1'], $r['taksit2']], [156905, 78452.5, 78452.5]);
$eq('dkv örnek 3 muaf ilk eşit', $r['muafIndex'], 0);
// GİB rehberi Örnek 4: 28.862.000 TL konutta 1/3 hisse; daha düşük değerli başka konut (18.500.000) muaf
$r = Dkv::hesapla([[28862000, Dkv::hisse('1/3')], [18500000, 100]], true, $dp);
$near('dkv örnek 4 hisseli', [$r['satirlar'][0]['vergi'], $r['satirlar'][0]['odenecek'], $r['toplam']], [40338, 13446, 13446]);
$eq('dkv örnek 4 muaf', $r['muafIndex'], 1);
// Örnek 4, paydaş (E): vergiye tabi tek konut → hissesi muaf
$near('dkv tek konut muaf', Dkv::hesapla([[28862000, Dkv::hisse('1/3')]], true, $dp)['toplam'], 0);

// Kenar: eşiğe eşit değer vergi dışı ("üzerinde olanlar"); muafiyet sınır altı konuta uygulanmaz
$near('dkv eşik dahil değil', Dkv::vergi(17711000, $dp), 0);
$r = Dkv::hesapla([[15000000, 100], [20000000, 100], [25000000, 100]], true, $dp);
$eq('dkv sınır altı konut muaf sayılmaz', [$r['muafIndex'], $r['tabiSayisi']], [1, 2]);
$near('dkv sınır altı toplam', $r['toplam'], (25000000 - 17711000) * 0.003);
// Kenar: muafiyet uygulanmadığında tüm vergiye tabi konutlar
$near('dkv muafiyetsiz', Dkv::hesapla([[30000000, 50]], false, $dp)['toplam'], 23583);
// Kenar: kuruşlu taksit bölünmesi
$r = Dkv::hesapla([[17711001, 100], [17711002, 100]], true, $dp);
$near('dkv kuruş taksit', [$r['toplam'], $r['taksit1'], $r['taksit2']], [0.01, 0.0, 0.01]);

// Hatalar
$eq('dkv hata hisse', $err(fn () => Dkv::hesapla([[20000000, 120]], true, $dp)), Dkv::HISSE_HATA);
$eq('dkv hata değer', $err(fn () => Dkv::hesapla([[0, 100]], true, $dp)), Dkv::DEGER_HATA);
$eq('dkv hata boş', $err(fn () => Dkv::hesapla([], true, $dp)), Dkv::BOS_HATA);

// Form (JS kapalı yol)
$eq('dkv form boş', [Dkv::form([], $dp)['girdi'], Dkv::form([], $dp)['sonuc']], [false, null]);
$f = Dkv::form(['deger_1' => '26.352.000', 'deger_2' => '26.352.000', 'deger_3' => '26.980.000', 'deger_4' => '37.647.000', 'muafiyet' => '1'], $dp);
$near('dkv form örnek 3', $f['sonuc']['toplam'] ?? null, 156905);
$eq('dkv form satır no', array_column($f['sonuc']['satirlar'] ?? [], 'no'), [1, 2, 3, 4]);
$f = Dkv::form(['deger_1' => '30.000.000', 'hisse_1' => '50', 'deger_3' => '40000000', 'muafiyet' => '0'], $dp);
$near('dkv form boşluklu satır', [$f['sonuc']['toplam'] ?? null, $f['sonuc']['satirlar'][1]['no'] ?? null], [23583 + 125466, 3]);
$eq('dkv form biçim', [Dkv::form(['deger_1' => '2x'], $dp)['hata'], Dkv::form(['deger_1' => '2x'], $dp)['hataAlan']], [Dkv::BICIM_HATA, ['deger_1']]);
$eq('dkv form hisse', Dkv::form(['deger_1' => '20000000', 'hisse_1' => '1/0'], $dp)['hata'], Dkv::HISSE_HATA);
$eq('dkv form hissesiz', Dkv::form(['deger_1' => '20000000', 'hisse_2' => '50'], $dp)['hataAlan'], ['deger_2']);
$eq('dkv parametre', Dkv::params(static fn (string $k, string $d): string => $k === 'degerlikonut_alt_sinir' ? '18.000.000' : $d)['alt'], 18000000.0);
$eq('dkv parametre bozuk sıra', Dkv::params(static fn (string $k, string $d): string => $k === 'degerlikonut_sinir_2' ? '1000' : $d), Dkv::VARSAYILAN);

// Mükellefiyet başlangıcı (md. 45/3-a): önceki yıl değeri önceki yıl eşiğini (2025: 15.709.000) aşmalı
// GİB rehberi Örnek 2: 2025 15M/20M/20,5M → 2026 17M/25,098M/25,725M; 2. konut muaf, 3. konut 24.042 TL
$r = Dkv::hesapla([[17000000, 100, 15000000], [25098000, 100, 20000000], [25725000, 100, 20500000]], true, $dp);
$near('dkv örnek 2', [$r['toplam'], $r['muafIndex'], $r['tabiSayisi']], [24042, 1, 2]);
// Denetim örneği: 2025 15M / 2026 18,8M konut mükellefiyet dışı ve muafiyet seçimine girmez
$r = Dkv::hesapla([[18800000, 100, 15000000], [25000000, 100, 20000000], [27000000, 100, 22000000]], true, $dp);
$near('dkv önceki yıl eşiği', [$r['toplam'], $r['muafIndex']], [29166, 1]);
$eq('dkv mükellefiyet başlamadı', [$r['satirlar'][0]['tabi'], $r['satirlar'][0]['baslamadi'], $r['satirlar'][0]['odenecek']], [false, true, 0.0]);
// Önceki yıl değeri boş → aşıldı sayılır (eski davranış)
$near('dkv önceki boş', Dkv::hesapla([[18800000, 100], [25000000, 100], [27000000, 100]], true, $dp)['toplam'], 29166 + 25000000 * 0 + (25000000 - 17711000) * 0.003);
$eq('dkv hata önceki', $err(fn () => Dkv::hesapla([[20000000, 100, 0.0]], true, $dp)), Dkv::ONCEKI_HATA);
$f = Dkv::form(['deger_1' => '17.000.000', 'onceki_1' => '15.000.000', 'deger_2' => '25.098.000', 'onceki_2' => '20.000.000', 'deger_3' => '25.725.000', 'onceki_3' => '20.500.000'], $dp);
$near('dkv form örnek 2', $f['sonuc']['toplam'] ?? null, 24042);
$eq('dkv form önceki biçim', Dkv::form(['deger_1' => '20000000', 'onceki_1' => 'x'], $dp)['hataAlan'], ['onceki_1']);
$eq('dkv form öncekisiz değer', Dkv::form(['onceki_2' => '20000000', 'deger_1' => '20000000'], $dp)['hataAlan'], ['deger_2']);
