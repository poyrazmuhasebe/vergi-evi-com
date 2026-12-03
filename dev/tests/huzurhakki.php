<?php
declare(strict_types=1);

/** Huzur hakkı testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err). Ortak bordro motoru: App\Tools\Maas\Bordro. */

use App\Tools\Huzurhakki\Calculator as Hh;
use App\Tools\Maas\Bordro;

// Testler doğrulanmış 2026 parametreleriyle açıkça çalışır (yerel ayardan bağımsız).
$hhP = ['asgari' => 33030.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'sgkIsveren' => 21.75, 'tesvikPuani' => 5.0, 'issizlikIsveren' => 2.0, 'tavan' => 297270.0, 'damgaBinde' => 7.59] + Bordro::params();
$hhK = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);

// İçerikteki örnek: Ocak, ilk ödeme, 50.000 TL brüt, SGK yok, istisna var
$r = Hh::hesapla('brut', 50000, 1, 0, $hhP, false, true);
$near('hh örnek', $hhK($r, ['sgk', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net', 'kumulatif']), [0, 50000, 7500, 4211.33, 3288.67, 379.5, 250.7, 128.8, 46582.53, 50000]);
$near('hh istisnasız', $hhK(Hh::hesapla('brut', 50000, 1, 0, $hhP, false, false), ['gv', 'damga', 'net']), [7500, 379.5, 42120.5]);
$near('hh sgk var', $hhK(Hh::hesapla('brut', 50000, 1, 0, $hhP, true, true, 0, true), ['sgk', 'issizlik', 'net', 'sgkIsveren', 'issizlikIsveren', 'maliyet']), [7000, 500, 40207.53, 8375, 1000, 59375]);
$r = Hh::hesapla('net', 40000, 3, 100000, $hhP, false, true);
$near('hh netten brüte', $hhK($r, ['brut', 'gv', 'damga', 'net', 'kumulatif']), [42186.07, 2116.58, 69.49, 40000, 142186.07]);
$hhMeta = require dirname(__DIR__, 2) . '/app/tools/huzurhakki/meta.php';
$eq('hh içerik örneği', str_contains($hhMeta['content'], '46.582,53') && str_contains($hhMeta['content'], '42.186,07') && str_contains($hhMeta['content'], '59.375,00'), true);

// Kenar: SGK tavanının çoğu aynı ayın ücretiyle dolmuş (280.000 TL ücret → kalan 17.270 TL prime tabi)
$r = Hh::hesapla('brut', 50000, 1, 0, $hhP, true, true, 280000, true);
$near('hh tavan kalan', $hhK($r, ['tavanKalan', 'sgkMatrah', 'sgk', 'issizlik', 'net']), [17270, 17270, 2417.8, 172.7, 44380.6]);
// Kenar: tavan tamamen dolu → prim yok; yüksek kümülatif matrahta %40 dilim, istisna hesaplanan vergiyi aşamaz (küçük tutar)
$near('hh tavan dolu', $hhK(Hh::hesapla('brut', 10000, 6, 0, $hhP, true, true, 400000), ['sgk', 'issizlik']), [0, 0]);
$near('hh üst dilim', Hh::hesapla('brut', 10000, 12, 6000000, $hhP, false, false)['hesGv'], 4000);
$r = Hh::hesapla('brut', 1000, 1, 0, $hhP, false, true);
$near('hh istisna tavanı', $hhK($r, ['hesGv', 'gvIstisna', 'gv', 'damga', 'net']), [150, 150, 0, 0, 1000]);
// Bordro motoru kullanımı: SGK'lı huzur hakkı aynı tutarlı maaş bordrosuyla aynı
$eq('hh = bordro', Hh::hesapla('brut', 60000, 1, 0, $hhP, true, true, 0, true)['net'], Bordro::ay(60000, 1, 0, $hhP, 5)['net']);

// Hatalar
$eq('hh hata tutar', $err(fn () => Hh::hesapla('brut', 0, 1, 0, $hhP, false, true)), 'Brüt huzur hakkı tutarını girin (0\'dan büyük olmalı).');
$eq('hh hata ay', $err(fn () => Hh::hesapla('net', 1000, 13, 0, $hhP, false, true)), 'Ödeme ayını seçin.');
$eq('hh hata azami', $err(fn () => Hh::hesapla('brut', 2e8, 1, 0, $hhP, false, true)), 'Huzur hakkı en fazla 100.000.000 TL olabilir.');
$eq('hh hata kümülatif', $err(fn () => Hh::hesapla('brut', 1000, 1, -5, $hhP, false, true)), 'Önceki kümülatif matrah 0 veya daha büyük olmalıdır.');
// İmalat dışı teşvik 2 puan (içerikteki not: işveren SGK %19,75, maliyet 60.875,00 TL); beta gerekçesi ve özelge konusu içerikte
$near('hh imalat dışı 2 puan', $hhK(Hh::hesapla('brut', 50000, 1, 0, ['tesvikPuani' => 2.0] + $hhP, true, true, 0, true), ['sgkIsveren', 'maliyet']), [9875, 60875]);
// İçerik (denetim m4–m6): Bolu özelgesi birincil atıf, SGK dayanakları (5510 md. 4/1-b-3, 53/2; 2013/11 §1.21, §1.24), DVK IV-1-b; "beta durumundadır" yok
$eq('hh içerik notları', [str_contains($hhMeta['content'], '60.875,00'), str_contains($hhMeta['content'], 'Limited şirket ortaklarına'), str_contains($hhMeta['content'], 'E-68509125-120.03[2022/18]-10124'),
    str_contains($hhMeta['content'], '4/1-b-3'), str_contains($hhMeta['content'], 'md. 53/2'), str_contains($hhMeta['content'], '§1.21 ve §1.24'), str_contains($hhMeta['content'], 'IV-1-b'),
    str_contains($hhMeta['content'], 'Son kontrol: 02.12.2026'), str_contains($hhMeta['content'] . json_encode($hhMeta['faq'], JSON_UNESCAPED_UNICODE), 'beta durumunda')], [true, true, true, true, true, true, true, true, false]);
// Teşvik seçimi (denetim m7; 5510 md. 81/1-ı): yok / imalat dışı 2 / imalat 5 (puanlar açık verilir; Yıllık Parametreler sgk_tesvik_diger / sgk_tesvik_imalat)
$hhPuan = ['diger' => 2.0, 'imalat' => 5.0];
$hhT = static fn (string $t): array => Hh::hesapla('brut', 50000, 1, 0, Hh::tesvikliParametre($hhP, $t, $hhPuan), true, true, 0, $t !== 'yok');
$near('hh teşvik yok / 2 / 5 puan: maliyet', [$hhT('yok')['maliyet'], $hhT('diger')['maliyet'], $hhT('imalat')['maliyet'], $hhT('diger')['puan'], $hhT('yok')['puan']], [61875, 60875, 59375, 2, 0]);
$eq('hh teşvik seçimi (form)', [Hh::tesvikSecimi(null, false), Hh::tesvikSecimi('diger', true), Hh::tesvikSecimi('imalat', true), Hh::tesvikSecimi('1', true), Hh::tesvikSecimi(null, true), Hh::tesvikSecimi('x', true)],
    ['yok', 'diger', 'imalat', 'imalat', 'yok', 'yok']);
$eq('hh teşvik puanları parametreden', array_keys(Hh::tesvikPuanlari()), ['diger', 'imalat']);
$near('hh teşvik SGK yoksa uygulanmaz', Hh::hesapla('brut', 50000, 1, 0, Hh::tesvikliParametre($hhP, 'diger', $hhPuan), false, true, 0, true)['maliyet'], 50000);
