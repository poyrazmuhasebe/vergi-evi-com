<?php
declare(strict_types=1);

/** Doğum / askerlik borçlanması testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err). */

use App\Tools\Borclanma\Calculator as Borc;

$bAlt = 33030 / 30;
$bUst = $bAlt * 9;
// İçerikteki örnek: 1 doğum × 720 gün, alt sınır, %32
$r = Borc::hesapla('dogum', 1, 720, $bAlt, 32, $bAlt, $bUst);
$eq('borclanma örnek', [$r['toplamGun'], $r['gunlukKazanc'], $r['gunlukPrim'], $r['toplam'], $r['aylikPrim']], [720, 1101.0, 352.32, 253670.4, 10569.6]);
$eq('borclanma 2 doğum', Borc::hesapla('dogum', 2, 720, $bAlt, 32, $bAlt, $bUst)['toplam'], 507340.8);
$eq('borclanma askerlik 180', Borc::hesapla('askerlik', 3, 180, $bAlt, 32, $bAlt, $bUst)['toplam'], 63417.6);
$r = Borc::hesapla('askerlik', 1, 180, $bUst, 32, $bAlt, $bUst);
$eq('borclanma üst sınır', [$r['toplam'], $r['azamiToplam'], $r['asgariToplam']], [570758.4, 570758.4, 63417.6]);
// Kenar: 3 doğum × 720 = 2160 gün; ara kazanç
$r = Borc::hesapla('dogum', 3, 720, 2500, 32, $bAlt, $bUst);
$eq('borclanma 3 doğum', [$r['toplamGun'], $r['toplam'], $r['yil']], [2160, 1728000.0, 6.0]);
$eq('borclanma kısmi gün', Borc::hesapla('dogum', 1, 1, $bAlt, 32, $bAlt, $bUst)['toplam'], 352.32);
// Hatalar
$eq('borclanma 721 gün', $err(fn () => Borc::hesapla('dogum', 1, 721, $bAlt, 32, $bAlt, $bUst)), 'Her doğum için borçlanılacak gün 1 ile 720 arasında olmalıdır.');
$eq('borclanma 4 doğum', $err(fn () => Borc::hesapla('dogum', 4, 100, $bAlt, 32, $bAlt, $bUst)), 'Doğum sayısı 1 ile 3 arasında olmalıdır.');
$eq('borclanma alt sınır altı', $err(fn () => Borc::hesapla('askerlik', 1, 100, 1000, 32, $bAlt, $bUst)), 'Günlük kazanç 1.101,00 TL ile 9.909,00 TL arasında olmalıdır.');
$eq('borclanma oran', $err(fn () => Borc::hesapla('askerlik', 1, 100, $bAlt, 0, $bAlt, $bUst)), 'Prim oranı 0 ile 100 arasında olmalıdır.');
// Askerlik %45 (5510 md. 41, 7566 s.K., 01.01.2026 sonrası başvuru) — içerikteki örnekler
$r = Borc::hesapla('askerlik', 1, 180, $bAlt, 45, $bAlt, $bUst);
$eq('borclanma askerlik %45', [$r['gunlukPrim'], $r['toplam'], $r['azamiToplam']], [495.45, 89181.0, 802629.0]);
// Form girdisi (JS kapalı GET): oran boşsa türün varsayılanı
$eq('borclanma form doğum varsayılan oran', Borc::formdan(['tur' => 'dogum', 'dogum' => '2', 'gun' => '720', 'ktip' => 'asgari', 'oran' => ''], 32, 45, $bAlt), ['tur' => 'dogum', 'dogum' => 2, 'gun' => 720, 'kazanc' => 1101.0, 'oran' => 32.0]);
$eq('borclanma form askerlik varsayılan oran', Borc::formdan(['tur' => 'askerlik', 'gun' => '180'], 32, 45, $bAlt)['oran'], 45.0);
$eq('borclanma form elle oran', Borc::formdan(['tur' => 'askerlik', 'gun' => '180', 'oran' => '32'], 32, 45, $bAlt)['oran'], 32.0);
$eq('borclanma form özel kazanç', Borc::formdan(['tur' => 'askerlik', 'gun' => '180', 'ktip' => 'ozel', 'kazanc' => '2.500,00'], 32, 45, $bAlt)['kazanc'], 2500.0);
// Form hataları: geçersiz değer sessizce varsayılana dönmez
$eq('borclanma form doğum sayısı', $err(fn () => Borc::formdan(['tur' => 'dogum', 'dogum' => '5', 'gun' => '720'], 32, 45, $bAlt)), 'Doğum sayısı 1 ile 3 arasında olmalıdır.');
$eq('borclanma form doğum harf', $err(fn () => Borc::formdan(['tur' => 'dogum', 'dogum' => 'x', 'gun' => '720'], 32, 45, $bAlt)), 'Doğum sayısı 1 ile 3 arasında olmalıdır.');
// Kip (2026-12-02): yurt dışı artık geçerli tür; geçersiz tür örneği 'xyz', mesaj tür listesine göre
$eq('borclanma form tür', $err(fn () => Borc::formdan(['tur' => 'xyz', 'gun' => '720'], 32, 45, $bAlt)), 'Borçlanma türünü listeden seçin.');
$eq('borclanma form ktip', $err(fn () => Borc::formdan(['tur' => 'dogum', 'gun' => '720', 'ktip' => 'x'], 32, 45, $bAlt)), 'Günlük kazanç seçeneğini belirtin (alt sınır veya kendim belirleyeyim).');
$eq('borclanma form gün', $err(fn () => Borc::formdan(['tur' => 'dogum', 'gun' => '7,5'], 32, 45, $bAlt)), 'Gün sayısını tam sayı olarak girin (ör. 720).');
$eq('borclanma form boş kazanç', $err(fn () => Borc::formdan(['tur' => 'dogum', 'gun' => '720', 'ktip' => 'ozel', 'kazanc' => ''], 32, 45, $bAlt)), '"Kendim belirleyeyim" seçiliyken günlük kazancı girin.');
$eq('borclanma form oran biçim', $err(fn () => Borc::formdan(['tur' => 'dogum', 'gun' => '720', 'oran' => '3a'], 32, 45, $bAlt)), 'Günlük kazanç ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 2.500,00).');

