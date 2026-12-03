<?php
declare(strict_types=1);

/**
 * Mevduat Faizi (app/tools/mevduat): içerik örnekleri, dilim kenarları, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Mevduat\Calculator as Mv;

$mvP = Mv::VARSAYILAN;
$mvV = static fn (array $r): array => [$r['brut'], $r['stopajOran'], $r['stopaj'], $r['net'], $r['vadeSonu']];
// İçerik örneği: 500.000 TL, %40, 32 gün → 17.534,25 / %17,5 / 3.068,49 / 14.465,76 / 514.465,76; yıllık net %33, bileşik ~%38,45
$r = Mv::hesapla(500000.0, 40.0, 32.0, 'tl', 'oto', null, $mvP);
$near('mevduat 32 gün', $mvV($r), [17534.25, 17.5, 3068.49, 14465.76, 514465.76]);
$near('mevduat yıllık getiri', [$r['netYillik'], $r['netBilesik']], [33.0, 38.4469], 0.0001);
$near('mevduat 365 gün', $mvV(Mv::hesapla(500000.0, 36.0, 365.0, 'tl', 'oto', null, $mvP)), [180000, 15, 27000, 153000, 653000]);
$near('mevduat 400 gün', $mvV(Mv::hesapla(500000.0, 30.0, 400.0, 'tl', 'oto', null, $mvP)), [164383.56, 10, 16438.36, 147945.20, 647945.20]);
// Kenar: dilim sınırları 182/183 ve 365/366; döviz tek oran; elle oran ve elle dilim
$eq('mevduat dilim sınırı', [Mv::dilim(182), Mv::dilim(183), Mv::dilim(365), Mv::dilim(366)], ['6ay', '1yil', '1yil', 'uzun']);
$r = Mv::hesapla(500000.0, 38.0, 181.0, 'tl', 'oto', null, $mvP);
$eq('mevduat sınırda uyarısı', [$r['sinirda'], $r['stopajOran']], [true, 17.5]);
$eq('mevduat elle dilim', Mv::hesapla(500000.0, 38.0, 184.0, 'tl', '6ay', null, $mvP)['stopajOran'], 17.5);
$near('mevduat döviz', $mvV(Mv::hesapla(10000.0, 2.0, 32.0, 'doviz', 'oto', null, $mvP)), [17.53, 25, 4.38, 13.15, 10013.15]);
$near('mevduat elle stopaj', Mv::hesapla(100000.0, 40.0, 30.0, 'doviz', 'oto', 0.0, $mvP)['stopaj'], 0);
$near('mevduat oran sıfır', Mv::hesapla(100000.0, 0.0, 30.0, 'tl', 'oto', null, $mvP)['vadeSonu'], 100000);
// Parametre okuma: "17.5" ve "17,5" aynı; geçersiz → varsayılan
$eq('mevduat parametre', Mv::parametreler(static fn (string $k, string $d): string => ['mevduat_stopaj_tl_6ay' => '17,5', 'mevduat_stopaj_doviz' => 'x'][$k] ?? $d), $mvP);

// Hatalar
$mvE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('mevduat gün hatası', $mvE(fn () => Mv::hesapla(1000.0, 40.0, 0.0, 'tl', 'oto', null, $mvP)), 'Vadeyi 1 ile 3.650 gün arasında tam sayı olarak girin.');
$eq('mevduat diğer türde oran yok', $mvE(fn () => Mv::hesapla(1000.0, 40.0, 30.0, 'diger', 'oto', null, $mvP)), '"Diğer" hesap türünde stopaj oranını girin.');
$eq('mevduat tutar hatası', $mvE(fn () => Mv::hesapla(-5.0, 40.0, 30.0, 'tl', 'oto', null, $mvP)), "Mevduat tutarını girin (0'dan büyük, ondalık için virgül: 250.000,00).");
// Form çözümleme
$q = Mv::sorgu(['tutar' => '500.000,00', 'oran' => '40', 'gun' => '32', 'tur' => 'tl'], $mvP);
$near('mevduat sorgu', $q['sonuc']['net'], 14465.76);
$eq('mevduat sorgu kesirli gün', Mv::sorgu(['tutar' => '1000', 'oran' => '40', 'gun' => '32,5'], $mvP)['hataAlan'], ['gun']);
$eq('mevduat parametresiz açılış', [Mv::sorgu([], $mvP)['hata'], Mv::sorgu([], $mvP)['dolu']], [null, false]);
$eq('mevduat parametre noktalı ondalık', Mv::parametreler(static fn (string $k, string $d): string => ['mevduat_stopaj_tl_6ay' => '17.5'][$k] ?? $d)['6ay'], 17.5);
