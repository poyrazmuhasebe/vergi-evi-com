<?php
declare(strict_types=1);

/** Adat hesaplama testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err, $d kullanılır). */

use App\Tools\Adat\Calculator as Ad;

// Bağımsız kontrol: net adat = Σ (borç − alacak) × (kapanış − hareket tarihi). Cetvelden (bakiye × gün) bağımsız yol.
$bagimsiz = static function (array $hareketler, int $kapanis): float {
    $t = 0.0;
    foreach ($hareketler as $h) {
        $t += ($h['borc'] - $h['alacak']) * ($kapanis - $h['gun']);
    }
    return $t;
};

// Vaka 1 — içerikteki örnek (365): kapanış 31.03.2026, %36. Gün 14/26/19/30 (2026 şubatı 28 gün).
$metin1 = "01.01.2026\t100.000,00\t\n15.01.2026\t\t40.000,00\n10.02.2026\t20.000\t\n01.03.2026\t\t100.000";
$h1 = Ad::oku($metin1)['hareketler'];
$k1 = Ad::gunNo('31.03.2026');
$r = Ad::hesap($h1, $k1, 36, 365, 20);
$eq('adat v1 gün', array_column($r['rows'], 'gun'), [14, 26, 19, 30]);
$near('adat v1 bakiye', array_column($r['rows'], 'bakiye'), [100000, 60000, 80000, -20000]);
$near('adat v1 adatlar', [$r['borcAdat'], $r['alacakAdat'], $r['netAdat']], [4480000, 600000, 3880000]);
$near('adat v1 bağımsız', $bagimsiz($h1, $k1), 3880000);
$near('adat v1 faiz', [$r['faiz'], $r['borcFaiz'], $r['alacakFaiz']], [3826.849315, 4418.630137, 591.780822], 0.000001);
$eq('adat v1 fatura', [$r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam'], $r['yon'], $r['toplamGun']], [3826.85, 765.37, 4592.22, 'borc', 89]);

// Vaka 2 — aynı hareketler, 360 esası: 3.880.000 × 36 / 36.000 = 3.880,00; KDV %20 = 776,00
$r = Ad::hesap($h1, $k1, 36, 360, 20);
$eq('adat v2 360', [$r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [3880.0, 776.0, 4656.0]);
$near('adat v2 faiz', $r['faiz'], 3880.0, 1e-9);

// Vaka 3 — 360, net alacak; başlık satırı, sırasız giriş, tek işaretli tutar sütunu, aynı gün iki hareket, KDV yok.
// Sıralı: 01.04 +10.000 (49 gün), 20.05 −50.000 (0 gün), 20.05 +5.000 (21 gün), 10.06 +25.000 (20 gün → 30.06)
$metin3 = "Tarih;Tutar\n20.05.2026;-50.000\n01.04.2026;10.000\n\n20.05.2026;5.000\n2026-06-10;25.000 TL";
$o3 = Ad::oku($metin3);
$k3 = Ad::gunNo('2026-06-30');
$r = Ad::hesap($o3['hareketler'], $k3, 48, 360, null);
$eq('adat v3 başlık', $o3['baslik'], true);
$eq('adat v3 satır no', array_column($o3['hareketler'], 'no'), [2, 3, 5, 6]);
$eq('adat v3 sıra/gün', [array_column($r['rows'], 'tarih'), array_column($r['rows'], 'gun')], [['01.04.2026', '20.05.2026', '20.05.2026', '10.06.2026'], [49, 0, 21, 20]]);
$near('adat v3 adatlar', [$r['borcAdat'], $r['alacakAdat'], $r['netAdat'], $bagimsiz($o3['hareketler'], $k3)], [490000, 935000, -445000, -445000]);
$near('adat v3 faiz', $r['faiz'], -593.333333, 0.000001);
$eq('adat v3 fatura', [$r['yon'], $r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam'], $r['fatura']['kdvOrani']], ['alacak', 593.33, 0.0, 593.33, null]);

// Vaka 4 — 365, artık yıl 2028, açıklama sütunlu Excel satırları: 29 + 121 + 184 gün
$metin4 = "01.02.2028\tDevir\t200.000\t\n01.03.2028\tTahsilat\t\t150.000\n30.06.2028\tFatura 15\t30.000,50\t";
$o4 = Ad::oku($metin4);
$k4 = Ad::gunNo('31.12.2028');
$r = Ad::hesap($o4['hareketler'], $k4, 50, 365, 10);
$eq('adat v4 gün', array_column($r['rows'], 'gun'), [29, 121, 184]);
$eq('adat v4 açıklama', array_column($r['rows'], 'aciklama'), ['Devir', 'Tahsilat', 'Fatura 15']);
$near('adat v4 adat', [$r['borcAdat'], $r['alacakAdat'], $bagimsiz($o4['hareketler'], $k4)], [26570092, 0, 26570092]);
$eq('adat v4 fatura', [$r['fatura']['matrah'], $r['fatura']['kdv'], $r['fatura']['toplam']], [36397.39, 3639.74, 40037.13]);

// Kenar: kapanış günündeki hareket 0 gün; bakiye sıfırlanırsa faiz yok
$r = Ad::hesap(Ad::oku("01.01.2026;1000\n31.01.2026;;1000")['hareketler'], Ad::gunNo('31.01.2026'), 30, 365, 20);
$near('adat kenar kapanış günü', [$r['borcAdat'], $r['rows'][1]['gun'], $r['sonBakiye']], [30000, 0, 0]);
$r = Ad::hesap(Ad::oku("01.01.2026;1000\n01.01.2026;-1000")['hareketler'], Ad::gunNo('31.01.2026'), 30, 365, 20);
$eq('adat kenar sıfır', [$r['yon'], $r['fatura']['toplam']], ['yok', 0.0]);
// Kenar: boşluk ayraçlı satır, saat ve TL eki
$h = Ad::oku("05.01.2026 00:00 1.500,25 TL")['hareketler'];
$eq('adat boşluk ayraç', [$h[0]['gun'] === Ad::gunNo('2026-01-05'), $h[0]['borc'], $h[0]['alacak']], [true, 1500.25, 0.0]);

// Boşluk ayraçlı satırda tutar yalnız son 1–2 parça; açıklamadaki sayı ve binlik boşluğu belirsizlik hatası (sessiz yanlış okuma yok)
$bel = static fn (int $no): string => "{$no}. satır: boşlukla ayrılmış satırda tutar belirsiz (açıklamadaki sayı ya da binlik boşluğu tutar sanılabilir); sütunları sekme (Excel) ya da noktalı virgülle ayırın, tutarda binlik ayracı olarak nokta kullanın.";
$eq('adat boşluk açıklamada sayı', $err(fn () => Ad::oku("05.01.2026 Fatura 15 1.000,00")), $bel(1));
$eq('adat boşluk binlik', $err(fn () => Ad::oku("01.01.2026 Devir 1.000\n05.01.2026 1 250,50")), $bel(2));
$eq('adat boşluk araya girmiş sayı', [$err(fn () => Ad::oku("05.01.2026 15 Nolu fatura 1000")), $err(fn () => Ad::oku("05.01.2026 1000 Fatura"))], [$bel(1), $bel(1)]);
$eq('adat boşluk üç sayı', $err(fn () => Ad::oku("05.01.2026 100 200 300")), $bel(1));
$h = Ad::oku("05.01.2026 Fatura 1.000,00\n06.01.2026 1.250,50 0\n07.01.2026 0 500\n08.01.2026 Tahsilat -250")['hareketler'];
$eq('adat boşluk geçerli', array_map(static fn (array $x): array => [$x['borc'], $x['alacak'], $x['aciklama']], $h),
    [[1000.0, 0.0, 'Fatura'], [1250.5, 0.0, ''], [0.0, 500.0, ''], [0.0, 250.0, 'Tahsilat']]);
// Sekme / noktalı virgül ayraçlı hücrede binlik boşluğu okunur (tutar() açıklaması)
$h = Ad::oku("05.01.2026\tFatura 15\t1 250,50\t\n06.01.2026;;1 250,50")['hareketler'];
$eq('adat hücre içi binlik boşluğu', array_map(static fn (array $x): array => [$x['borc'], $x['alacak'], $x['aciklama']], $h), [[1250.5, 0.0, 'Fatura 15'], [0.0, 1250.5, '']]);

// Hatalar
$eq('adat boş', $err(fn () => Ad::oku("\n  \n")), 'Hareket listesine en az bir satır girin (tarih ve tutar).');
$eq('adat tarih hatalı', $err(fn () => Ad::oku("01.01.2026;100\n30.02.2026;50")), '2. satır: tarih okunamadı; GG.AA.YYYY biçiminde yazın (ör. 15.01.2026).');
$eq('adat tutar hatalı', $err(fn () => Ad::oku("01.01.2026;12/5")), '1. satır: tutar okunamadı; rakam ve ondalık için virgül kullanın (ör. 1.250,50).');
$eq('adat üç tutar', $err(fn () => Ad::oku("01.01.2026;100;0;100")), '1. satır: tarihten sonra en çok iki tutar sütunu (borç, alacak) olabilir; bakiye ve belge no sütunlarını çıkarın.');
$eq('adat eksi iki sütun', $err(fn () => Ad::oku("01.01.2026;-100;5")), '1. satır: borç ve alacak sütunlarına eksi tutar yazmayın.');
$eq('adat tutar yok', $err(fn () => Ad::oku("01.01.2026;Açıklama;;")), '1. satır: tutar eksik ya da 0.');
$eq('adat kapanış sonrası', $err(fn () => Ad::hesap($h1, Ad::gunNo('2026-02-28'), 36, 365)), '4. satır: hareket tarihi kapanış tarihinden (28.02.2026) sonra; kapanış tarihini ileri alın ya da satırı çıkarın.');
$eq('adat esas', $err(fn () => Ad::hesap($h1, $k1, 36, 366)), 'Gün esasını 365 veya 360 seçin.');
$eq('adat kdv oranı', str_starts_with($err(fn () => Ad::hesap($h1, $k1, 36, 365, 7)), 'KDV oranı %'), true);
$eq('adat alan', [Ad::alan('3. satır: tutar eksik ya da 0.'), Ad::alan('4. satır: hareket tarihi kapanış tarihinden (x) sonra'), Ad::alan('Adat kapanış tarihini seçin.')], [['hareketler'], ['hareketler', 'kapanis'], ['kapanis']]);

// JS kapalıyken sorgu okuma
$bugun = $d('2026-12-01');
$q = ['hareketler' => $metin1, 'oran' => '36', 'kapanis' => '2026-03-31', 'esas' => '365', 'kdv' => '1', 'kdvoran' => '20'];
$s = Ad::sorgu($q, $bugun);
$eq('adat sorgu', [$s['hata'], $s['sonuc']['fatura']['toplam'], $s['dolu']], [null, 4592.22, true]);
$s = Ad::sorgu(['kdv' => null] + array_diff_key($q, ['kdv' => 1]), $bugun);
$eq('adat sorgu kdv kapalı', [$s['in']['kdv'], $s['sonuc']['fatura']['kdv'], $s['sonuc']['fatura']['toplam']], [false, 0.0, 3826.85]);
$eq('adat sorgu oran boş', Ad::sorgu(['oran' => ''] + $q, $bugun)['hata'], "Yıllık faiz oranını girin (0'dan büyük, en fazla %1.000).");
$eq('adat sorgu kapanış', [Ad::sorgu(['kapanis' => 'x'] + $q, $bugun)['hata'], Ad::sorgu(['kapanis' => 'x'] + $q, $bugun)['alan']], ['Adat kapanış tarihini seçin.', ['kapanis']]);
$s = Ad::sorgu([], $bugun);
$eq('adat sorgu ilk açılış', [$s['sonuc'], $s['hata'], $s['dolu'], $s['in']['kapanis'], $s['in']['kdv']], [null, null, false, '2026-12-01', true]);
