<?php
declare(strict_types=1);

/** Yasal faiz / ticari temerrüt faizi / TTK 1530 testleri. dev/test-araclar.php içinden yüklenir: $eq, $near, $err kullanılır. */

use App\Tools\Yasalfaiz\Calculator as Yf;
use App\Tools\Yasalfaiz\Hata as YfHata;

$yfP = ['yasal' => Yf::yasalTarihce(null), 'avans' => Yf::avansTarihce(null), 'ttk' => Yf::ttkTablosu(null)];
$yfT = '2026-11-23';
$yfG = static fn (array $o = []): array => $o + ['anapara' => 100000.0, 'tur' => 'kanuni', 'yontem' => 'kanun', 'oran' => null,
    'baslangic' => '2026-01-01', 'bitis' => '2026-12-31', 'gun' => 'haric', 'yil' => '365'];
$yfH = static fn (array $o = [], ?string $t = null): array => Yf::hesapla($yfG($o), $yfP, $t ?? $yfT);
$yfRows = static fn (array $s): array => array_map(static fn ($r) => [$r['baslangic'], $r['bitis'], $r['gun'], $r['oran'], $r['faiz'], $r['tahmini']], $s['rows']);
$yfErr = static function (callable $fn): array {
    try {
        $fn();
    } catch (YfHata $e) {
        return [$e->getMessage(), $e->alanlar];
    }
    return ['', []];
};

// Ticari temerrüt faizi 6 aylık tablosu (3095 md. 2/2) avans tarihçesinden türetilir.
$eq('yf ticari tablo', array_map(static fn ($r) => [$r['yil'], $r['h1'], $r['h2']], Yf::ticariTablo($yfP['avans'], 2020, 2026, $yfT)), [
    [2020, 13.75, 13.75], [2021, 16.75, 16.75], [2022, 15.75, 15.75], [2023, 10.75, 16.75],
    [2024, 44.25, 51.75], [2025, 49.25, 44.25], [2026, 39.75, 39.75],
]);
// 5 puan eşiği: 2025/2 tam 5,00 puan (49,25 → 44,25) ⇒ değişir; 4,99 puanlık fark değiştirmez.
$yfAv = [['2024-12-28', 48.25, 49.25], ['2025-03-08', 43.26, 44.26]];
$eq('yf eşik 4,99', Yf::ticariTablo($yfAv, 2025, 2025, $yfT)[0]['h2'], 49.25);
$yfAv[1][2] = 44.25;
$eq('yf eşik 5,00', Yf::ticariTablo($yfAv, 2025, 2025, $yfT)[0]['h2'], 44.25);
$yfAv[1][2] = 54.25; // yukarı yönde de geçerli
$eq('yf eşik +5', Yf::ticariTablo($yfAv, 2025, 2025, $yfT)[0]['h2'], 54.25);
// Kesinleşmemiş yıl: 2027 (31.12.2026 > hesap tarihi) tahmini, bilinen son avans oranı
$eq('yf ticari 2027 tahmini', Yf::ticariTablo($yfP['avans'], 2027, 2027, $yfT), [['yil' => 2027, 'h1' => 39.75, 'h2' => 39.75, 't1' => true, 't2' => true]]);

