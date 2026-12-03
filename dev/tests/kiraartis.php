<?php
declare(strict_types=1);

/** Kira artış oranı (TBK md. 344) testleri — docs/ARASTIRMA_FAZ4.md bölüm 1 tablosuyla. */

use App\Tools\Kiraartis\Calculator as Ka;

$kaT = Ka::parse(Ka::defaultJson());
$eq('kira tablo: 23 ay, Ocak 2025 – Kasım 2026', [count($kaT), $kaT[0]['kira'], $kaT[22]['kira'], $kaT[22]['veri']], [23, '2025-01', '2026-11', '2026-10']);
$eq('kira tablo: ilk/son oran ve bülten', [$kaT[0]['oran'], $kaT[0]['bulten'], $kaT[22]['oran'], $kaT[22]['bulten']], [58.51, '2025-01-03', 31.23, '2026-11-03']);
$eq('kira tablo: veritabanındaki değer kod varsayılanıyla aynı', Ka::table(), $kaT);

// İçerikteki örnek: 20.000 TL, Kasım 2026 → %31,23 → 26.246,00 TL
$r = Ka::calc(20000, '2026-11', 31.23);
$near('kira örnek', [$r['oran'], $r['artis'], $r['yeni'], $r['yillikFark'], $r['yeniYillik']], [31.23, 6246, 26246, 74952, 314952]);
// Haziran 2026 (%32,24) — oran sayfasındaki ikinci örnek
$f = Ka::form(['kira' => '20.000', 'ay' => '6', 'yil' => '2026'], '2026-11-23');
$near('kira haziran 2026', [$f['sonuc']['oran'], $f['sonuc']['yeni']], [32.24, 26448]);

// Kararlaştırılan %40: sınır aşımı, uygulanabilir tutar yasal sınırla
$r = Ka::calc(20000, '2026-11', 31.23, 40.0);
$eq('kira %40 aşım', [$r['asim'], $r['oran']], [true, 31.23]);
$near('kira %40 tutarlar', [$r['yeni'], $r['yasalYeni'], $r['kararYeni']], [26246, 26246, 28000]);
// Kararlaştırılan %25: sınırın altında, sözleşmedeki oran uygulanır
$r = Ka::calc(20000, '2026-11', 31.23, 25.0);
$eq('kira %25 altında', [$r['asim'], $r['oran']], [false, 25.0]);
$near('kira %25 tutar', $r['yeni'], 25000);
// Kuruş yuvarlama
$near('kira kuruş', Ka::calc(12345.67, '2026-11', 31.23)['yeni'], 16201.22);

// Form (JS kapalı POST yolu): varsayılan ay = en son açıklanan oranın uygulandığı ay
$f = Ka::form([], '2026-11-23');
$eq('kira form varsayılan ay', [$f['in']['ay'], $f['in']['yil'], $f['in']['ym'], $f['sonuc'], $f['hata']], ['11', '2026', '2026-11', null, null]);
$eq('kira form yıllar', $f['in']['years'], [2025, 2026, 2027]);
$f = Ka::form(['kira' => '20.000,00', 'ay' => '11', 'yil' => '2026', 'oran' => '40'], '2026-11-23');
$near('kira form %40', [$f['sonuc']['yeni'], $f['sonuc']['kararYeni']], [26246, 28000]);
$eq('kira form durum', [$f['durum']['durum'], $f['durum']['tarih']], ['var', '2026-11-03']);

// Açıklanmamış ay: Aralık 2026 → Kasım verisi, beklenen 03.12.2026; sonuç yok, hata yok
$f = Ka::form(['kira' => '20000', 'ay' => '12', 'yil' => '2026'], '2026-11-23');
$eq('kira açıklanmamış ay', [$f['durum']['durum'], $f['durum']['veri'], $f['durum']['tarih'], $f['durum']['gecti'], $f['sonuc'], $f['hata']], ['bekleniyor', '2026-11', '2026-12-03', false, null, null]);
// Beklenen tarih geçtiyse (tablo güncellenmemiş) ayrı mesaj
$eq('kira açıklanmış olmalı', Ka::status($kaT, '2026-12', '2026-12-10')['gecti'], true);
// Beklenen tarih: ayın 3'ü, hafta sonuysa izleyen pazartesi (Ocak 2026 ve Ekim 2026 bültenleriyle aynı)
$eq('kira beklenen tarih', [Ka::expectedBulletin('2026-01'), Ka::expectedBulletin('2026-10'), Ka::expectedBulletin('2027-01'), Ka::expectedBulletin('2027-04')], ['2026-01-05', '2026-10-05', '2027-01-04', '2027-04-05']);

