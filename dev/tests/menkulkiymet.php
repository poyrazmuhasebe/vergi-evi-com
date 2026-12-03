<?php
declare(strict_types=1);

/**
 * Menkul Kıymet Getirisi ve Stopaj (app/tools/menkulkiymet): mevzuat dosyasındaki çözülmüş örnekler
 * (docs/arastirma/yeni-araclar/menkul-kiymet-getiri-hesaplama.md §4), oran ön doldurma kuralı, kenar durumlar ve hatalar.
 */

use App\Tools\Menkulkiymet\Calculator as Mk;

$mkP = Mk::params();
$eq('menkulkiymet parametreleri (2026)', [$mkP['repo'], $mkP['dibs_indirimli'], $mkP['dibs_son'], $mkP['dibs'], $mkP['ozel_tahvil'], $mkP['finansman_bonosu'],
    end($mkP['fon']), $mkP['hisse_fon'], $mkP['serbest_hisse_fon'], $mkP['serbest_bas'], $mkP['hisse']],
    [15.0, 0.0, '2026-12-31', 10.0, 10.0, 15.0, ['2025-07-09', 17.5], 0.0, 17.5, '2026-03-27', 0.0]);
$mkS = static fn (array $q): array => Mk::sorgu($q, $mkP);

// Örnek 1: repo 1.000.000, %38, 32 gün, 365 — oran boş → %15 ön dolu
$s = $mkS(['tur' => 'repo', 'anapara' => '1.000.000', 'faiz' => '38', 'gun' => '32', 'esas' => '365']);
$near('menkul örnek 1', [$s['sonuc']['getiri'], $s['sonuc']['stopaj'], $s['sonuc']['net_getiri']], [33315.07, 4997.26, 28317.81]);
$eq('menkul örnek 1 oran ön dolu', [$s['in']['oran'], $s['in']['oran_onceki']], ['15', '15']);
// Örnek 2: Hazine bonosu iktisap 15.09.2026 → %0
$s = $mkS(['tur' => 'dibs', 'iktisap' => '2026-09-15', 'alis' => '900.000', 'satis' => '1.000.000']);
$near('menkul örnek 2', [$s['sonuc']['getiri'], $s['sonuc']['stopaj']], [100000, 0]);
$eq('menkul örnek 2 DİBS uyarısı', str_contains($s['notlar'][0], '22.12.2021 ile 31.12.2026 arasında iktisap edilenlere'), true);
// Örnek 3: iktisap 05.01.2027 → %10
$s = $mkS(['tur' => 'dibs', 'iktisap' => '2027-01-05', 'alis' => '900.000', 'satis' => '1.000.000']);
$near('menkul örnek 3', [$s['varsayilan'], $s['sonuc']['stopaj']], [10, 10000]);
// Denetim M2: 22.12.2021 öncesi iktisap edilen DİBS → %10 (4936 s. CK); sınır günü %0
$s = $mkS(['tur' => 'dibs', 'iktisap' => '2021-12-21', 'alis' => '900.000', 'satis' => '1.000.000']);
$near('menkul DİBS 21.12.2021 (M2)', [$s['varsayilan'], $s['sonuc']['stopaj']], [10, 10000]);
$near('menkul DİBS 22.12.2021', $mkS(['tur' => 'dibs', 'iktisap' => '2021-12-22', 'alis' => '900.000', 'satis' => '1.000.000'])['sonuc']['stopaj'], 0);
// Denetim m1: finansman bonosu 24.05.2020 öncesi %10, sonrası %15
$eq('menkul finansman bonosu tarihçesi (m1)', [Mk::varsayilanOran('finansman_bonosu', '2020-05-23', $mkP), Mk::varsayilanOran('finansman_bonosu', '2020-05-24', $mkP)], [10.0, 15.0]);
// Örnek 4: para piyasası fonu, iktisap 10.10.2025 → %17,5
$s = $mkS(['tur' => 'fon', 'iktisap' => '2025-10-10', 'alis' => '200.000', 'satis' => '220.000']);
$near('menkul örnek 4', [$s['sonuc']['getiri'], $s['sonuc']['stopaj'], $s['sonuc']['net_getiri']], [20000, 3500, 16500]);
$eq('menkul örnek 4 oran metni', $s['in']['oran'], '17,5');
// Örnek 5: iktisap 15.03.2025 → %15
$near('menkul örnek 5', $mkS(['tur' => 'fon', 'iktisap' => '2025-03-15', 'alis' => '200.000', 'satis' => '220.000'])['sonuc']['stopaj'], 3000);
// Örnek 6: hisse yoğun fon kazanç 50.000 → 0
$near('menkul örnek 6', $mkS(['tur' => 'hisse_fon', 'alis' => '100.000', 'satis' => '150.000'])['sonuc']['stopaj'], 0);
// Örnek 7: TEFAS dışı serbest hisse yoğun fon, iktisap 01.04.2026 → %17,5; 01.03.2026 → %0
$near('menkul örnek 7', $mkS(['tur' => 'serbest_hisse_fon', 'iktisap' => '2026-04-01', 'alis' => '100.000', 'satis' => '150.000'])['sonuc']['stopaj'], 8750);
$near('menkul örnek 7 öncesi', $mkS(['tur' => 'serbest_hisse_fon', 'iktisap' => '2026-03-01', 'alis' => '100.000', 'satis' => '150.000'])['sonuc']['stopaj'], 0);
// Örnek 8: eurobond → stopaj yok, beyan notu
$s = $mkS(['tur' => 'eurobond', 'alis' => '1.000.000', 'satis' => '1.504.000']);
$eq('menkul örnek 8 eurobond', [$s['sonuc']['stopaj'], str_contains(implode(' ', $s['notlar']), 'Türkiye\'de stopaj yapılmaz')], [0.0, true]);
// Fon tarihçesi: 2023 → %0 (hariç liste notu), 2024-06 → %7,5, 2024-12 → %10, 2019 → %10
$eq('menkul fon tarihçesi', array_map(static fn ($t) => Mk::varsayilanOran('fon', $t, $mkP), ['2019-05-01', '2023-01-01', '2024-06-01', '2024-12-01', '2025-07-08', '2025-07-09']),
    [10.0, 0.0, 7.5, 10.0, 15.0, 17.5]);
