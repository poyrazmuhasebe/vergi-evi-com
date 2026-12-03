<?php
declare(strict_types=1);

/**
 * Desi hesaplama (app/tools/desi). Örnekler: docs/arastirma/yeni-araclar/desi-hesaplama.md §4 (resmî standart yok; bölen ve
 * yuvarlama kullanıcı seçimi).
 */

use App\Tools\Desi\Calculator as Ds;

$ds = static fn (float $en, float $boy, float $y, ?float $kg = null, float $adet = 1.0, float $b = 3000.0, string $yuv = 'tam'): array
    => Ds::hesapla($en, $boy, $y, $kg, $adet, $b, $yuv);

$eq('desi: varsayılan bölen seçenekleri', array_column(Ds::secenekler(Ds::VARSAYILAN_SECENEKLER), 1), [3000.0, 5000.0, 6000.0]);
$eq('desi: bozuk seçenek parametresi → varsayılan', count(Ds::secenekler('bozuk')), 3);
// Örnek 1: 40×30×20, 5 kg → 8 desi, esas 8 (desi)
$r = $ds(40, 30, 20, 5.0);
$eq('desi ö1', [$r['hacim'], $r['desiKoli'], $r['toplamDesi'], $r['esas'], $r['desiEsas']], [24000.0, 8.0, 8.0, 8.0, 1.0]);
// Örnek 2: 60×40×40, 35 kg → 32 desi, esas 35 (kg)
$r = $ds(60, 40, 40, 35.0);
$eq('desi ö2', [$r['desiKoli'], $r['esas'], $r['desiEsas']], [32.0, 35.0, 0.0]);
// Örnek 3: 25×18×12 → 1,8 → 2 (yukarı tam); 0,5 basamakta 2; yuvarlamasız 1,8
$eq('desi ö3: yukarı tam', [$ds(25, 18, 12)['desiHam'], $ds(25, 18, 12)['desiKoli']], [1.8, 2.0]);
$eq('desi ö3: yukarı 0,5 / yuvarlamasız', [$ds(25, 18, 12, null, 1, 3000, 'yarim')['desiKoli'], $ds(39, 10, 10, null, 1, 3000, 'yarim')['desiKoli'], $ds(25, 18, 12, null, 1, 3000, 'yok')['desiKoli']], [2.0, 1.5, 1.8]);
// Örnek 4: 3 koli × (30×20×15) → koli başı 3, toplam 9
$r = $ds(30, 20, 15, null, 3);
$eq('desi ö4: çok koli', [$r['desiKoli'], $r['toplamDesi'], $r['esas']], [3.0, 9.0, 9.0]);
// Örnek 5: 40×30×20 uluslararası 5000 → 4,8 kg
$eq('desi ö5: uluslararası', $ds(40, 30, 20, null, 1, 5000, 'yok')['desiKoli'], 4.8);
// Kenar: yuvarlama koli başına (2 koli × 1,2 → 2 × 2 = 4); kayan nokta artığı; büyük ölçü uyarısı; eşitlikte desi esas
$eq('desi: yuvarlama koli başına', $ds(30, 20, 6, null, 2)['toplamDesi'], 4.0);
$eq('desi: 30×10×10 = tam 1 desi', $ds(30, 10, 10)['desiKoli'], 1.0);
$eq('desi: 0,1 cm kenarlarda artık', $ds(30.3, 10, 10, null, 1, 3030)['desiKoli'], 1.0);
$eq('desi: büyük ölçü uyarısı', [$ds(1200, 10, 10)['buyukOlcu'], $ds(1000, 10, 10)['buyukOlcu']], [1.0, 0.0]);
$eq('desi: desi = kg → desi esas', $ds(40, 30, 20, 8.0)['desiEsas'], 1.0);
// Form yolu
$sec = Ds::secenekler(Ds::VARSAYILAN_SECENEKLER);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'agirlik' => '5', 'bolen' => '5000', 'yuvarlama' => 'yok'], $sec);
$eq('desi: form 5000', [$s['hata'], $s['sonuc']['desiKoli'], $s['in']['adet']], [null, 4.8, '1']);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'bolen' => 'ozel', 'ozel_bolen' => '4.000'], $sec);
$eq('desi: özel bölen 4.000', $s['sonuc']['desiKoli'], 6.0);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'bolen' => '1234'], $sec);
$eq('desi: tanımsız seçenek → ilk seçenek', [$s['in']['bolen'], $s['sonuc']['bolen']], ['3000', 3000.0]);
$eq('desi: boş form', Ds::sorgu([], $sec)['dolu'], false);
// Hatalar
$s = Ds::sorgu(['en' => '40', 'boy' => 'abc', 'yukseklik' => '20'], $sec);
$eq('desi: sayı olmayan boy', [$s['hata'], $s['hataAlan']], ['Koli boyunu girin (0\'dan büyük, en fazla 10.000 cm).', ['boy']]);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => ''], $sec);
$eq('desi: boş yükseklik', $s['hataAlan'], ['yukseklik']);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'adet' => '2,5'], $sec);
$eq('desi: kesirli adet', [$s['hata'], $s['hataAlan']], ['Koli adedi 1 ile 1.000 arasında tam sayı olmalıdır.', ['adet']]);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'bolen' => 'ozel', 'ozel_bolen' => ''], $sec);
$eq('desi: boş özel bölen', [$s['hata'], $s['hataAlan']], ['Desi bölenini girin (0\'dan büyük, en fazla 100.000; ör. 3000).', ['ozel_bolen']]);
$eq('desi: negatif ağırlık', $err(fn () => $ds(10, 10, 10, -1.0)), 'Koli ağırlığı 0 ile 100.000 kg arasında olmalıdır (boş bırakılabilir).');
$eq('desi: 10.000 cm üstü', $err(fn () => $ds(10001, 10, 10)), 'Koli enini girin (0\'dan büyük, en fazla 10.000 cm).');
// IATA (TACT Rules 3.9.4; denetim M1): "Hava kargo (IATA)" seçeneğinde ölçü tam cm, 3 ondalık, bir üst 0,5 kg; kullanıcının yuvarlama seçimi kullanılmaz
$eq('desi: seçenek türleri (varsayılan)', array_column($sec, 2), ['desi', 'kg', 'iata']);
$eq('desi: eski biçim [ad, bölen] → tür desi', Ds::secenekler('[["A",3000],["B",6000,"yok-tur"]]'), [['A', 3000.0, 'desi'], ['B', 6000.0, 'desi']]);
$r = $ds(40, 30, 21, null, 1, 6000, 'iata');
$eq('desi IATA: 40×30×21 → 4,2 → 4,5 kg', [$r['hacim'], $r['desiHam'], $r['desiKoli'], $r['esas']], [25200.0, 4.2, 4.5, 4.5]);
$eq('desi IATA dışı aynı ölçü: yukarı tam → 5', $ds(40, 30, 21, null, 1, 6000)['desiKoli'], 5.0);
$eq('desi IATA: ölçüler tam cm (40,4×30,5×20,6 → 40×31×21)', [$ds(40.4, 30.5, 20.6, null, 1, 6000, 'iata')['hacim'], $ds(40.4, 30.5, 20.6, null, 1, 6000, 'iata')['desiKoli']], [26040.0, 4.5]);
$eq('desi IATA: önce 3 ondalık (24.002 cm³ → 4 kg)', $ds(1091, 22, 1, null, 1, 6000, 'iata')['desiKoli'], 4.0);
$eq('desi IATA: 2 koli, ağırlık esas', [$ds(40, 30, 21, 6.0, 2, 6000, 'iata')['toplamDesi'], $ds(40, 30, 21, 6.0, 2, 6000, 'iata')['esas'], $ds(40, 30, 21, 6.0, 2, 6000, 'iata')['desiEsas']], [9.0, 12.0, 0.0]);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '21', 'bolen' => '6000', 'yuvarlama' => 'tam'], $sec);
$eq('desi form IATA: radyo seçimi yerine IATA kuralı, sonuç kg', [$s['hata'], $s['sonuc']['desiKoli'], $s['sonuc']['yuvarlama'], $s['sonuc']['birim'], $s['in']['yuvarlama']], [null, 4.5, 'iata', 'kg', 'tam']);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '21', 'bolen' => '6000', 'yuvarlama' => 'yok'], $sec);
$eq('desi form IATA: yuvarlamasız seçili olsa da 4,5', $s['sonuc']['desiKoli'], 4.5);
$birim = static fn (string $b): string => Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '20', 'bolen' => $b, 'ozel_bolen' => '6000'], $sec)['sonuc']['birim'];
$eq('desi form: birim (3000 desi, 5000 kg, 6000 kg, özel desi)', [$birim('3000'), $birim('5000'), $birim('6000'), $birim('ozel')], ['desi', 'kg', 'kg', 'desi']);
$s = Ds::sorgu(['en' => '40', 'boy' => '30', 'yukseklik' => '21', 'bolen' => 'ozel', 'ozel_bolen' => '6000'], $sec);
$eq('desi form: özel 6000 bölende IATA kuralı uygulanmaz', [$s['sonuc']['yuvarlama'], $s['sonuc']['desiKoli']], ['tam', 5.0]);
$dsMeta = require dirname(__DIR__, 2) . '/app/tools/desi/meta.php';
$eq('desi içerik: IATA örneği, beta paragrafı yerine seçim paragrafı, yumuşatılmış 3000', [str_contains($dsMeta['content'], '<strong>4,5 kg</strong>'), str_contains($dsMeta['content'], 'Araç neden beta'),
    str_contains($dsMeta['content'], 'en yaygın bölen'), str_contains($dsMeta['content'], 'TACT Rules 3.9.4'), $dsMeta['settings'][0][1] === Ds::VARSAYILAN_SECENEKLER], [true, false, false, true, true]);
