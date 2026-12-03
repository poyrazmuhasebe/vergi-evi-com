<?php
declare(strict_types=1);

/** Yemek ve yol istisnası testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Yemekyol\Calculator as Yy;

$yp = Yy::VARSAYILAN;
$yr = static fn (array $s): array => [$s['aylik'], $s['gvIst'], $s['gvTabi'], $s['sgkIst'], $s['sgkTabi']];

// İçerikteki örnek: 22 gün, kart 400 TL yemek (KDV dahil), kart 200 TL yol; kart yol SGK'da varsayılan prime tabi
$r = Yy::hesapla(22, 'kart', 400, 'kart', 200, false, $yp);
$near('yy yemek kart', $yr($r['yemek']), [8800, 7260, 1540, 6600, 2200]);
$near('yy yol kart', $yr($r['yol']), [4400, 3476, 924, 0, 4400]);
$near('yy toplam', $yr($r['toplam']), [13200, 10736, 2464, 6600, 6600]);
$near('yy damga', $r['damga'], 18.70);
$near('yy limitler', array_values($r['limit']), [330, 300, 158]);
// İçerikteki nakit örneği: 22 gün × 350 TL
$near('yy yemek nakit', $yr(Yy::hesapla(22, 'nakit', 350, 'yok', 0, false, $yp)['yemek']), [7700, 6600, 1100, 6600, 1100]);
// SGK Genelgesi örneği: 10 gün × 400 TL nakit → 3.000 istisna, 1.000 prime tabi
$near('yy sgk genelge', array_slice($yr(Yy::hesapla(10, 'nakit', 400, 'yok', 0, false, $yp)['yemek']), 3), [3000, 1000]);

// Kenar durumlar
$near('yy sınır altı', $yr(Yy::hesapla(20, 'kart', 250, 'yok', 0, false, $yp)['yemek']), [5000, 5000, 0, 5000, 0]);
$near('yy eski sgk 158 nakit', $yr(Yy::hesapla(20, 'nakit', 330, 'yok', 0, true, $yp)['yemek']), [6600, 6000, 600, 3160, 3440]);
// 01.01–16.04.2026: yalnız yemekte kullanılabilen kart SGK'da tamamen prim dışı (SGK 2024/17 Genelgesi)
$near('yy eski sgk kart', $yr(Yy::hesapla(20, 'kart', 400, 'yok', 0, true, $yp)['yemek']), [8000, 6600, 1400, 8000, 0]);
$near('yy işyeri ve servis', $yr(Yy::hesapla(22, 'isyeri', 0, 'servis', 0, false, $yp)['toplam']), [0, 0, 0, 0, 0]);
$near('yy nakit yol', $yr(Yy::hesapla(21, 'yok', 0, 'nakit', 100, false, $yp)['yol']), [2100, 0, 2100, 0, 2100]);
$near('yy kuruş', Yy::hesapla(1, 'nakit', 300.01, 'yok', 0, false, $yp)['yemek']['gvTabi'], 0.01);

// Hatalar
$eq('yy gün 32', $err(fn () => Yy::hesapla(32, 'kart', 100, 'yok', 0, false, $yp)), Yy::GUN_HATA);
$eq('yy yemek eksik', $err(fn () => Yy::hesapla(22, 'kart', 0, 'yok', 0, false, $yp)), Yy::YEMEK_HATA);
$eq('yy yol tür', $err(fn () => Yy::hesapla(22, 'yok', 0, 'taksi', 50, false, $yp)), Yy::YOL_TUR_HATA);

// Form (JS kapalı yol)
$yf = static fn (array $q): array => Yy::form($q, $yp);
$eq('yy form boş', [$yf([])['girdi'], $yf([])['sonuc']], [false, null]);
$eq('yy form biçim', $yf(['yemek' => '4x0'])['hata'], Yy::BICIM_HATA);
$eq('yy form gün ondalık', $yf(['gun' => '2.5', 'yemek' => '100'])['hata'], Yy::GUN_HATA);
$r = $yf(['gun' => '22', 'yemekTur' => 'kart', 'yemek' => '400', 'yolTur' => 'kart', 'yol' => '200']);
$near('yy form sonuç', [$r['sonuc']['toplam']['gvTabi'] ?? null, $r['sonuc']['damga'] ?? null], [2464, 18.70]);
$eq('yy form işyeri girdi', $yf(['yemekTur' => 'isyeri'])['girdi'], true);
$eq('yy parametre damga', Yy::parametreler(static fn (string $k, string $d): string => $k === 'damga_ucret_binde' ? '7.59' : $d)['damga'], 7.59);

// Anahtar (a): toplu taşıma kartını SGK'da prim dışı say — kapalı (varsayılan) prime tabi, açık prim dışı; nakit her durumda prime tabi
$r = Yy::hesapla(22, 'kart', 400, 'kart', 200, false, $yp, true);
$near('yy yol kart SGK prim dışı', $yr($r['yol']), [4400, 3476, 924, 4400, 0]);
$near('yy toplam yol SGK prim dışı', $yr($r['toplam']), [13200, 10736, 2464, 11000, 2200]);
$near('yy nakit yol anahtar açık', $yr(Yy::hesapla(21, 'yok', 0, 'nakit', 100, false, $yp, true)['yol']), [2100, 0, 2100, 0, 2100]);
$near('yy servis anahtar kapalı', $yr(Yy::hesapla(22, 'yok', 0, 'servis', 150, false, $yp, false)['yol']), [3300, 3300, 0, 3300, 0]);
// Anahtar (b): kart yüklemesi KDV dahil (330 ile) / hariç (300 ile)
$r = Yy::hesapla(22, 'kart', 400, 'yok', 0, false, $yp, false, false);
$near('yy kart KDV hariç', $yr($r['yemek']), [8800, 6600, 2200, 6600, 2200]);
$near('yy kart KDV hariç limit', $r['limit']['gvYemek'], 300);
$near('yy kart KDV dahil 320', $yr(Yy::hesapla(10, 'kart', 320, 'yok', 0, false, $yp, false, true)['yemek']), [3200, 3200, 0, 3000, 200]);
$near('yy kart KDV hariç 320', $yr(Yy::hesapla(10, 'kart', 320, 'yok', 0, false, $yp, false, false)['yemek']), [3200, 3000, 200, 3000, 200]);
$near('yy nakit KDV anahtarı etkisiz', Yy::hesapla(10, 'nakit', 320, 'yok', 0, false, $yp, false, true)['yemek']['gvIst'], 3000);
// Form: anahtarlar POST'tan okunur; varsayılanlar (yolSgk kapalı, kartKdv dahil)
$r = $yf(['gun' => '22', 'yemekTur' => 'kart', 'yemek' => '400', 'yolTur' => 'kart', 'yol' => '200']);
$eq('yy form varsayılan anahtarlar', [$r['in']['yolSgk'], $r['in']['kartKdv']], ['', 'dahil']);
$near('yy form varsayılan SGK', [$r['sonuc']['toplam']['sgkTabi'], $r['sonuc']['toplam']['gvTabi']], [6600, 2464]);
$r = $yf(['gun' => '22', 'yemekTur' => 'kart', 'yemek' => '400', 'yolTur' => 'kart', 'yol' => '200', 'yolSgk' => '1', 'kartKdv' => 'haric']);
$near('yy form anahtarlar açık', [$r['sonuc']['toplam']['sgkTabi'], $r['sonuc']['toplam']['gvTabi'], $r['sonuc']['damga']], [2200, 3124, 23.71]);
$eq('yy form geçersiz kartKdv', $yf(['yemek' => '100', 'kartKdv' => 'x'])['in']['kartKdv'], 'dahil');
