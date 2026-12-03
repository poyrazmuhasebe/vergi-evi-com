<?php
declare(strict_types=1);

/** Vergi borcu tecil faizi (6183 md. 48) testleri. dev/test-araclar.php içinden yüklenir: $eq, $err, $d kullanılır. */

use App\Tools\Vergitecil\Plan as Vt;

// İçerikteki örnek: 120.000 TL, 12 taksit, %39, talep 30.06.2026, ilk taksit 31.07.2026; talep ve ödeme günü dahil (varsayılan)
$vt = Vt::hesapla(120000, 12, 39, $d('2026-06-30'), $d('2026-07-31'));
$eq('vt 1. ve 2. satır', [$vt['rows'][0]['gun'], $vt['rows'][0]['faiz'], $vt['rows'][0]['toplam'], $vt['rows'][1]['gun'], $vt['rows'][1]['faiz']], [32, 346.67, 10346.67, 63, 682.5]);
$eq('vt son satır', [$vt['rows'][11]['tarih'], $vt['rows'][11]['gun'], $vt['rows'][11]['faiz'], $vt['rows'][11]['toplam']], ['30.06.2027', 366, 3965.0, 13965.0]);
$eq('vt toplamlar', [(float) $vt['anaTaksit'], $vt['toplamFaiz'], $vt['toplamOdeme'], $vt['ortalama']], [10000.0, 25924.17, 145924.17, 12160.35]);
$eq('vt teminat yok (sınır altı)', [$vt['teminat'], $vt['teminatAsan']], [0.0, 0.0]);
// Kullanıcı seçeneği: başlangıç günü hariç → 1. taksit 31 gün
$eq('vt gün hariç', Vt::hesapla(120000, 12, 39, $d('2026-06-30'), $d('2026-07-31'), false)['rows'][0]['gun'], 31);
// Tek taksit, talep günü ödeme: dahilde 1 gün; hariçte 0 gün, faiz 0
$vt = Vt::hesapla(36000, 1, 10, $d('2026-03-10'), $d('2026-03-10'));
$eq('vt aynı gün dahil', [$vt['rows'][0]['gun'], $vt['toplamFaiz']], [1, 10.0]);
$vt = Vt::hesapla(5000, 1, 39, $d('2026-03-10'), $d('2026-03-10'), false);
$eq('vt aynı gün hariç', [$vt['toplamFaiz'], $vt['toplamOdeme']], [0.0, 5000.0]);

