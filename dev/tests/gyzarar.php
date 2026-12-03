<?php
declare(strict_types=1);

/** Geçmiş yıl zararı mahsubu testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). */

use App\Tools\Gyzarar\Calculator as Gyz;

// İçerikteki örnek: 2026, kazanç 3.000.000; 2020 500.000, 2021 1.200.000 (400.000 kullanılmış), 2023 1.500.000, 2025 1.000.000
$g = Gyz::hesapla(2026, 3000000, [
    ['yil' => 2025, 'zarar' => 1000000, 'kullanilan' => 0],
    ['yil' => 2021, 'zarar' => 1200000, 'kullanilan' => 400000],
    ['yil' => 2020, 'zarar' => 500000, 'kullanilan' => 0],
    ['yil' => 2023, 'zarar' => 1500000, 'kullanilan' => 0],
]);
$eq('gyzarar örnek sıra', array_column($g['rows'], 'yil'), [2020, 2021, 2023, 2025]);
$near('gyzarar örnek mahsup', array_column($g['rows'], 'mahsup'), [0, 800000, 1500000, 700000]);
$near('gyzarar örnek dolan/devreden', [array_column($g['rows'], 'dolan'), array_column($g['rows'], 'devreden')], [[500000, 0, 0, 0], [0, 0, 0, 300000]]);
$near('gyzarar örnek toplam', [$g['mahsup'], $g['matrah'], $g['dolan'], $g['buYilDolan'], $g['devreden'], $g['toplamZarar']], [3000000, 0, 500000, 0, 300000, 4200000]);
$eq('gyzarar örnek durum', array_column($g['rows'], 'durum'), ['suresi_doldu', 'son_yil', 'devam', 'devam']);

// Kenar: kazanç zararlardan az, son mahsup yılı bu yıl olan zararın kalanı bu yıl sonunda düşer
$k = Gyz::hesapla(2026, 300000, [['yil' => 2021, 'zarar' => 1000000, 'kullanilan' => 0], ['yil' => 2024, 'zarar' => 200000, 'kullanilan' => 0]]);
$near('gyzarar kenar son yıl', [$k['mahsup'], $k['matrah'], $k['buYilDolan'], $k['devreden']], [300000, 0, 700000, 200000]);

// Kenar: cari dönem zarar → mahsup yok, cari zarar 5 yıl devreder
$z = Gyz::sorgu(['cari_yil' => '2026', 'sonuc_turu' => 'zarar', 'sonuc' => '250.000,00', 'yil' => ['2024', ''], 'zarar' => ['100.000', ''], 'kullanilan' => ['', '']], 2026);
$near('gyzarar cari zarar', [$z['sonuc']['mahsup'], $z['sonuc']['devreden'], end($z['sonuc']['rows'])['sonYil']], [0, 350000, 2031]);

// Kenar: kazanç fazla, tüm zararlar biter
$f = Gyz::hesapla(2026, 5000000, [['yil' => 2022, 'zarar' => 1000000, 'kullanilan' => 250000]]);
$near('gyzarar kazanç fazla', [$f['mahsup'], $f['matrah'], $f['devreden']], [750000, 4250000, 0]);

// Hatalar
$eq('gyzarar hata yıl', Gyz::sorgu(['sonuc' => '1000', 'cari_yil' => '2026', 'yil' => ['2026'], 'zarar' => ['10']], 2026)['hata'], '1. satırın zarar yılı cari dönemden (2026) önce olmalıdır.');
$eq('gyzarar hata mükerrer', $err(fn () => Gyz::hesapla(2026, 10, [['yil' => 2023, 'zarar' => 5, 'kullanilan' => 0], ['yil' => 2023, 'zarar' => 5, 'kullanilan' => 0]])), '2023 yılı birden fazla satırda girildi; aynı yılın zararını tek satırda toplayın.');
$eq('gyzarar hata kullanılan', Gyz::sorgu(['sonuc' => '1000', 'cari_yil' => '2026', 'yil' => ['', '2023'], 'zarar' => ['', '10'], 'kullanilan' => ['', '20']], 2026)['hata'], '2. satırda önceki yıllarda mahsup edilen tutar 0 ile zarar tutarı arasında olmalıdır.');
$eq('gyzarar hata biçim', Gyz::sorgu(['sonuc' => 'abc'], 2026)['hata'], 'Cari dönem sonucunu yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000,00).');
$eq('gyzarar boş', Gyz::sorgu([], 2026)['sonuc'], null);
// Ana alan boş, zarar satırı dolu → hata; mahsup 0 ise eksi işaretsiz gösterim için mahsup değeri 0
$eq('gyzarar hata ana alan boş', Gyz::sorgu(['sonuc' => '', 'yil' => ['2024'], 'zarar' => ['100']], 2026)['hata'], 'Zarar mahsubundan önceki kazancı (veya dönem zararını) girin.');
$near('gyzarar mahsup sıfır', Gyz::hesapla(2026, 0, [['yil' => 2024, 'zarar' => 100.0, 'kullanilan' => 0.0]])['mahsup'], 0);
