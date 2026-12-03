<?php
declare(strict_types=1);

/**
 * Yeniden Değerleme Hesaplama (app/tools/yenidendegerleme): 537 Sıra No. VUK GT 1. örnek (ayrılmamış amortisman
 * ayrılmış sayılır, yeni yıllık amortisman) ve 3. örnek (geçici dönemlerde yıl başı değerine uygulama, fark kaydı,
 * kıst dönem amortismanı), hariç kıymet hataları, oran tablosu ve form doğrulaması.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near, $err kullanılabilir.
 */

use App\Tools\Yenidendegerleme\Calculator as Yd;

$ydK = static fn (array $x): array => $x + ['satir' => 1, 'ad' => '', 'tur' => 'amortismana', 'brut' => 0.0, 'birikmis' => 0.0, 'amortOran' => null, 'girisYili' => null];
$ydT = static fn (array $r, array $k): array => array_map(static fn ($x) => $r['toplam'][$x], $k);
$ydOr = Yd::oranlar();

// Oran tablosu (varsayılan JSON = meta.php ayarı)
$near('yd 2025 oranları', array_values(array_slice($ydOr[2025], 0, 4)), [3.30, 9.23, 16.60, 25.49]);
$near('yd 2026 oranları', array_values(array_slice($ydOr[2026], 0, 4)), [4.19, 11.51, 19.64, 27.83]);
// 2026 yıl sonu oranı 599 Sıra No. VUK GT ile kesinleşti (RG 24.11.2026, 33440): bekleniyor etiketi yok
$eq('yd 2026 tebliğ kesinleşti', [$ydOr[2025]['yilDurum'], $ydOr[2026]['yilDurum']], [null, null]);
$eq('yd meta 599 dayanağı', [str_contains($meta0 = (require dirname(__DIR__, 2) . '/app/tools/yenidendegerleme/meta.php')['content'], '599 Sıra No.lu VUK Genel Tebliği'), str_contains($meta0, 'tebliğ bekleniyor')], [true, false]);
$meta = require dirname(__DIR__, 2) . '/app/tools/yenidendegerleme/meta.php';
$eq('yd meta ayarı = varsayılan', Yd::oranlar($meta['settings'][0][1]), $ydOr);
$eq('yd meta etiketi ≤ 255', mb_strlen($meta['settings'][0][2]) <= 255, true);
$eq('yd bozuk JSON → varsayılan', Yd::oranlar('{bozuk'), $ydOr);
$near('yd virgüllü oran', Yd::oranlar('{"2027": {"g1": "5,5"}}')[2027]['g1'], 5.5);
$eq('yd varsayılan yıl', [Yd::varsayilanYil($ydOr, new DateTimeImmutable('2026-11-23')), Yd::varsayilanYil($ydOr, new DateTimeImmutable('2028-02-01')), Yd::varsayilanYil($ydOr, new DateTimeImmutable('2024-05-01'))], [2026, 2026, 2025]);

