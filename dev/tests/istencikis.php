<?php
declare(strict_types=1);

/** İşten çıkış testleri — dev/test-araclar.php yükler. Örnekler: docs/arastirma/yeni-araclar/isten-cikis-hesaplama.md §4. */

use App\Tools\Istencikis\Calculator as Ic;
use App\Tools\Kidem\Calculator as Kidem;

$ic = static fn (array $q): array => Ic::sorgu($q, '2026-12-02');
$k = static fn (array $r, array $alan): array => array_map(static fn (string $a) => $r['sonuc'][$a] ?? ($r['hata'] ?? null), $alan);
// Örnek 1: işveren bildirimsiz fesih
$q1 = ['giris' => '2018-03-15', 'cikis' => '2026-09-20', 'brut' => '45.000', 'ekler' => '3.000', 'neden' => 'isveren', 'izin' => '12', 'kum' => '306.000'];
$eq('istencikis örnek 1', $k($ic($q1), ['hizmetYil', 'hizmetAy', 'hizmetGun', 'kidemBrut', 'kidemDamga', 'kidemNet', 'ihbarHafta', 'ihbarBrut', 'izinBrut', 'ayGun', 'sonMaas',
    'sgkUstSinir', 'sgkMatrah', 'sgkIsci', 'issizlikIsci', 'gvMatrah', 'hesaplananGv', 'gvIstisna', 'gv', 'hesaplananDv', 'dvIstisna', 'dv', 'ucretNet', 'toplamNet']),
    [8.0, 6.0, 6.0, 408789.04, 3102.71, 405686.33, 8.0, 89600.0, 18000.0, 20.0, 30000.0, 198180.0, 48000.0, 6720.0, 480.0, 130400.0, 28628.0, 5615.1, 23012.9, 1044.38, 250.7, 793.68, 106593.42, 512279.75]);
// Kıdem kalemi kıdem aracının sonucuyla aynı (tek motor)
$kd = Kidem::hesapla(['giris' => $d('2018-03-15'), 'cikis' => $d('2026-09-20'), 'brut' => 45000, 'ekler' => 3000, 'neden' => 'isveren']);
$eq('istencikis kıdem = kidem aracı', $k($ic($q1), ['kidemBrut', 'kidemNet']), [$kd['kidemBrut'], $kd['kidemNet']]);
$eq('istencikis örnek 1 kümülatif boş', $k($ic(array_merge($q1, ['kum' => ''])), ['kumulatif', 'toplamNet']), [306000.0, 512279.75]);
// Örnek 2: istifa, asgari ücret — istisna vergiyle sınırlı
$eq('istencikis örnek 2', $k($ic(['giris' => '2020-01-01', 'cikis' => '2026-04-15', 'brut' => '33.030', 'neden' => 'istifa', 'izin' => '10']),
    ['kidemBrut', 'ihbarBrut', 'sonMaas', 'izinBrut', 'sgkIsci', 'issizlikIsci', 'gvMatrah', 'hesaplananGv', 'gvIstisna', 'gv', 'hesaplananDv', 'dv', 'toplamNet']),
    [0.0, 0.0, 16515.0, 11010.0, 3853.5, 275.25, 23396.25, 3509.44, 3509.44, 0.0, 208.91, 0.0, 23396.25]);
// Örnek 3: kısmi ayda günlük SGK tavanı
$eq('istencikis örnek 3', $k($ic(['giris' => '2023-07-01', 'cikis' => '2026-07-10', 'brut' => '250.000', 'neden' => 'isveren', 'izin' => '20', 'kum' => '1.275.000']),
    ['hizmetYil', 'hizmetAy', 'hizmetGun', 'ihbarHafta', 'kidemTavan', 'kidemBrut', 'kidemNet', 'sonMaas', 'izinBrut', 'ihbarBrut', 'sgkMatrah', 'sgkIsci', 'issizlikIsci', 'gvMatrah', 'gv', 'dv', 'ucretNet', 'toplamNet']),
    [3.0, 0.0, 10.0, 8.0, 73729.87, 223209.61, 221515.45, 83333.33, 166666.67, 466666.67, 99090.0, 13872.6, 990.9, 701803.17, 223093.36, 5188.8, 473521.01, 695036.46]);
