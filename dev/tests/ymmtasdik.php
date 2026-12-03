<?php
declare(strict_types=1);

/** YMM tasdik ücreti testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). Kaynak: docs/arastirma/yeni-araclar/p1-smmm-tarife-2026.md */

use App\Tools\Ymmtasdik\Calculator as Ymm;

// Parametreler 2026 kod varsayılanıyla (yerel ayar değişse de sabit kalsın), KDV ve stopaj %20
$ymP = Ymm::SKALER + Ymm::tabloVarsayilan();
$ymBos = ['kip' => 'tam', 'matrah' => -1.0, 'mukellef' => 'kv', 'insaat' => 0.0, 'ay' => 12.0, 'hasilat' => 0.0, 'gayrifaal' => 0.0, 'il' => '', 'il_indirim' => 0.0,
    'nispi_indirim' => 'yok', 'sozlesmesiz' => 0.0, 'raporsuz' => 0.0, 'kalem' => '', 'adet' => 1.0, 'stopaj_istendi' => 0.0, 'kdv_orani' => 20.0, 'stopaj_orani' => 20.0];
$ym = static fn (array $g): array => Ymm::kod($g + $ymBos, $ymP);
$ymH = static fn (array $g): string => (static function () use ($ym, $g): string {
    try {
        $ym($g);
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
})();

// Tarife verisi: dilim tabloları yazılı "aşan" eşikleriyle, maktu 48 kalem
$eq('ymm tam tasdik eşikleri', array_column($ymP['ymm_tam_tasdik_dilimleri'], 0), [143103449, 286206898, 500862071, 715517244, 1287931039, 4293103466, null]);
$eq('ymm kdv iade eşikleri', array_column($ymP['ymm_kdv_iade_dilimleri'], 0), [772755, 2295363, 4556399, 7624535, 11476897, null]);
$eq('ymm maktu kalem sayısı', [count($ymP['ymm_maktu_kalemler']), count(Ymm::veri()['kalemler'])], [48, 48]);

// Analizdeki tam tasdik vakaları (7)
foreach ([[1e8, 'kv', 0, 200000], [5e7, 'kv', 0, 186036], [5e8, 'kv', 0, 803879.31], [1e8, 'gv', 0, 180000], [8e7, 'gv', 0, 168878], [6e7, 'kv', 1, 223243.2],
    [5e9, 'kv', 0, 1251310.35]] as [$m, $mk, $ins, $u]) {
    $near("ymm tam tasdik {$mk} {$m}" . ($ins ? ' inşaat' : ''), $ym(['matrah' => $m, 'mukellef' => $mk, 'insaat' => (float) $ins])['ucret'], $u);
}
$r = $ym(['matrah' => 6e7, 'insaat' => 1.0]);
$near('ymm inşaat: artış asgariye, nispi değişmez', [$r['nispi'], $r['insaat_artisi'], $r['asgari'], $r['asgari_uygulandi']], [120000, 37207.2, 223243.2, 1]);
$near('ymm inşaat GV asgari', $ym(['matrah' => 1e7, 'mukellef' => 'gv', 'insaat' => 1.0])['ucret'], 202653.6);
// Analizdeki KDV iade vakaları (6). 20.000.000 TL: araştırma dosyası (dilim genişlikleri esas) 305.490,28; araç tarifenin yazılı
// "11.476.897 TL'yi aşan" eşiğini esas alır (v. dilim %0,55 bu eşiğe kadar): +20 × (0,0055 − 0,0025) = +0,06 → 305.490,34.
foreach ([[1e5, 0, 0, 17005], [5e5, 0, 0, 35000], [2e6, 0, 0, 121591.33], [2e7, 0, 0, 305490.34], [2e6, 1, 0, 145909.6], [2e6, 0, 1, 30397.83]] as [$m, $s, $rp, $u]) {
    $near("ymm kdv iade {$m} s{$s} r{$rp}", $ym(['kip' => 'kdv', 'matrah' => $m, 'sozlesmesiz' => (float) $s, 'raporsuz' => (float) $rp])['ucret'], $u);
}
$near('ymm kdv asgari önce, sonra artış ve %25', $ym(['kip' => 'kdv', 'matrah' => 1e5, 'sozlesmesiz' => 1.0, 'raporsuz' => 1.0])['ucret'], 17005 * 1.2 * 0.25);
// Eşik notu: yalnız yazılı eşiği aşan tutarda
$eq('ymm eşik notu', [Ymm::esikNotu('kdv', 1e7, $ymP) === null, str_contains((string) Ymm::esikNotu('kdv', 2e7, $ymP), '11.476.897'), Ymm::esikNotu('tam', 5e9, $ymP) !== null], [true, true, true]);
// Dilim dökümü toplamı = nispi ücret
$near('ymm döküm toplamı', array_sum(array_column(Ymm::dokum(5e8, $ymP['ymm_tam_tasdik_dilimleri']), 'ucret')), 803879.31);
$eq('ymm döküm satır', count(Ymm::dokum(2e7, $ymP['ymm_kdv_iade_dilimleri'])), 6);
// İndirimler, kıst, gayrifaal, maktu
$near('ymm kıst 8 ay', $ym(['matrah' => 1e8, 'ay' => 8.0])['ucret'], 133333.33);
$near('ymm Bursa %10 + (a)', $ym(['matrah' => 3e8, 'il' => 'Bursa', 'il_indirim' => 10.0, 'nispi_indirim' => 'a'])['ucret'], 398793.1);
$r = $ym(['matrah' => 1e8, 'il' => 'Van', 'il_indirim' => 20.0, 'nispi_indirim' => 'c']);
$near('ymm Van taban', [$r['nispi_son'], $r['asgari_taban'], $r['ucret']], [104000, 148828.8, 148828.8]);
$near('ymm gayrifaal', $ym(['matrah' => 5e7, 'gayrifaal' => 1.0])['ucret'], 93018);
$near('ymm hasılat esaslı', $ym(['matrah' => 4e8, 'hasilat' => 1.0])['ucret'], 385775.86);
$r = $ym(['kip' => 'kdv', 'matrah' => 2e6, 'il' => 'İstanbul', 'nispi_indirim' => 'b', 'stopaj_istendi' => 1.0]);
$near('ymm kdv (b) stopajlı', [$r['ucret'], $r['kdv_haric'], $r['kdv'], $r['stopaj'], $r['tahsil']], [79034.36, 65861.97, 13172.39, 13172.39, 65861.97]);
$near('ymm maktu münferit', $ym(['kip' => 'maktu', 'kalem' => 'EK3-I-4'])['ucret'], 31969);
$near('ymm maktu Erzurum', $ym(['kip' => 'maktu', 'kalem' => 'EK3-V-3-B-a', 'adet' => 3.0, 'il' => 'Erzurum', 'il_indirim' => 20.0])['ucret'], 6388.8);
// Hatalar
$eq('ymm hata tutar', $ymH([]), 'Önceki yılın net satış tutarını girin (0\'dan büyük).');
$eq('ymm hata iade', $ymH(['kip' => 'kdv']), 'İade ve mahsup tutarını girin (0\'dan büyük).');
$eq('ymm hata ay', $ymH(['matrah' => 1e8, 'ay' => 2.5]), 'Faaliyet ay sayısını 1 ile 12 arasında tam sayı olarak girin.');
$eq('ymm hata İstanbul indirimi', $ymH(['matrah' => 1e8, 'il' => 'İstanbul', 'il_indirim' => 1.0]), 'İl grubu indirimi, ilin grubu için tarifedeki azami oranı aşamaz (Ankara, İstanbul ve İzmir\'de uygulanmaz; önce ili seçin).');
$eq('ymm hata il seçilmeden indirim', $ymH(['matrah' => 1e8, 'il_indirim' => 5.0]), 'İl grubu indirimi, ilin grubu için tarifedeki azami oranı aşamaz (Ankara, İstanbul ve İzmir\'de uygulanmaz; önce ili seçin).');
$eq('ymm 4. grup %25 geçerli', $ymH(['matrah' => 1e8, 'il' => 'Hakkari', 'il_indirim' => 25.0]), '');
$eq('ymm hata (b) tam', $ymH(['matrah' => 1e8, 'nispi_indirim' => 'b']), 'Not 12-B (b) indirimi gelir ve kurumlar vergisi beyannamesi tasdik ücretine uygulanmaz.');
$eq('ymm hata kalem', $ymH(['kip' => 'maktu', 'kalem' => 'yok']), 'Hizmet kalemini listeden seçin.');
$eq('ymm hata adet', $ymH(['kip' => 'maktu', 'kalem' => 'EK3-I-4', 'adet' => 0.0]), 'Miktarı 0\'dan büyük ve en çok 100.000 olarak girin.');
// Sorgu (JS kapalı yol) ve notlar
$r = Ymm::sorgu([]);
$eq('ymm sorgu boş', [$r['dolu'], $r['sonuc'], $r['in']['stopaj'], $r['hata']], [false, null, true, null]);
$r = Ymm::sorgu(['kip' => 'tam', 'matrah' => '60.000.000', 'insaat' => '1', 'stopaj' => '1']);
$eq('ymm sorgu inşaat notu', [$r['hata'], $r['sonuc']['ucret'] ?? null, (bool) array_filter($r['notlar'], static fn ($n) => str_contains($n, 'lafzi okuma') && str_contains($n, 'asgari'))], [null, 223243.2, true]);
$r = Ymm::sorgu(['kip' => 'kdv', 'matrah' => '2.000.000', 'sozlesmesiz' => '1']);
$eq('ymm sorgu kdv sıra notu', [$r['sonuc']['ucret'] ?? null, (bool) array_filter($r['notlar'], static fn ($n) => str_contains($n, 'dilimli ücret → asgari'))], [145909.6, true]);
$eq('ymm sorgu KDV dahil notu', (bool) array_filter($r['notlar'], static fn ($n) => str_contains($n, 'KDV dahildir')), true);
$r = Ymm::sorgu(['kip' => 'kdv', 'matrah' => '']);
$eq('ymm sorgu boş tutar', [$r['hata'], $r['hataAlan']], ['İade ve mahsup tutarını girin (0\'dan büyük).', 'matrah']);
$r = Ymm::sorgu(['kip' => 'tam', 'matrah' => '1.000.000', 'il' => 'İzmir', 'il_indirim' => '5']);
$eq('ymm sorgu hata alanı', $r['hataAlan'], 'il_indirim');
$eq('ymm iller', [count(Ymm::iller()), Ymm::iller()['Bursa'], Ymm::iller()['Hakkari']], [81, 1, 4]);
$r = Ymm::sorgu(['kip' => 'kdv', 'matrah' => '100.000', 'raporsuz' => '1']);
$eq('ymm raporsuz asgarinin altı + not', [$r['sonuc']['ucret'] ?? null, (bool) array_filter($r['notlar'], static fn ($n) => str_contains($n, 'altına iner'))], [4251.25, true]);
