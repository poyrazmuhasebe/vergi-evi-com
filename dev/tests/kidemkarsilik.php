<?php
declare(strict_types=1);

/** Kıdem tazminatı karşılığı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err, $d). */

use App\Tools\Kidemkarsilik\Calculator as Kk;

// İçerikteki örnek: 31.12.2026, üç çalışan, devreden 1.000.000 TL
$q = ['degerleme' => '2026-12-31', 'giris' => ['2015-03-01', '2020-06-15', '2026-04-01', ''], 'brut' => ['60.000', '95.000', '40.000', ''], 'ek' => ['8.000', '5.000', '', ''], 'mevcut' => '1.000.000'];
$s = Kk::sorgu($q, '2026-12-31')['sonuc'];
$eq('kıdem karşılık örnek süre', array_map(static fn (array $r): string => Kk::sureMetni($r['sure']), $s['rows']), ['11 yıl 10 ay 0 gün', '6 yıl 6 ay 17 gün', '0 yıl 9 ay 0 gün']);
$near('kıdem karşılık örnek satırlar', array_column($s['rows'], 'kanuni'), [804666.67, 482678.15, 0]);
$near('kıdem karşılık örnek toplam', [$s['tavan'], $s['kanuni'], $s['fark'], $s['kkeg'], $s['dahil'], $s['haric']], [73729.87, 1287344.82, 287344.82, 287344.82, 2, 1]);
$eq('kıdem karşılık örnek kayıt', $s['kayit'], ['654 Karşılık Giderleri', '472 Kıdem Tazminatı Karşılığı', 287344.82]);
$eq('kıdem karşılık tavan satırı', [$s['rows'][1]['tavanli'], $s['rows'][1]['esas']], [true, 73729.87]);
// TMS 19 basit tahmin: %28 iskonto, %24 artış, 8 yıl, %60 olasılık
$t = Kk::sorgu($q + ['tms' => '1', 'iskonto' => '28', 'artis' => '24', 'sure' => '8', 'olasilik' => '60'], '2026-12-31')['sonuc'];
$near('kıdem karşılık TMS', [$t['carpanTms'], $t['tms'], $t['esasToplam'], $t['fark'], $t['kkeg']], [0.4654199, 599155.93, 599155.93, -400844.07, 0], 0.00001);
$eq('kıdem karşılık TMS kayıt', $t['kayit'], ['472 Kıdem Tazminatı Karşılığı', '644 Konusu Kalmayan Karşılıklar', 400844.07]);

// Kenar: 1. dönem tavanı (30.06.2026) ve bir yıldan az kıdemlinin dahil edilmesi
$a = Kk::hesapla([['giris' => $d('2025-10-01'), 'brut' => 100000.0, 'ek' => 0.0]], $d('2026-06-30'), null, null, true);
$near('kıdem karşılık 1. dönem tavan + 1 yıldan az', [$a['tavan'], $a['rows'][0]['kidemli'] ? 1 : 0, $a['kanuni']], [64948.77, 0, 48711.58]);
// Kenar: tam 1 yıl dolmuş (giriş günü ve değerleme günü dahil), elle tavan
$b = Kk::hesapla([['giris' => $d('2026-01-01'), 'brut' => 30000.0, 'ek' => 2000.0]], $d('2026-12-31'), 50000.0);
$near('kıdem karşılık tam yıl', [$b['rows'][0]['kidemli'] ? 1 : 0, $b['tavan'], $b['kanuni']], [1, 50000, 32000]);

// Temel yıldan önceki değerleme günü: o yılın tavan kaydı varsa onunla, yoksa elle tavan istenir (sessizce 2026 tavanı kullanılmaz)
$k25 = static fn (?float $tv = null) => Kk::hesapla([['giris' => $d('2015-01-01'), 'brut' => 200000.0, 'ek' => 0.0]], $d('2025-12-31'), $tv);
if (App\Core\Tax::hasValueInYear('kidem_tavani_1', 2025)) {
    $near('kıdem karşılık 2025 tavanı', [$k25()['tavan'], $k25()['kanuni']], [53919.68, 593116.48]);
} else {
    $eq('kıdem karşılık 2025 tavan kaydı yok', $err(fn () => $k25()), 'Bu tarih için kıdem tavanı kayıtlı değil; tavanı elle girin.');
}
$near('kıdem karşılık 2025 elle tavan', $k25(53919.68)['kanuni'], 593116.48);
$eq('kıdem karşılık 2019 kayıtsız', $err(fn () => Kk::hesapla([['giris' => $d('2015-01-01'), 'brut' => 1000.0, 'ek' => 0.0]], $d('2019-12-31'))), 'Bu tarih için kıdem tavanı kayıtlı değil; tavanı elle girin.');

// Hatalar
$eq('kıdem karşılık hata giriş sonra', $err(fn () => Kk::hesapla([['giris' => $d('2027-01-05'), 'brut' => 1000.0, 'ek' => 0.0]], $d('2026-12-31'))), '1. çalışanın giriş tarihi değerleme gününden sonra olamaz.');
$eq('kıdem karşılık hata TMS', Kk::sorgu($q + ['tms' => '1', 'iskonto' => '28'], '2026-12-31')['hata'], 'TMS 19 tahmini için iskonto ve ücret artış oranını (%0–100), kalan süreyi (0–50 yıl) ve ayrılma olasılığını (%0–100) girin.');
$eq('kıdem karşılık hata brüt', Kk::sorgu(['degerleme' => '2026-12-31', 'giris' => ['', '2020-01-01'], 'brut' => ['', ''], 'ek' => ['', '']], '2026-12-31')['hata'], '2. çalışanın aylık brüt ücretini girin (0\'dan büyük).');
$eq('kıdem karşılık hata tarih', Kk::sorgu(['degerleme' => '', 'giris' => ['2020-01-01'], 'brut' => ['1000']], '2026-12-31')['hata'], 'Değerleme gününü seçin.');