// 537 1. örnek: 200.000 makine, birikmiş 70.000, %15 → 230.000 / 80.500 / net 149.500 / artış 19.500; %5 → 11.500
$r = Yd::hesapla([$ydK(['ad' => 'Makine', 'brut' => 200000.0, 'birikmis' => 70000.0, 'amortOran' => 5.0])], 2022, 15.0);
$near('yd örnek 1', $ydT($r, ['yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'kaydedilecek', 'yillikAmort']), [230000, 80500, 149500, 19500, 19500, 11500]);
$near('yd örnek 1 kayıt', $ydT($r, ['brutFark', 'birFark', 'kaydedilecek']), [30000, 10500, 19500]);
$eq('yd örnek 1 yıl sonu: dönem amortismanı ayrıca yok', [$r['donemli'], $r['rows'][0]['donemAmort']], [false, null]);
// Aynı örnek: kayıtlı 60.000 + aktife giriş 2015, %5 → ayrılması gereken 7 × 10.000 = 70.000 (ayrılmamış amortisman ayrılmış sayılır)
$r = Yd::hesapla([$ydK(['brut' => 200000.0, 'birikmis' => 60000.0, 'amortOran' => 5.0, 'girisYili' => 2015])], 2022, 15.0);
$near('yd ayrılmış sayılan', [$r['rows'][0]['gereken'], $r['toplam']['esasBirikmis'], $r['toplam']['ayrilmisSayilan'], $r['toplam']['artis']], [70000, 70000, 10000, 19500]);
$eq('yd ayrılmış sayılan notu', str_starts_with($r['notlar'][0], 'Ayrılmamış amortisman ayrılmış sayıldı'), true);
// Kayıtlı birikmiş gerekenden fazlaysa kayıtlı tutar esas alınır; gereken brütle sınırlı
$r = Yd::hesapla([$ydK(['brut' => 100000.0, 'birikmis' => 50000.0, 'amortOran' => 20.0, 'girisYili' => 2024]), $ydK(['satir' => 2, 'brut' => 100000.0, 'amortOran' => 20.0, 'girisYili' => 2010])], 2026, 10.0);
$near('yd gereken sınırları', [$r['rows'][0]['esasBirikmis'], $r['rows'][1]['gereken'], $r['rows'][1]['net'], $r['rows'][1]['artis'], $r['rows'][1]['yillikAmort']], [50000, 100000, 0, 0, 0]);

// 537 3. örnek: yıl başı 2.265.070 / 679.521, %10 amortisman. 1. dönem %5, 2. dönem %9 (yıl başına uygulanır, fark kaydedilir)
$ydM = [$ydK(['ad' => 'Makine', 'brut' => 2265070.0, 'birikmis' => 679521.0, 'amortOran' => 10.0])];
$r = Yd::hesapla($ydM, 2022, 5.0, null, 'g1');
$near('yd örnek 3 I. dönem', $ydT($r, ['yeniBrut', 'yeniBirikmis', 'yeniNet', 'kaydedilecek', 'donemAmort']), [2378323.50, 713497.05, 1664826.45, 79277.45, 59458.09], 0.006);
$r = Yd::hesapla($ydM, 2022, 9.0, 5.0, 'g2', 'g1');
$near('yd örnek 3 II. dönem', $ydT($r, ['yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'kumAmort', 'donemAmort']),
    [2468926.30, 740677.89, 1728248.41, 142699.41, 79277.45, 63421.96, 123446.32, 63988.23], 0.006);
$near('yd örnek 3 II. dönem kayıt', $ydT($r, ['brutFark', 'birFark']), [90602.80, 27180.84]);
// Yıl sonu, önceki değerleme 3. dönemde: oran yine yıl başına; fark ve yıl sonu kalan amortismanı
$r = Yd::hesapla([$ydK(['brut' => 100000.0, 'birikmis' => 20000.0, 'amortOran' => 10.0])], 2026, 27.83, 19.64, 'yil', 'g3');
$near('yd yıl sonu farkı', $ydT($r, ['artis', 'oncekiArtis', 'kaydedilecek', 'yillikAmort', 'oncekiKumAmort', 'donemAmort']), [22264, 15712, 6552, 12783, 8973, 3810]);

// 2026 yıl sonu bağımsız örnek (%27,83, VUK GT 599): brüt 500.000, birikmiş 150.000, amortisman %20
// 500.000 × 1,2783 = 639.150; 150.000 × 1,2783 = 191.745; net 447.405; artış 350.000 × 0,2783 = 97.405; yeni amortisman 639.150 × 0,20 = 127.830
$r = Yd::hesapla([$ydK(['ad' => 'Taşıt', 'brut' => 500000.0, 'birikmis' => 150000.0, 'amortOran' => 20.0])], 2026, $ydOr[2026]['yil']);
$near('yd 2026 yıl sonu örneği', $ydT($r, ['yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'kaydedilecek', 'yillikAmort']), [639150, 191745, 447405, 97405, 97405, 127830]);
$eq('yd 2026 yıl sonu örneği notsuz', $r['notlar'], []);

// Çoklu kıymet ve toplam
$r = Yd::hesapla([
    $ydK(['ad' => 'Bina', 'brut' => 1000000.0, 'birikmis' => 200000.0, 'amortOran' => 2.0]),
    $ydK(['satir' => 2, 'ad' => 'Taşıt', 'brut' => 500000.0, 'birikmis' => 300000.0, 'amortOran' => 20.0]),
    $ydK(['satir' => 3, 'ad' => 'Yazılım', 'brut' => 90000.0]),
], 2025, 25.49);
$near('yd çoklu toplam', $ydT($r, ['brut', 'net', 'yeniBrut', 'kaydedilecek', 'yillikAmort']), [1590000, 1090000, 1995291, 277841, 150588]);
$eq('yd oransız satır amortismansız', $r['rows'][2]['yillikAmort'], null);

// Hariç kıymetler ve satır hataları
$ydE = static fn (array $x, int $yil = 2026) => $err(static fn () => Yd::hesapla([$ydK(['brut' => 100000.0] + $x)], $yil, 10.0));
$eq('yd arsa', $ydE(['ad' => 'Arsa', 'tur' => 'arsa']), '1. satır (Arsa): arsa ve araziler amortismana tabi olmadığı için yeniden değerlenemez.');
$eq('yd stok', $ydE(['tur' => 'stok']), '1. satır: stoklar (emtia niteliğindeki kıymetler) yeniden değerlemeye konu edilemez.');
$eq('yd sat-kirala', $ydE(['tur' => 'satkirala']), '1. satır: sat-kirala-geri al işlemine veya kira sertifikası ihracına konu kıymetler yeniden değerlenemez.');
$eq('yd yatırım', $ydE(['tur' => 'yatirim']), '1. satır: yapılmakta olan yatırımlar aktifleştirilmeden yeniden değerlenemez; aktifleştirildikleri dönemden sonra değerlenebilir.');
$ydYeni = '1. satır: değerlemenin yapıldığı hesap döneminde aktife giren kıymetler o dönemde yeniden değerlenemez; izleyen dönemden itibaren değerlenebilir.';
$eq('yd bu dönem aktife giren (tür)', $ydE(['tur' => 'yeni']), $ydYeni);
$eq('yd bu dönem aktife giren (yıl)', $ydE(['girisYili' => 2026]), $ydYeni);
$eq('yd giriş yılı sonra', $ydE(['girisYili' => 2027]), '1. satır: aktife giriş yılı değerleme yılından sonra olamaz.');
$eq('yd birikmiş > brüt', $ydE(['birikmis' => 100000.01]), '1. satır: birikmiş amortisman brüt değerden büyük olamaz.');
$eq('yd amortisman oranı', $ydE(['amortOran' => 101.0]), '1. satır: amortisman oranı %100\'den büyük olamaz.');
$eq('yd önceki dönem sırası', $err(static fn () => Yd::hesapla($ydM, 2026, 11.51, 11.51, 'g2', 'g2')), 'Önceki değerleme dönemi, uygulanacak dönemden önce olmalıdır.');

// Form (sunucu yolu, görünüm betiğiyle aynı sıra ve metinler)
$ydF = static fn (array $in): array => Yd::form($in + ['yil' => '2026', 'ddonem' => 'yil', 'onceki' => 'yok'], $ydOr);
$f = $ydF(['ad1' => 'Makine', 'brut1' => '200.000', 'bir1' => '70.000,00', 'aor1' => '5', 'yil' => '2025']);
$near('yd form 2025 yıl sonu', [$f['sonuc']['oran'], $f['sonuc']['toplam']['kaydedilecek'], $f['sonuc']['toplam']['yillikAmort']], [25.49, 33137, 12549]);
$eq('yd form 2025 notsuz', $f['sonuc']['notlar'], []);
$f = $ydF(['brut1' => '200.000', 'bir1' => '70.000']);
$eq('yd form 2026 kesin oran: not yok', [$f['sonuc']['oran'], $f['sonuc']['notlar']], [27.83, []]);
$near('yd form 2026 yıl sonu', $f['sonuc']['toplam']['kaydedilecek'], 36179); // 130.000 × 0,2783
// yilDurum mekanizması ileriki yıllar için korunur
$f = Yd::form(['yil' => '2027', 'ddonem' => 'yil', 'onceki' => 'yok', 'brut1' => '1000'], Yd::oranlar('{"2027": {"yil": 30, "yilDurum": "bekleniyor"}}'));
$eq('yd form 2027 tebliğ bekleniyor notu', str_starts_with($f['sonuc']['notlar'][0] ?? '', '2027 yıl sonu oranı (%30'), true);
$f = $ydF(['brut1' => '200.000', 'bir1' => '70.000', 'oran' => '28']);
$eq('yd form elle oran: not yok', [$f['sonuc']['oran'], $f['sonuc']['notlar']], [28.0, []]);
$f = $ydF(['brut1' => '2.265.070', 'bir1' => '679.521', 'aor1' => '10', 'ddonem' => 'g2', 'onceki' => 'g1', 'oran' => '9', 'onceki_oran' => '5']);
$near('yd form 3. örnek', $f['sonuc']['toplam']['kaydedilecek'], 63421.96, 0.006);
$f = $ydF(['brut3' => '100.000', 'bir3' => '10.000', 'ddonem' => 'g3', 'onceki' => 'g1']);
$near('yd form tablo oranları (3. satır)', [$f['sonuc']['oran'], $f['sonuc']['oncekiOran'], $f['sonuc']['toplam']['kaydedilecek']], [19.64, 4.19, 13905]);
$eq('yd form boş', $ydF([]), ['sonuc' => null, 'hata' => 'En az bir kıymetin brüt değerini (maliyet bedelini) girin.', 'hataAlan' => ['brut1']]);
$eq('yd form biçim', $ydF(['brut1' => '12a', 'aor2' => 'x'])['hataAlan'], ['brut1', 'aor2']);
$eq('yd form giriş yılı biçimi', $ydF(['brut1' => '1000', 'giris1' => '15'])['hata'], 'Aktife giriş yılını dört haneli yazın (ör. 2019).');
$eq('yd form negatif', $ydF(['brut1' => '-5'])['hataAlan'], ['brut1']);
$eq('yd form brütsüz satır', $ydF(['bir2' => '500'])['hata'], '2. satır: brüt değeri (maliyet bedelini) girin.');
$eq('yd form arsa', $ydF(['ad1' => 'Fabrika arsası', 'tur1' => 'arsa', 'brut1' => '1.000.000'])['hataAlan'], ['tur1']);
$eq('yd form önceki dönem', $ydF(['brut1' => '1000', 'ddonem' => 'g1', 'onceki' => 'g1']), ['sonuc' => null, 'hata' => 'Önceki değerleme dönemi, uygulanacak dönemden önce olmalıdır.', 'hataAlan' => ['onceki']]);
$f = Yd::form(['yil' => '2027', 'ddonem' => 'g1', 'onceki' => 'yok', 'brut1' => '1000'], Yd::oranlar('{"2027": {"yil": 30}}'));
$eq('yd form tabloda oran yok', [$f['hata'], $f['hataAlan']], ['2027 1. geçici dönem için tabloda oran yok; oranı "Uygulanacak oran" alanına yazın.', ['oran']]);
$eq('yd form oran sınırı', $ydF(['brut1' => '1000', 'oran' => '1001'])['hataAlan'], ['oran']);

// Yıl/dönem seçimi: tabloda olmayan değer sessizce varsayılana dönmez
$eq('yd seçim boş/geçerli', [Yd::secimHatasi([], $ydOr), Yd::secimHatasi(['yil' => '2025', 'ddonem' => 'g2', 'onceki' => 'g1'], $ydOr)], [null, null]);
$eq('yd seçim yil=2024', Yd::secimHatasi(['yil' => '2024'], $ydOr), ['hata' => 'Seçilen yıl (2024) için yeniden değerleme oranı tablosu yok; 2025 veya 2026 yılını seçin.', 'hataAlan' => ['yil']]);
$eq('yd seçim yil=2030', Yd::secimHatasi(['yil' => '2030'], $ydOr)['hataAlan'], ['yil']);
$eq('yd seçim yil biçimi', Yd::secimHatasi(['yil' => '20x5'], $ydOr)['hataAlan'], ['yil']);
$eq('yd seçim geçersiz dönem', Yd::secimHatasi(['ddonem' => 'g9', 'onceki' => 'g7'], $ydOr), ['hata' => 'Geçersiz değerleme dönemi; 1., 2., 3. geçici dönem ya da hesap dönemi sonunu seçin. Geçersiz önceki değerleme seçimi; "Hayır" ya da bir geçici dönem seçin.', 'hataAlan' => ['ddonem', 'onceki']]);
$eq('yd meta geçici 37 ihtiyat cümlesi', str_contains($meta['content'], 'mük. 298/A-9 kapsamındaki mükellefler'), true);
