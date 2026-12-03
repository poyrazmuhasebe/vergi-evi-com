<?php
declare(strict_types=1);

/**
 * Şirket Kuruluş ve Ticaret Sicili Masrafı (app/tools/sirketkurulus): docs/arastirma/yeni-araclar/p2-ito-harc.md §E'deki 13 test vakası
 * (İTO 2026 tutarları; toplamlar analiz betiğiyle hesaplanmıştı), kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Sirketkurulus\Calculator as Sk;

$skP = Sk::params();
$eq('sirketkurulus parametreleri (2026)', [$skP['ts_harc_tescil_sermaye'], $skP['ts_harc_temsilci_sermaye'], $skP['ts_harc_tasdikname'],
    $skP['ttsg_kelime_sirket_kurulus'], $skP['ttsg_kelime_sirket'], $skP['ito_ilan_gideri'], $skP['rekabet_payi_onbinde'], $skP['asgari_ucret_brut']],
    [35354.5, 8598.8, 895.8, 2.48, 5.53, 250.0, 4.0, 33030.0]);
$skQ = static fn (array $q): array => Sk::hesapla(Sk::girdi($q + ['oda' => 'ito', 'temsilci' => '1']));

$skVakalar = [
    // ad, girdi, genel toplam, [kontrol edilecek kalemler]
    ['T1 limited kuruluş 50.000, 1.500 kelime', ['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '50.000', 'kelime' => '1.500'], 8910.00,
        ['harc_toplam' => 0, 'ttsg_ilan' => 3720, 'oda_hizmet' => 5170, 'rekabet_payi' => 20, 'istisna_123' => 1]],
    ['T2 anonim kuruluş 250.000, 2.500 kelime', ['tur' => 'anonim', 'islem' => 'kurulus', 'sermaye' => '250.000', 'kelime' => '2500'], 11470.00,
        ['ttsg_ilan' => 6200, 'rekabet_payi' => 100, 'oda_hizmet' => 5170]],
    ['T3 gerçek kişi kuruluş', ['tur' => 'gercek', 'islem' => 'kurulus'], 7319.90,
        ['harc_tescil' => 5466.10, 'tasdikname' => 895.80, 'ttsg_ilan' => 708, 'oda_hizmet' => 250]],
    ['T4 kollektif kuruluş, 1 temsilci, 800 kelime', ['tur' => 'kollektif', 'islem' => 'kurulus', 'kelime' => '800'], 22699.80,
        ['harc_tescil' => 15688.40, 'harc_temsilci' => 3881.60, 'ttsg_ilan' => 1984]],
    ['T5 limited şube, 1 temsilci, 300 kelime', ['tur' => 'limited', 'islem' => 'sube', 'kelime' => '300'], 46758.10,
        ['harc_tescil' => 35354.50, 'harc_temsilci' => 8598.80, 'tasdikname' => 895.80, 'ttsg_ilan' => 1659]],
    ['T6 limited değişiklik, 200 kelime', ['tur' => 'limited', 'islem' => 'degisiklik', 'kelime' => '200'], 9954.80, ['harc_degisiklik' => 8598.80, 'ttsg_ilan' => 1106]],
    ['T7 limited terkin, 150 kelime', ['tur' => 'limited', 'islem' => 'terkin', 'kelime' => '150'], 3787.00, ['harc_terkin' => 2707.50, 'ttsg_ilan' => 829.50]],
    ['T8 gerçek kişi kayıt silme', ['tur' => 'gercek', 'islem' => 'terkin', 'kelime' => '100'], 1303.00, ['harc_terkin' => 1053, 'ttsg_ilan' => 0]],
    ['T9 kooperatif kuruluş, 2.000 kelime', ['tur' => 'kooperatif', 'islem' => 'kurulus', 'kelime' => '2000'], 8730.00, ['ttsg_ilan' => 3560, 'harc_toplam' => 0]],
    ['T9b kadın/engelli girişimi kooperatifi', ['tur' => 'kooperatif', 'islem' => 'kurulus', 'kelime' => '2000', 'kadin_koop' => '1'], 5170.00, ['ttsg_ilan' => 0]],
    ['T10 limited merkez nakli, 250 kelime', ['tur' => 'limited', 'islem' => 'merkez_nakli', 'kelime' => '250'], 37882.80,
        ['harc_tescil' => 35354.50, 'harc_temsilci' => 0, 'ttsg_ilan' => 1382.50]],
    ['T11 gerçek kişi değişiklik, 100 kelime', ['tur' => 'gercek', 'islem' => 'degisiklik', 'kelime' => '100'], 3510.50, ['harc_degisiklik' => 2707.50, 'ttsg_ilan' => 553]],
    ['T12 limited pay devri, 200 kelime', ['tur' => 'limited', 'islem' => 'pay_devri', 'kelime' => '200'], 4796.00, ['harc_toplam' => 0, 'oda_islem_ucreti' => 3440]],
    ['T13 limited sermaye artırımı +50.000, 300 kelime', ['tur' => 'limited', 'islem' => 'sermaye_artirimi', 'sermaye' => '50.000', 'kelime' => '300'], 5369.00,
        ['rekabet_payi' => 20, 'oda_islem_ucreti' => 3440, 'ttsg_ilan' => 1659]],
];
foreach ($skVakalar as [$ad, $q, $toplam, $kalem]) {
    $r = $skQ($q);
    $near("sirketkurulus {$ad}", array_merge(['genel_toplam' => $r['genel_toplam']], array_map(static fn ($k) => $r[$k], array_combine(array_keys($kalem), array_keys($kalem)))), array_merge(['genel_toplam' => $toplam], $kalem));
}
// T13 sermayeartirimi aracıyla ortak: Rekabet payı aynı
$near('sirketkurulus T13 = sermayeartirimi Rekabet payı', $skQ(['tur' => 'limited', 'islem' => 'sermaye_artirimi', 'sermaye' => '50.000'])['rekabet_payi'],
    App\Tools\Sermayeartirimi\Calculator::hesapla(App\Tools\Sermayeartirimi\Calculator::girdi(['sirket' => 'limited', 'mevcut' => '50.000', 'yeni' => '100.000', 'artirim' => 'nakdi']))['rekabet_payi']);

// Kenar durumlar
$r = $skQ(['tur' => 'limited', 'islem' => 'sube', 'kelime' => '300', 'temsilci' => '3']);
$near('sirketkurulus şube 3 temsilci', [$r['temsilci_uygulanan'], $r['harc_temsilci']], [3, 25796.40]);
$r = $skQ(['tur' => 'limited', 'islem' => 'sube', 'kelime' => '300', 'temsilci' => '0']);
$near('sirketkurulus şube 0 temsilci', [$r['harc_temsilci'], $r['genel_toplam']], [0, 38159.30]);
$r = $skQ(['tur' => 'anonim', 'islem' => 'tasfiye', 'kelime' => '400', 'temsilci' => '2']);
$near('sirketkurulus anonim tasfiye 2 memur', [$r['harc_degisiklik'], $r['harc_temsilci'], $r['ttsg_ilan'], $r['genel_toplam']], [8598.80, 17197.60, 2212, 28258.40]);
$r = $skQ(['tur' => 'komandit', 'islem' => 'temsilci', 'kelime' => '50', 'temsilci' => '2']);
$near('sirketkurulus komandit temsilci 2 kişi', [$r['harc_temsilci'], $r['ttsg_ilan'], $r['genel_toplam']], [7763.20, 276.50, 8289.70]);
$r = $skQ(['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '50.000', 'kelime' => '1500', 'imza' => '2', 'oda_kayit' => '5.000']);
$near('sirketkurulus imza beyanı + kayıt ücreti', [$r['oda_imza'], $r['genel_toplam']], [3440, 17350]);
$r = $skQ(['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '50.000', 'kelime' => '1500', 'oda' => 'diger', 'oda_ucret' => '7.550']);
$near('sirketkurulus diğer oda (oda ücreti girdi)', [$r['oda_hizmet'], $r['oda_ilan_gideri'], $r['genel_toplam']], [7550, 0, 11290]);
$r = $skQ(['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '30.000', 'kelime' => '1000']);
$eq('sirketkurulus asgari sermaye altı', [$r['asgari_alti'], $r['asgari_sermaye']], [1.0, 50000.0]);
$near('sirketkurulus kayıt ücreti aralığı (2026)', [$r['oda_kayit_alt'], $r['oda_kayit_ust']], [3303, 16515]);
$near('sirketkurulus kuruş: 1.234.567 sermaye, 333 kelime', [($x = $skQ(['tur' => 'anonim', 'islem' => 'kurulus', 'sermaye' => '1.234.567', 'kelime' => '333']))['rekabet_payi'], $x['ttsg_ilan']], [493.83, 825.84]);

// Notlar
$s = Sk::sorgu(['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '50.000', 'kelime' => '', 'oda' => 'ito', 'temsilci' => '1']);
$eq('sirketkurulus not: istisna + kelime yok', [str_contains($s['notlar'][0], 'md. 123/2'), str_contains($s['notlar'][1], 'kelime sayısını girmediğiniz')], [true, true]);
$s = Sk::sorgu(['tur' => 'gercek', 'islem' => 'terkin', 'oda' => 'ito', 'temsilci' => '1']);
$eq('sirketkurulus not: terk ilanı ücretsiz', $s['notlar'], ['İşin bırakılmasına ilişkin terk ilanı TTSG\'de ücretsiz yayımlanır (5174 sayılı Kanun md. 10).']);

// Hatalar
$eq('sirketkurulus hata: sermaye yok', [($s = Sk::sorgu(['tur' => 'limited', 'islem' => 'kurulus', 'sermaye' => '']))['hata'], $s['hataAlan']],
    ['Sermaye tutarını girin (kuruluşta esas sermaye, artırımda artırılan tutar).', 'sermaye']);
$eq('sirketkurulus hata: anonim pay devri', [($s = Sk::sorgu(['tur' => 'anonim', 'islem' => 'pay_devri']))['hata'], $s['hataAlan']],
    ['Pay devri tescili limited şirket içindir; anonim şirkette pay devri ticaret siciline tescil edilmez.', 'islem']);
$eq('sirketkurulus hata: kollektif sermaye artırımı', [($s = Sk::sorgu(['tur' => 'kollektif', 'islem' => 'sermaye_artirimi', 'sermaye' => '10']))['hataAlan'], $s['hata']],
    ['islem', 'Sermaye artırımı hesabı limited, anonim şirket ve kooperatif içindir; kollektif, komandit şirket ve şahıs işletmesinde "Değişiklik" işlemini seçin.']);
// Denetim Y2-A m8: kooperatif sermaye artırımı harçtan müstesna (HK 123/2), Rekabet payı yok, sermaye girilmesi gerekmez
$r = $skQ(['tur' => 'kooperatif', 'islem' => 'sermaye_artirimi', 'kelime' => '300']);
$near('sirketkurulus kooperatif sermaye artırımı', [$r['harc_toplam'], $r['rekabet_payi'], $r['ttsg_ilan'], $r['oda_islem_ucreti'], $r['genel_toplam']], [0, 0, 855, 3440, 4545]);
// Denetim Y2-A M6: damga istisnası (DVK (2) s. tablo IV-16) yalnız anonim/limited kuruluş, sermaye artırımı, pay devri
$skD = static fn (string $t, string $i): float => $skQ(['tur' => $t, 'islem' => $i, 'sermaye' => '50.000', 'kelime' => '100'])['damga_istisna'];
$eq('sirketkurulus damga istisnası kapsamı', [$skD('limited', 'kurulus'), $skD('anonim', 'sermaye_artirimi'), $skD('limited', 'pay_devri'), $skD('limited', 'degisiklik'),
    $skD('kollektif', 'kurulus'), $skD('komandit', 'kurulus'), $skD('kooperatif', 'kurulus'), $skD('gercek', 'kurulus'), $skD('kooperatif', 'sermaye_artirimi')],
    [1.0, 1.0, 1.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0]);
$eq('sirketkurulus kollektif kuruluş damga notu', (bool) array_filter(Sk::sorgu(['tur' => 'kollektif', 'islem' => 'kurulus', 'kelime' => '800'])['notlar'],
    static fn ($n) => str_contains($n, 'IV-16 istisnasının kapsamında değildir')), true);
$eq('sirketkurulus hata: gerçek kişi tasfiye', Sk::sorgu(['tur' => 'gercek', 'islem' => 'tasfiye'])['hata'],
    'Tasfiye şirket ve kooperatifler içindir; şahıs işletmesinin kapanışı için "Kayıt silme (terkin)" işlemini seçin.');
$eq('sirketkurulus hata: kesirli kelime', Sk::sorgu(['tur' => 'limited', 'islem' => 'degisiklik', 'kelime' => '10,5'])['hataAlan'], 'kelime');
$eq('sirketkurulus hata: temsilci harf', Sk::sorgu(['tur' => 'limited', 'islem' => 'sube', 'temsilci' => 'x'])['hataAlan'], 'temsilci');
$eq('sirketkurulus hata: negatif kayıt ücreti', Sk::sorgu(['tur' => 'gercek', 'islem' => 'kurulus', 'oda_kayit' => '-5'])['hata'], 'Oda ücretleri 0 veya daha büyük olmalı.');
$eq('sirketkurulus: sermaye gerekmeyen işlemde boş sermaye hata değil', Sk::sorgu(['tur' => 'limited', 'islem' => 'degisiklik', 'kelime' => '10'])['hata'], null);
$eq('sirketkurulus girdisiz açılış', [Sk::sorgu([])['sonuc'], Sk::sorgu([])['hata'], Sk::sorgu([])['in']['temsilci']], [null, null, '1']);

// Oran sayfası /oranlar/ticaret-sicili-harclari: canlı tablolar aracın parametrelerinden (App\Core\OranTablolari)
$skH = App\Core\OranTablolari::render('ts-harclar');
$eq('sirketkurulus oran tablosu: tescil harçları', [
    str_contains($skH, '<tr id="tsh-kurulus"><th scope="row">Kuruluş</th><td>5.466,10 TL</td><td>İstisna</td><td>15.688,40 TL</td><td>İstisna</td></tr>'),
    str_contains($skH, '<th scope="row">Temsilci (her kişi için)</th><td>2.707,50 TL</td><td>2.707,50 TL</td><td>3.881,60 TL</td><td>8.598,80 TL</td>'),
    str_contains($skH, '<th scope="row">Kayıt silme (terkin)</th><td>1.053,00 TL</td><td>1.053,00 TL</td><td>1.526,20 TL</td><td>2.707,50 TL</td>'),
    str_contains($skH, 'Değişiklik harcı*</td>') && str_contains($skH, 'tür (nev\'i) değişikliğinin'),
], [true, true, true, true]);
$eq('sirketkurulus oran tablosu: belge, TTSG, oda', [
    str_contains(App\Core\OranTablolari::render('ts-belge'), '895,80 TL'),
    str_contains(App\Core\OranTablolari::render('ts-ttsg'), '<td>Şirket kuruluş ilanı</td><td>2,48 TL / kelime</td>'),
    str_contains($skO = App\Core\OranTablolari::render('ts-oda'), '3.303,00 TL – 16.515,00 TL'), str_contains($skO, '<td>Kuruluş tasdik</td><td>2.160,00 TL</td>'),
    str_contains(App\Core\RateWidgets::apply('{{tablo:ts-ttsg}}'), '<table'),
], [true, true, true, true, true]);
$skOr = (require dirname(__DIR__, 2) . '/database/content/oranlar.php')['ticaret-sicili-harclari'][1];
$eq('sirketkurulus oran sayfası: dört canlı tablo', [str_contains($skOr, '{{tablo:ts-harclar}}'), str_contains($skOr, '{{tablo:ts-belge}}'),
    str_contains($skOr, '{{tablo:ts-ttsg}}'), str_contains($skOr, '{{tablo:ts-oda}}')], [true, true, true, true]);
