<?php
declare(strict_types=1);

/** Amortisman testleri — dev/test-araclar.php içinden yüklenir ($eq, $err kullanılır). */

use App\Tools\Amortisman\Calculator as Amr;

// İçerikteki örnek: 500.000 TL, 5 yıl, 2026
$t = Amr::tablo(500000, 5, 'normal', 2026);
$eq('amr normal oran', $t['oran'], 20.0);
$eq('amr normal tutarlar', array_column($t['rows'], 'amortisman'), [100000.0, 100000.0, 100000.0, 100000.0, 100000.0]);
$eq('amr normal yıllar', [$t['rows'][0]['yil'], $t['rows'][4]['yil'], $t['rows'][4]['net']], [2026, 2030, 0.0]);

$t = Amr::tablo(500000, 5, 'azalan', 2026);
$eq('amr azalan oran', $t['oran'], 40.0);
$eq('amr azalan tutarlar', array_column($t['rows'], 'amortisman'), [200000.0, 120000.0, 72000.0, 43200.0, 64800.0]);
$eq('amr azalan net', array_column($t['rows'], 'net'), [300000.0, 180000.0, 108000.0, 64800.0, 0.0]);
$eq('amr azalan birikmiş', [$t['rows'][2]['birikmis'], $t['toplam']], [392000.0, 500000.0]);

// Kıst örneği: 1.200.000 TL, 5 yıl, Eylül 2026 → 4 ay. VUK 320/2 ve GİB Binek Oto Rehberi (Temmuz 2025, Örnek 9):
// ilk yıl ayrılmayan kısım itfa süresinin son yılına (2030) eklenir, tablo uzamaz.
$t = Amr::tablo(1200000, 5, 'normal', 2026, true, 9);
$eq('amr kıst satır', [count($t['rows']), $t['kistAy'], $t['rows'][4]['yil']], [5, 4, 2030]);
$eq('amr kıst tutarlar', array_column($t['rows'], 'amortisman'), [80000.0, 240000.0, 240000.0, 240000.0, 400000.0]);
$eq('amr kıst toplam', [$t['toplam'], $t['rows'][4]['net']], [1200000.0, 0.0]);
// GİB rehberi Örnek 9: 2.100.000 TL, 5 yıl, Haziran 2025 → 7 ay: 245.000, 420.000 ×3, 595.000
$eq('amr kıst gib örnek 9', array_column(Amr::tablo(2100000, 5, 'normal', 2025, true, 6)['rows'], 'amortisman'), [245000.0, 420000.0, 420000.0, 420000.0, 595000.0]);
// Azalan bakiyeler + kıst: ilk yıl kalan × %40 × 4/12, sonra kalan × %40, son yılda kalan bakiyenin tamamı
$t = Amr::tablo(1200000, 5, 'azalan', 2026, true, 9);
$eq('amr kıst azalan', array_column($t['rows'], 'amortisman'), [160000.0, 416000.0, 249600.0, 149760.0, 224640.0]);
$eq('amr kıst azalan not', [$t['rows'][0]['not'], $t['rows'][4]['not'], $t['toplam']], ['Kıst: 4/12 ay', 'Kalan değer (ilk yıl ayrılmayan kıst tutar dahil)', 1200000.0]);
// Kıst + 1 yıllık ömür: itfa süresinin son yılı ilk yıldır, tamamı ilk yılda
$eq('amr kıst 1 yıl', array_column(Amr::tablo(1000, 1, 'normal', 2026, true, 9)['rows'], 'amortisman'), [1000.0]);
// Ocak'ta alınan binek: kıst yok, tablo uzamaz
$eq('amr kıst ocak', count(Amr::tablo(1200000, 5, 'normal', 2026, true, 1)['rows']), 5);

