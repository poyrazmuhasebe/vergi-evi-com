<?php
declare(strict_types=1);

/** Ortalama vade testleri — dev/test-araclar.php içinden yüklenir ($eq, $err, $d kullanılır). */

use App\Tools\Ortalamavade\Calculator as Ov;

// İçerikteki örnek: baz 01.12.2026; 10.000 / 31.12.2026, 25.000 / 15.02.2027, 15.000 / 31.03.2027
$sat = Ov::satirlar(['10.000,00', '25.000', '15000', '', ''], ['2026-12-31', '2027-02-15', '2027-03-31', '', '']);
$r = Ov::hesap($d('2026-12-01'), $sat);
$eq('ov gün', array_column($r['rows'], 'gun'), [30, 76, 120]);
$eq('ov sonuç', [$r['toplam'], $r['ortGun'], $r['gun'], $r['tarih'], $r['adet']], [50000.0, 80.0, 80, '19.02.2027', 3]);
$eq('ov pay', round($r['rows'][1]['pay'], 2), 50.0);
// Baz tarih değişse de ortalama tarih aynı
$r = Ov::hesap($d('2026-11-15'), $sat);
$eq('ov baz bağımsız', [$r['gun'], $r['tarih']], [96, '19.02.2027']);
// Kenar: yarım gün yukarı yuvarlanır (1 ve 2 gün eşit tutar → 1,5 → 2)
$r = Ov::hesap($d('2026-01-01'), Ov::satirlar(['100', '100'], ['2026-01-02', '2026-01-03']));
$eq('ov yuvarlama', [$r['ortGun'], $r['gun'], $r['tarih']], [1.5, 2, '03.01.2026']);
// Kenar: vadesi geçmiş evrak eksi gün, -1,5 → -2
$r = Ov::hesap($d('2026-01-10'), Ov::satirlar(['100', '100'], ['2026-01-09', '2026-01-08']));
$eq('ov eksi gün', [$r['gun'], $r['tarih']], [-2, '08.01.2026']);
// Kenar: artık yıl ve tek satır
$eq('ov artık yıl', Ov::hesap($d('2028-02-28'), Ov::satirlar(['5'], ['2028-03-01']))['gun'], 2);
// Hatalar
$eq('ov vade eksik', $err(fn () => Ov::satirlar(['100', '200'], ['2026-01-01', ''])), '2. satır: vade tarihi eksik.');
$eq('ov tutar geçersiz', $err(fn () => Ov::satirlar(['abc'], ['2026-01-01'])), "1. satır: tutarı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 10.000,00).");
$eq('ov boş', $err(fn () => Ov::satirlar(['', ''], ['', ''])), 'En az bir satıra tutar ve vade tarihi girin.');
$eq('ov tarih geçersiz', $err(fn () => Ov::satirlar(['1'], ['2026-02-30'])), '1. satır: vade tarihi geçersiz.');

// JS kapalıyken sorgu okuma (Calculator::sorgu): geçersiz baz tarih bugüne dönmez, JS ile aynı hata verilir.
$bugun = $d('2026-11-22');
$q1 = ['tutar' => ['10.000,00', '25.000', '15000'], 'vade' => ['2026-12-31', '2027-02-15', '2027-03-31']];
$r = Ov::sorgu($q1 + ['baz' => 'abc'], $bugun);
$eq('ov sorgu baz geçersiz', [$r['hata'], $r['sonuc'], $r['baz']], ['Baz tarihi seçin.', null, 'abc']);
$eq('ov sorgu baz boş', Ov::sorgu($q1 + ['baz' => ''], $bugun)['hata'], 'Baz tarihi seçin.');
$eq('ov sorgu baz 30 şubat', Ov::sorgu($q1 + ['baz' => '2026-02-30'], $bugun)['hata'], 'Baz tarihi seçin.');
$eq('ov sorgu baz aralık dışı', Ov::sorgu($q1 + ['baz' => '1899-12-31'], $bugun)['hata'], 'Baz tarihi seçin.');
// Satır hatası baz hatasından önce gelir (JS ile aynı sıra); tüm satırlar boşsa hata yok
$eq('ov sorgu satır önce', Ov::sorgu(['baz' => 'x', 'tutar' => ['abc'], 'vade' => ['2026-01-01']], $bugun)['hata'], "1. satır: tutarı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 10.000,00).");
$eq('ov sorgu boş satırlar', [Ov::sorgu(['baz' => 'x', 'tutar' => ['', ''], 'vade' => ['', '']], $bugun)['hata'], Ov::sorgu(['baz' => 'x'], $bugun)['sonuc']], [null, null]);
// Geçerli baz ve baz yoksa bugün
$r = Ov::sorgu($q1 + ['baz' => '2026-12-01'], $bugun);
$eq('ov sorgu geçerli', [$r['hata'], $r['sonuc']['tarih'], $r['sonuc']['gun'], count($r['satirlar'])], [null, '19.02.2027', 80, 5]);
$r = Ov::sorgu($q1, $bugun);
$eq('ov sorgu baz yok bugün', [$r['baz'], $r['sonuc']['tarih']], ['2026-11-22', '19.02.2027']);
