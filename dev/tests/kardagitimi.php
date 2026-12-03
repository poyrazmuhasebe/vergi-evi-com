<?php
declare(strict_types=1);

/**
 * Kâr Dağıtımı ve Temettü Stopajı Hesaplama (app/tools/kardagitimi). İçerikteki örnekler; 2025 çevrimdışı parametrelerle,
 * 2026 yerel parametrelerle. dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\Tax;
use App\Tools\Kardagitimi\Calculator as Kd;

Tax::setDate(null);
$kdA = Kd::paramsA(new DateTimeImmutable('2026-11-23'));
$kdB26 = Kd::paramsB(2026);
$kdB25 = ['yil' => 2025, 'tarife' => [[158000.0, 15.0], [330000.0, 20.0], [800000.0, 27.0], [4300000.0, 35.0], [null, 40.0]], 'sinir' => 330000.0, 'stopajOran' => 15.0, 'istisna' => 50.0];
$kdPick = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);
$kdG = static fn (array $x): array => $x + ['ticari' => 0.0, 'kvTahmini' => false, 'kv' => 0.0, 'gecmisZarar' => 0.0, 'sermaye' => 1000000.0, 'yedek' => 0.0,
    'tamami' => true, 'tutar' => 0.0, 'oran' => 15.0, 'tarih' => '2026-11-23', 'ortaklar' => []];

// Parametreler: 2026 beyan sınırı ücret dışı tarifenin 2. dilimi; stopaj dönemleri
$near('kd 2026 parametreleri', $kdPick($kdB26, ['sinir', 'stopajOran', 'istisna']), [400000, 15, 50]);
$near('kd tahmini KV oranı', $kdA['kvOran'], 25);
$eq('kd stopaj oranı tarihe göre', [Kd::stopajOrani('2021-12-21', $kdA['donemler']), Kd::stopajOrani('2021-12-22', $kdA['donemler']), Kd::stopajOrani('2024-12-21', $kdA['donemler']),
    Kd::stopajOrani('2024-12-22', $kdA['donemler']), Kd::stopajOrani('2026-11-23', $kdA['donemler'])], [null, 10.0, 10.0, 15.0, 15.0]);

// B) İçerik örneği 2026: brüt 1.000.000 → stopaj 150.000, net 850.000; beyana tabi 500.000 → GV 97.500; alacak 52.500
$r = Kd::hesaplaB(['brut' => 1000000.0, 'stopaj' => null, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26);
$eq('kd B 2026 beyan', $r['beyan'], true);
$near('kd B 2026 örnek', $kdPick($r, ['stopaj', 'netKarPayi', 'istisna', 'tabi', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'alacak']),
    [150000, 850000, 500000, 500000, 500000, 97500, 150000, 0, 52500]);
$eq('kd B iade notu', str_contains(implode(' ', $r['notlar']), 'hesaplanan vergiyi 52.500,00 TL aşıyor'), true);
// B) 2025 örneği: 700.000 → beyana tabi 350.000 > 330.000; GV 63.500; alacak 41.500
$r = Kd::hesaplaB(['brut' => 700000.0, 'stopaj' => null, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB25);
$near('kd B 2025 örnek', $kdPick($r, ['tabi', 'hesaplanan', 'stopaj', 'alacak']), [350000, 63500, 105000, 41500]);
// Kenar: sınır tam 400.000 (brüt 800.000) → beyan yok; 800.000,02 → beyan
$r = Kd::hesaplaB(['brut' => 800000.0, 'stopaj' => null, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26);
$near('kd B sınır eşit: beyan yok', [$r['beyan'] ? 1 : 0, $r['matrah'], $r['hesaplanan'], $r['mahsup'], $r['alacak']], [0, 0, 0, 0, 0]);
$eq('kd B sınır eşit mesaj', str_starts_with($r['mesaj'], 'Kâr payı için beyan gerekmez'), true);
$eq('kd B sınır üstü: beyan', Kd::hesaplaB(['brut' => 800000.02, 'stopaj' => null, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26)['beyan'], true);
// GVK 86/1-c "vergiye tâbi gelir toplamı": beyana tabi diğer gelirler (serbest meslek vb., ücret hariç) sınır kontrolüne KATILIR.
// 600.000 brüt (300.000) + 200.000 diğer = 500.000 > 400.000 → beyan; matrah 500.000; GV 97.500; mahsup 90.000 + 20.000; alacak 12.500
$r = Kd::hesaplaB(['brut' => 600000.0, 'stopaj' => null, 'diger' => 200000.0, 'digerKesinti' => 20000.0], $kdB26);
$eq('kd B diğer gelir sınıra katılır', $r['beyan'], true);
$near('kd B diğer gelir: beyan', $kdPick($r, ['kontrol', 'beyanKarPayi', 'beyanDiger', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'alacak']), [500000, 300000, 200000, 500000, 97500, 110000, 0, 12500]);
$eq('kd B diğer gelir notu', [str_contains($r['notlar'][0], 'ile beyana tabi diğer gelirlerin toplamı (500.000,00 TL) 2026 beyan sınırı olan 400.000,00 TL tutarını aştığı için beyan edilir'),
    str_contains(implode(' ', $r['notlar']), 'beyan sınırının hesabına katıldı (GVK md. 86/1-c: vergiye tâbi gelir toplamı)'), str_starts_with($r['mesaj'], 'Beyan gerekir')], [true, true, true]);
$f = Kd::formB(['b_brut' => '600.000', 'b_diger' => '200.000', 'b_diger_kesinti' => '20.000'], $kdB26);
$near('kd form B diğer gelir', $kdPick($f['sonuc'] ?? [], ['kontrol', 'matrah', 'hesaplanan', 'mahsup', 'alacak']), [500000, 500000, 97500, 110000, 12500]);
// Brüt 1.000.000 + serbest meslek 200.000: kontrol 700.000, matrah 700.000 → GV 151.500; mahsup 170.000 → alacak 18.500
$r = Kd::hesaplaB(['brut' => 1000000.0, 'stopaj' => null, 'diger' => 200000.0, 'digerKesinti' => 20000.0], $kdB26);
$near('kd B beyanda diğer gelir eklenir', $kdPick($r, ['kontrol', 'matrah', 'hesaplanan', 'mahsup', 'alacak']), [700000, 700000, 151500, 170000, 18500]);
// Stopajlı kira (GİB kira rehberi Örnek 3 kuralı): sınır kontrolü BRÜT, beyanda götürü gider (%15) düşülür.
// 1.000.000 kâr payı + 200.000 kira (stopaj 40.000) → kontrol 700.000; matrah 500.000 + 170.000 = 670.000; GV 143.400; mahsup 190.000; alacak 46.600
$r = Kd::hesaplaB(['brut' => 1000000.0, 'stopaj' => null, 'irat' => 200000.0, 'iratStopaj' => 40000.0, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26);
$near('kd B stopajlı kira götürü', $kdPick($r, ['kontrol', 'beyanKarPayi', 'beyanIrat', 'matrah', 'hesaplanan', 'mahsup', 'alacak']), [700000, 500000, 170000, 670000, 143400, 190000, 46600]);
$eq('kd B götürü gider notu', str_contains(implode(' ', $r['notlar']), '%15 götürü gider düşüldü (GVK md. 74): brüt 200.000,00 TL, matraha giren 170.000,00 TL'), true);
$f = Kd::formB(['b_brut' => '1.000.000', 'b_irat' => '200.000', 'b_irat_stopaj' => '40.000'], $kdB26);
$near('kd form B stopajlı kira (varsayılan götürü)', $kdPick($f['sonuc'] ?? [], ['kontrol', 'matrah', 'hesaplanan', 'mahsup', 'alacak']), [700000, 670000, 143400, 190000, 46600]);
// 600.000 kâr payı + 150.000 kira (stopaj 30.000) → kontrol 450.000 > 400.000; matrah 300.000 + 127.500 = 427.500; GV 77.925; alacak 42.075
$r = Kd::hesaplaB(['brut' => 600000.0, 'stopaj' => null, 'irat' => 150000.0, 'iratStopaj' => 30000.0, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26);
$eq('kd B stopajlı kira ile beyan', $r['beyan'], true);
$near('kd B stopajlı kira', $kdPick($r, ['kontrol', 'beyanKarPayi', 'beyanIrat', 'matrah', 'hesaplanan', 'mahsup', 'alacak']), [450000, 300000, 127500, 427500, 77925, 120000, 42075]);
$eq('kd B stopajlı kira notu', str_contains($r['notlar'][0], 'ile stopajı kesilmiş diğer iratların toplamı (450.000,00 TL) 2026 beyan sınırı olan 400.000,00 TL tutarını aştığı için kâr payı ve bu iratlar beyan edilir; kesilen stopajların tamamı (120.000,00 TL)'), true);
// Gider yöntemleri: safi tutar (gerçek gider) ve gider yok (menkul sermaye iradı); sınır kontrolü her durumda brüt
$f = Kd::formB(['b_brut' => '1.000.000', 'b_irat' => '200.000', 'b_irat_stopaj' => '40.000', 'b_irat_gider' => 'safi', 'b_irat_safi' => '120.000'], $kdB26);
$near('kd form B safi tutar', $kdPick($f['sonuc'] ?? [], ['kontrol', 'beyanIrat', 'matrah', 'hesaplanan']), [700000, 120000, 620000, 129900]);
$f = Kd::formB(['b_brut' => '1.000.000', 'b_irat' => '200.000', 'b_irat_stopaj' => '40.000', 'b_irat_gider' => 'yok'], $kdB26);
$near('kd form B gider yok', $kdPick($f['sonuc'] ?? [], ['kontrol', 'beyanIrat', 'matrah', 'hesaplanan']), [700000, 200000, 700000, 151500]);
$eq('kd form B hata: safi boş', Kd::formB(['b_brut' => '100', 'b_irat' => '50', 'b_irat_gider' => 'safi'], $kdB26),
    ['sonuc' => null, 'hata' => 'Gerçek gider yönteminde iradın beyana girecek safi tutarını girin.', 'hataAlan' => ['b_irat_safi']]);
$eq('kd form B hata: safi büyük', Kd::formB(['b_brut' => '100', 'b_irat' => '50', 'b_irat_gider' => 'safi', 'b_irat_safi' => '60'], $kdB26)['hataAlan'], ['b_irat_safi']);
$eq('kd form B safi alanı götürüde yok sayılır', Kd::formB(['b_brut' => '100', 'b_irat' => '50', 'b_irat_safi' => '60'], $kdB26)['hata'], null);
// Kira sınır altında: 300.000 + 50.000 = 350.000 → ikisi de beyana girmez
$r = Kd::hesaplaB(['brut' => 600000.0, 'stopaj' => null, 'irat' => 50000.0, 'iratStopaj' => 10000.0, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26);
$near('kd B kira sınır altı', [$r['beyan'] ? 1 : 0, $r['beyanIrat'], $r['matrah'], $r['mahsup']], [0, 0, 0, 0]);
// Diğer gelir var, toplam sınır altı (100.000 + 100.000 = 200.000): hiçbiri bu bölümde vergilenmez
$r = Kd::hesaplaB(['brut' => 200000.0, 'stopaj' => null, 'diger' => 100000.0, 'digerKesinti' => 0.0], $kdB26);
$near('kd B diğer gelir, kâr payı dışı', [$r['beyan'] ? 1 : 0, $r['kontrol'], $r['beyanKarPayi'], $r['matrah'], $r['hesaplanan'], $r['mahsup']], [0, 200000, 0, 0, 0, 0]);
$eq('kd B diğer gelir sınır altı notu', str_contains(implode(' ', $r['notlar']), 'toplam sınırı aşmadığı için kâr payı beyannameye dahil edilmez (GVK md. 86/1-c)'), true);
// Kesilen stopaj farklı (eski oran %10)
$near('kd B girilen stopaj', Kd::hesaplaB(['brut' => 1000000.0, 'stopaj' => 100000.0, 'diger' => 0.0, 'digerKesinti' => 0.0], $kdB26)['alacak'], 2500);

// A) İçerik örneği: ticari 1.000.000, KV 250.000, sermaye 1.000.000 → 1. tertip 37.500, dağıtılabilir 712.500
$r = Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'ortaklar' => [[50.0, 'gercek'], [50.0, 'kurum']]]), $kdA);
$near('kd A örnek', $kdPick($r, ['kv', 'net', 'birinci', 'dagitilabilir', 'brut', 'ikinci', 'kalan']), [250000, 750000, 37500, 712500, 652272.73, 60227.27, 0]);
$near('kd A ortak satırları', [$r['satirlar'][0]['brut'], $r['satirlar'][0]['stopaj'], $r['satirlar'][0]['net'], $r['satirlar'][1]['stopaj'], $r['satirlar'][1]['net']],
    [326136.36, 48920.45, 277215.91, 0, 326136.36]);
$near('kd A toplam stopaj / net', [$r['stopaj'], $r['netKarPayi']], [48920.45, 603352.27]);
$eq('kd A kurum notu', str_contains(implode(' ', $r['notlar']), 'iştirak kazancı istisnası'), true);
// Tahmini KV aynı sonucu verir (%25)
$r = Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kvTahmini' => true]), $kdA);
$near('kd A tahmini KV', [$r['kv'], $r['birinci'], $r['dagitilabilir']], [250000, 37500, 712500]);
$eq('kd A varsayılan ortak', [count($r['satirlar']), $r['satirlar'][0]['tur'], $r['satirlar'][0]['no']], [1, 'gercek', 0]);
// Yedek akçe sınırı: sermaye 100.000, mevcut yedek 15.000 → kalan sınır 5.000
$r = Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'sermaye' => 100000.0, 'yedek' => 15000.0]), $kdA);
$near('kd A yedek sınırı', [$r['birinci'], $r['dagitilabilir']], [5000, 745000]);
$eq('kd A sınır notu', str_contains(implode(' ', $r['notlar']), 'kalan 5.000,00 TL ile sınırlandı'), true);
$near('kd A sınıra ulaşmış', Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'sermaye' => 100000.0, 'yedek' => 20000.0]), $kdA)['birinci'], 0);
// Geçmiş yıl zararı: esas = 750.000 − 150.000 = 600.000 → 1. tertip 30.000
$near('kd A geçmiş yıl zararı', $kdPick(Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'gecmisZarar' => 150000.0]), $kdA), ['esas', 'birinci', 'dagitilabilir']), [600000, 30000, 570000]);
// Zarar kârı aşıyor → dağıtılabilir 0
$near('kd A zarar kârı aşar', $kdPick(Kd::hesaplaA($kdG(['ticari' => 100000.0, 'kv' => 25000.0, 'gecmisZarar' => 200000.0]), $kdA), ['dagitilabilir', 'brut', 'ikinci']), [0, 0, 0]);
// Küçük dağıtılabilir kâr (sermayenin %5'i altında) → 2. tertip yok
$r = Kd::hesaplaA($kdG(['ticari' => 40000.0, 'kv' => 10000.0]), $kdA);
$near('kd A ilk temettü altında', [$r['dagitilabilir'], $r['brut'], $r['ikinci']], [28500, 28500, 0]);
// Tutar girilen: 300.000 → 2. tertip 25.000, kalan 387.500
$r = Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'tamami' => false, 'tutar' => 300000.0]), $kdA);
$near('kd A tutar girilen', [$r['brut'], $r['ikinci'], $r['kalan']], [300000, 25000, 387500]);
$eq('kd A tutar aşımı yok', $r['asim'], false);
// Eski oran (%10) ve dar mükellef
$r = Kd::hesaplaA($kdG(['ticari' => 1000000.0, 'kv' => 250000.0, 'oran' => 10.0, 'tarih' => '2023-05-10', 'ortaklar' => [[60.0, 'dar'], [40.0, 'gercek']]]), $kdA);
$near('kd A eski oran', [$r['satirlar'][0]['oran'], $r['stopaj']], [10, 65227.27]);
$eq('kd A eski oran notu', str_contains(implode(' ', $r['notlar']), 'Dağıtım tarihi (10.05.2023) 22.12.2024 öncesinde olduğu için stopaj oranı %10'), true);

// Formlar (hata metinleri + alanlar; görünüm betiğiyle aynı)
$f = Kd::formA(['ticari' => '1.000.000', 'kv_yontem' => 'girilen', 'kv' => '250.000', 'sermaye' => '1.000.000', 'tarih' => '2026-06-30', 'pay1' => '50', 'tur1' => 'gercek', 'pay2' => '50', 'tur2' => 'kurum'], $kdA);
$near('kd form A', $kdPick($f['sonuc'] ?? [], ['birinci', 'dagitilabilir', 'brut', 'stopaj']), [37500, 712500, 652272.73, 48920.45]);
$eq('kd form A hata: biçim', Kd::formA(['ticari' => '1x', 'sermaye' => '1'], $kdA)['hataAlan'], ['ticari']);
$eq('kd form A hata: sermaye', Kd::formA(['ticari' => '1.000.000'], $kdA), ['sonuc' => null, 'hata' => 'Ödenmiş sermayeyi girin (0\'dan büyük olmalı).', 'hataAlan' => ['sermaye']]);
$eq('kd form A hata: KV boş', Kd::formA(['ticari' => '1.000.000', 'kv_yontem' => 'girilen', 'sermaye' => '1'], $kdA)['hataAlan'], ['kv']);
$eq('kd form A hata: pay toplamı', Kd::formA(['ticari' => '1.000.000', 'sermaye' => '1.000.000', 'pay1' => '50', 'pay2' => '40'], $kdA),
    ['sonuc' => null, 'hata' => 'Ortak payları toplamı %100 olmalı (şu an %90).', 'hataAlan' => ['pay1', 'pay2']]);
$eq('kd form A hata: pay > 100', Kd::formA(['ticari' => '1.000.000', 'sermaye' => '1.000.000', 'pay3' => '120'], $kdA)['hataAlan'], ['pay3']);
$eq('kd form A hata: eski tarih', Kd::formA(['ticari' => '1.000.000', 'sermaye' => '1.000.000', 'tarih' => '2021-12-21'], $kdA)['hata'], 'Araç 22.12.2021 ve sonrasında yapılan dağıtımları hesaplar.');
$eq('kd form A hata: geçersiz tarih', Kd::formA(['ticari' => '1.000.000', 'sermaye' => '1.000.000', 'tarih' => '2026-02-30'], $kdA)['hataAlan'], ['tarih']);
$eq('kd form A hata: tutar aşımı', Kd::formA(['ticari' => '1.000.000', 'kv_yontem' => 'girilen', 'kv' => '250.000', 'sermaye' => '1.000.000', 'dagitim' => 'tutar', 'dagitim_tutar' => '700.000'], $kdA),
    ['sonuc' => null, 'hata' => 'Brüt kâr payı ile 2. tertip yedek akçenin toplamı dağıtılabilir kârı aşıyor; en fazla 652.272,73 TL brüt kâr payı dağıtılabilir.', 'hataAlan' => ['dagitim_tutar']]);
$eq('kd form A: tarih boşsa bugün', Kd::formA(['ticari' => '1.000.000', 'sermaye' => '1.000.000'], $kdA)['sonuc']['oran'] ?? null, 15.0);
$f = Kd::formB(['b_brut' => '1.000.000,00'], $kdB26);
$near('kd form B', [$f['sonuc']['hesaplanan'] ?? null, $f['sonuc']['alacak'] ?? null], [97500, 52500]);
$eq('kd form B hata: brüt 0', Kd::formB(['b_brut' => '0'], $kdB26)['hataAlan'], ['b_brut']);
$eq('kd form B hata: stopaj büyük', Kd::formB(['b_brut' => '100', 'b_stopaj' => '200'], $kdB26)['hata'], 'Kesilen stopaj brüt kâr payından büyük olamaz.');
$eq('kd form B hata: kesinti diğer gelirsiz', Kd::formB(['b_brut' => '100', 'b_diger_kesinti' => '5'], $kdB26)['hataAlan'], ['b_diger_kesinti']);
$eq('kd form B hata: negatif', Kd::formB(['b_brut' => '-5'], $kdB26)['hata'], 'Tutarlar negatif olamaz.');
$eq('kd form B hata: irat stopajı iratsız', Kd::formB(['b_brut' => '100', 'b_irat_stopaj' => '5'], $kdB26)['hataAlan'], ['b_irat_stopaj']);
$eq('kd form B hata: irat stopajı büyük', Kd::formB(['b_brut' => '100', 'b_irat' => '10', 'b_irat_stopaj' => '20'], $kdB26)['hata'], 'İratlardan kesilen stopaj irat tutarından büyük olamaz.');
// JS sabitleri sınıftan gelir (kd-params JSON)
$eq('kd JS sabitleri', array_intersect_key(Kd::sabitler(), array_flip(['ISTISNA', 'GOTURU', 'BIRINCI', 'SINIR', 'ILK', 'IKINCI', 'ILK_TARIH', 'YENI_TARIH', 'ORTAK'])),
    ['ISTISNA' => 50.0, 'GOTURU' => 15.0, 'BIRINCI' => 5.0, 'SINIR' => 20.0, 'ILK' => 5.0, 'IKINCI' => 10.0, 'ILK_TARIH' => '2021-12-22', 'YENI_TARIH' => '2024-12-22', 'ORTAK' => 4]);

// Yıl listesi: temel yıl her zaman var; 2025 dönem kaydı varsa seçilebilir ve tarifesi 2025'tir
$eq('kd yıllar temel yıl', in_array(Tax::baseYear(), Kd::yillar(), true), true);
if (in_array(2025, Kd::yillar(), true)) {
    $near('kd 2025 dönem kaydı sınırı', Kd::paramsB(2025)['sinir'], 330000);
}
$eq('kd varsayılan yıl (Şubat → önceki yıl)', Kd::varsayilanYil(new DateTimeImmutable('2027-02-10')), max(array_filter(Kd::yillar(), static fn ($y) => $y <= 2026)));
