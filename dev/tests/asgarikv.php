<?php
declare(strict_types=1);

/** Asgari kurumlar vergisi testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). */

use App\Tools\Asgarikv\Calculator as Akv;

$p26 = Akv::params(2026);
$eq('asgarikv parametre kaynağı', [$p26['genel'], $p26['finans'], $p26['asgari']], [25.0, 30.0, 10.0]);
$g = static fn (array $x): array => $x + ['ticari' => 0.0, 'kkeg' => 0.0, 'istisnaAsgari' => 0.0, 'gecmisZarar' => 0.0, 'istisnaDiger' => 0.0,
    'kurum' => 'genel', 'ihracat' => 0.0, 'uretim' => 0.0, 'zararAsgari' => true];

// İçerikteki örnek: kâr 20M, KKEG 1M, iştirak 3M, zarar 4M, düşülemeyen indirim 9M
$ornek = ['ticari' => 20000000.0, 'kkeg' => 1000000.0, 'istisnaAsgari' => 3000000.0, 'gecmisZarar' => 4000000.0, 'istisnaDiger' => 9000000.0];
$a = Akv::hesapla($g($ornek), $p26);
$near('asgarikv örnek (zarar düşülür)', [$a['kurumKazanci'], $a['matrah'], $a['hesaplanan'], $a['asgariMatrah'], $a['asgariNet'], $a['fark'], $a['tahakkuk'], $a['esik'], $a['tampon']],
    [21000000, 5000000, 1250000, 14000000, 1400000, 150000, 1400000, 5600000, -600000]);
$near('asgarikv örnek efektif', $a['efektif'], 6.6667, 0.0001);
$eq('asgarikv örnek devrede', $a['devrede'], true);
$b = Akv::hesapla($g(['zararAsgari' => false] + $ornek), $p26);
$near('asgarikv örnek (tebliğ görüşü)', [$b['asgariMatrah'], $b['asgariNet'], $b['fark'], $b['esik']], [18000000, 1800000, 550000, 7200000]);
$c = Akv::hesapla($g(['istisnaDiger' => 5000000.0] + $ornek), $p26);
$near('asgarikv örnek devrede değil', [$c['matrah'], $c['hesaplanan'], $c['fark'], $c['tampon']], [9000000, 2250000, 0, 3400000]);
$eq('asgarikv özet devrede değil', Akv::ozet($c, 'yillik'), 'Asgari vergi devrede değil: hesaplanan kurumlar vergisi asgari vergiyi 850.000,00 TL aşıyor. Matrah 5.600.000,00 TL altına inerse asgari vergi uygulanır.');
// Geçici vergi örneği: 1. dönem kâr 3M, düşülemeyen istisna 2M
$gv = Akv::form(['ticari' => '3.000.000', 'istisna_diger' => '2.000.000', 'kapsam' => 'gecici'], $p26)['sonuc'];
$near('asgarikv geçici örnek', [$gv['hesaplanan'], $gv['asgariNet'], $gv['fark']], [250000, 300000, 50000]);
$eq('asgarikv geçici özet', Akv::ozet($gv, 'gecici'), 'Asgari vergi devrede: hesaplanan geçici vergi asgari vergiden 50.000,00 TL düşük; tahakkuk 300.000,00 TL olur.');

// Kenar: dönem zararı → vergi yok, asgari yok
$z = Akv::form(['ticari' => '1.000.000', 'sonuc_turu' => 'zarar', 'kkeg' => '200.000'], $p26)['sonuc'];
$near('asgarikv zarar', [$z['matrah'], $z['asgariNet'], $z['fark'], $z['donemZarari']], [0, 0, 0, 800000]);
// Kenar: ihracat indirimi alınmayan vergi asgari vergiden düşülür
$i = Akv::hesapla($g(['ticari' => 8000000.0, 'kkeg' => 200000.0, 'ihracat' => 5000000.0]), $p26);
$near('asgarikv ihracat', [$i['vazgecilen'], $i['hesaplanan'], $i['asgariNet'], $i['fark']], [250000, 1800000, 570000, 0]);
// Kenar: finansal kurum %30
$f = Akv::hesapla($g(['ticari' => 10000000.0, 'istisnaDiger' => 8000000.0, 'kurum' => 'finans']), $p26);
$near('asgarikv finans', [$f['hesaplanan'], $f['asgariNet'], $f['fark'], $f['esik']], [600000, 1000000, 400000, 3333333.33]);

// Hatalar
$eq('asgarikv hata negatif', Akv::form(['ticari' => '100', 'kkeg' => '-5'], $p26)['hataAlan'], ['kkeg']);
$eq('asgarikv hata biçim', Akv::form(['ticari' => '1,2,3'], $p26)['hata'], 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).');
$eq('asgarikv hata ana alan boş', Akv::form(['ticari' => '', 'kkeg' => '500'], $p26)['hata'], 'Ticari bilanço kârını ya da zararını girin.');
