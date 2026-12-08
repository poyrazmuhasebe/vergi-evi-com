<?php
declare(strict_types=1);

/**
 * Ücret geliri beyan kontrolü testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err, $d).
 * Beklenen değerler 2026 ücret tarifesiyle (190.000 %15 / 400.000 %20 / 1.500.000 %27 / 5.300.000 %35 / üstü %40) elle hesaplandı.
 */

use App\Core\Tax;
use App\Tools\Ucretbeyan\Calculator as Ub;

$t26 = [[190000.0, 15.0], [400000.0, 20.0], [1500000.0, 27.0], [5300000.0, 35.0], [null, 40.0]];

// Sınırlar tarifeden okunur: 2026 için 2. dilim 400.000, 4. dilim 5.300.000 (koda gömülü değil)
Tax::setDate($d('2026-06-30'));
$eq('ub 2026 sınırlar (Tax)', Ub::sinirlar(), ['s2' => 400000.0, 's4' => 5300000.0]);
$eq('ub 2026 sınırlar (tarife)', Ub::sinirlar($t26), ['s2' => 400000.0, 's4' => 5300000.0]);
$near('ub tarife vergisi Tax ile aynı', Ub::tarifeVergisi(1310000), Ub::tarifeVergisi(1310000, $t26));
Tax::setDate(null);

// Vaka 1 — içerikteki örnek: 900.000 / 250.000 / 160.000; diğerleri 410.000 > 400.000 → beyan.
// Tarife: 28.500 + 42.000 + 910.000 × %27 = 316.200; mahsup (205.500 + 40.500 + 24.000) = 270.000; ödenecek 46.200
$l = Ub::satirlar(['900.000', '250.000,00', '160000', ''], ['205.500', '40.500', '24.000', '']);
$r = Ub::hesapla($l, null, $t26);
$eq('ub v1 beyan', [$r['beyan'], $r['asim2'], $r['asim4'], $r['birinci'], $r['tek']], [true, true, false, 1, false]);
$near('ub v1 tutarlar', [$r['toplam'], $r['diger'], $r['vergi'], $r['mahsup'], $r['fark']], [1310000, 410000, 316200, 270000, 46200]);
// Bordrodaki istisna öncesi vergi = her işverenin sıfırdan tarifesi (örnekteki mahsup tutarları)
$near('ub v1 bordro vergileri', [Ub::tarifeVergisi(900000, $t26), Ub::tarifeVergisi(250000, $t26), Ub::tarifeVergisi(160000, $t26)], [205500, 40500, 24000]);

// Vaka 2 — kenar: diğerleri tam 400.000 (aşmıyor) → beyan yok
$r = Ub::hesapla(Ub::satirlar(['900.000', '250.000', '150.000'], ['', '', '']), null, $t26);
$eq('ub v2 sınırda beyan yok', [$r['beyan'], $r['diger'], $r['mahsup']], [false, 400000.0, 0.0]);
$r = Ub::hesapla(Ub::satirlar(['900.000', '250.000', '150.000,01'], ['', '', '']), null, $t26);
$eq('ub v2 bir kuruş fazlası beyan', $r['beyan'], true);

// Vaka 3 — diğerleri 350.000 sınır altında ama toplam 5.350.000 > 5.300.000 → beyan.
// Tarife: 1.697.500 + 50.000 × %40 = 1.717.500; mahsup 1.592.500 + 60.500 = 1.653.000; ödenecek 64.500
$r = Ub::hesapla(Ub::satirlar(['350.000', '5.000.000'], ['60.500', '1.592.500']), null, $t26);
$eq('ub v3 toplam sınırı', [$r['beyan'], $r['asim2'], $r['asim4'], $r['birinci'], $r['enYuksek']], [true, false, true, 2, 2]);
$near('ub v3 tutarlar', [$r['diger'], $r['vergi'], $r['mahsup'], $r['fark']], [350000, 1717500, 1653000, 64500]);

// Vaka 4 — tek işveren: 5.300.000 sınırda beyan yok; 5.400.000 → beyan, vergi 1.737.500
$r = Ub::hesapla(Ub::satirlar(['5.300.000'], ['1.697.500']), null, $t26);
$eq('ub v4 tek sınırda', [$r['tek'], $r['beyan'], $r['diger']], [true, false, 0.0]);
$near('ub v4 tek fark 0', $r['fark'], 0);
$r = Ub::hesapla(Ub::satirlar(['5.400.000'], ['1.737.500']), null, $t26);
$eq('ub v4 tek aşım', [$r['beyan'], $r['asim2'], $r['asim4']], [true, false, true]);
// Tek işverende diğer toplamı 400.000'i aşsa da 2. dilim kuralı uygulanmaz
$r = Ub::hesapla(Ub::satirlar(['1.000.000'], ['']), null, $t26);
$eq('ub v4 tek 2. dilim yok', $r['beyan'], false);