// İçerikteki örnek: 100.000 TL, 01.01.2026–31.12.2026 kanuni faiz (başlangıç hariç)
$s = $yfH();
$eq('yf örnek dönemler', $yfRows($s), [
    ['02.01.2026', '30.07.2026', 210, 24.0, 13808.22, false],
    ['31.07.2026', '31.12.2026', 154, 31.0, 13079.45, false],
]);
$eq('yf örnek toplam', [$s['toplamGun'], $s['toplamFaiz'], $s['toplam']], [364, 26887.67, 126887.67]);
// Her iki gün dahil: 211 + 154 gün
$s = $yfH(['gun' => 'dahil']);
$eq('yf iki gün dahil', [array_column($s['rows'], 'gun'), $s['toplamFaiz'], $s['toplamGun']], [[211, 154], 26953.42, 365]);
// Oran değişim sınırı: 30.07.2026 %24, 31.07.2026 %31
$eq('yf sınır 30.07', array_column($yfH(['baslangic' => '2026-07-29', 'bitis' => '2026-07-30'])['rows'], 'oran'), [24.0]);
$eq('yf sınır 31.07', $yfRows($yfH(['baslangic' => '2026-07-30', 'bitis' => '2026-07-31'])), [['31.07.2026', '31.07.2026', 1, 31.0, 84.93, false]]);
$eq('yf sınır dahil', array_column($yfH(['baslangic' => '2026-07-30', 'bitis' => '2026-07-31', 'gun' => 'dahil'])['rows'], 'oran'), [24.0, 31.0]);
// Ticari (kanun kuralı) 2026: tek oran %39,75
$s = $yfH(['tur' => 'ticari']);
$eq('yf ticari 2026', [$yfRows($s), $s['toplamFaiz'], $s['uyarilar']], [[['02.01.2026', '31.12.2026', 364, 39.75, 39641.1, false]], 39641.1, []]);
// Ticari 2025: kanun kuralı ile TCMB değişiklik tarihleri karşılaştırması (içerikteki örnek)
$s = $yfH(['tur' => 'ticari', 'baslangic' => '2025-01-01', 'bitis' => '2025-12-31']);
$eq('yf ticari 2025 kanun', [$yfRows($s), $s['toplamFaiz']], [[
    ['02.01.2025', '30.06.2025', 180, 49.25, 24287.67, false],
    ['01.07.2025', '31.12.2025', 184, 44.25, 22306.85, false],
], 46594.52]);
$s = $yfH(['tur' => 'ticari', 'yontem' => 'tcmb', 'baslangic' => '2025-01-01', 'bitis' => '2025-12-31']);
$eq('yf ticari 2025 tcmb', [array_map(static fn ($r) => [$r[2], $r[3], $r[4]], $yfRows($s)), $s['toplamFaiz'], count($s['uyarilar'])], [
    [[65, 49.25, 8770.55], [193, 44.25, 23397.95], [94, 42.25, 10880.82], [12, 39.75, 1306.85]], 44356.17, 1,
]);
// TCMB yönteminde hesap tarihinden sonraki günler tahmini
$s = $yfH(['tur' => 'ticari', 'yontem' => 'tcmb']);
$eq('yf tcmb gelecek', [array_column($s['rows'], 'gun'), array_column($s['rows'], 'tahmini'), $s['toplamFaiz'], count($s['uyarilar'])], [[326, 38], [false, true], 39641.1, 2]);
// 2023 ikinci yarı geçişi (10,75 → 16,75)
$eq('yf ticari 2023', array_map(static fn ($r) => [$r[0], $r[3]], $yfRows($yfH(['tur' => 'ticari', 'baslangic' => '2023-06-29', 'bitis' => '2023-07-02']))), [['30.06.2023', 10.75], ['01.07.2023', 16.75]]);

// TTK 1530 yıl geçişi: 2025 %53,25 → 2026 %43; asgari giderim temerrüt yılından
$s = $yfH(['tur' => 'ttk1530', 'baslangic' => '2025-12-30', 'bitis' => '2026-01-02']);
$eq('yf ttk yıl geçişi', [$yfRows($s), $s['giderim']], [[
    ['31.12.2025', '31.12.2025', 1, 53.25, 145.89, false],
    ['01.01.2026', '02.01.2026', 2, 43.0, 235.62, false],
], ['yil' => 2025, 'tutar' => 1475.0, 'tahmini' => false]]);
// TTK tabloda olmayan yıl (2027) → son bilinen oran, tahmini
$s = $yfH(['tur' => 'ttk1530', 'baslangic' => '2026-12-30', 'bitis' => '2027-01-10']);
$eq('yf ttk 2027', [array_column($s['rows'], 'oran'), array_column($s['rows'], 'tahmini'), count($s['uyarilar'])], [[43.0, 43.0], [false, true], 1]);

// 2027 kanuni faiz: 31.12.2026 reeskont × %80 (henüz kesinleşmedi → tahmini); hesap tarihi 2027'ye geçince kesin
$s = $yfH(['bitis' => '2027-03-31', 'baslangic' => '2026-12-30']);
$eq('yf kanuni 2027 tahmini', [array_map(static fn ($r) => [$r[0], $r[3], $r[5]], $yfRows($s)), count($s['uyarilar'])], [[['31.12.2026', 31.0, false], ['01.01.2027', 31.0, true]], 1]);
$yfP2 = $yfP;
$yfP2['avans'][] = ['2026-12-26', 35.0, 36.0];
$yfP2['avans'][] = ['2027-05-01', 29.0, 30.0];
$s = Yf::hesapla($yfG(['baslangic' => '2026-12-31', 'bitis' => '2027-07-02']), $yfP2, '2027-07-15');
$eq('yf kanuni 2027 kural', array_map(static fn ($r) => [$r[0], $r[3], $r[5]], $yfRows($s)), [['01.01.2027', 28.0, false], ['01.07.2027', 23.2, false]]);
// Ticari faizde kanuni faiz tabanı (avans oranı kanuni faizden düşükse kanuni faiz)
$yfP3 = $yfP2;
$yfP3['avans'][] = ['2027-06-01', 20.0, 15.0];
$s = Yf::hesapla($yfG(['tur' => 'ticari', 'baslangic' => '2027-06-29', 'bitis' => '2027-07-02']), $yfP3, '2027-07-15');
$eq('yf ticari kanuni tabanı', [array_map(static fn ($r) => [$r['oran'], $r['kaynak']], $s['rows']), count($s['uyarilar'])], [[[36.0, 'avans'], [16.0, 'kanuni']], 1]);

