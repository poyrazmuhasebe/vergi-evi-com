<?php
declare(strict_types=1);

/**
 * Kredi Hesaplama ve Ödeme Planı (app/tools/kredi): içerik örnekleri, kenar durumlar, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Kredi\Calculator as Kr;

$krP = Kr::VARSAYILAN;
// İçerik örneği: 100.000 TL, %3,5, 12 ay, tüketici (KKDF %15, BSMV %15), tahsis 500 TL
$r = Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 500.0, 'tuketici', 5.0);
$near('kredi ihtiyaç toplamlar', [$r['vergiliOran'], $r['taksit'], $r['faiz'], $r['kkdfT'], $r['bsmvT'], $r['odeme'], $r['maliyet']], [4.55, 10998.01, 24596.99, 3689.55, 3689.55, 131976.09, 32476.09]);
$near('kredi ihtiyaç 1. taksit', [$r['rows'][0]['faiz'], $r['rows'][0]['kkdf'], $r['rows'][0]['bsmv'], $r['rows'][0]['anapara'], $r['rows'][0]['kalan']], [3500, 525, 525, 6448.01, 93551.99]);
$near('kredi ihtiyaç son taksit', [$r['rows'][11]['taksit'], $r['rows'][11]['kalan']], [10997.98, 0]);
$near('kredi yıllık maliyet', $r['yillikMaliyet'], 72.29, 0.005);
$eq('kredi tahsis sınırı', [$r['tahsisSinir'], $r['tahsisAsim']], [500.0, false]);
$near('kredi anapara toplamı', round(array_sum(array_column($r['rows'], 'anapara')), 2), 100000);
// Konut (vergisiz) ve ticari (%5 BSMV)
$r = Kr::plan(2000000.0, 2.79, 120, 0.0, 0.0, null, 'konut', 5.0);
$near('kredi konut', [$r['taksit'], $r['odeme'], $r['kkdfT'], $r['bsmvT']], [57932.14, 6951856.20, 0, 0]);
$r = Kr::plan(500000.0, 3.0, 24, 0.0, 5.0, null, 'ticari', 5.0);
$near('kredi ticari', [$r['vergiliOran'], $r['taksit'], $r['bsmvT'], $r['odeme']], [3.15, 30002.80, 10479.40, 720067.25]);
$eq('kredi ticari tahsis sınırı yok', $r['tahsisSinir'], null);
// Tür → vergi eşlemesi
$eq('kredi vergiler', [Kr::vergiler('tuketici', $krP), Kr::vergiler('konut', $krP), Kr::vergiler('ticari', $krP), Kr::vergiler('ozel', $krP)], [[15.0, 15.0], [0.0, 0.0], [0.0, 5.0], null]);

// Kenar: faizsiz kredi; tek taksit; tahsis sınırı aşımı
$r = Kr::plan(12000.0, 0.0, 12, 15.0, 15.0, null, 'tuketici', 5.0);
$near('kredi faizsiz', [$r['taksit'], $r['odeme'], $r['yillikMaliyet']], [1000, 12000, 0]);
$r = Kr::plan(10000.0, 4.0, 1, 15.0, 15.0, null, 'tuketici', 5.0);
$near('kredi tek taksit', [$r['taksit'], $r['rows'][0]['faiz'], $r['rows'][0]['kkdf']], [10520, 400, 60]);
$eq('kredi tahsis aşımı', Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 600.0, 'tuketici', 5.0)['tahsisAsim'], true);

// Hatalar
$krE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('kredi vade hatası', $krE(fn () => Kr::plan(1000.0, 3.0, 361, 0.0, 0.0, null, 'konut', 5.0)), 'Vadeyi 1 ile 360 ay arasında tam sayı olarak girin.');
$eq('kredi oran hatası', $krE(fn () => Kr::plan(1000.0, 25.0, 12, 0.0, 0.0, null, 'konut', 5.0)), 'Aylık faiz oranını 0 ile 20 arasında girin (ör. 3,5).');
$eq('kredi tahsis hatası', $krE(fn () => Kr::plan(1000.0, 3.0, 12, 0.0, 0.0, 1000.0, 'konut', 5.0)), 'Tahsis ücreti 0 veya daha büyük ve kredi tutarından küçük olmalıdır (boş bırakılabilir).');
// Form çözümleme: tür oranları parametreden; özel türde boş KKDF hatası
$q = Kr::sorgu(['tutar' => '100.000,00', 'oran' => '3,5', 'vade' => '12', 'tur' => 'tuketici', 'tahsis' => '500'], $krP);
$near('kredi sorgu', $q['sonuc']['taksit'], 10998.01);
$eq('kredi sorgu özel KKDF boş', Kr::sorgu(['tutar' => '1000', 'oran' => '3', 'vade' => '12', 'tur' => 'ozel', 'bsmv' => '5'], $krP)['hataAlan'], ['kkdf']);
$eq('kredi parametresiz açılış', [Kr::sorgu([], $krP)['hata'], Kr::sorgu([], $krP)['dolu']], [null, false]);
// Maliyet oranı: aylık %100'ü aşan durumda aralık genişler; bulunamazsa null
$near('kredi maliyet aralık genişler', Kr::maliyetOrani(100.0, [250.0]), 1.5, 1e-9);
$eq('kredi maliyet hesaplanamadı', Kr::maliyetOrani(0.001, [1e9]), null);
$eq('kredi yüksek tahsis', Kr::plan(1000.0, 20.0, 1, 0.0, 0.0, 999.99, 'ticari', 5.0)['yillikMaliyet'], null);

// Tahsis ücreti sınırı BSMV hariç (TCMB 2020/7 md. 10/1; Uygulama Talimatı md. 3/e): 500 TL ücret + %5 BSMV = 525 TL
$r = Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 525.0, 'tuketici', 5.0, true, 5.0);
$eq('kredi tahsis 525 BSMV dahil aşım yok', [$r['tahsis'], $r['tahsisNet'], $r['tahsisBsmvT'], $r['tahsisAsim']], [525.0, 500.0, 25.0, false]);
$near('kredi tahsis 525 maliyet', $r['maliyet'], 32501.09);
$r = Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 500.0, 'tuketici', 5.0, false, 5.0);
$eq('kredi tahsis 500 BSMV hariç', [$r['tahsis'], $r['tahsisNet'], $r['tahsisAsim']], [525.0, 500.0, false]);
$eq('kredi tahsis 510 BSMV hariç aşım', Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 510.0, 'tuketici', 5.0, false, 5.0)['tahsisAsim'], true);
$eq('kredi tahsis 530 BSMV dahil aşım', Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 530.0, 'tuketici', 5.0, true, 5.0)['tahsisAsim'], true);
// Tüketici kredisinde tahsis ücretinin BSMV'si %15 (98/11591 s. BKK eki md. 1/1-ğ, 7345 s. CK: tüketici kredisi kapsamında lehe alınan paralar);
// ticari ve diğerlerinde kredi_tahsis_bsmv %5. 500 TL ücret + 75 TL BSMV = 575 TL (sınır içinde).
$krP15 = ['bsmvTuketici' => 15.0, 'tahsisBsmv' => 5.0] + $krP;
$eq('kredi tahsis BSMV oranı türe göre', [Kr::tahsisBsmvOrani('tuketici', $krP15), Kr::tahsisBsmvOrani('ticari', $krP15), Kr::tahsisBsmvOrani('konut', $krP15),
    Kr::tahsisBsmvOrani('ozel', $krP15)], [15.0, 5.0, 0.0, 5.0]);
// Denetim Y2-A §8.4: konut kredisi — üzerine kayıtlı konut yoksa faiz ve tahsis BSMV'si istisna (6802 md. 29/1-y); varsa %15 (98/11591 md. 1/1-ğ)
$eq('kredi konut kayıtlı konut var: vergiler ve tahsis BSMV', [Kr::vergiler('konut', $krP15, true), Kr::tahsisBsmvOrani('konut', $krP15, true)], [[0.0, 15.0], 15.0]);
$q = Kr::sorgu(['tutar' => '2.000.000', 'oran' => '2,79', 'vade' => '120', 'tur' => 'konut', 'tahsis' => '10.000', 'tahsis_bsmv' => 'haric'], $krP15);
$eq('kredi konut ilk konut tahsis 10.000 → 10.000 (denetçi vakası)', [$q['in']['konut_var'], $q['sonuc']['tahsis'], $q['sonuc']['tahsisBsmvT'], $q['sonuc']['bsmv'], $q['sonuc']['bsmvT']],
    ['', 10000.0, 0.0, 0.0, 0.0]);
$near('kredi konut ilk konut taksit (içerik örneği)', $q['sonuc']['taksit'], 57932.14);
$q = Kr::sorgu(['tutar' => '2.000.000', 'oran' => '2,79', 'vade' => '120', 'tur' => 'konut', 'tahsis' => '10.000', 'tahsis_bsmv' => 'haric', 'konut_var' => '1'], $krP15);
$eq('kredi konut kayıtlı konut var: tahsis 11.500, faiz BSMV %15, KKDF 0', [$q['in']['konut_var'], $q['sonuc']['tahsis'], $q['sonuc']['tahsisBsmvT'], $q['sonuc']['bsmv'], $q['sonuc']['kkdf']],
    ['1', 11500.0, 1500.0, 15.0, 0.0]);
$eq('kredi konut_var yalnız konutta etkili', Kr::sorgu(['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'tur' => 'ticari', 'tahsis' => '525', 'konut_var' => '1'], $krP15)['sonuc']['tahsisBsmvT'], 25.0);
$q = Kr::sorgu(['tutar' => '100.000', 'oran' => '3,5', 'vade' => '12', 'tur' => 'tuketici', 'tahsis' => '575'], $krP15);
$eq('kredi sorgu tahsis varsayılan BSMV dahil (tüketici %15)', [$q['in']['tahsis_bsmv'], $q['sonuc']['tahsisAsim'], $q['sonuc']['tahsisNet'], $q['sonuc']['tahsisBsmvT']], ['dahil', false, 500.0, 75.0]);
$q = Kr::sorgu(['tutar' => '100.000', 'oran' => '3,5', 'vade' => '12', 'tur' => 'tuketici', 'tahsis' => '525', 'tahsis_bsmv' => 'haric'], $krP15);
$eq('kredi sorgu tahsis BSMV hariç 525 aşım (tüketici %15)', [$q['sonuc']['tahsisAsim'], $q['sonuc']['tahsis']], [true, 603.75]);
$q = Kr::sorgu(['tutar' => '100.000', 'oran' => '3,5', 'vade' => '12', 'tur' => 'ticari', 'tahsis' => '525'], $krP15);
$eq('kredi sorgu ticari tahsis BSMV %5', [$q['sonuc']['tahsisNet'], $q['sonuc']['tahsisBsmvT']], [500.0, 25.0]);

// Kip (02.12.2026): eşit anaparalı ve balon ödemeli plan — docs/arastirma/yeni-araclar/kip-kredi-esitanapara-balon.md §4
$r = Kr::plan(100000.0, 3.0, 12, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'esit_anapara');
$near('kredi eşit anapara 1. ay', [$r['rows'][0]['faiz'], $r['rows'][0]['kkdf'], $r['rows'][0]['bsmv'], $r['rows'][0]['anapara'], $r['rows'][0]['taksit'], $r['rows'][0]['kalan']], [3000, 450, 450, 8333.33, 12233.33, 91666.67]);
$near('kredi eşit anapara 2. ve 12. ay', [$r['rows'][1]['taksit'], $r['rows'][11]['anapara'], $r['rows'][11]['faiz'], $r['rows'][11]['taksit']], [11908.33, 8333.37, 250, 8658.37]);
$near('kredi eşit anapara toplam', [$r['odeme'], $r['faiz'], $r['kkdfT'] + $r['bsmvT'], $r['taksit'], $r['ilkTaksit'], $r['sonTaksit']], [125350, 19500, 5850, 12233.33, 12233.33, 8658.37]);
$eq('kredi eşit anapara türü', [$r['planTuru'], $r['balon']], ['esit_anapara', null]);
$r = Kr::plan(120000.0, 2.0, 6, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'esit_anapara');
$near('kredi eşit anapara 6 ay', [$r['rows'][0]['taksit'], $r['rows'][1]['taksit'], $r['rows'][5]['taksit'], $r['odeme']], [23120, 22600, 20520, 130920]);
$r = Kr::plan(240000.0, 2.5, 24, 0.0, 5.0, null, 'ticari', 5.0, true, 5.0, 'esit_anapara');
$near('kredi eşit anapara ticari', [$r['rows'][0]['faiz'], $r['rows'][0]['bsmv'], $r['rows'][0]['anapara'], $r['ilkTaksit'], $r['sonTaksit'], $r['odeme']], [6000, 300, 10000, 16300, 10262.5, 318750]);
$r = Kr::plan(100000.0, 3.0, 12, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 40000.0);
$near('kredi balon 40.000', [$r['vergiliOran'], $r['taksit'], $r['rows'][0]['anapara'], $r['rows'][11]['faiz'], $r['rows'][11]['kkdf'], $r['rows'][11]['anapara'], $r['sonTaksit'], $r['odeme']],
    [3.9, 7916.09, 4016.09, 1383.53, 207.53, 46117.54, 47916.13, 134993.12]);
$near('kredi balon karşılaştırma', [$r['anuiteTaksit'], $r['taksitFarki'], $r['odemeFarki']], [$r['anuiteTaksit'], round($r['anuiteTaksit'] - 7916.09, 2), round(134993.12 - $r['anuiteOdeme'], 2)]);
$r = Kr::plan(500000.0, 2.5, 24, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 200000.0);
$near('kredi balon 200.000', [$r['taksit'], $r['sonTaksit'], $r['odeme']], [24694.67, 224694.73, 792672.14]);
$a = Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 500.0, 'tuketici', 5.0);
$b = Kr::plan(100000.0, 3.5, 12, 15.0, 15.0, 500.0, 'tuketici', 5.0, true, 5.0, 'balon', 0.0);
$eq('kredi balon B=0 = eşit taksit', [$b['taksit'], $b['rows'], $b['odeme'], $b['maliyet'], $b['yillikMaliyet'], $b['taksitFarki']], [$a['taksit'], $a['rows'], $a['odeme'], $a['maliyet'], $a['yillikMaliyet'], 0.0]);
$eq('kredi balon B ≥ tutar', $krE(fn () => Kr::plan(100000.0, 3.0, 12, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 100000.0)), 'Balon tutarı kredi tutarından küçük olmalıdır.');
$eq('kredi balon vade 1', $krE(fn () => Kr::plan(100000.0, 3.0, 1, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 1000.0)), 'Balon ödemeli planda vade en az 2 ay olmalıdır.');
$eq('kredi faizsiz balon', [Kr::plan(12000.0, 0.0, 12, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 6000.0)['taksit'], Kr::plan(12000.0, 0.0, 12, 15.0, 15.0, null, 'tuketici', 5.0, true, 5.0, 'balon', 6000.0)['sonTaksit']], [500.0, 6500.0]);
$q = Kr::sorgu(['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'tur' => 'tuketici', 'plan' => 'balon', 'balon' => ''], $krP);
$eq('kredi sorgu balon boş', [$q['hata'], $q['hataAlan']], ['Balon tutarı kredi tutarından küçük olmalıdır.', ['balon']]);
$q = Kr::sorgu(['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'tur' => 'tuketici', 'plan' => 'xyz', 'balon' => '5'], $krP);
$eq('kredi sorgu geçersiz plan türü → eşit taksit', [$q['in']['plan'], $q['sonuc']['planTuru']], ['anuite', 'anuite']);
