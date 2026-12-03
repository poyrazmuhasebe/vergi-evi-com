<?php
declare(strict_types=1);

/** Müstahsil makbuzu testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Mustahsil\Calculator as Ms;

$mo = Ms::oranlar('');
$mr = static fn (array $r): array => [$r['brut'], $r['stopaj'], $r['sgk'], $r['borsa'], $r['net']];

// İçerikteki örnekler
$eq('ms borsada buğday', $mr(Ms::hesapla('zirai_urun_borsa', 'brut', 250000, $mo, 2, null, 2, 'satici')), [250000.0, 5000.0, 5000.0, 500.0, 239500.0]);
$eq('ms borsa dışı buğday', $mr(Ms::hesapla('zirai_urun', 'brut', 250000, $mo, 2)), [250000.0, 10000.0, 5000.0, 0.0, 235000.0]);
$r = Ms::hesapla('zirai_hayvan', 'brut', 80000, $mo, 2, 1000);
$eq('ms SGK borçla sınırlı', [$mr($r), $r['sgkSinirli']], [[80000.0, 1600.0, 1000.0, 0.0, 77400.0], true]);
$eq('ms netten brüte SGK yok', $mr(Ms::hesapla('zirai_urun', 'net', 96000, $mo)), [100000.0, 4000.0, 0.0, 0.0, 96000.0]);
$eq('ms netten brüte SGK var', $mr(Ms::hesapla('zirai_urun', 'net', 96000, $mo, 2)), [102127.66, 4085.11, 2042.55, 0.0, 96000.0]);

// Kenar durumlar
// Netten brüte, SGK borçla sınırlı ve tescil ücretini alıcı öder: brüt = (100.000 + 500) / 0,98
$r = Ms::hesapla('zirai_urun_borsa', 'net', 100000, $mo, 2, 500, 1.5, 'alici');
$eq('ms netten brüte borç sınırı + alıcı öder', [$mr($r), $r['aliciMaliyet']], [[102551.02, 2051.02, 500.0, 153.83, 100000.0], 102704.85]);
// Kuruşlu net hedef: yuvarlama sonrası net birebir tutar
$eq('ms kuruş hedef', Ms::hesapla('zirai_hayvan_borsa', 'net', 1234.57, $mo, 2, null, 3)['net'], 1234.57);
// Türler yalnız müstahsil makbuzu türleri; oran gider pusulası parametresinden
$eq('ms türler', array_keys(Ms::turler()), ['zirai_hayvan_borsa', 'zirai_hayvan', 'zirai_urun_borsa', 'zirai_urun', 'zirai_orman', 'zirai_hizmet']);
$eq('ms parametre ortak', Ms::oranlar('{"zirai_urun":3,"esnaf_mal":7}'), ['zirai_hayvan_borsa' => 1.0, 'zirai_hayvan' => 2.0, 'zirai_urun_borsa' => 2.0, 'zirai_urun' => 3.0, 'zirai_orman' => 2.0, 'zirai_hizmet' => 4.0]);
$eq('ms SGK oranı parametre', [Ms::sgkOrani('2'), Ms::sgkOrani('x'), Ms::sgkOrani('1,5')], [2.0, 2.0, 1.5]);

// Hatalar
$eq('ms esnaf türü yok', $err(fn () => Ms::hesapla('esnaf_mal', 'brut', 100, $mo)), Ms::TUR_HATA);
$eq('ms tutar 0', $err(fn () => Ms::hesapla('zirai_urun', 'brut', 0, $mo)), Ms::TUTAR_HATA);
$eq('ms borsa üst sınır', $err(fn () => Ms::hesapla('zirai_urun', 'brut', 100, $mo, 0, null, 60)), Ms::BORSA_HATA);
$eq('ms borç 0', $err(fn () => Ms::hesapla('zirai_urun', 'brut', 100, $mo, 2, 0.0)), Ms::BORC_HATA);

// Form (JS kapalı yol)
$mf = static fn (array $q): array => Ms::form($q, $mo, 2.0);
$eq('ms form boş', [$mf([])['girdi'], $mf([])['sonuc']], [false, null]);
$eq('ms form biçim', $mf(['tutar' => '1x'])['hata'], Ms::BICIM_HATA);
$eq('ms form ödeyen', $mf(['tutar' => '100', 'odeyen' => 'x'])['hata'], Ms::ODEYEN_HATA);
$r = $mf(['tur' => 'zirai_urun_borsa', 'tutar' => '250.000', 'sgk' => '1', 'borsa' => '2']);
$eq('ms form sonuç', [$r['hata'], $r['sonuc']['net'] ?? null], [null, 239500.0]);
// SGK kutusu işaretli değilse borç alanı yok sayılır
$eq('ms form sgk kapalı', $mf(['tutar' => '1000', 'borc' => 'abc'])['sonuc']['sgk'] ?? null, 0.0);