// Sabit oran ve gerçek gün (artık yıl 366)
$s = $yfH(['tur' => 'sabit', 'oran' => 45.0, 'baslangic' => '2024-12-30', 'bitis' => '2025-01-02', 'yil' => 'gercek']);
$eq('yf sabit gerçek gün', array_map(static fn ($r) => [$r['gun'], $r['esas'], $r['faiz']], $s['rows']), [[1, 366, 122.95], [2, 365, 246.58]]);
$eq('yf sabit 365', $yfH(['tur' => 'sabit', 'oran' => 45.0, 'baslangic' => '2024-12-30', 'bitis' => '2025-01-02'])['rows'][0]['faiz'], 369.86);

// Hatalar
$eq('yf hata sıra', $yfErr(fn () => $yfH(['bitis' => '2026-01-01'])), ['Bitiş tarihi başlangıç tarihinden sonra olmalıdır.', ['baslangic', 'bitis']]);
$eq('yf aynı gün dahil', $yfH(['bitis' => '2026-01-01', 'gun' => 'dahil'])['toplamGun'], 1);
$eq('yf hata 2005 öncesi', $yfErr(fn () => $yfH(['baslangic' => '2005-04-29'])), ['Kanuni faiz oran tablosu 01.05.2005 tarihinden başlıyor; daha eski başlangıç tarihleri için hesap yapılamaz (seçilen gün sayımında ilk faiz günü 30.04.2005).', ['baslangic']]);
$eq('yf 2005 sınırı', $yfH(['baslangic' => '2005-04-30', 'bitis' => '2005-05-01'])['rows'][0]['oran'], 12.0);
$eq('yf hata ticari 2019', $yfErr(fn () => $yfH(['tur' => 'ticari', 'baslangic' => '2019-12-30']))[1], ['baslangic']);
$eq('yf hata anapara', $yfErr(fn () => $yfH(['anapara' => 0.0])), ['Anaparayı rakamla girin (ör. 100.000,00); 0\'dan büyük olmalıdır.', ['anapara']]);
$eq('yf hata sabit oran', $yfErr(fn () => $yfH(['tur' => 'sabit']))[1], ['oran']);
$eq('yf hata tür', $yfErr(fn () => $yfH(['tur' => 'x']))[1], ['tur']);
$eq('yf hata tarih', $yfErr(fn () => $yfH(['bitis' => '2026-02-30'])), ['Başlangıç ve bitiş tarihini seçin (1900–2100).', ['bitis']]);

// Parametre çözümleme: bozuk JSON → varsayılan
$eq('yf bozuk tarihçe', [Yf::yasalTarihce('bozuk'), Yf::avansTarihce('[["x",1,2]]'), Yf::ttkTablosu('{"20":[1,2]}')], [$yfP['yasal'], $yfP['avans'], $yfP['ttk']]);
$eq('yf avans 16 satır', [count($yfP['avans']), $yfP['avans'][15]], [16, ['2025-12-20', 38.75, 39.75]]);

// JS kapalıyken sorgu
$yfQ = static fn (array $q) => Yf::sorgu($q + ['anapara' => '100.000,00', 'baslangic' => '2026-01-01', 'bitis' => '2026-12-31'], $yfT, $yfP);
$eq('yf sorgu geçerli', $yfQ([])['sonuc']['toplamFaiz'] ?? null, 26887.67);
$eq('yf sorgu sabit', $yfQ(['tur' => 'sabit', 'oran' => '39,75'])['sonuc']['toplamFaiz'] ?? null, 39641.1);
$eq('yf sorgu anapara boş', [$yfQ(['anapara' => ''])['hata'], $yfQ(['anapara' => ''])['hataAlan']], ['Anapara tutarını girin.', ['anapara']]);
$eq('yf sorgu bitiş boş', $yfQ(['bitis' => ''])['hataAlan'], ['bitis']);
$s = Yf::sorgu(['anapara' => null], $yfT, $yfP);
$eq('yf sorgu ilk açılış', [$s['in']['bitis'], $s['in']['tur'], $s['sonuc'], $s['hata']], [$yfT, 'kanuni', null, null]);

// meta.php varsayılanları Calculator sabitleriyle aynı; etiketler 255 karakteri aşmaz; içerik en az 700 kelime
$yfM = require dirname(__DIR__, 2) . '/app/tools/yasalfaiz/meta.php';
$eq('yf meta varsayılanlar', array_column($yfM['settings'], 1), [Yf::DEFAULT_YASAL, Yf::DEFAULT_AVANS, Yf::DEFAULT_TTK]);
$eq('yf meta etiket uzunluğu', array_filter(array_column($yfM['settings'], 2), static fn ($l) => mb_strlen($l) > 255), []);
$eq('yf içerik ≥700 kelime', count(preg_split('/\s+/u', trim(strip_tags($yfM['content'])))) >= 700, true);