// Vaka 5 — birinci işveren seçimi: 300.000 (1) + 500.000 (2); 1. işveren birinci seçilirse diğer 500.000 → beyan,
// en yüksek (2) seçilseydi beyan gerekmezdi. Fazla kesinti → iade (fark negatif).
$l = Ub::satirlar(['300.000', '500.000'], ['40.000', '110.000']);
$r = Ub::hesapla($l, 1, $t26);
$eq('ub v5 seçim', [$r['beyan'], $r['birinci'], $r['enYuksek'], $r['enYuksekleBeyan'], $r['diger']], [true, 1, 2, false, 500000.0]);
// 800.000: 70.500 + 400.000 × %27 = 178.500; mahsup 150.000 → ödenecek 28.500
$near('ub v5 vergi', [$r['vergi'], $r['fark']], [178500, 28500]);
$r = Ub::hesapla($l, null, $t26);
$eq('ub v5 varsayılan en yüksek', [$r['beyan'], $r['birinci'], $r['enYuksekleBeyan']], [false, 2, null]);
$r = Ub::hesapla(Ub::satirlar(['100.000', '100.000'], ['20.000', '20.000']), null, $t26);
// 200.000: 28.500 + 10.000 × %20 = 30.500; mahsup 40.000 → iade 9.500
$near('ub iade', [$r['vergi'], $r['fark']], [30500, -9500]);

// Hatalar
$eq('ub hata boş', $err(fn () => Ub::satirlar(['', ''], ['', ''])), 'En az bir işverenin yıllık matrahını girin.');
$eq('ub hata matrah eksik', $err(fn () => Ub::satirlar(['100.000', ''], ['', '5.000'])), '2. işveren: matrah eksik.');
$eq('ub hata matrah', str_starts_with($err(fn () => Ub::satirlar(['abc'], [''])), '1. işveren: matrahı 0\'dan büyük'), true);
$eq('ub hata vergi > matrah', $err(fn () => Ub::satirlar(['100.000'], ['200.000'])), '1. işveren: vergi matrahtan büyük olamaz.');
$eq('ub hata birinci', $err(fn () => Ub::hesapla(Ub::satirlar(['100.000', '', '50.000'], ['', '', '']), 2, $t26)), 'Birinci işveren olarak matrahı girilmiş bir satır seçin.');
$eq('ub hata azami', $err(fn () => Ub::satirlar(array_fill(0, 11, '1'), [])), 'En fazla 10 işveren girilebilir.');
$eq('ub hata tarife', $err(fn () => Ub::sinirlar([[190000.0, 15.0], [null, 20.0]])), 'Gelir vergisi tarifesinin dilim sınırları eksik olduğu için beyan sınırı kontrol edilemedi; Hata bildirin bağlantısından haber verin.');

// Sorgu (JS kapalı POST / paylaşılan bağlantı)
$s = Ub::sorgu(['matrah' => ['900.000', '250.000', '160.000'], 'vergi' => ['205.500', '40.500', '24.000'], 'birinci' => '']);
$eq('ub sorgu', [$s['hata'], $s['sonuc']['beyan'] ?? null, count($s['satirlar']), $s['girdi']], [null, true, 4, true]);
$eq('ub sorgu ek boş satır', array_column($s['satirlar'], 'matrah'), ['900.000', '250.000', '160.000', '']);
$eq('ub sorgu satır: tek dolu', count(Ub::sorgu(['matrah' => ['100.000'], 'vergi' => ['']])['satirlar']), Ub::BOS_SATIR);
$eq('ub sorgu satır: sondaki boşlar atılır', count(Ub::sorgu(['matrah' => ['1', '2', '3', '4', '', '', ''], 'vergi' => []])['satirlar']), 5);
$eq('ub sorgu satır: arada boş', count(Ub::sorgu(['matrah' => ['', '', '', '', '5'], 'vergi' => []])['satirlar']), 6);
$eq('ub sorgu satır: azami', count(Ub::sorgu(['matrah' => array_fill(0, 10, '1'), 'vergi' => []])['satirlar']), Ub::AZAMI);
$s = Ub::sorgu([]);
$eq('ub sorgu boş', [$s['sonuc'], $s['hata'], count($s['satirlar']), $s['girdi']], [null, null, Ub::BOS_SATIR, false]);
$s = Ub::sorgu(['matrah' => ['100.000'], 'vergi' => [''], 'birinci' => 'x']);
$eq('ub sorgu birinci hatalı', $s['hata'], 'Birinci işveren olarak matrahı girilmiş bir satır seçin.');
