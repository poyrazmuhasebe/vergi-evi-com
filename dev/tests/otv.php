<?php
declare(strict_types=1);

/** ÖTV (binek otomobil) testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Otv\Calculator as Otv;

$kod = static fn (string $k, string $d): string => $d;
$op = Otv::params($kod, new DateTimeImmutable('2026-12-02')); // 2026 tutarları (asgari 100.000 TL)
$ov = static fn (array $r): array => [$r['oran'], $r['otv'], $r['kdv'], $r['toplam']];
$dl = static fn (string $t, ?float $cc, ?float $kw): array => Otv::dilimler($t, $cc, $kw, $op)['dilimler'];
$eq('otv varsayılan tarife geçerli', Otv::gecerli(json_decode(Otv::VARSAYILAN_TARIFE, true)), true);

// İçerikteki örnekler (ileri hesap)
$near('otv 1400 cm³ 600 bin', $ov(Otv::ileri(600000, $dl('icten', 1368, null), $op)), [70, 420000, 204000, 1224000]);
$near('otv 1600 cm³ 1 milyon', $ov(Otv::ileri(1000000, $dl('icten', 1598, null), $op)), [80, 800000, 360000, 2160000]);
$near('otv elektrikli 150 kW', $ov(Otv::ileri(1200000, $dl('ev', null, 150), $op)), [25, 300000, 300000, 1800000]);
$r = Otv::ileri(350000, $dl('ev', null, 150), $op);
$near('otv asgari maktu', [$r['oranla'], $r['otv'], $r['kdv'], $r['toplam']], [87500, 100000, 90000, 540000]);
$eq('otv asgari işareti', $r['asgariUyg'], true);
// Ters hesap
$near('otv ters 1600 cm³', [Otv::geri(2160000, $dl('icten', 1598, null), $op)['matrah'], Otv::geri(2160000, $dl('icten', 1598, null), $op)['otv']], [1000000, 800000]);
$near('otv ters asgari', Otv::geri(540000, $dl('ev', null, 150), $op)['matrah'], 350000);
$near('otv ters dilim sınırı dahil', Otv::geri(1326000, $dl('icten', 1400, null), $op)['matrah'], 650000);

// Kenar: dilim sınırı dahil/aşan, hibrit ve şarj edilebilir hibrit kuralları
$near('otv sınır dahil', Otv::ileri(650000, $dl('icten', 1400, null), $op)['oran'], 70);
$near('otv sınır aşan', Otv::ileri(650000.01, $dl('icten', 1400, null), $op)['oran'], 75);
$near('otv hibrit 1.8 lt 70 kW', Otv::ileri(1200000, $dl('hibrit', 1798, 70), $op)['oran'], 70);
$near('otv hibrit 1.8 lt 40 kW', Otv::ileri(1200000, $dl('hibrit', 1798, 40), $op)['oran'], 150);
$near('otv benzinli 1.8 lt', Otv::ileri(1200000, $dl('icten', 1798, 70), $op)['oran'], 150);
$near('otv 2.5 lt hibrit 120 kW', Otv::ileri(2000000, $dl('hibrit', 2487, 120), $op)['oran'], 170);
$near('otv 3.0 lt', Otv::ileri(2000000, $dl('hibrit', 2996, 120), $op)['oran'], 220);
$near('otv phev 1.5 lt', [Otv::ileri(1300000, $dl('phev', 1498, 80), $op)['oran'], Otv::ileri(1400000, $dl('phev', 1498, 80), $op)['oran']], [45, 75]);
$near('otv phev 1.8 lt sınır dahil', [Otv::ileri(1300000, $dl('phev', 1798, 80), $op)['oran'], Otv::ileri(1350000, $dl('phev', 1798, 80), $op)['oran']], [85, 85]);
// Kararda satırı olmayan şarj edilebilir hibrit boşlukları: tahmini hesap yok, uyarı (beta-dogrulama-2026-12 §1)
$eq('otv phev 1.8 lt dilimleri kapalı', $dl('phev', 1798, 80), [[1350000.0, 85.0]]);
$eq('otv phev boşluk matrah', $err(fn () => Otv::ileri(1350000.01, $dl('phev', 1798, 80), $op)), Otv::boslukMatrah(1350000));
$eq('otv phev boşluk önek', str_starts_with(Otv::boslukMatrah(1350000), Otv::BOSLUK_MATRAH_HATA) && str_contains(Otv::boslukMatrah(1350000), '1.350.000'), true);
$eq('otv phev boşluk ters', $err(fn () => Otv::geri(3000000, $dl('phev', 1798, 80), $op)), Otv::boslukMatrah(1350000, (1350000 * 1.85) * 1.2));
$near('otv phev ters sınırda', Otv::geri(2997000, $dl('phev', 1798, 80), $op)['matrah'], 1350000);
$eq('otv phev boşluk cc', $err(fn () => Otv::dilimler('phev', 1995, 30, $op)), Otv::boslukCc(1800));
$eq('otv phev boşluk cc metni', str_contains(Otv::boslukCc(1800), '1.800 cm³') && str_starts_with(Otv::boslukCc(1800), Otv::BOSLUK_CC_HATA), true);
$eq('otv form phev boşluk cc', Otv::form(['tip' => 'phev', 'cc' => '1.995', 'kw' => '30', 'fiyat' => '1.000.000'], $op)['hataAlan'], ['cc']);
$f = Otv::form(['tip' => 'phev', 'cc' => '1.798', 'kw' => '80', 'fiyat' => '1.400.000'], $op);
$eq('otv form phev boşluk matrah', [$f['hataAlan'], $f['sonuc'], str_starts_with((string) $f['hata'], Otv::BOSLUK_MATRAH_HATA)], [['fiyat'], null, true]);
$eq('otv phev 1.5 lt açık (boşluk yok)', Otv::ileri(5000000, $dl('phev', 1498, 80), $op)['oran'], 75.0);
$near('otv ev 200 kW', Otv::ileri(2000000, $dl('ev', null, 200), $op)['oran'], 75);

// Hatalar
$eq('otv ters sıçrama aralığı', $err(fn () => Otv::geri(1340000, $dl('icten', 1400, null), $op)), Otv::aralikHata(650000, 1326000, 1365000));
$eq('otv hata cc', $err(fn () => Otv::dilimler('icten', null, null, $op)), Otv::CC_HATA);
$eq('otv hata kw', $err(fn () => Otv::dilimler('ev', null, 0, $op)), Otv::KW_HATA);
$eq('otv hata düşük fiyat', $err(fn () => Otv::geri(100000, $dl('ev', null, 150), $op)), Otv::DUSUK_HATA);
$eq('otv hata fiyat', $err(fn () => Otv::ileri(0, $dl('ev', null, 150), $op)), Otv::FIYAT_HATA);

// Form
$eq('otv form boş', [Otv::form([], $op)['girdi'], Otv::form([], $op)['sonuc']], [false, null]);
$near('otv form ileri', Otv::form(['tip' => 'icten', 'cc' => '1.598', 'fiyat' => '1.000.000'], $op)['sonuc']['toplam'] ?? null, 2160000);
$near('otv form geri', Otv::form(['yon' => 'geri', 'tip' => 'ev', 'kw' => '150', 'fiyat' => '1.800.000'], $op)['sonuc']['matrah'] ?? null, 1200000);
$eq('otv form biçim', Otv::form(['fiyat' => '1a', 'cc' => '1400'], $op)['hataAlan'], ['fiyat']);
$eq('otv form cc eksik', Otv::form(['fiyat' => '1000000'], $op)['hataAlan'], ['cc']);
$eq('otv bozuk tarife', Otv::params(static fn (string $k, string $d): string => $k === 'otv_tarife' ? '{"icten":[]}' : $d)['tarife'], json_decode(Otv::VARSAYILAN_TARIFE, true));
// Asgari maktu kapalı (0) → oranla
$near('otv asgari kapalı', Otv::ileri(350000, $dl('ev', null, 150), ['asgari' => 0.0] + $op)['otv'], 87500);
// Ters hesapta ÖTV ve oranla ÖTV aynı (yuvarlanmış) matrahtan: EV 200 kW, 3.000.000 TL
$r = Otv::geri(3000000, $dl('ev', null, 200), $op);
$near('otv ters yuvarlama tutarlı', [$r['otv'], $r['oranla'], round($r['matrah'] + $r['otv'] + $r['kdv'], 2)], [round($r['matrah'] * 0.65, 2), round($r['matrah'] * 0.65, 2), 3000000]);
// İçerik: boşluk durumunda hesap yapılmadığı, madde numarası ve son kontrol tarihi; araç denetimden geçti (2026-12-02), live
$otvMeta = require dirname(__DIR__, 2) . '/app/tools/otv/meta.php';
$eq('otv içerik notları', [str_contains($otvMeta['content'], 'Kararda satır yok'), str_contains($otvMeta['content'], 'genel hibrit'), str_contains($otvMeta['content'], 'Son kontrol tarihi: 02.12.2026'), $otvMeta['status']], [true, false, true, 'live']);

// Denetim (docs/denetim/otv-denetimi.md §2): 30 elle hesap vakası — [tip, cc, kw, fiyat, oran, ÖTV, KDV, anahtar teslim] (null = denetimde verilmedi)
foreach ([
    'V1' => ['icten', 1300, null, 600000, 70, 420000, 204000, 1224000],
    'V2' => ['icten', 1400, null, 650000, 70, 455000, 221000, 1326000],
    'V3' => ['icten', 1400, null, 650000.01, 75, 487500.01, 227500.00, 1365000.02],
    'V4' => ['icten', 1401, null, 1000000, 80, 800000, 360000, 2160000],
    'V5' => ['icten', 1600, null, 1650000, 90, 1485000, 627000, 3762000],
    'V6' => ['icten', 1601, null, 1650000, 150, 2475000, 825000, 4950000],
    'V7' => ['hibrit', 1798, 60, 1250000, 70, 875000, 425000, 2550000],
    'V8' => ['hibrit', 1798, 50, 1250000, 150, 1875000, null, 3750000],
    'V9' => ['hibrit', 1801, 60, 1250000, 150, 1875000, null, 3750000],
    'V10' => ['icten', 2500, null, 2000000, 220, 4400000, 1280000, 7680000],
    'V11' => ['hibrit', 2487, 101, 1700000, 170, 2890000, 918000, 5508000],
    'V12' => ['hibrit', 2501, 150, 1700000, 220, 3740000, null, 6528000],
    'V13' => ['phev', 1598, 80, 1350000, 45, 607500, 391500, 2349000],
    'V14' => ['phev', 1598, 80, 1400000, 75, 1050000, 490000, 2940000],
    'V15' => ['phev', 1700, 80, 1000000, 85, 850000, 370000, 2220000],
    'V16' => ['ev', null, 150, 1200000, 25, 300000, 300000, 1800000],
    'V17' => ['ev', null, 150, 350000, 25, 100000, 90000, 540000],
    'V18' => ['ev', null, 150, 400000, 25, 100000, null, 600000],
    'V19' => ['ev', null, 160, 1650000, 25, 412500, null, 2475000],
    'V20' => ['ev', null, 160.5, 1650000, 65, 1072500, 544500, 3267000],
    'V21' => ['ev', null, 200, 1700000, 75, 1275000, 595000, 3570000],
] as $ad => [$t, $cc, $kw, $m, $o, $otv, $kdv, $at]) {
    $r = Otv::ileri($m, $dl($t, $cc === null ? null : (float) $cc, $kw === null ? null : (float) $kw), $op);
    $near("otv denetim $ad", [$r['oran'], $r['otv'], $kdv === null ? null : $r['kdv'], $r['toplam']], [$o, $otv, $kdv, $at]);
}
$eq('otv denetim V17 asgari / V18 oranla', [Otv::ileri(350000, $dl('ev', null, 150), $op)['asgariUyg'], Otv::ileri(400000, $dl('ev', null, 150), $op)['asgariUyg']], [true, false]);
foreach ([
    'G1' => ['icten', 1500, null, 2160000, 1000000, 80],
    'G2' => ['icten', 1300, null, 1224000, 600000, 70],
    'G3' => ['icten', 1400, null, 1326000, 650000, 70],
    'G5' => ['ev', null, 150, 540000, 350000, 25],
    'G6' => ['ev', null, 150, 600000, 400000, 25],
    'G7' => ['icten', 3000, null, 7680000, 2000000, 220],
    'G8' => ['phev', 1700, 80, 2997000, 1350000, 85],
    'G9' => ['hibrit', 1798, 60, 2550000, 1250000, 70],
] as $ad => [$t, $cc, $kw, $f, $m, $o]) {
    $r = Otv::geri($f, $dl($t, $cc === null ? null : (float) $cc, $kw === null ? null : (float) $kw), $op);
    $near("otv denetim $ad", [$r['matrah'], $r['oran']], [$m, $o]);
}
$eq('otv denetim G4 sıçrama', $err(fn () => Otv::geri(1340000, $dl('icten', 1400, null), $op)), Otv::aralikHata(650000, 1326000, 1365000));

// 2027 asgari maktu ÖTV: 599 Sıra No. VUK GT (RG 24.11.2026/33440) YDO %27,83 → 100.000 × 1,2783 = 127.830, 100 TL'yi aşmayan kesir atılır → 127.800
$op27 = Otv::params($kod, new DateTimeImmutable('2027-01-02'));
$eq('otv 2027 asgari', [$op27['asgari'], $op27['asgariBaslangic']], [127800.0, '01.01.2027']);
$eq('otv 2026 son gün asgari', [Otv::params($kod, new DateTimeImmutable('2026-12-31'))['asgari'], $op['asgariBaslangic']], [100000.0, '31.07.2026']);
$eq('otv 2027 1 Ocak asgari', Otv::params($kod, new DateTimeImmutable('2027-01-01'))['asgari'], 127800.0);
$r = Otv::ileri(350000, $dl('ev', null, 150), $op27);
$near('otv 2027 EV 350 bin', [$r['oranla'], $r['otv'], $r['kdv'], $r['toplam']], [87500, 127800, 95560, 573360]);
$eq('otv 2027 asgari işareti', [$r['asgariUyg'], Otv::ileri(511200, $dl('ev', null, 150), $op27)['asgariUyg'], Otv::ileri(511100, $dl('ev', null, 150), $op27)['asgariUyg']], [true, false, true]);
$near('otv 2027 ters asgari', Otv::geri(573360, $dl('ev', null, 150), $op27)['matrah'], 350000);
$near('otv 2027 büyük araç etkilenmez', Otv::ileri(1000000, $dl('icten', 1598, null), $op27)['toplam'], 2160000);
$near('otv 2027 form (JS kapalı)', Otv::form(['tip' => 'ev', 'kw' => '150', 'fiyat' => '350.000'], $op27)['sonuc']['toplam'] ?? null, 573360);
// Panel: temel değere 2027'den sonra/aynı gün başlayan dönemli kayıt girilmişse o kullanılır; bozuk tarihçe → varsayılan tarihçe
$eq('otv asgari panel dönemli kaydı', Otv::params(static fn (string $k, string $d): string => $k === 'otv_asgari_maktu' ? '130000' : $d, new DateTimeImmutable('2027-02-01'), '2027-01-01')['asgari'], 130000.0);
$eq('otv asgari panel 2026 değeri', Otv::params(static fn (string $k, string $d): string => $k === 'otv_asgari_maktu' ? '0' : $d, new DateTimeImmutable('2026-12-02'))['asgari'], 0.0);
$eq('otv asgari bozuk tarihçe', Otv::params(static fn (string $k, string $d): string => $k === 'otv_asgari_maktu_tarihcesi' ? '[["2027-13",5]' : $d, new DateTimeImmutable('2027-01-02'))['asgari'], 127800.0);
$eq('otv asgari tarihçe yeni yıl', Otv::asgari(100000, '[["2027-01-01",127800],["2028-01-01",150000]]', '2028-03-01'), [150000.0, '01.01.2028']);
$eq('otv tarihçe doğrulama', [Otv::tarihce('[["2027-01-01",127800]]'), Otv::tarihce('[["2027-01-01",-1]]'), Otv::tarihce('[["2028-01-01",1],["2027-01-01",2]]')], [[['2027-01-01', 127800.0]], null, null]);
// Gerçek parametre yolu (Tax): hesap tarihi = seçili dönem / bugün
App\Core\Tax::setDate(new DateTimeImmutable('2027-01-02'));
$eq('otv Tax 2027 asgari', Otv::params()['asgari'], 127800.0);
App\Core\Tax::setDate(new DateTimeImmutable('2026-12-02'));
$eq('otv Tax 2026 asgari', Otv::params()['asgari'], 100000.0);
App\Core\Tax::setDate(null);
$eq('otv içerik 2027', [str_contains($otvMeta['content'], '127.800 TL'), str_contains($otvMeta['content'], 'parametre olarak güncellenecektir'), str_contains($otvMeta['content'], '%27,83')], [true, false, true]);

// Motor hacmi litre girişi: 50 cm³'ün altı ayrı hata (2.0 lt araç sessizce %80'e düşmesin)
foreach (['2.0', '2,0', '1,6', '16', '2', '49'] as $g) {
    $f = Otv::form(['tip' => 'icten', 'cc' => $g, 'fiyat' => '1.000.000'], $op);
    $eq("otv litre girişi $g", [$f['hata'], $f['hataAlan'], $f['sonuc']], [Otv::CC_LITRE_HATA, ['cc'], null]);
}
$eq('otv litre hibrit/phev', [$err(fn () => Otv::dilimler('hibrit', 1.8, 60, $op)), $err(fn () => Otv::dilimler('phev', 1.6, 60, $op))], [Otv::CC_LITRE_HATA, Otv::CC_LITRE_HATA]);
$eq('otv cc 0 / negatif / üst', [$err(fn () => Otv::dilimler('icten', 0, null, $op)), $err(fn () => Otv::dilimler('icten', -5, null, $op)), $err(fn () => Otv::dilimler('icten', 10001, null, $op))], [Otv::CC_HATA, Otv::CC_HATA, Otv::CC_HATA]);
$near('otv cc 50 alt sınır kabul', Otv::ileri(600000, $dl('icten', 50, null), $op)['oran'], 70);
$near('otv 2.0 lt doğru giriş 1.998', $ov(Otv::ileri(1000000, $dl('icten', 1998, null), $op)), [150, 1500000, 500000, 3000000]);
$eq('otv elektrikli cc denetlenmez', Otv::dilimler('ev', 2, 150, $op)['dilimler'][0], [1650000.0, 25.0]);

// Motosiklet kipi (docs/arastirma/yeni-araclar/kip-otv-motosiklet.md §4; oranlar GİB (II) sayılı liste 31.07.2026, 87.11): matrah dilimi yok, asgari yok
$m = static fn (array $q): array => Otv::form(['arac' => 'motosiklet'] + $q, $op);
$mv = static fn (array $f): array => [$f['sonuc']['oran'] ?? null, $f['sonuc']['otv'] ?? null, $f['sonuc']['kdv'] ?? null, $f['sonuc']['toplam'] ?? null];
$eq('otv moto varsayılan tarife geçerli', [Otv::gecerliMoto(json_decode(Otv::VARSAYILAN_TARIFE_MOTO, true)), $op['moto']], [true, json_decode(Otv::VARSAYILAN_TARIFE_MOTO, true)]);
$meta = require dirname(__DIR__, 2) . '/app/tools/otv/meta.php';
$eq('otv moto meta parametresi = kod varsayılanı', array_values(array_filter($meta['settings'], static fn (array $r): bool => $r[0] === 'otv_tarife_motosiklet'))[0][1] ?? null, Otv::VARSAYILAN_TARIFE_MOTO);
$near('otv moto 1 125 cm³', $mv($m(['mtip' => 'icten', 'cc' => '125', 'fiyat' => '100.000'])), [8, 8000, 21600, 129600]);
$near('otv moto 2 250 cm³ sınır dahil', $mv($m(['mtip' => 'icten', 'cc' => '250', 'fiyat' => '150.000'])), [8, 12000, 32400, 194400]);
$near('otv moto 3 251 cm³', $mv($m(['mtip' => 'icten', 'cc' => '251', 'fiyat' => '400.000'])), [37, 148000, 109600, 657600]);
$near('otv moto 4 elektrikli 15 kW', $mv($m(['mtip' => 'ev', 'kw' => '15', 'fiyat' => '80.000'])), [3, 2400, 16480, 98880]);
$near('otv moto 5 elektrikli 25 kW', $mv($m(['mtip' => 'ev', 'kw' => '25', 'fiyat' => '300.000'])), [37, 111000, 82200, 493200]);
$f = $m(['yon' => 'geri', 'mtip' => 'icten', 'cc' => '250', 'fiyat' => '194.400']);
$near('otv moto 6 ters 250 cm³', [$f['sonuc']['matrah'] ?? null, $f['sonuc']['otv'] ?? null, $f['sonuc']['kdv'] ?? null], [150000, 12000, 32400]);
$near('otv moto 7 ters 25 kW', $m(['yon' => 'geri', 'mtip' => 'ev', 'kw' => '25', 'fiyat' => '493.200'])['sonuc']['matrah'] ?? null, 300000);
$near('otv moto 8 pedal', $mv($m(['mtip' => 'pedal', 'fiyat' => '30.000'])), [3, 900, 6180, 37080]);
$eq('otv moto 9 cc boş', [$m(['mtip' => 'icten', 'fiyat' => '100.000'])['hata'], $m(['mtip' => 'icten', 'fiyat' => '100.000'])['hataAlan']], [Otv::MOTO_CC_HATA, ['cc']]);
// Sınırlar ve gruplar
$near('otv moto 20 kW sınır dahil / 20,01', [$m(['mtip' => 'ev', 'kw' => '20', 'fiyat' => '1000'])['sonuc']['oran'], $m(['mtip' => 'ev', 'kw' => '20,01', 'fiyat' => '1000'])['sonuc']['oran']], [3, 37]);
$near('otv moto 250,5 cm³', $m(['mtip' => 'icten', 'cc' => '250,5', 'fiyat' => '1000'])['sonuc']['oran'], 37);
$eq('otv moto grup metinleri', [Otv::motosikletDilimler('icten', 125, null, $op), Otv::motosikletDilimler('icten', 1200, null, $op)['grup'], Otv::motosikletDilimler('ev', null, 25, $op)['grup']], [
    ['dilimler' => [[null, 8.0]], 'grup' => 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi 250 cm³\'ü geçmeyen'],
    'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi 250 cm³\'ü geçen', 'Sadece elektrik motorlu motosiklet (8711.60.90), motor gücü 20 kW\'ı geçen']);
$eq('otv moto pedal cc/kW istemez', Otv::motosikletDilimler('pedal', null, null, $op)['dilimler'], [[null, 3.0]]);
$eq('otv moto icten kW yok sayılır / ev cc yok sayılır', [Otv::motosikletDilimler('icten', 125, 99999, $op)['dilimler'], Otv::motosikletDilimler('ev', 99999, 10, $op)['dilimler']], [[[null, 8.0]], [[null, 3.0]]]);
// Asgari maktu ÖTV motosiklete uygulanmaz (2026 ve 2027)
$f = Otv::form(['arac' => 'motosiklet', 'mtip' => 'ev', 'kw' => '5', 'fiyat' => '50.000'], $op27);
$near('otv moto asgari yok (2027)', [$f['sonuc']['otv'], $f['sonuc']['asgariUyg'] ? 1 : 0, $f['sonuc']['toplam']], [1500, 0, 61800]);
$near('otv moto ters ucuz fiyat', $m(['yon' => 'geri', 'mtip' => 'icten', 'cc' => '50', 'fiyat' => '12.960'])['sonuc']['matrah'] ?? null, 10000);
// Ters hesap kuruş tutarlılığı (geriPaket): matrah + ÖTV + KDV = fiyat
$f = $m(['yon' => 'geri', 'mtip' => 'icten', 'cc' => '650', 'fiyat' => '777.777,77']);
$near('otv moto ters kuruş', [round($f['sonuc']['matrah'] + $f['sonuc']['otv'] + $f['sonuc']['kdv'], 2), $f['sonuc']['otv']], [777777.77, round($f['sonuc']['matrah'] * 0.37, 2)]);
// Hatalar: litre girişi, sınırlar, tür
foreach (['1,2', '1.2', '0,125', '19'] as $g) {
    $f = $m(['mtip' => 'icten', 'cc' => $g, 'fiyat' => '100.000']);
    $eq("otv moto litre girişi $g", [$f['hata'], $f['hataAlan'], $f['sonuc']], [Otv::MOTO_CC_LITRE_HATA, ['cc'], null]);
}
$near('otv moto cc 20 alt sınır kabul', $m(['mtip' => 'icten', 'cc' => '20', 'fiyat' => '1000'])['sonuc']['oran'], 8);
$eq('otv moto cc üst / 0', [$m(['mtip' => 'icten', 'cc' => '3.001', 'fiyat' => '1000'])['hata'], $m(['mtip' => 'icten', 'cc' => '0', 'fiyat' => '1000'])['hata']], [Otv::MOTO_CC_HATA, Otv::MOTO_CC_HATA]);
$eq('otv moto kW hatası', [$m(['mtip' => 'ev', 'kw' => '0', 'fiyat' => '1000'])['hataAlan'], $m(['mtip' => 'ev', 'kw' => '501', 'fiyat' => '1000'])['hata'], $m(['mtip' => 'ev', 'fiyat' => '1000'])['hata']], [['kw'], Otv::MOTO_KW_HATA, Otv::MOTO_KW_HATA]);
$eq('otv moto tür hatası (otomobil türü)', [$m(['mtip' => 'phev', 'cc' => '250', 'fiyat' => '1000'])['hata'], $m(['mtip' => 'hibrit', 'cc' => '250', 'fiyat' => '1000'])['hata']], [Otv::TIP_HATA, Otv::TIP_HATA]);
$eq('otv moto fiyat hatası', [$m(['mtip' => 'pedal', 'fiyat' => '0'])['hataAlan'], $m(['mtip' => 'pedal', 'fiyat' => '1x'])['hata']], [['fiyat'], Otv::BICIM_HATA]);
// arac yok/bilinmeyen → otomobil (mevcut davranış); motosiklette tip, otomobilde mtip yok sayılır
$eq('otv moto arac varsayılanı', [Otv::form(['fiyat' => '1'], $op)['in']['arac'], Otv::form(['arac' => 'x', 'fiyat' => '1'], $op)['in']['arac']], ['otomobil', 'otomobil']);
$near('otv otomobil mtip yok sayılır', Otv::form(['tip' => 'icten', 'mtip' => 'pedal', 'cc' => '1.598', 'fiyat' => '1.000.000'], $op)['sonuc']['toplam'] ?? null, 2160000);
$near('otv moto tip yok sayılır', $m(['tip' => 'phev', 'mtip' => 'icten', 'cc' => '125', 'fiyat' => '100.000'])['sonuc']['toplam'] ?? null, 129600);
// Panel tarifesi: geçerli değişiklik uygulanır, bozuk → varsayılan
$pm = static fn (string $j): array => Otv::params(static fn (string $k, string $d): string => $k === 'otv_tarife_motosiklet' ? $j : $d, new DateTimeImmutable('2026-12-02'))['moto'];
$eq('otv moto panel tarifesi', Otv::motosikletDilimler('icten', 300, null, ['moto' => $pm('{"icten":[[250,8],[500,20],[null,40]],"ev":[[20,3],[null,37]],"pedal":0}')] + $op), ['dilimler' => [[null, 20.0]], 'grup' => 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi 250 cm³\'ü geçen, 500 cm³\'ü geçmeyen']);
$def = json_decode(Otv::VARSAYILAN_TARIFE_MOTO, true);
foreach (['{"icten":[[250,8]],"ev":[[null,3]],"pedal":3}', '{"icten":[[null,8],[250,37]],"ev":[[null,3]],"pedal":3}', '{"icten":[[250,8],[null,37]],"ev":[[null,3]]}',
    '{"icten":[[250,"8"],[null,37]],"ev":[[null,3]],"pedal":3}', '{"icten":[[250,8],[200,9],[null,37]],"ev":[[null,3]],"pedal":3}', '[1]', 'bozuk'] as $i => $j) {
    $eq("otv moto bozuk tarife $i", $pm($j), $def);
}
// İçerik: motosiklet bölümü, oranlar ve SSS
$eq('otv moto içerik', [str_contains($meta['content'], '<h2>Motosiklette ÖTV</h2>'), str_contains($meta['content'], '8711.60.90.00.12'), str_contains($meta['content'], '129.600 TL'),
    count(array_filter($meta['faq'], static fn (array $q): bool => str_contains($q['q'], 'otosiklet'))) >= 2, count($meta['faq']) >= 6 && count($meta['faq']) <= 10], [true, true, true, true, true]);
