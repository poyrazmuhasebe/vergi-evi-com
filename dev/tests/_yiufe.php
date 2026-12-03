<?php
declare(strict_types=1);

/**
 * Ortak Yİ-ÜFE tablosu (App\Core\Yiufe) testleri — dev/test-araclar.php tarafından yüklenir ($eq, $d kullanılır).
 * Referans: 585 Sıra No. VUK GT (2025 yeniden değerleme %25,49), 2026 hesaplanan %27,83; 537 Sıra No. VUK GT örneği.
 */

use App\Core\Yiufe as Yf;

$yfT = Yf::parse(Yf::defaultJson());
$eq('yiufe tablo: 250 ay, Ocak 2006 – Ekim 2026', [count($yfT), array_key_first($yfT), array_key_last($yfT)], [250, '2006-01', '2026-10']);
$eq('yiufe tablo: kesintisiz aylar', array_keys($yfT) === array_map(static fn (int $i): string => Yf::addMonths('2006-01', $i), range(0, 249)), true);
$eq('yiufe tablo: veritabanındaki değer kod varsayılanıyla aynı', Yf::all(), $yfT);
$eq('yiufe get: 537 Sıra No. örnek değerleri', [Yf::get('2019-10'), Yf::get('2021-12'), Yf::get('2026-10')], [451.31, 1022.25, 5998.51]);
$eq('yiufe get: tablo dışı', [Yf::get('2005-12'), Yf::get('2026-11'), Yf::get('bozuk')], [null, null, null]);

// Yeniden değerleme oranı: Kasım (yıl−1)–Ekim (yıl) 12 aylık ortalamasının önceki 12 aya oranı
$eq('yiufe yeniden değerleme 2024/2025/2026', [Yf::yenidenDegerlemeOrani(2024), Yf::yenidenDegerlemeOrani(2025), Yf::yenidenDegerlemeOrani(2026)], [43.93, 25.49, 27.83]);
$eq('yiufe yeniden değerleme: eksik veri', [Yf::yenidenDegerlemeOrani(2027), Yf::yenidenDegerlemeOrani(2006)], [null, null]);

// oncekiAy (GVK mük. 81): işlem ayından önceki ay; Ocak → önceki yılın Aralığı
$eq('yiufe oncekiAy: Haziran → Mayıs', Yf::oncekiAy($d('2026-06-10')), ['ay' => '2026-05', 'endeks' => 5454.58]);
$eq('yiufe oncekiAy: Ocak → Aralık', Yf::oncekiAy('2026-01-31')['ay'], '2025-12');
$eq('yiufe oncekiAy: Y-m de kabul', Yf::oncekiAy('2023-03')['endeks'], 2138.04);
$eq('yiufe oncekiAy: ilk ay sınırı', [Yf::oncekiAy('2006-02-01')['ay'], Yf::oncekiAy('2006-01-31')], ['2006-01', null]);
$eq('yiufe oncekiAy: son ay sınırı', [Yf::oncekiAy('2026-11-23')['ay'], Yf::oncekiAy('2026-12-01')], ['2026-10', null]);
$eq('yiufe oncekiAy: geçersiz tarih', [Yf::oncekiAy('2026-02-30'), Yf::oncekiAy('x'), Yf::oncekiAyKodu('2026-13-01')], [null, null, null]);
$eq('yiufe son/ilk', [Yf::son(), Yf::ilk()['ay']], [['ay' => '2026-10', 'endeks' => 5998.51], '2006-01']);
$eq('yiufe değişim', round(Yf::degisim(100, 110), 6), 10.0);
$eq('yiufe beklenen yayım: Kasım 2026 → 03.12.2026, Ocak 2027 (3 Şubat Çarşamba), Eylül 2026 → 05.10.2026 (Pazartesi)',
    [Yf::beklenenYayim('2026-11'), Yf::beklenenYayim('2027-01'), Yf::beklenenYayim('2026-09')], ['2026-12-03', '2027-02-03', '2026-10-05']);

// Geçersiz / boş JSON: kod varsayılanına düşer; bozuk satırlar atlanır
$eq('yiufe fallback: geçersiz JSON', Yf::all('{bozuk'), $yfT);
$eq('yiufe fallback: boş metin ve boş nesne', [Yf::all(''), Yf::all('{}'), Yf::all('[]')], [$yfT, $yfT, $yfT]);
$eq('yiufe fallback: hiç geçerli satır yok', Yf::all('{"2026-13": 5, "x": 1, "2026-01": -3}'), $yfT);
$eq('yiufe parse: bozuk satırlar atlanır, virgüllü sayı, sıralama', Yf::parse('{"2026-02": "5.029,76", "2026-01": "4910,53", "2026-03": 0, "2026-04": "abc", "2026-5": 1}'),
    ['2026-01' => 4910.53]);
$eq('yiufe parse: geçerli küçük tablo kullanılır', Yf::all('{"2020-02": 2, "2020-01": 1}'), ['2020-01' => 1.0, '2020-02' => 2.0]);

// Oran sayfası tablosu
$yfW = Yf::widget();
$eq('yiufe widget: kaydırma kabı, en yeni yıl üstte, son veri ve beklenen tarih', [
    str_starts_with(substr($yfW, strpos($yfW, '<div')), '<div class="table-wrap">'),
    strpos($yfW, '<th scope="row">2026</th>') < strpos($yfW, '<th scope="row">2006</th>'),
    str_contains($yfW, '5.998,51'), str_contains($yfW, '123,51'), str_contains($yfW, 'Ekim 2026 = 5.998,51'), str_contains($yfW, '03.12.2026'),
    substr_count($yfW, '<tr><th scope="row">'),
], [true, true, true, true, true, true, 21]);
// Sayfadaki tablo: aynı widget + satır çapaları (#yiufe-2026; site araması derin bağlantısı)
$eq('yiufe widget: RateWidgets {{tablo:yiufe}} (satır çapalı)', App\Core\RateWidgets::apply('{{tablo:yiufe}}'), App\Core\RateWidgets::sayiHucreleri(App\Core\OranTablolari::satirKimlikleri($yfW, 'yiufe'))); // + sayı hücresi işareti (td.n; 0077 mobil)
$eq('yiufe widget: yıl satırı çapaları', [str_contains(App\Core\RateWidgets::apply('{{tablo:yiufe}}'), '<tr id="yiufe-2026"><th scope="row">2026</th>'),
    substr_count(App\Core\RateWidgets::apply('{{tablo:yiufe}}'), '<tr id="yiufe-')], [true, 21]);
