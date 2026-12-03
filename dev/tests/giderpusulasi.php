<?php
declare(strict_types=1);

/** Gider pusulası stopajı testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Giderpusulasi\Calculator as Gp;

$go = Gp::oranlar('');
$gr = static fn (array $r): array => [$r['brut'], $r['stopaj'], $r['net']];

// İçerikteki örnekler
$eq('gp esnaf hizmet', $gr(Gp::hesapla('esnaf_hizmet', 'brut', 10000, $go)), [10000.0, 1000.0, 9000.0]);
$eq('gp hurda netten', $gr(Gp::hesapla('esnaf_hurda', 'net', 49000, $go)), [50000.0, 1000.0, 49000.0]);
$eq('gp esnaf mal', $gr(Gp::hesapla('esnaf_mal', 'brut', 8000, $go)), [8000.0, 400.0, 7600.0]);
$eq('gp buğday borsa dışı', $gr(Gp::hesapla('zirai_urun', 'brut', 100000, $go)), [100000.0, 4000.0, 96000.0]);
$eq('gp telif netten', $gr(Gp::hesapla('telif', 'net', 8300, $go)), [10000.0, 1700.0, 8300.0]);
$eq('gp SSS esnaf mal netten', $gr(Gp::hesapla('esnaf_mal', 'net', 9500, $go)), [10000.0, 500.0, 9500.0]);
$eq('gp belge türü', [Gp::hesapla('zirai_hayvan_borsa', 'brut', 100, $go)['belge'], Gp::hesapla('esnaf_mal', 'brut', 100, $go)['belge']], ['mustahsil', 'gider']);

// Kenar durumlar
$eq('gp oran 0 (zati eşya)', $gr(Gp::hesapla('diger', 'net', 1234.56, $go, 0)), [1234.56, 0.0, 1234.56]);
// Netten brüte kuruş: 1.000,01 ÷ 0,90 = 1.111,12 (yuvarlama), stopaj 111,11, net 1.000,01
$eq('gp kuruş', $gr(Gp::hesapla('esnaf_hizmet', 'net', 1000.01, $go)), [1111.12, 111.11, 1000.01]);
// Parametre JSON'u: geçersiz değer yok sayılır, bilinmeyen anahtar eklenmez
$o = Gp::oranlar('{"esnaf_hizmet":12,"esnaf_mal":"x","yeni":5}');
$eq('gp parametre', [$o['esnaf_hizmet'], $o['esnaf_mal'], isset($o['yeni'])], [12.0, 5.0, false]);

// Hatalar
$eq('gp tutar 0', $err(fn () => Gp::hesapla('esnaf_mal', 'brut', 0, $go)), Gp::TUTAR_HATA);
$eq('gp oran 100', $err(fn () => Gp::hesapla('diger', 'brut', 100, $go, 100)), Gp::ORAN_HATA);
$eq('gp tür', $err(fn () => Gp::hesapla('maas', 'brut', 100, $go)), Gp::TUR_HATA);

// Form (JS kapalı yol)
$gf = static fn (array $q): array => Gp::form($q, $go);
$eq('gp form boş', [$gf([])['girdi'], $gf([])['sonuc']], [false, null]);
$eq('gp form biçim', $gf(['tutar' => '1x'])['hata'], Gp::BICIM_HATA);
$eq('gp form diğer oran biçim', $gf(['tur' => 'diger', 'tutar' => '100', 'oran' => 'y'])['hata'], Gp::BICIM_HATA);
$eq('gp form yön', $gf(['tutar' => '100', 'yon' => 'x'])['hata'], Gp::YON_HATA);
$r = $gf(['tur' => 'esnaf_hurda', 'yon' => 'net', 'tutar' => '49.000']);
$eq('gp form sonuç', [$r['hata'], $r['sonuc']['brut'] ?? null], [null, 50000.0]);
// Diğer olmayan türde oran alanı yok sayılır
$eq('gp form oran yok sayılır', $gf(['tur' => 'esnaf_mal', 'tutar' => '8000', 'oran' => '50'])['sonuc']['stopaj'] ?? null, 400.0);
// Denetim düzeltmeleri: "Diğer" türünde boş oran
$eq('gp form diğer oran boş', $gf(['tur' => 'diger', 'tutar' => '100', 'oran' => ''])['hata'], Gp::ORAN_BOS_HATA);
$eq('gp form diğer oran 0', $gf(['tur' => 'diger', 'tutar' => '100', 'oran' => '0'])['sonuc']['net'] ?? null, 100.0);
$eq('gp damga atfı', str_contains((require dirname(__DIR__, 2) . '/app/tools/giderpusulasi/meta.php')['content'], 'IV-14'), true);
