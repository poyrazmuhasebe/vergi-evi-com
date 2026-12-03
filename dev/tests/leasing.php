<?php
declare(strict_types=1);

/**
 * Leasing mi kredi mi (app/tools/leasing). Örnekler: docs/arastirma/yeni-araclar/leasing-kredi-karsilastirma.md §4. Kredi planı kredi
 * aracının motoru; ticari BSMV %5, KKDF %0 (test kurulumu). Araştırmadaki kredi NBD'si (1.085.174,23) son taksitteki kuruş farkını
 * (taksitler toplamı 1.522.146,65) içermez; planla hesap 1.085.174,32'dir.
 */

use App\Tools\Kredi\Calculator as LsKredi;
use App\Tools\Leasing\Calculator as Ls;

$lsG = ['bedel' => 1000000.0, 'kdv' => 20.0, 'kredi_tur' => 'ticari', 'faiz' => 3.5, 'vade' => 24.0, 'tahsis' => null, 'kira' => 60000.0, 'pesinat' => null,
    'dosya' => null, 'opsiyon' => null, 'leasing_kdv' => 20.0, 'iskonto' => 3.0, 'kdv_indirim' => true];
$ls = static fn (array $x = []): array => Ls::hesapla($x + $lsG);

// Örnek 1: taksit 63.422,77, vergili oran %3,675; kredi aracıyla aynı plan
$r = $ls();
$k = LsKredi::plan(1000000.0, 3.5, 24, 0.0, 5.0, null, 'ticari', 5.0);
$near('leasing ö1: kredi', [$r['taksit'], $r['vergiliOran'], $r['krediToplamTaksit'], $r['krediBsmv'], $r['krediKkdf']], [63422.77, 3.675, 1522146.65, 24864.14, 0.0], 1e-9);
$eq('leasing ö1: kredi aracıyla aynı taksit ve toplam', [$r['taksit'], $r['krediToplamTaksit'], $r['krediFaiz']], [$k['taksit'], $k['odeme'], $k['faiz']]);
// Örnek 2: BSMV hariç kontrol → 62.272,83 (tüketici, oranlar 0 iken)
App\Core\Settings::set('kkdf_tuketici', '0');
App\Core\Settings::set('bsmv_tuketici', '0');
$eq('leasing ö2: vergisiz taksit', $ls(['kredi_tur' => 'tuketici'])['taksit'], 62272.83);
App\Core\Settings::set('kkdf_tuketici', '15');
App\Core\Settings::set('bsmv_tuketici', '15');
$eq('leasing: tüketici KKDF + BSMV %30', [$ls(['kredi_tur' => 'tuketici'])['kkdfOrani'], $ls(['kredi_tur' => 'tuketici'])['bsmvOrani']], [15.0, 15.0]);
// Örnek 3–4: NBD (iskonto %3); tahsis 5.000 + BSMV = 5.250
$r = $ls(['tahsis' => 5000.0]);
$eq('leasing ö3: kredi NBD', [$r['tahsisOdenen'], $r['krediNbd']], [5250.0, 1085174.32]);
$eq('leasing ö4: leasing NBD ve fark', [$r['leasingNbd'], $r['fark'], $r['leasingToplamKira'], $r['leasingKdv']], [1022051.75, 63122.57, 1440000.0, 288000.0]);
// Bileşenler: KDV zamanlama maliyeti 200.000 − 200.000 / 1,03 = 5.825,24
$rNoTah = $ls();
$near('leasing: kredi KDV zaman maliyeti', $rNoTah['krediNbd'] - 63422.77 * (1 - 1.03 ** -24) / 0.03, 5825.24, 0.2);
// Nakit akışı: ay 0 KDV, ay 1 taksit − KDV, son satır (ay 25) leasing KDV indirimi
$eq('leasing: nakit akışı satırları', [count($r['rows']), $r['rows'][0]['kredi'], $r['rows'][1]['kredi'], $r['rows'][1]['leasing'], $r['rows'][25]['leasing'], $r['rows'][25]['kredi']],
    [26, 205250.0, 63422.77 - 200000, 72000.0, -12000.0, 0.0]);
