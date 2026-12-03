<?php
declare(strict_types=1);

/** Emekli zammı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err kullanılır). */

use App\Tools\Emeklizam\Calculator as Ez;
use App\Tools\Memurzam\Calculator as EzMemur;

$ezT = EzMemur::topluSozlesme(EzMemur::TOPLU_SOZLESME);
$ezPick = static fn (array $r): array => [$r['oran'], $r['yeniAylik'], $r['enDusukUygulanir'], $r['ilave'], $r['odenecek']];

// İçerik örnekleri (Temmuz 2026, TÜFE %17,76)
$eq('emeklizam SSK 20.000', $ezPick(Ez::hesapla(20000, 'ssk', '2026-07', 17.76, $ezT, 23552)), [17.76, 23552.0, false, 0.0, 23552.0]);
$eq('emeklizam Bağ-Kur 15.000 en düşük', $ezPick(Ez::hesapla(15000, 'bagkur', '2026-07', 17.76, $ezT, 23552)), [17.76, 17664.0, true, 5888.0, 23552.0]);
$r = Ez::hesapla(40000, 'memur', '2026-07', 17.76, $ezT, 23552);
$eq('emeklizam memur 40.000', [$r['fark'], $r['tsz'], $r['oran'], $r['yeniAylik'], $r['odenecek'], $r['enDusukUygulanir']], [6.09, 7.0, 13.52, 45406.52, 45406.52, false]);
// Memur emeklisi Ocak 2027, enflasyon %7'yi aşmıyor → yalnızca %5: 40.000 → 42.000
$eq('emeklizam memur fark sıfır', Ez::hesapla(40000, 'memur', '2027-01', 6.5, $ezT, 23552)['odenecek'], 42000.0);
// Memur emeklisinde en düşük aylık uygulanmaz
$r = Ez::hesapla(10000, 'memur', '2027-01', 0, $ezT, 23552);
$eq('emeklizam memur en düşük yok', [$r['enDusukUygulanir'], $r['odenecek']], [false, 10500.0]);
// Negatif TÜFE aylığı düşürmez; en düşük aylık parametresi 0 ise tamamlama yok
$eq('emeklizam negatif TÜFE', $ezPick(Ez::hesapla(30000, 'ssk', '2027-01', -1, $ezT, 23552)), [0.0, 30000.0, false, 0.0, 30000.0]);
$eq('emeklizam en düşük 0', Ez::hesapla(10000, 'ssk', '2027-01', 10, $ezT, 0)['odenecek'], 11000.0);
// En düşük aylığa tam eşitse tamamlama yok
$eq('emeklizam en düşüğe eşit', Ez::hesapla(20000, 'ssk', '2026-07', 17.76, $ezT, 23552)['ilave'], 0.0);
// Kuruş yuvarlama: 21.345,67 × 1,0815 = 23.085,34
$eq('emeklizam kuruş', Ez::hesapla(21345.67, 'bagkur', '2027-01', 8.15, $ezT, 0)['yeniAylik'], 23085.34);
// Hatalar
$eq('emeklizam statü', $err(fn () => Ez::hesapla(20000, 'diger', '2027-01', 10, $ezT, 23552)), 'Emeklilik statüsünü seçin: SSK, Bağ-Kur ya da memur emeklisi.');
$eq('emeklizam sıfır aylık', $err(fn () => Ez::hesapla(0, 'ssk', '2027-01', 10, $ezT, 23552)), 'Mevcut aylığı girin (0\'dan büyük olmalı).');
$eq('emeklizam TÜFE aralığı', $err(fn () => Ez::hesapla(20000, 'memur', '2027-01', -60, $ezT, 23552)), '6 aylık TÜFE oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).');
$eq('emeklizam memur dönem', $err(fn () => Ez::hesapla(20000, 'memur', '2026-01', 10, $ezT, 23552)), 'Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.');