$eq('menkul 2023 fon notu', str_contains(implode(' ', $mkS(['tur' => 'fon', 'iktisap' => '2023-01-01', 'alis' => '1', 'satis' => '2'])['notlar']), 'değişken, karma'), true);
// Kullanıcı oranı: önceki ön doldurulmuş değerden farklıysa korunur ve not verilir; aynıysa tür değişince yeniden ön doldurulur
$s = $mkS(['tur' => 'fon', 'iktisap' => '2025-10-10', 'alis' => '200.000', 'satis' => '220.000', 'oran' => '10', 'oran_onceki' => '17,5']);
$eq('menkul kullanıcı oranı', [$s['sonuc']['stopaj'], $s['in']['oran'], str_contains(implode(' ', $s['notlar']), 'önerilen orandan (%17,5) farklı')], [2000.0, '10', true]);
$s = $mkS(['tur' => 'repo', 'anapara' => '100.000', 'faiz' => '36', 'gun' => '30', 'esas' => '360', 'oran' => '17,5', 'oran_onceki' => '17,5']);
$near('menkul tür değişince yeniden ön doldurma', [$s['f']['oran'], $s['sonuc']['getiri'], $s['sonuc']['stopaj'], $s['sonuc']['yillik_net_oran']], [15, 3000, 450, 30.6]);
// Zarar
$s = $mkS(['tur' => 'ozel_tahvil', 'alis' => '100.000', 'satis' => '95.000']);
$eq('menkul zarar', [$s['sonuc']['stopaj'], $s['sonuc']['net_getiri'], str_contains(implode(' ', $s['notlar']), 'zarar var')], [0.0, -5000.0, true]);
// Hatalar
$eq('menkul hata: gün', $mkS(['tur' => 'repo', 'anapara' => '1', 'faiz' => '1', 'gun' => '1,5'])['hata'], 'Gün sayısı 1 ile 3650 arasında tam sayı olmalı.');
$eq('menkul hata: faiz', $mkS(['tur' => 'repo', 'anapara' => '1', 'faiz' => '', 'gun' => '1'])['hataAlan'], 'faiz');
$eq('menkul hata: esas', $mkS(['tur' => 'repo', 'anapara' => '1', 'faiz' => '1', 'gun' => '1', 'esas' => '300'])['hataAlan'], 'esas');
$eq('menkul hata: satış', $mkS(['tur' => 'fon', 'alis' => '1', 'satis' => 'x'])['hata'], 'Satış ya da itfa bedelini girin (0 veya daha büyük).');
$eq('menkul hata: oran', $mkS(['tur' => 'fon', 'alis' => '1', 'satis' => '2', 'oran' => '120'])['hataAlan'], 'oran');
$eq('menkul gönderilmiş boş alış', $mkS(['tur' => 'fon', 'alis' => ''])['hata'], 'Alış bedelini girin (0\'dan büyük).');
$eq('menkul girdisiz açılış', [$mkS([])['sonuc'], $mkS([])['hata'], $mkS([])['in']['oran']], [null, null, '15']);