// Tahsilat Genel Tebliği (Seri: A Sıra No: 1) Örnek 2 — vadeden sonra başvuru (vade 26.02.2007), talep 05.04.2007, %24.
// Plan aylık aynı gün olduğundan tebliğdeki her ödeme günü tek taksitlik planla birebir sınanır.
$vtTeb = static fn (float $ana, string $odeme, ?string $vade = null) => Vt::hesapla($ana, 1, 24, $d('2007-04-05'), $d($odeme), true, 72, 1e7, 50, $vade ? $d($vade) : null)['rows'][0];
$eq('vt tebliğ ö2 gün', array_map(static fn ($o) => $vtTeb(222, $o, '2007-02-26')['gun'], ['2007-04-24', '2007-05-24', '2007-06-25', '2007-07-24', '2007-08-24']), [20, 50, 82, 111, 142]);
$eq('vt tebliğ ö2 faiz', [$vtTeb(226.08, '2007-04-24')['faiz'], $vtTeb(222, '2007-05-24')['faiz'], $vtTeb(222, '2007-06-25')['faiz'], $vtTeb(222, '2007-07-24')['faiz'], $vtTeb(222, '2007-08-24')['faiz']], [3.01, 7.4, 12.14, 16.43, 21.02]);
// Aylık planla: ilk taksit 24.04.2007 → 20 gün, ikinci 24.05.2007 → 50 gün (vade boş = vadesi geçmiş)
$vt = Vt::hesapla(1110, 5, 24, $d('2007-04-05'), $d('2007-04-24'));
$eq('vt tebliğ ö2 aylık plan', [$vt['rows'][0]['gun'], $vt['rows'][1]['tarih'], $vt['rows'][1]['gun'], $vt['rows'][1]['faiz']], [20, '24.05.2007', 50, 7.4]);
// Örnek 1 — vade 30.04.2007, talep 26.04.2007 (vadeden önce): faiz 01.05.2007'den, ödeme günü dahil; taksit 2.000, %24
$vtTeb1 = static fn (string $odeme) => Vt::hesapla(2000, 1, 24, $d('2007-04-26'), $d($odeme), true, 72, 1e7, 50, $d('2007-04-30'))['rows'][0];
$vtO1 = ['2007-05-30', '2007-06-28', '2007-07-31', '2007-08-27', '2007-09-28'];
$eq('vt tebliğ ö1 gün', array_map(static fn ($o) => $vtTeb1($o)['gun'], $vtO1), [30, 59, 92, 119, 151]);
$eq('vt tebliğ ö1 faiz', array_map(static fn ($o) => $vtTeb1($o)['faiz'], $vtO1), [40.0, 78.67, 122.67, 158.67, 201.33]);
$vt = Vt::hesapla(10000, 5, 24, $d('2007-04-26'), $d('2007-05-30'), true, 72, 1e7, 50, $d('2007-04-30'));
$eq('vt tebliğ ö1 aylık plan 1. taksit', [$vt['rows'][0]['gun'], $vt['rows'][0]['faiz'], $vt['rows'][0]['toplam']], [30, 40.0, 2040.0]);
// Vade alanı: boş / başvuru vadeden önce / vade gününde / vadeden sonra
$vtV1 = static fn (?string $vade, bool $dahil = true) => Vt::hesapla(2000, 1, 24, $d('2007-04-26'), $d('2007-05-30'), $dahil, 72, 1e7, 50, $vade ? $d($vade) : null)['rows'][0]['gun'];
$eq('vt vade boş', $vtV1(null), 35);
$eq('vt vade sonra (başvuru önce)', $vtV1('2007-04-30'), 30);
$eq('vt vade günü başvuru', $vtV1('2007-04-26'), 34);
$eq('vt vade önce (vadesi geçmiş)', $vtV1('2007-04-20'), 35);
$eq('vt vade hariç seçeneği', $vtV1('2007-04-30', false), 29);
$eq('vt vade ilk taksit vadede', $err(fn () => Vt::hesapla(2000, 1, 24, $d('2007-04-26'), $d('2007-04-30'), true, 72, 1e7, 50, $d('2007-04-30'))), Vt::HATA_VADE);
$eq('vt vade ilk taksit ertesi gün', Vt::hesapla(2000, 1, 24, $d('2007-04-26'), $d('2007-05-01'), true, 72, 1e7, 50, $d('2007-04-30'))['rows'][0]['gun'], 1);
$eq('vt ilk taksit başvurudan önce', $err(fn () => Vt::hesapla(2000, 1, 24, $d('2007-04-26'), $d('2007-04-25'))), Vt::HATA_ILK);
// 72 taksit sınırı (7582 sayılı Kanunla 6183 md. 48: 36 → 72 ay)
$eq('vt 72 taksit', count(Vt::hesapla(72000, 72, 39, $d('2026-01-01'), $d('2026-01-31'))['rows']), 72);
$eq('vt 73 taksit', $err(fn () => Vt::hesapla(1000, 73, 39, $d('2026-01-01'), $d('2026-02-01'))), 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
$eq('vt geçersiz sayı', $err(fn () => Vt::hesapla(NAN, 12, 39, $d('2026-01-01'), $d('2026-02-01'))), 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).');

// Teminat: 10 milyon TL sınırı (11414 sayılı CK), aşan kısmın yarısı
$vt = Vt::hesapla(12000000, 12, 39, $d('2026-06-30'), $d('2026-07-31'));
$eq('vt teminat', [$vt['teminatAsan'], $vt['teminat']], [2000000.0, 1000000.0]);
$eq('vt teminat sınırda', Vt::hesapla(10000000, 12, 39, $d('2026-06-30'), $d('2026-07-31'))['teminat'], 0.0);

// JS kapalıyken sorgu okuma (Plan::sorgu): geçersiz girdi varsayılana dönmez, JS ile aynı hata
$vtO = Vt::oranlar([['0000-01-01', '39'], ['2026-11-27', '29']]);
$vtP = ['oran' => 29.0, 'oranlar' => $vtO, 'azami' => 72, 'sinir' => 10000000.0, 'teminatOrani' => 50.0];
$vtT = $d('2026-11-22');
$vtQ = static fn (array $q) => Vt::sorgu($q + ['borc' => '1000', 'taksit' => '12', 'oran' => '39', 'basvuru' => '2026-06-30', 'ilk' => '2026-07-31', 'vade' => null, 'dahil' => null], $vtT, $vtP);
$eq('vt sorgu geçerli', $vtQ([])['plan']['toplamOdeme'] ?? null, Vt::hesapla(1000, 12, 39, $d('2026-06-30'), $d('2026-07-31'))['toplamOdeme']);
// dahil: gönderilmemiş → dahil (tebliğ); "0" (gizli alan, kutu boş) → hariç; kutu işaretliyse PHP son değer "1"i alır
$eq('vt sorgu dahil varsayılan', [$vtQ([])['in']['dahil'], $vtQ([])['plan']['rows'][0]['gun']], [true, 32]);
$eq('vt sorgu dahil=0', [$vtQ(['dahil' => '0'])['in']['dahil'], $vtQ(['dahil' => '0'])['plan']['rows'][0]['gun']], [false, 31]);
$eq('vt sorgu dahil=1', $vtQ(['dahil' => '1'])['plan']['rows'][0]['gun'], 32);
$eq('vt sorgu vade boş', $vtQ(['vade' => ''])['plan']['rows'][0]['gun'], 32);
$eq('vt sorgu vade sonra', $vtQ(['vade' => '2026-07-10'])['plan']['rows'][0]['gun'], 21);
$eq('vt sorgu vade önce', $vtQ(['vade' => '2026-06-01'])['plan']['rows'][0]['gun'], 32);
$eq('vt sorgu vade geçersiz', [$vtQ(['vade' => '2026-02-30'])['plan'], $vtQ(['vade' => '2026-02-30'])['hata']], [null, Vt::HATA_VADE_TARIH]);
$eq('vt sorgu vade ilk taksitten sonra', $vtQ(['vade' => '2026-08-15'])['hata'], Vt::HATA_VADE);
$eq('vt sorgu taksit=0', [$vtQ(['taksit' => '0'])['plan'], $vtQ(['taksit' => '0'])['hata']], [null, 'Taksit sayısı 1 ile 72 arasında olmalıdır.']);
$eq('vt sorgu taksit boş', $vtQ(['taksit' => ''])['hata'], 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
$eq('vt sorgu taksit harf', $vtQ(['taksit' => '12a'])['hata'], 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
$eq('vt sorgu taksit 73', $vtQ(['taksit' => '73'])['hata'], 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
$eq('vt sorgu geçersiz tarih', [$vtQ(['basvuru' => '2026-02-30'])['plan'], $vtQ(['basvuru' => '2026-02-30'])['hata']], [null, 'Tarihleri seçin.']);
$eq('vt sorgu bozuk ilk', $vtQ(['ilk' => 'bad'])['hata'], 'Tarihleri seçin.');
$eq('vt sorgu boş tarih', $vtQ(['ilk' => ''])['hata'], 'Tarihleri seçin.');
// Oran boş = oran zaman çizelgesi (30.06.2026 başvurusu: 26.11.2026'ya kadar %39, sonra %29)
$eq('vt sorgu oran boş = tarihçe', [$vtQ(['oran' => ''])['hata'], $vtQ(['oran' => ''])['plan']['toplamFaiz'] ?? null], [null, Vt::hesapla(1000, 12, $vtO, $d('2026-06-30'), $d('2026-07-31'))['toplamFaiz']]);
$eq('vt sorgu oran harf', $vtQ(['oran' => 'abc'])['hata'], 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).');
$eq('vt sorgu tablo yok', Vt::sorgu(['borc' => '1000', 'oran' => ''], $vtT, ['oranlar' => []] + $vtP)['hata'], Vt::HATA_ORAN_TABLO);
$eq('vt sorgu borç sıfır', $vtQ(['borc' => '0'])['hata'], 'Borç tutarını girin (0\'dan büyük olmalı).');
// İlk açılış: parametre yoksa varsayılanlar (taksit 12, genel oran, bugün / gelecek ay sonu), hesap yok
$vtS = Vt::sorgu([], $vtT, $vtP);
$eq('vt sorgu ilk açılış', [$vtS['in']['taksit'], $vtS['in']['oran'], $vtS['in']['basvuru'], $vtS['in']['ilk'], $vtS['in']['vade'], $vtS['in']['dahil'], $vtS['plan'], $vtS['hata']], ['12', '', '2026-11-22', '2026-12-31', '', true, null, null]);

// Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026): yıllık %39 → %29; önceki başvuruda 26.11'e kadar %39, sonra %29
$eq('vt oranlar doğrulama', [Vt::oranlar([['2026-11-27', 29], ['0000-01-01', 39]]), Vt::oranlar([['bad', 29]]), Vt::oranlar([['2026-11-27', 'x']])], [[['0000-01-01', 39.0], ['2026-11-27', 29.0]], [], []]);
$eq('vt oranGun sınır', [Vt::oranGun($vtO, $d('2026-11-26'), $d('2026-11-26')), Vt::oranGun($vtO, $d('2026-11-27'), $d('2026-11-27')), Vt::oranGun($vtO, $d('2026-11-26'), $d('2026-11-27')), Vt::oranGun($vtO, $d('2026-11-28'), $d('2026-11-27'))], [39.0, 29.0, 68.0, 0.0]);
// İçerik örneği: 01.12.2026 başvuru, 120.000 TL, 12 taksit, ilk 31.12.2026 → tümüyle %29
$vt = Vt::hesapla(120000, 12, $vtO, $d('2026-12-01'), $d('2026-12-31'));
$eq('vt %29 örnek', [$vt['rows'][0]['gun'], $vt['rows'][0]['faiz'], $vt['rows'][1]['faiz'], $vt['rows'][11]['tarih'], $vt['rows'][11]['gun'], $vt['rows'][11]['faiz'], $vt['toplamFaiz'], $vt['toplamOdeme'], $vt['ortalama']],
    [31, 249.72, 499.44, '30.11.2027', 365, 2940.28, 19091.66, 139091.66, 11590.97]);
$eq('vt %29 örnek = sabit 29', $vt['toplamFaiz'], Vt::hesapla(120000, 12, 29, $d('2026-12-01'), $d('2026-12-31'))['toplamFaiz']);
// Geçiş: 20.11.2026 başvuru, tek taksit 31.12.2026: 7 gün %39 + 35 gün %29 → 12.000 × 1.288 / 36.000 = 429,33 (sabit %39: 546,00)
$vt = Vt::hesapla(12000, 1, $vtO, $d('2026-11-20'), $d('2026-12-31'));
$eq('vt geçiş örnek', [$vt['rows'][0]['gun'], $vt['rows'][0]['faiz'], Vt::hesapla(12000, 1, 39, $d('2026-11-20'), $d('2026-12-31'))['rows'][0]['faiz']], [42, 429.33, 546.0]);
// Sınır günü: 26.11 başvuru ve ödeme → 1 gün %39; 27.11 ödeme → 1 gün %39 + 1 gün %29; 27.11 başvuru → yalnız %29
$eq('vt sınır 26.11', Vt::hesapla(36000, 1, $vtO, $d('2026-11-26'), $d('2026-11-26'))['rows'][0]['faiz'], 39.0);
$eq('vt sınır 26→27.11', Vt::hesapla(36000, 1, $vtO, $d('2026-11-26'), $d('2026-11-27'))['rows'][0]['faiz'], 68.0);
$eq('vt sınır 27.11', Vt::hesapla(36000, 1, $vtO, $d('2026-11-27'), $d('2026-11-27'))['rows'][0]['faiz'], 29.0);
// Başlangıç günü hariç: 26.11 başvuru, 27.11 ödeme → yalnız 27.11 (%29)
$eq('vt sınır hariç', Vt::hesapla(36000, 1, $vtO, $d('2026-11-26'), $d('2026-11-27'), false)['rows'][0]['faiz'], 29.0);
// Değişiklikten önce tecil edilmiş plan (A/11): 30.06.2026 başvuru; 5. taksit (30.11.2026) 150 gün %39 + 4 gün %29
$vt = Vt::hesapla(120000, 12, $vtO, $d('2026-06-30'), $d('2026-07-31'));
$eq('vt eski plan sonraki taksit', [$vt['rows'][3]['faiz'], $vt['rows'][4]['faiz']], [round(10000 * 39 * 124 / 36000, 2), round(10000 * (150 * 39 + 4 * 29) / 36000, 2)]);
// Tecil kararı 27.11.2026'dan önce (A/11-a ikinci tire): taksit vadesine göre — denetim örneği 120.000/3, başvuru 20.11.2026,
// taksitler 31.12.2026, 31.01.2027, 28.02.2027 → 1.353,33 + 2.352,22 + 3.254,44 = 6.959,99 (gün bölüşümü: 7.193,33)
$vt = Vt::hesapla(120000, 3, $vtO, $d('2026-11-20'), $d('2026-12-31'), true, 72, 1e7, 50, null, true);
$eq('vt A/11-a karar önce', [array_column($vt['rows'], 'faiz'), $vt['toplamFaiz']], [[1353.33, 2352.22, 3254.44], 6959.99]);
$eq('vt A/11-a yeni başvuru (gün bölüşümü)', Vt::hesapla(120000, 3, $vtO, $d('2026-11-20'), $d('2026-12-31'))['toplamFaiz'], 7193.33);
// Karar önce: 26.11'e kadar vadeli taksit tümüyle %39, 27.11 vadeli tümüyle %29 (sınır günü)
$vt = Vt::hesapla(72000, 2, $vtO, $d('2026-10-27'), $d('2026-10-27'), true, 72, 1e7, 50, null, true);
$eq('vt A/11-a vade < 27.11', [$vt['rows'][0]['faiz'], $vt['rows'][1]['tarih'], $vt['rows'][1]['faiz']], [round(36000 * 39 * 1 / 36000, 2), '27.11.2026', round(36000 * 29 * 32 / 36000, 2)]);
$vt = Vt::hesapla(36000, 1, $vtO, $d('2026-11-01'), $d('2026-11-26'), true, 72, 1e7, 50, null, true);
$eq('vt A/11-a vade 26.11', $vt['rows'][0]['faiz'], 26.0 * 39);
// Sabit oran girilirse seçenek etkisiz
$eq('vt A/11-a sabit oran', Vt::hesapla(120000, 3, 39, $d('2026-11-20'), $d('2026-12-31'), true, 72, 1e7, 50, null, true)['toplamFaiz'], Vt::hesapla(120000, 3, 39, $d('2026-11-20'), $d('2026-12-31'))['toplamFaiz']);
// JS kapalı: karar=1
$vtK = static fn (array $q) => Vt::sorgu($q + ['borc' => '120000', 'taksit' => '3', 'oran' => '', 'basvuru' => '2026-11-20', 'ilk' => '2026-12-31'], $vtT, $vtP);
$eq('vt sorgu karar', [$vtK([])['in']['karar'], $vtK([])['plan']['toplamFaiz'], $vtK(['karar' => '1'])['in']['karar'], $vtK(['karar' => '1'])['plan']['toplamFaiz'], $vtK(['karar' => '0'])['plan']['toplamFaiz']], [false, 7193.33, true, 6959.99, 7193.33]);
// Ortak parametre: temel 39, dönemli 29 (27.11.2026) → zaman çizelgesi
$eq('vt Tax::timeline', App\Core\Tax::timeline('vergi_tecil_faizi', '29'), [['0000-01-01', '39'], ['2026-11-27', '29']]);
$eq('vt Tax tarihli', [App\Core\Tax::getAt('vergi_tecil_faizi', $d('2026-11-26')), App\Core\Tax::getAt('vergi_tecil_faizi', $d('2026-11-27')), App\Core\Tax::getAt('sgk_tecil_faizi', $d('2026-12-01')), App\Core\Tax::getAt('sgk_tecil_faizi', $d('2026-11-26'))], ['39', '29', '29', '39']); // SGK: 0062 (5510 md. 88)
// Görünüm: JS hata verdiğinde eski sonuç temizlenir
$vtV = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/vergitecil/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/vergitecil.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('vt görünüm fail temizler', str_contains($vtV, 'const fail = (m) => { reset();'), true);
// Görünüm: dahil için gizli 0 alanı onay kutusundan önce; JS başlangıç gününü Plan::baslangic ile aynı kurala göre seçer
$eq('vt görünüm dahil gizli alan', strpos($vtV, '<input type="hidden" name="dahil" value="0">') < strpos($vtV, '<input type="checkbox" name="dahil" value="1"'), true);
$eq('vt görünüm oran çizelgesi JS', str_contains($vtV, 'data-oranlar=') && str_contains($vtV, 'oranGun(new Date(start.getTime() + (dahil ? 0 : 86400000)), t)'), true);
$eq('vt görünüm vade kuralı', str_contains($vtV, 'start = vade && bas <= vade ? new Date(vade.getTime() + 86400000) : bas') && str_contains($vtV, 'Math.round((t - start) / 86400000) + dahil'), true);
$eq('vt görünüm karar kutusu + JS', str_contains($vtV, 'name="karar" value="1"') && str_contains($vtV, "const og = karar ? oranAt(t) * gun"), true);