// Beş yıl: 15.11.2021 başlangıç, Kasım 2026 yenileme → 5 yıl doldu (hakkaniyet notu)
$r = Ka::calc(20000, '2026-11', 31.23, null, '2021-11-15');
$eq('kira 5 yıl', [$r['yil'], $r['besYil'], $r['ayFarki']], [5, true, false]);
$r = Ka::calc(20000, '2026-11', 31.23, null, '2022-11-30');
$eq('kira 4 yıl', [$r['yil'], $r['besYil']], [4, false]);
$eq('kira ay farkı', Ka::calc(20000, '2026-11', 31.23, null, '2024-03-01')['ayFarki'], true);
// 29 Şubat başlangıcı: artık olmayan yılda yıldönümü 28 Şubat (yenileme günü de 28'e kırpılır) → hata yok, 1 yıl
$r = Ka::calc(20000, '2025-02', 58.51, null, '2024-02-29');
$eq('kira 29 Şubat → Şubat 2025: 1 yıl', [$r['yil'], $r['ayFarki']], [1, false]);
$eq('kira 29 Şubat → Şubat 2028: 4 yıl', Ka::calc(20000, '2028-02', 31.23, null, '2024-02-29')['yil'], 4);
$eq('kira fullYears: 29 Şubat kırpma', [Ka::fullYears('2024-02-29', '2025-02-28'), Ka::fullYears('2024-02-29', '2025-02-27'), Ka::fullYears('2024-02-29', '2028-02-28'), Ka::fullYears('2024-02-29', '2028-02-29')], [1, 0, 3, 4]);
$eq('kira fullYears: olağan günler değişmedi', [Ka::fullYears('2021-11-15', '2026-11-15'), Ka::fullYears('2021-11-15', '2026-11-14'), Ka::fullYears('2022-11-30', '2026-11-30')], [5, 4, 4]);
$eq('kira hata: 29 Şubat başlangıç, Ocak 2025 yenileme', $err(fn () => Ka::calc(1000, '2025-01', 58.51, null, '2024-02-29')), 'Sözleşme başlangıç tarihi, seçilen yenileme ayından en az bir yıl önce olmalıdır (kira artışı kira yılı dolunca yapılır).');

// JSON: bozuk satır atlanır, virgüllü oran kabul edilir, tamamen bozuksa boş
$eq('kira json bozuk satır', Ka::parse('{"2026-10": ["31,23", "2026-11-03"], "2026-13": [1, "x"], "x": 5, "2026-09": [-1]}'), [['kira' => '2026-11', 'veri' => '2026-10', 'oran' => 31.23, 'bulten' => '2026-11-03']]);
$eq('kira json geçersiz', Ka::parse('{bozuk'), []);
$eq('kira widget', [str_contains(Ka::widget(), 'Aralık 2026'), str_contains(Ka::widget(), '%31,23'), substr_count(Ka::widget(), '<tr>')], [true, true, 25]);

// Hatalar
$eq('kira hata: sıfır', $err(fn () => Ka::calc(0, '2026-11', 31.23)), 'Mevcut kira bedelini girin (0\'dan büyük olmalı).');
$eq('kira hata: negatif oran', $err(fn () => Ka::calc(1000, '2026-11', 31.23, -5.0)), 'Kararlaştırılan artış oranı 0 ile 1000 arasında olmalıdır.');
$eq('kira hata: başlangıç bir yıldan yakın', $err(fn () => Ka::calc(1000, '2026-11', 31.23, null, '2026-01-10')), 'Sözleşme başlangıç tarihi, seçilen yenileme ayından en az bir yıl önce olmalıdır (kira artışı kira yılı dolunca yapılır).');
$eq('kira form hata: biçim', Ka::form(['kira' => '20.000,00', 'oran' => 'abc'], '2026-11-23')['hata'], 'Tutar ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
$eq('kira form hata: tablodan önce', Ka::form(['kira' => '1000', 'ay' => '12', 'yil' => '2024'], '2026-11-23')['hata'], 'Yenileme ayını ve yılını listeden seçin.');
$eq('kira form hata: tarih', Ka::form(['kira' => '1000', 'baslangic' => '2021-02-30'], '2026-11-23')['hata'], 'Sözleşme başlangıç tarihi geçerli bir tarih olmalıdır.');
// Açıklanmamış ayda da girdiler doğrulanır
$eq('kira form hata: bekleyen ayda sıfır', Ka::form(['kira' => '0', 'ay' => '12', 'yil' => '2026'], '2026-11-23')['hata'], 'Mevcut kira bedelini girin (0\'dan büyük olmalı).');