// Uç durumlar: varsayılan gün, ihbar sınırları, neden etkisi, elle tavan, diğer ödemeler
$g = static fn (string $gi, string $ci, array $x = []): array => $ic(array_merge(['giris' => $gi, 'cikis' => $ci, 'brut' => '40000', 'neden' => 'isveren'], $x));
$eq('istencikis varsayılan gün', [$g('2020-01-01', '2026-02-28')['sonuc']['ayGun'], $g('2020-01-01', '2026-03-31')['sonuc']['ayGun'], $g('2026-03-10', '2026-03-31')['sonuc']['ayGun'],
    $g('2026-02-01', '2026-02-28')['sonuc']['ayGun'], $g('2026-03-10', '2026-03-20')['sonuc']['ayGun']], [30.0, 30.0, 22.0, 30.0, 11.0]);
$eq('istencikis ihbar sınırları', [$g('2026-01-01', '2026-06-29')['sonuc']['ihbarHafta'], $g('2025-01-01', '2026-06-30')['sonuc']['ihbarHafta'], $g('2023-01-01', '2025-12-31')['sonuc']['ihbarHafta'],
    $g('2023-01-01', '2026-01-01')['sonuc']['ihbarHafta']], [2.0, 6.0, 6.0, 8.0]);
$eq('istencikis bildirimli fesih', $k($g('2020-01-01', '2026-05-31', ['neden' => 'isveren_bildirimli']), ['kidemHak', 'ihbarBrut']), [1.0, 0.0]);
$eq('istencikis 1 yıl eksik', $k($g('2025-06-02', '2026-05-31'), ['kidemHak', 'kidemBrut', 'ihbarHafta']), [0.0, 0.0, 4.0]);
$eq('istencikis elle tavan', $g('2020-01-01', '2024-12-31', ['brut' => '100000', 'tavan' => '41.828,42', 'neden' => 'isveren_bildirimli'])['sonuc']['kidemBrut'], 209142.1);
$eq('istencikis diğer ödeme + gün', $k($g('2020-01-01', '2026-05-31', ['gun' => '15', 'sonek' => '2.500', 'neden' => 'istifa']), ['ayGun', 'sonMaas']), [15.0, 22500.0]);
// Hatalar
$eq('istencikis boş', $ic([])['dolu'], false);
$eq('istencikis tarih sırası', $g('2026-05-01', '2026-04-01')['hataAlan'], ['giris', 'cikis']);
$eq('istencikis neden', $g('2020-01-01', '2026-04-01', ['neden' => 'x'])['hata'], 'Geçerli bir çıkış nedeni seçin.');
$eq('istencikis gün', $g('2020-01-01', '2026-04-01', ['gun' => '31'])['hata'], 'Çıkış ayında çalışılan gün 0 ile 30 arasında tam sayı olmalıdır.');
$eq('istencikis izin', $g('2020-01-01', '2026-04-01', ['izin' => '400'])['hataAlan'], ['izin']);
$eq('istencikis brüt', $g('2020-01-01', '2026-04-01', ['brut' => '0'])['hata'], 'Aylık brüt ücreti girin (0\'dan büyük olmalı).');
$eq('istencikis biçim', $g('2020-01-01', '2026-04-01', ['kum' => 'abc'])['hataAlan'], ['kum']);
$eq('istencikis tarih yok', $ic(['brut' => '1000', 'giris' => ''])['hata'], 'Giriş ve çıkış tarihlerini seçin.');
// Denetim m1: JS kapalıyken boş çıkış tarihi / neden varsayılana dönmez
$eq('istencikis boş çıkış', $ic(['giris' => '2020-01-01', 'cikis' => '', 'brut' => '40000', 'neden' => 'isveren'])['hataAlan'], ['cikis']);
$eq('istencikis boş neden', $ic(['giris' => '2020-01-01', 'cikis' => '2026-04-01', 'brut' => '40000'])['hata'], 'Geçerli bir çıkış nedeni seçin.');
$eq('istencikis boş form varsayılanı', [$ic([])['in']['cikis'], $ic([])['in']['neden']], ['2026-12-02', 'isveren']);