// KDV indirilemiyorsa: KDV maliyet, nakit toplamına eklenir
$r = $ls(['kdv_indirim' => false]);
$eq('leasing: KDV indirimsiz', [$r['krediNakit'], $r['leasingNakit']], [1722146.65, 1728000.0]);
// Peşinat, dosya masrafı (genel KDV %20), opsiyon
$r = $ls(['pesinat' => 100000.0, 'dosya' => 2000.0, 'opsiyon' => 1000.0]);
$eq('leasing: peşinat/dosya/opsiyon KDV (dosya leasing oranıyla)', [$r['leasingKdv'], $r['rows'][0]['leasing'], $r['rows'][24]['leasing']], [308600.0, 122400.0, 72000.0 - 12000.0 + 1200.0]);
$eq('leasing: %1 KDV\'de dosya masrafı da %1', $ls(['leasing_kdv' => 1.0, 'dosya' => 2000.0])['leasingKdv'], 14420.0);
// Tahsis ücreti BSMV'si: tüketici kredisinde %15 (98/11591 md. 1/1-ğ, 7345 s. CK), ticari %5
$eq('leasing: tüketici tahsis BSMV %15', [$ls(['kredi_tur' => 'tuketici', 'tahsis' => 5000.0])['tahsisOdenen'], $ls(['kredi_tur' => 'tuketici', 'tahsis' => 5000.0])['tahsisBsmvOrani']], [5750.0, 15.0]);
$eq('leasing: ticari tahsis BSMV %5', [$ls(['tahsis' => 5000.0])['tahsisOdenen'], $ls(['tahsis' => 5000.0])['tahsisBsmvOrani']], [5250.0, 5.0]);
// Teşvikli makine: leasing KDV %1
$eq('leasing: %1 KDV', $ls(['leasing_kdv' => 1.0])['leasingKdv'], 14400.0);
// Kira toplamı bedelden az uyarısı; faizsiz kredi
$eq('leasing: kira az uyarısı', [$ls(['kira' => 30000.0])['kiraAz'], $ls()['kiraAz']], [1.0, 0.0]);
$eq('leasing: faizsiz kredi', [$ls(['faiz' => 0.0, 'vade' => 10.0])['taksit'], $ls(['faiz' => 0.0, 'vade' => 10.0])['krediFaiz']], [100000.0, 0.0]);
// Form yolu
$s = Ls::sorgu(['bedel' => '1.000.000', 'faiz' => '3,5', 'vade' => '24', 'kira' => '60.000', 'iskonto' => '3', 'tahsis' => '5.000']);
$eq('leasing: form (KDV varsayılan genel oran, indirim evet)', [$s['hata'], $s['in']['kdv'], $s['in']['leasing_kdv'], $s['in']['kdv_indirim'], $s['sonuc']['krediNbd']], [null, '20', '20', '1', 1085174.32]);
$eq('leasing: boş form', Ls::sorgu([])['dolu'], false);
$eq('leasing: KDV seçenekleri', Ls::kdvSecenekleri(), [0, 1, 10, 20]);
// Hatalar
$s = Ls::sorgu(['bedel' => '1000', 'faiz' => '3', 'vade' => '0', 'kira' => '10', 'iskonto' => '3']);
$eq('leasing: vade 0', [$s['hata'], $s['hataAlan']], [Ls::MESAJ['vade'], ['vade']]);
$s = Ls::sorgu(['bedel' => '1000', 'faiz' => '3', 'vade' => '12', 'kira' => '', 'iskonto' => '3']);
$eq('leasing: kira boş', [$s['hata'], $s['hataAlan']], [Ls::MESAJ['kira'], ['kira']]);
$s = Ls::sorgu(['bedel' => '1000', 'faiz' => '25', 'vade' => '12', 'kira' => '100', 'iskonto' => '3']);
$eq('leasing: faiz 25', $s['hataAlan'], ['faiz']);
$s = Ls::sorgu(['bedel' => '1000', 'faiz' => '3', 'vade' => '12', 'kira' => '100', 'iskonto' => '']);
$eq('leasing: iskonto boş', [$s['hata'], $s['hataAlan']], [Ls::MESAJ['iskonto'], ['iskonto']]);
$s = Ls::sorgu(['bedel' => '1000', 'faiz' => '3', 'vade' => '12', 'kira' => '100', 'iskonto' => '3', 'tahsis' => '1000']);
$eq('leasing: tahsis bedele eşit', $s['hataAlan'], ['tahsis']);
$eq('leasing: bedel x', Ls::sorgu(['bedel' => 'x'])['hataAlan'], ['bedel']);
