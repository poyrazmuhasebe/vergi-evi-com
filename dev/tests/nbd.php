<?php
declare(strict_types=1);

/**
 * Net bugünkü değer / iç verim oranı testleri (dev/test-araclar.php yükler: $eq, $near, $err).
 *
 * Beklenen değerlerin kaynağı: Microsoft Excel NPV ve IRR işlev yardım sayfalarındaki örnekler
 * (support.microsoft.com → "NPV function" örnek 2: 1.922,06 / −3.749,47; "IRR function": %8,66, −%2,12, −%44,35).
 * Ayrıca hepsi bağımsız olarak Python'da kesirli (fractions.Fraction) aritmetikle ve 80 adımlı ikiye bölmeyle
 * yeniden hesaplandı (2026-12-01): NPV örnek 2 = 1922.0615549, kayıplı = −3749.4650870, IRR ex2 = 0.0963454180,
 * IRR (−70.000; 12.000; 15.000; 18.000; 21.000; 26.000) = 0.0866309480, 4 yıl = −0.0212448483, 2 yıl = −0.4435069413.
 */

use App\Tools\Nbd\Calculator as N;

// İçerikteki örnek = Excel NPV örnek 2: oran %8, yatırım 40.000, akışlar 8.000 / 9.200 / 10.000 / 12.000 / 14.500
$r = N::hesapla(40000, [8000, 9200, 10000, 12000, 14500], 8);
$near('nbd excel npv örnek 2', $r['nbd'], 1922.06);
$near('nbd excel npv örnek 2 (hassas)', $r['nbd'], 1922.0615549, 1e-6);
$near('nbd bugünkü değer ve KE', [$r['bdGelecek'], $r['ke']], [41922.0615549, 1.0480515389], 1e-6);
$near('nbd İVO %9,63', $r['ivo'], [9.634541799], 1e-6);
$eq('nbd İVO tek', [$r['ivoDurum'], $r['isaret'], $r['yorum']], ['tek', 1, 'pozitif']);
// Geri ödeme: 4 + 800/14.500; iskontolu: 4 + 7.946,3948/9.868,4564 = 4,8052317926 (Python kesirli hesap)
$near('nbd geri ödeme', [$r['geri'], $r['iGeri']], [4.0551724138, 4.8052317926], 1e-6);
$near('nbd tablo 4. yıl', [$r['rows'][4]['faktor'], $r['rows'][4]['bd'], $r['rows'][4]['kumBd'], $r['rows'][4]['kum']], [0.735030, 8820.36, -7946.39, -800], 0.005);
$eq('nbd tablo satır sayısı', count($r['rows']), 6);
// Excel NPV örnek 2, 6. yılda 9.000 kayıp
$r = N::hesapla(40000, [8000, 9200, 10000, 12000, 14500, -9000], 8);
$near('nbd excel npv kayıplı', $r['nbd'], -3749.47);
$eq('nbd kayıplı yorum + çoklu işaret', [$r['yorum'], $r['isaret'], $r['ivoDurum']], ['negatif', 2, 'coklu']);

// Excel IRR örnekleri
$near('nbd excel irr 5 yıl', N::hesapla(70000, [12000, 15000, 18000, 21000, 26000], 10)['ivo'], [8.663094804], 1e-6);
$near('nbd excel irr 4 yıl', N::hesapla(70000, [12000, 15000, 18000, 21000], 10)['ivo'], [-2.124484827], 1e-6);
$near('nbd excel irr 2 yıl', N::hesapla(70000, [12000, 15000], 10)['ivo'], [-44.35069413], 1e-6);
$eq('nbd 2 yıl geri ödenmiyor', [N::hesapla(70000, [12000, 15000], 10)['geri'], N::hesapla(70000, [12000, 15000], 10)['iGeri']], [null, null]);

// Çoklu İVO: −100, +230, −132 → (1+i) = 1,1 ve 1,2 kökleri (elle: 100x² − 230x + 132 = 0)
$r = N::hesapla(100, [230, -132], 15);
$near('nbd çoklu İVO %10 ve %20', $r['ivo'], [10, 20], 1e-7);
$eq('nbd çoklu İVO uyarı', [$r['ivoDurum'], $r['isaret']], ['coklu', 2]);
$near('nbd çoklu İVO NBD (%15)', $r['nbd'], -100 + 230 / 1.15 - 132 / 1.15 ** 2, 1e-9);