// Kenar: %50 sınırı (3 yıl → 2/3 değil %50) ve son yıl kalan bakiye
$t = Amr::tablo(90000, 3, 'azalan', 2026);
$eq('amr %50 sınırı', [$t['oran'], array_column($t['rows'], 'amortisman')], [50.0, [45000.0, 22500.0, 22500.0]]);
// Kenar: kuruş farkı son yılda, toplam maliyete eşit
$t = Amr::tablo(1000, 3, 'normal', 2026);
$eq('amr kuruş', array_column($t['rows'], 'amortisman'), [333.33, 333.33, 333.34]);
$eq('amr 1 yıl', array_column(Amr::tablo(1000, 1, 'azalan', 2026)['rows'], 'amortisman'), [1000.0]);

// Hatalar
$eq('amr ömür 0', $err(fn () => Amr::tablo(1000, 0)), 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
$eq('amr maliyet 0', $err(fn () => Amr::tablo(0, 5)), 'Maliyet bedelini girin (0\'dan büyük olmalı).');
$eq('amr edinim ayı', $err(fn () => Amr::tablo(1000, 5, 'normal', 2026, true, 13)), 'Edinim ayı 1 ile 12 arasında olmalıdır.');

// JS kapalıyken sorgu okuma (Calculator::sorgu): geçersiz ömür/yıl/ay sessizce varsayılana dönmez, JS ile aynı hata verilir.
$sq = static fn (array $q): array => Amr::sorgu($q, 2026);
$eq('amr sorgu ömür xyz', $sq(['maliyet' => '1000', 'omur' => 'xyz'])['hata'], 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
$eq('amr sorgu ömür 0', $sq(['maliyet' => '1000', 'omur' => '0'])['hata'], 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
$eq('amr sorgu ömür boş', $sq(['maliyet' => '1000', 'omur' => ''])['hata'], 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
$eq('amr sorgu ömür 5.5', $sq(['maliyet' => '1000', 'omur' => '5.5'])['tablo'], null);
$eq('amr sorgu ömür 51', $sq(['maliyet' => '1000', 'omur' => '51'])['hata'], 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
$eq('amr sorgu yıl abc', $sq(['maliyet' => '1000', 'omur' => '5', 'yil' => 'abc'])['hata'], 'Aktifleştirme yılı 1900 ile 2200 arasında olmalıdır.');
$eq('amr sorgu yıl 1800', $sq(['maliyet' => '1000', 'omur' => '5', 'yil' => '1800'])['hata'], 'Aktifleştirme yılı 1900 ile 2200 arasında olmalıdır.');
$eq('amr sorgu ay 13 kıst', $sq(['maliyet' => '1000', 'omur' => '5', 'kist' => '1', 'ay' => '13'])['hata'], 'Edinim ayı 1 ile 12 arasında olmalıdır.');
$eq('amr sorgu ay kıstsız yok sayılır', $sq(['maliyet' => '1000', 'omur' => '5', 'ay' => 'x'])['hata'], null);
$eq('amr sorgu yöntem geçersiz', $sq(['maliyet' => '1000', 'omur' => '5', 'yontem' => 'xx'])['hata'], 'Amortisman yöntemini seçin.');
$eq('amr sorgu maliyet harf', $sq(['maliyet' => 'abc'])['hata'], 'Maliyet bedelini yalnızca rakam ve ondalık için virgülle girin (ör. 500.000,00).');
$eq('amr sorgu maliyet 0', $sq(['maliyet' => '0'])['hata'], 'Maliyet bedelini girin (0\'dan büyük olmalı).');
// Alan hiç gönderilmemişse varsayılan: ömür 5, yıl bu yıl, normal yöntem
$r = $sq(['maliyet' => '500.000,00']);
$eq('amr sorgu varsayılan', [$r['hata'], count($r['tablo']['rows']), $r['tablo']['rows'][0]['yil'], $r['in']['omur']], [null, 5, 2026, '5']);
$r = $sq(['maliyet' => '1.200.000', 'omur' => '5', 'yil' => '2026', 'kist' => '1', 'ay' => '9', 'yontem' => 'azalan']);
$eq('amr sorgu kıst azalan', $r['tablo']['ilkYil'], 160000.0);
$eq('amr sorgu boş', [$sq([])['dolu'], $sq([])['tablo'], $sq([])['hata']], [false, null, null]);

// --- Amortisman türü (VUK 333 Sıra No.lu Tebliğ eki liste; app/tools/amortisman/data/liste.php) ---
use App\Tools\Amortisman\Liste as AmrL;

// Liste bütünlüğü: benzersiz no, seçilebilir satırlarda yıl > 0 ve oran = 100 / yıl (listedeki gibi iki ondalığa kesik)
$satir = AmrL::satirlar();
$nolar = array_column($satir, 'no');
$secilebilir = array_values(array_filter($satir, static fn (array $r): bool => $r['yil'] !== null));
$eq('amr liste benzersiz no', count($nolar), count(array_unique($nolar)));
$eq('amr liste boyutu', [count($satir) > 700, count($secilebilir) > 650], [true, true]);
$eq('amr liste yıl > 0', array_values(array_filter($secilebilir, static fn (array $r): bool => !is_int($r['yil']) || $r['yil'] < 1 || $r['yil'] > 100)), []);
$eq('amr liste oran = 100/yıl', array_values(array_filter(array_map(static fn (array $r): ?string => abs($r['oran'] - AmrL::listeOrani($r['yil'])) > 0.0001 ? $r['no'] : null, $secilebilir))), []);
$eq('amr liste no biçimi', array_values(array_filter($nolar, static fn (string $n): bool => !preg_match('/^\d+(\.\d+)*(-\d+)?$/', $n))), []);
$eq('amr liste boş ad', array_values(array_filter($satir, static fn (array $r): bool => trim($r['ad']) === '')), []);
$eq('amr liste üst satır var', array_values(array_filter($nolar, static fn (string $n): bool => AmrL::ustNo($n) !== null && AmrL::bul(AmrL::ustNo($n)) === null)), []);
$eq('amr liste oran örnekleri', [AmrL::listeOrani(15), AmrL::listeOrani(3), AmrL::listeOrani(7), AmrL::listeOrani(33), AmrL::listeOrani(5)], [6.66, 33.33, 14.28, 3.03, 20.0]);

// Resmî değerler (333 ve değişiklikleri; GİB derlemesi, son kontrol 22.11.2026)
$y = static fn (string $no): ?int => AmrL::bul($no)['yil'] ?? null;
$eq('amr liste otomobil 6.1', [$y('6.1'), AmrL::bul('6.1')['oran']], [5, 20.0]);
$eq('amr liste bilgisayar 4.1', [$y('4.1'), AmrL::bul('4.1')['oran']], [4, 25.0]);
$eq('amr liste yazılım/mobilya/cep', [$y('4.3'), $y('3.1'), $y('3.3')], [3, 5, 3]);
$eq('amr liste bina/kamyonet/kamyon/otobüs/motosiklet', [$y('1.1.1'), $y('6.3'), $y('6.4'), $y('6.2'), $y('6.5')], [50, 4, 5, 5, 4]);
$eq('amr liste özel maliyet/haklar', [$y('56'), $y('55')], [5, 15]);
$eq('amr liste 458 ve 576 değişiklikleri', [$y('45.1.6'), $y('3.6.1'), $y('3.49.11'), AmrL::bul('3.49.11')['teblig']], [15, 2, 2, '576']);
$eq('amr liste grup başlığı seçilemez', [AmrL::secilebilir('6'), AmrL::secilebilir('44.9.1')['no'] ?? null, AmrL::bul('44.9.1')['ozel']], [null, null, '1. Yıl %60, 2. Yıl %40']);

// Arama: Türkçe büyük/küçük harf ve aksan duyarsız, kelime başı eşleşmesi, en fazla 50
$eq('amr normalize', AmrL::normalize('İŞYERİ Işık Çağ ÖĞÜT kâr'), 'isyeri isik cag ogut kar');
$eq('amr ara otomobil', array_slice(AmrL::ara('otomobil'), 0, 2), ['3.72', '6.1']);
$eq('amr ara OTOMOBİL = otomobil', AmrL::ara('OTOMOBİL'), AmrL::ara('otomobil'));
$eq('amr ara bilgisayar', array_slice(AmrL::ara('bilgisayar'), 0, 3), ['4.1', '4.2', '4.3']);
$eq('amr ara bına (üst satırdan)', array_slice(AmrL::ara('bına'), 0, 2), ['1.1.1', '1.1.2']);
$eq('amr ara iki kelime', AmrL::ara('cep telefonu')[0], '3.3');
$eq('amr ara sıra no', AmrL::ara('6.1'), ['6.1']);
$eq('amr ara azami 50', [count(AmrL::ara('')), count(AmrL::ara('', 1000))], [50, count($secilebilir)]);
$eq('amr ara sonuç yok', AmrL::ara('zzzqqq'), []);

// Tür verilince faydalı ömür listedeki değerle ezilir (kullanıcının yazdığı 10 yıl yok sayılır)
$r = $sq(['maliyet' => '1.200.000', 'omur' => '10', 'tur' => '6.1', 'yil' => '2026', 'kist' => '1', 'ay' => '9']);
$eq('amr tür ezer', [$r['hata'], $r['in']['omur'], count($r['tablo']['rows']), $r['tablo']['ilkYil'], $r['tur']['no']], [null, '5', 5, 80000.0, '6.1']);
$eq('amr tür sonuç notu', AmrL::sonucNotu($r['tur']), 'Faydalı ömür seçilen türden alındı: 6.1 Otomobiller ve taksiler (Jipler ve arazi taşıtları dahil) – 5 yıl, listedeki oran %20.');
$r = $sq(['maliyet' => '100000', 'omur' => 'abc', 'tur' => '4.1']);
$eq('amr tür geçersiz ömrü de ezer', [$r['hata'], array_column($r['tablo']['rows'], 'amortisman')], [null, [25000.0, 25000.0, 25000.0, 25000.0]]);
$r = $sq(['maliyet' => '100000', 'tur' => '37.10']);
$eq('amr tür 50 yılı aşan liste ömrü', [$r['hata'], count($r['tablo']['rows'])], [null, 100]);
$eq('amr serbest ömür 50 sınırı sürer', $sq(['maliyet' => '100000', 'omur' => '100'])['hata'], 'Faydalı ömür 1 ile 50 yıl arasında olmalıdır.');
// Geçersiz tür: listede yok ya da grup başlığı → Türkçe hata, tablo yok
$eq('amr tür geçersiz', [$sq(['maliyet' => '1000', 'tur' => '99.99'])['hata'], $sq(['maliyet' => '1000', 'tur' => '99.99'])['tablo']], [Amr::TUR_HATA, null]);
$eq('amr tür grup başlığı', $sq(['maliyet' => '1000', 'tur' => '6'])['hata'], Amr::TUR_HATA);
$eq('amr tür özel oranlı film', $sq(['maliyet' => '1000', 'tur' => '44.9.1'])['hata'], Amr::TUR_HATA);
$eq('amr tür geçersiz maliyetsiz', [$sq(['tur' => 'x'])['hata'], $sq(['tur' => 'x'])['dolu']], [Amr::TUR_HATA, true]);
// Tür yokken eski davranış aynen
$r = $sq(['maliyet' => '500.000,00', 'omur' => '5', 'tur' => '']);
$eq('amr tür boş eski davranış', [$r['hata'], $r['tur'], array_column($r['tablo']['rows'], 'amortisman')], [null, null, [100000.0, 100000.0, 100000.0, 100000.0, 100000.0]]);
$eq('amr tür yok eski davranış', [$sq(['maliyet' => '1000', 'omur' => '7'])['tur'], count($sq(['maliyet' => '1000', 'omur' => '7'])['tablo']['rows'])], [null, 7]);
// Select etiketleri (JS kapalıyken)
$eq('amr select grupları', [count(AmrL::gruplar()), array_sum(array_map(static fn (array $g): int => count($g['secenekler']), AmrL::gruplar()))], [69, count($secilebilir)]);
$eq('amr select etiketi', AmrL::etiket(AmrL::bul('1.2.1')), '1.2.1 Beton, kargir, demir, çelik – Fabrika, atölye, istasyon, terminal, garaj…');
