<?php
declare(strict_types=1);

/** Veraset ve intikal vergisi testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Veraset\Calculator as Viv;

$vp = Viv::params(static fn (string $k, string $d): string => $d);
$vv = static fn (array $r): array => [$r['istisna'], $r['matrah'], $r['vergi'], $r['taksit'], $r['sonTaksit']];

// İçerikteki örnekler
$near('viv çocuk 12 milyon', $vv(Viv::hesapla('veraset', 'fer', 12000000, 0, false, $vp)), [2907136, 9092864, 212785.92, 35464.32, 35464.32]);
$near('viv füruğsuz eş', Viv::hesapla('veraset', 'es_tek', 8000000, 0, false, $vp)['vergi'], 21821.55);
$near('viv babadan bağış', Viv::hesapla('ivazsiz', 'aile', 5000000, 0, false, $vp)['vergi'], 294979.88);
$near('viv arkadaştan bağış', Viv::hesapla('ivazsiz', 'diger', 5000000, 0, false, $vp)['vergi'], 589959.75);
$near('viv SSS 4 milyon', Viv::hesapla('veraset', 'es', 4000000, 0, false, $vp)['vergi'], 10928.64);
$near('viv kardeş', Viv::hesapla('veraset', 'diger', 2000000, 0, false, $vp)['vergi'], 20000);

// Tarifenin tüm dilimleri: 60.000.000 TL matrah (kardeş, istisnasız)
// 3M×1% + 7M×3% + 15M×5% + 30M×7% + 5M×10% = 30.000 + 210.000 + 750.000 + 2.100.000 + 500.000
$r = Viv::hesapla('veraset', 'diger', 60000000, 0, false, $vp);
$near('viv tüm dilimler', [$r['vergi'], count($r['dilimler'])], [3590000, 5]);
$near('viv dilim sınırı', array_column($r['dilimler'], 'ust'), [3000000, 10000000, 25000000, 55000000, null]);

// Kenar: istisna altı → 0; borç değeri aşarsa net 0
$near('viv istisna altı', $vv(Viv::hesapla('veraset', 'fer', 2000000, 0, false, $vp)), [2000000, 0, 0, 0, 0]);
$r = Viv::hesapla('veraset', 'diger', 1000000, 1500000, false, $vp);
$near('viv borç fazlası', [$r['net'], $r['borc'], $r['vergi']], [0, 1000000, 0]);
// Kenar: 20/D %1 sabit oran (istisna sonrası)
$near('viv 20/D', Viv::hesapla('veraset', 'fer', 100000000, 0, true, $vp)['vergi'], (100000000 - 2907136) * 0.01);
// 20/D işareti ivazsız intikalde etkisiz
$near('viv 20/D bağışta yok', Viv::hesapla('ivazsiz', 'diger', 1066935, 0, true, $vp)['vergi'], 100000);
// Taksit kuruş farkı son taksitte
$r = Viv::hesapla('veraset', 'diger', 1000, 0, false, $vp);
$near('viv taksit kuruş', [$r['vergi'], $r['taksit'], $r['sonTaksit']], [10, 1.66, 1.7]);

// Hatalar
$eq('viv hata değer', $err(fn () => Viv::hesapla('veraset', 'fer', 0, 0, false, $vp)), Viv::DEGER_HATA);
$eq('viv hata yakınlık', $err(fn () => Viv::hesapla('ivazsiz', 'fer', 1000, 0, false, $vp)), Viv::YAKINLIK_HATA);
$eq('viv hata borç', $err(fn () => Viv::hesapla('veraset', 'fer', 1000, -1, false, $vp)), Viv::BORC_HATA);

// Form
$eq('viv form boş', [Viv::form([], $vp)['girdi'], Viv::form([], $vp)['sonuc']], [false, null]);
$near('viv form veraset', Viv::form(['deger' => '12.000.000', 'yakinlik_v' => 'fer'], $vp)['sonuc']['vergi'] ?? null, 212785.92);
$near('viv form bağış', Viv::form(['tur' => 'ivazsiz', 'deger' => '5.000.000', 'yakinlik_i' => 'aile', 'yakinlik_v' => 'xx'], $vp)['sonuc']['vergi'] ?? null, 294979.88);
$eq('viv form biçim', [Viv::form(['deger' => '1a'], $vp)['hata'], Viv::form(['deger' => '1a'], $vp)['hataAlan']], [Viv::BICIM_HATA, ['deger']]);
$eq('viv form borç negatif', Viv::form(['deger' => '1000', 'borc' => '-5'], $vp)['hataAlan'], ['borc']);
// Parametre: bozuk tarife JSON → yasal tarife
$eq('viv tarife bozuk', Viv::tarife('[[1,2]]'), Viv::tarife(Viv::VARSAYILAN_TARIFE));
$eq('viv tarife son dilim null olmalı', Viv::tarife('[[3000000,1,10]]'), Viv::tarife(Viv::VARSAYILAN_TARIFE));