// Çözümsüz: −100, +300, −250 → 100x² − 300x + 250, diskriminant < 0, gerçek kök yok
$r = N::hesapla(100, [300, -250], 10);
$eq('nbd çözümsüz', [$r['ivoDurum'], $r['ivo']], ['yok', []]);
$eq('nbd çözümsüz mesaj', str_contains(N::IVO_MESAJ[$r['ivoDurum']], 'bulunamadı'), true);
// Tüm akışlar aynı işarette
$r = N::hesapla(0, [100, 200], 10);
$eq('nbd işaret yok', [$r['ivoDurum'], $r['ke'], $r['geri']], ['isaret', null, null]);
$near('nbd yatırımsız NBD', $r['nbd'], 100 / 1.1 + 200 / 1.21, 1e-9);

// Aylık dönem: yıllık %12 → aylık (1,12)^(1/12) − 1 = %0,94888; 10.000 yatırım, 12 × 900
// Python: NBD 162,3643906; aylık İVO 0,0120434568 (Excel RATE(12;900;−10000)), yıllık eşdeğer 0,1544893640
$r = N::hesapla(10000, array_fill(0, 12, 900.0), 12, 'ay');
$near('nbd aylık oran', $r['oranDonem'], 0.9488792935, 1e-8);
$near('nbd aylık NBD', $r['nbd'], 162.3643906, 1e-6);
$near('nbd aylık İVO', [$r['ivo'][0], $r['ivoYillik'][0]], [1.2043456781, 15.448936400], 1e-6);
$near('nbd aylık geri ödeme', $r['geri'], 11 + 100 / 900, 1e-9);

// Kenar: oran %0 → NBD = akışlar toplamı − yatırım; İVO tam 0 ızgara noktasında
$r = N::hesapla(1000, [500, 500], 0);
$near('nbd oran 0', [$r['nbd'], $r['ke'], $r['geri'], $r['iGeri']], [0, 1, 2, 2], 1e-9);
$eq('nbd oran 0 yorum', $r['yorum'], 'sifir');
$near('nbd İVO 0', $r['ivo'], [0], 1e-9);
// Dokunan kök (ızgarada işaret değişmez): −100, +200, −100 → (1+i) = 1 çift kök; Newton yedeği bulur
$r = N::hesapla(100, [200, -100], 5);
$eq('nbd çift kök bulundu', count($r['ivo']) === 1 && abs($r['ivo'][0]) < 1e-3, true);

// Liste ayrıştırma (Excel yapıştırma)
$eq('nbd ayrıştırma', N::akislar("1. yıl\t8.000\r\n\n2. yıl\t9.200,50\n(1.500)\n−250\n3.000 TL\n12500;"), [8000.0, 9200.5, -1500.0, -250.0, 3000.0, 12500.0]);
$eq('nbd satır hatası', $err(fn () => N::akislar("100\n\nabc")), '2' . sprintf(N::SATIR_HATA, 'abc'));
$eq('nbd 601 dönem', $err(fn () => N::akislar(str_repeat("1\n", 601))), N::AKIS_FAZLA_HATA);

// Hatalar
$eq('nbd yatırım boş', $err(fn () => N::hesapla(null, [1.0], 8)), N::YATIRIM_HATA);
$eq('nbd yatırım negatif', $err(fn () => N::hesapla(-5.0, [1.0], 8)), N::YATIRIM_HATA);
$eq('nbd akış yok', $err(fn () => N::hesapla(100, [], 8)), N::AKIS_YOK_HATA);
$eq('nbd oran sınır', $err(fn () => N::hesapla(100, [1.0], 1001)), N::ORAN_HATA);
$eq('nbd hepsi sıfır', $err(fn () => N::hesapla(0, [0.0, 0.0], 8)), N::SIFIR_HATA);
$eq('nbd tutar sınır', $err(fn () => N::hesapla(100, [2e13], 8)), N::AKIS_SINIR_HATA);

// Form (JS kapalı yol)
$eq('nbd form boş', [N::form([])['girdi'], N::form([])['sonuc']], [false, null]);
$r = N::form(['yatirim' => '40.000', 'akislar' => "8.000\n9.200\n10.000\n12.000\n14.500", 'oran' => '8', 'donem' => 'yil']);
$near('nbd form sonuç', [$r['hata'] === null ? 1 : 0, $r['sonuc']['nbd'] ?? 0], [1, 1922.06]);
$eq('nbd form dönem varsayılan', N::form(['yatirim' => '1', 'akislar' => '2', 'oran' => '5', 'donem' => 'x'])['in']['donem'], 'yil');
$eq('nbd form dizi girdi', N::form(['yatirim' => ['x'], 'akislar' => '2', 'oran' => '5'])['hata'], N::YATIRIM_HATA);
