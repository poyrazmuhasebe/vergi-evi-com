<?php
declare(strict_types=1);

/** İş günü testleri — dev/test-araclar.php içinden yüklenir ($eq, $err, $d kullanılır). */

use App\Tools\Isgunu\Calculator as Ig;

$b = Ig::bayramlar(Ig::VARSAYILAN_BAYRAMLAR);
$meta = require dirname(__DIR__, 2) . '/app/tools/isgunu/meta.php';
$eq('ig meta parametre = varsayılan', Ig::bayramlar($meta['settings'][0][1]), $b);

// İçerikteki örnek: Mayıs 2026
$r = Ig::hesap($d('2026-05-01'), $d('2026-05-31'), false, true, true, $b);
$eq('ig mayıs', [$r['isGunu'], $r['takvim'], $r['haftaSonu'], $r['tatil'], $r['yarim'], $r['eksikYillar']], [15.5, 31, 10, 5, 1, []]);
$eq('ig mayıs cumartesi', Ig::hesap($d('2026-05-01'), $d('2026-05-31'), true, true, true, $b)['isGunu'], 19.5);
$eq('ig 2026 yılı', Ig::hesap($d('2026-01-01'), $d('2026-12-31'), false, true, true, $b)['isGunu'], 249.5);
$eq('ig 2026 cumartesi', Ig::hesap($d('2026-01-01'), $d('2026-12-31'), true, true, true, $b)['isGunu'], 299.5);
// Arife tam gün ve tatil düşülmeden
$eq('ig arife tam', Ig::hesap($d('2026-05-01'), $d('2026-05-31'), false, true, false, $b)['isGunu'], 16.0);
$eq('ig tatilsiz', Ig::hesap($d('2026-05-01'), $d('2026-05-31'), false, false, true, $b)['isGunu'], 21.0);
// Bayram tarihleri: Ramazan 2026 arife 19.03, Kurban 2027 arife 15.05 (Cumartesi)
$t = Ig::tatiller(2026, $b);
$eq('ig ramazan 2026', [$t['2026-03-19'][1], $t['2026-03-20'][1], isset($t['2026-03-22']), isset($t['2026-03-23'])], [0.5, 0.0, true, false]);
$t = Ig::tatiller(2027, $b);
$eq('ig kurban 2027', [$t['2027-05-15'][1], isset($t['2027-05-19']), isset($t['2027-05-20'])], [0.5, true, false]);
// Kenar: çakışma (Kurban 2027 4. gün = 19 Mayıs) tek gün olarak sayılır, adlar birleşir
$eq('ig çakışma', $t['2027-05-19'][0], 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı / Kurban Bayramı 4. gün');
// Kenar: tek gün (hafta sonu) ve parametresi olmayan yıl
$eq('ig tek gün pazar', Ig::hesap($d('2026-11-22'), $d('2026-11-22'), true, true, true, $b)['isGunu'], 0.0);
$r = Ig::hesap($d('2031-01-01'), $d('2031-01-31'), false, true, true, $b); // 2031 henüz tanımlı değil (Takvim::BAYRAMLAR 2024–2030)
$eq('ig eksik yıl', [$r['eksikYillar'], $r['isGunu']], [[2031], 22.0]);
$eq('ig 15 temmuz 2016 yok', isset(Ig::tatiller(2016, [])['2016-07-15']), false);
// Geçersiz parametre metni boş dizi döner
$eq('ig bozuk json', Ig::bayramlar('{bozuk'), []);
// Hatalar
$eq('ig tarih sırası', $err(fn () => Ig::hesap($d('2026-02-01'), $d('2026-01-01'), false, true, true, $b)), 'Bitiş tarihi başlangıç tarihinden önce olamaz.');
$eq('ig 20 yıl', $err(fn () => Ig::hesap($d('2000-01-01'), $d('2030-01-01'), false, true, true, $b)), 'Tarih aralığı en fazla 20 yıl olabilir.');

// Doğrulanan bayram tarihleri (Diyanet Dinî Günler takvimi, kontrol 22.11.2026): arifeler 19.03.2026, 26.05.2026, 08.03.2027, 15.05.2027
$eq('ig diyanet arifeler', [isset(Ig::tatiller(2026, $b)['2026-03-19']), isset(Ig::tatiller(2026, $b)['2026-05-26']), isset(Ig::tatiller(2027, $b)['2027-03-08']), isset(Ig::tatiller(2027, $b)['2027-05-15'])], [true, true, true, true]);
// 15 Temmuz: 6752 sayılı Kanun (RG 29.10.2016) → ilk uygulama 2017
$eq('ig 15 temmuz 2017 var', isset(Ig::tatiller(2017, [])['2017-07-15']), true);

// JS kapalıyken sorgu okuma (Calculator::sorgu): geçersiz tarih varsayılana dönmez, JS ile aynı hata verilir.
$bugun = $d('2026-11-22');
$r = Ig::sorgu(['bas' => '2026-02-30', 'bit' => '2026-03-31'], $bugun, $b);
$eq('ig sorgu geçersiz bas', [$r['hata'], $r['sonuc'], $r['in']['bas']], ['Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.', null, '2026-02-30']);
$eq('ig sorgu geçersiz bit', Ig::sorgu(['bas' => '2026-03-01', 'bit' => 'abc'], $bugun, $b)['hata'], 'Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.');
$eq('ig sorgu bit eksik', Ig::sorgu(['bas' => '2026-03-01'], $bugun, $b)['hata'], 'Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.');
$eq('ig sorgu yıl aralık dışı', Ig::sorgu(['bas' => '1949-12-31', 'bit' => '2026-01-01'], $bugun, $b)['hata'], 'Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.');
// Geçerli sorgu: işaretsiz kutular kapalı sayılır
$r = Ig::sorgu(['bas' => '2026-05-01', 'bit' => '2026-05-31', 'tatil' => '1', 'arife' => '1'], $bugun, $b);
$eq('ig sorgu mayıs', [$r['hata'], $r['sonuc']['isGunu'], $r['girdi']], [null, 15.5, true]);
$eq('ig sorgu kutular kapalı', Ig::sorgu(['bas' => '2026-05-01', 'bit' => '2026-05-31'], $bugun, $b)['sonuc']['isGunu'], 21.0);
// Sorgu yoksa içinde bulunulan ay, tatil ve arife açık
$r = Ig::sorgu([], $bugun, $b);
$eq('ig sorgu varsayılan', [$r['in']['bas'], $r['in']['bit'], $r['in']['tatil'], $r['girdi'], $r['hata']], ['2026-11-01', '2026-11-30', true, false, null]);

// H1 (takvim analizi, 2026-12-05): iş günü araçları (isgunu, yillikizin, etebligat, mazeretizni) bayramları
// isgunu_dini_bayramlar ayarından okuyordu ve bu ayar yalnız 2026–2027'yi içeriyordu; 2024–2025 bayramları düşülmüyordu.
// Araçların gerçek okuma yolu (ayar + yedek) 2024–2030'u görmeli. Ramazan 2025: 30 Mart Pazar, 31 Mart–1 Nisan hafta içi.
$igArac = App\Tools\Etebligat\Calculator::bayramlar();
$eq('ig h1 araç yolu 2024–2030 yılları', array_values(array_intersect(range(2024, 2030), array_keys($igArac))), range(2024, 2030));
$eq('ig h1 mazeretizni = etebligat', App\Tools\Mazeretizni\Calculator::bayramlar(), $igArac);
$r = Ig::hesap($d('2025-03-31'), $d('2025-04-01'), false, true, true, $igArac);
$eq('ig h1 ramazan 2025 düşülür', [$r['isGunu'], $r['eksikYillar']], [0.0, []]);
$r = Ig::hesap($d('2024-06-17'), $d('2024-06-19'), false, true, true, $igArac); // Kurban 2024: 16–19 Haziran
$eq('ig h1 kurban 2024 düşülür', [$r['isGunu'], $r['eksikYillar']], [0.0, []]);