// --- Kip: yurt dışı borçlanması (3201 s.K. md. 4; %45, tebliğden 3 ay) ve 5510 md. 41 diğer türler
// Mevzuat dosyası docs/arastirma/yeni-araclar/kip-borclanma-yurtdisi.md §4 örnekleri (2026: alt 1.101,00, üst 9.909,00)
$r = Borc::hesapla('yurtdisi', 1, 720, $bAlt, 45, $bAlt, $bUst);
$eq('borclanma yurt dışı 720 alt', [$r['gunlukPrim'], $r['toplam'], $r['azamiToplam'], $r['odemeSuresiAy']], [495.45, 356724.0, 3210516.0, 3.0]);
$eq('borclanma yurt dışı 720 üst', Borc::hesapla('yurtdisi', 1, 720, $bUst, 45, $bAlt, $bUst)['toplam'], 3210516.0);
$r = Borc::hesapla('yurtdisi', 1, 1800, 2000, 45, $bAlt, $bUst);
$eq('borclanma yurt dışı 1800 gün 2.000', [$r['toplam'], $r['yil']], [1620000.0, 5.0]);
$r = Borc::hesapla('doktora', 1, 1440, $bAlt, 45, $bAlt, $bUst);
$eq('borclanma doktora 1440', [$r['toplam'], $r['odemeSuresiAy']], [713448.0, 1.0]);
$eq('borclanma avukatlık 360', Borc::hesapla('avukatlik', 1, 360, $bAlt, 45, $bAlt, $bUst)['toplam'], 178362.0);
$eq('borclanma avukatlık 361', $err(fn () => Borc::hesapla('avukatlik', 1, 361, $bAlt, 45, $bAlt, $bUst)), 'Avukatlık stajı borçlanmasında gün 1 ile 360 arasında olmalıdır.');
$eq('borclanma kısmi GSS %39', Borc::hesapla('kismi', 1, 100, $bAlt, 39, $bAlt, $bUst)['toplam'], 42939.0);
$eq('borclanma kısmi %45', Borc::hesapla('kismi', 1, 100, $bAlt, 45, $bAlt, $bUst)['toplam'], 49545.0);
$eq('borclanma doğum ödeme süresi 1 ay', Borc::hesapla('dogum', 1, 720, $bAlt, 32, $bAlt, $bUst)['odemeSuresiAy'], 1.0);
// Gün sınırları (kenar): 18.000 geçerli, 18.001 hata; doktora 2.520 / 2.521; diğer 0
$eq('borclanma yurt dışı 18.000', Borc::hesapla('yurtdisi', 1, 18000, $bAlt, 45, $bAlt, $bUst)['toplamGun'], 18000);
$eq('borclanma yurt dışı 18.001', $err(fn () => Borc::hesapla('yurtdisi', 1, 18001, $bAlt, 45, $bAlt, $bUst)), 'Yurt dışı borçlanmasında gün 1 ile 18.000 arasında olmalıdır.');
$eq('borclanma doktora 2.521', $err(fn () => Borc::hesapla('doktora', 1, 2521, $bAlt, 45, $bAlt, $bUst)), 'Doktora / tıpta uzmanlık borçlanmasında gün 1 ile 2.520 arasında olmalıdır.');
$eq('borclanma diğer 0 gün', $err(fn () => Borc::hesapla('diger', 1, 0, $bAlt, 45, $bAlt, $bUst)), 'Borçlanılacak gün 1 ile 18.000 arasında olmalıdır.');
$eq('borclanma kısmi 18.001', $err(fn () => Borc::hesapla('kismi', 1, 18001, $bAlt, 45, $bAlt, $bUst)), 'Kısmi süreli çalışma borçlanmasında gün 1 ile 18.000 arasında olmalıdır.');
$eq('borclanma geçersiz tür (hesapla)', $err(fn () => Borc::hesapla('xyz', 1, 100, $bAlt, 45, $bAlt, $bUst)), 'Borçlanma türünü listeden seçin.');
// Form: türe göre varsayılan oran (yurt dışı %45, kısmi + GSS %39, kısmi GSS'siz / doktora / diğer = md. 41 genel oranı)
$ek = ['yurtdisi' => 45.0, 'kismi_gss' => 39.0];
$eq('borclanma form varsayılan oranlar', [
    Borc::formdan(['tur' => 'yurtdisi', 'gun' => '720'], 32, 45, $bAlt, $ek)['oran'],
    Borc::formdan(['tur' => 'kismi', 'gun' => '100', 'gss' => '1'], 32, 45, $bAlt, $ek)['oran'],
    Borc::formdan(['tur' => 'kismi', 'gun' => '100'], 32, 45, $bAlt, $ek)['oran'],
    Borc::formdan(['tur' => 'doktora', 'gun' => '100', 'gss' => '1'], 32, 45, $bAlt, $ek)['oran'],
    Borc::formdan(['tur' => 'diger', 'gun' => '100'], 32, 44, $bAlt, $ek)['oran'],
    Borc::formdan(['tur' => 'yurtdisi', 'gun' => '720', 'oran' => '32'], 32, 45, $bAlt, $ek)['oran'],
], [45.0, 39.0, 45.0, 45.0, 44.0, 32.0]);
$eq('borclanma form tür boş', $err(fn () => Borc::formdan(['tur' => '', 'gun' => '720'], 32, 45, $bAlt)), 'Borçlanma türünü listeden seçin.');
