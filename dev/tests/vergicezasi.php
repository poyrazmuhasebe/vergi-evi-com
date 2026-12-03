<?php
declare(strict_types=1);

/** Vergi cezası testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Vergicezasi\Calculator as Vc;

$cp = Vc::params(static fn (string $k, string $d): string => $d);
$vzk = static fn (array $r): array => [$r['ceza'], $r['indirim'], $r['indirimli'], $r['toplamIndirimli'], $r['uzlasma']];

// İçerikteki örnekler
$near('vc vz 100 bin', $vzk(Vc::vergiZiyai(100000, 'normal', false, false, false, null, false, $cp)), [100000, 50000, 50000, 150000, true]);
$near('vc kaçakçılık 3 kat', $vzk(Vc::vergiZiyai(100000, 'kacakcilik', false, false, false, null, false, $cp)), [300000, 150000, 150000, 250000, false]);
$r = Vc::usulsuzluk('sermaye', 1, 1, false, false, null, $cp);
$near('vc usulsüzlük sermaye I', [$r['ceza'], $r['indirimOran'], $r['indirimli'], $r['uzlasma']], [35000, 75, 8750, false]);
$r = Vc::usulsuzluk('sermaye', 1, 3, false, false, null, $cp);
$near('vc usulsüzlük 3 adet', [$r['ceza'], $r['indirimOran'], $r['indirimli'], $r['uzlasma']], [52500, 50, 26250, true]);
$r = Vc::ozel('1', 1, 250000, 1, 1, $cp);
$near('vc 353/1 250 bin', [$r['ceza'], $r['indirimli']], [25000, 6250]);
// 1 sayılı cetvel 2026 (VUK GT 588)
$near('vc cetvel', array_map(static fn (string $g): array => [Vc::usulsuzluk($g, 1, 1, false, false, null, $cp)['ceza'], Vc::usulsuzluk($g, 2, 1, false, false, null, $cp)['ceza']], array_keys(Vc::GRUPLAR)),
    [[35000, 17000], [17000, 8700], [8700, 6000], [6000, 4000], [4000, 2600], [2600, 1700]]);

// Vergi ziyaı kenar durumları
$r = Vc::vergiZiyai(10000, 'normal', true, true, true, null, false, $cp);
$near('vc geç beyan + kayıt dışı + tekerrür', [$r['temel'], $r['gecIndirim'], $r['kayitArtis'], $r['tekerrurArtis'], $r['ceza']], [10000, 5000, 2500, 3750, 11250]);
$near('vc tekerrür önceki ceza sınırı', Vc::vergiZiyai(100000, 'normal', false, false, true, 20000, false, $cp)['ceza'], 120000);
$r = Vc::vergiZiyai(250, 'normal', false, false, false, null, false, $cp);
$eq('vc en az ceza haddi', [$r['kesilmez'], $r['ceza'], $r['uzlasma']], [true, 0.0, false]);
// Damga vergisi: ceza kâğıt başına 150 TL'den az olamaz (md. 343; kesilmez kuralı yalnız diğer vergilerde)
$r = Vc::vergiZiyai(100, 'normal', false, false, false, null, true, $cp);
$eq('vc damga asgari ceza', [$r['kesilmez'], $r['asgariUyg'], $r['ceza'], $r['indirimli'], $r['toplamIndirimli']], [false, true, 150.0, 75.0, 175.0]);
$eq('vc damga asgari üstü', Vc::vergiZiyai(1000, 'normal', false, false, false, null, true, $cp)['ceza'], 1000.0);
// Usulsüzlük: re'sen takdir 2 kat ve tekerrür %25 (40.000 TL sınırını aşar)
$r = Vc::usulsuzluk('birinci', 1, 1, true, true, null, $cp);
$near('vc re\'sen + tekerrür', [$r['birim'], $r['ceza'], $r['indirimOran']], [34000, 42500, 50]);
// Özel usulsüzlük: 353/1 alt sınır, 3 kat; 353/2 tespit başı sınır; 353/3 yıllık; 353/4
$near('vc 353/1 asgari', Vc::ozel('1', 1, 50000, 2, 1, $cp)['ceza'], 35000);
$near('vc 353/1 3 kat', Vc::ozel('1', 1, 50000, 1, 3, $cp)['ceza'], 51000);
$r = Vc::ozel('2', 100, 0, 6, 1, $cp);
$eq('vc 353/2 tespit sınırı', [$r['hesap'], $r['ceza'], $r['sinirlandi']], [17000000.0, 1700000.0, true]);
$near('vc 353/3 yıllık sınır', Vc::ozel('3', 20, 0, 1, 1, $cp)['ceza'], 87000);
$near('vc 353/4', Vc::ozel('4', 2, 0, 1, 3, $cp)['ceza'], 6000);
$near('vc 353/1 yıllık sınır', Vc::ozel('1', 2, 1e9, 1, 1, $cp)['ceza'], 17000000);

// Hatalar
$eq('vc hata vergi', $err(fn () => Vc::vergiZiyai(0, 'normal', false, false, false, null, false, $cp)), Vc::VERGI_HATA);
$eq('vc hata adet', $err(fn () => Vc::usulsuzluk('sermaye', 1, 0, false, false, null, $cp)), Vc::ADET_HATA);
$eq('vc hata meblağ', $err(fn () => Vc::ozel('1', 1, 0, 1, 1, $cp)), Vc::MEBLAG_HATA);
$eq('vc hata seçim', $err(fn () => Vc::ozel('5', 1, 0, 1, 1, $cp)), Vc::SECIM_HATA);

// Form (JS kapalı yol)
$eq('vc form boş', [Vc::form([], $cp)['girdi'], Vc::form([], $cp)['sonuc']], [false, null]);
$near('vc form vz', Vc::form(['vergi' => '100.000'], $cp)['sonuc']['indirimli'] ?? null, 50000);
$near('vc form usul', Vc::form(['mod' => 'usul', 'grup' => 'sermaye', 'derece' => '1', 'adet' => '3'], $cp)['sonuc']['ceza'] ?? null, 52500);
$near('vc form özel', Vc::form(['mod' => 'ozel', 'bent' => '1', 'meblag' => '250.000', 'oadet' => '1', 'tespit' => '1', 'katsayi' => '1'], $cp)['sonuc']['ceza'] ?? null, 25000);
$eq('vc form biçim', Vc::form(['vergi' => '1x'], $cp)['hataAlan'], ['vergi']);
$eq('vc form adet', Vc::form(['mod' => 'usul', 'grup' => 'sermaye', 'adet' => '1,5'], $cp)['hataAlan'], ['adet']);
$eq('vc satırlar toplam', array_column(Vc::satirlar(Vc::vergiZiyai(100000, 'normal', false, false, false, null, false, $cp)), 1)[2], '100.000,00 TL');
$eq('vc parametre bozuk cetvel', Vc::params(static fn (string $k, string $d): string => $k === 'vergicezasi_ozel_cetvel' ? '[1,2]' : $d)['cetvel'], [17000.0, 35000.0, 53000.0, 70000.0, 87000.0, 170000.0]);
