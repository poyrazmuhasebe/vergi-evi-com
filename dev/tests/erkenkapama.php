<?php
declare(strict_types=1);

/** Kredi erken kapama testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Erkenkapama\Calculator as Ekp;

$ekp = static fn (float $a, float $r, int $n, int $k, int $g = 0, string $t = 'tuketici', bool $v = true, string $ft = 'sabit', bool $tz = true): array
    => Ekp::hesapla($a, $r, $n, $k, $g, $t, $v, $ft, $tz, 15.0, 15.0);
$sec = static fn (array $r, array $k): array => array_map(static fn (string $x) => $r[$x], $k);

// İçerikteki örnekler
$r = $ekp(200000, 3.5, 36, 12);
$eq('ekp ihtiyaç taksit günü', $sec($r, ['taksit', 'kalanAnapara', 'kapama', 'kalanTaksitToplam', 'indirim', 'tazminat']), [11396.76, 164380.36, 164380.36, 273522.68, 109142.32, 0.0]);
$r = $ekp(200000, 3.5, 36, 12, 10);
$eq('ekp ihtiyaç 10 gün', $sec($r, ['isleyenFaiz', 'isleyenVergi', 'kapama']), [1917.77, 575.34, 166873.47]);
$r = $ekp(2000000, 2.5, 120, 24, 0, 'konut');
$eq('ekp konut %2', $sec($r, ['taksit', 'kalanAnapara', 'kalanVade', 'tazminatOran', 'tazminat', 'kapama']), [52723.59, 1911894.49, 96, 2.0, 38237.89, 1950132.38]);
$eq('ekp konut %1 (kalan 30 ay)', $sec($ekp(2000000, 2.5, 120, 90, 0, 'konut'), ['kalanVade', 'tazminatOran']), [30, 1.0]);

// Kenar durumlar
// Kalan vade tam 36 ay → %1; 37 ay → %2 (6502 md. 37/2: "otuz altı ayı aşmayan")
$eq('ekp eşik 36', [$ekp(1000000, 2, 60, 24, 0, 'konut')['tazminatOran'], $ekp(1000000, 2, 60, 23, 0, 'konut')['tazminatOran']], [1.0, 2.0]);
// Değişken faiz veya sözleşmede yoksa tazminat yok; konutta KKDF/BSMV yok
$eq('ekp değişken faiz', $ekp(1000000, 2, 60, 24, 0, 'konut', true, 'degisken')['tazminat'], 0.0);
$eq('ekp sözleşmede yok', $ekp(1000000, 2, 60, 24, 0, 'konut', true, 'sabit', false)['tazminat'], 0.0);
$eq('ekp konutta vergi yok', $sec($ekp(1000000, 2, 60, 0, 0, 'konut'), ['kkdfOran', 'bsmvOran']), [0.0, 0.0]);
// Faizsiz kredi: taksit = A / n, indirim 0
$eq('ekp faizsiz', $sec($ekp(12000, 0, 12, 3), ['taksit', 'kalanAnapara', 'indirim']), [1000.0, 9000.0, 0.0]);
// Hiç taksit ödenmeden: kalan anapara = kredi tutarı; plan toplamı anaparayı tam kapatır
$r = $ekp(100000, 3, 12, 0, 0, 'tuketici', false);
$eq('ekp ödenen 0', [$r['kalanAnapara'], $r['kapama']], [100000.0, 100000.0]);
$near('ekp plan toplamı', $r['kalanTaksitToplam'], 12 * $r['taksit'], 0.1);

// Hatalar
$eq('ekp ödenen = vade', $err(fn () => $ekp(1000, 1, 12, 12)), Ekp::ODENEN_HATA);
$eq('ekp faiz üst sınır', $err(fn () => $ekp(1000, 25, 12, 0)), Ekp::FAIZ_HATA);
$eq('ekp vade 0', $err(fn () => $ekp(1000, 1, 0, 0)), Ekp::VADE_HATA);

// Form (JS kapalı yol)
$ef = static fn (array $q): array => Ekp::form($q, 15.0, 15.0);
$eq('ekp form boş', [$ef([])['girdi'], $ef([])['sonuc'], $ef([])['in']['vergi']], [false, null, '1']);
$eq('ekp form biçim', $ef(['tutar' => '1x', 'faiz' => '2', 'vade' => '12'])['hata'], Ekp::BICIM_HATA);
$eq('ekp form vade', $ef(['tutar' => '1000', 'faiz' => '2', 'vade' => '12,5'])['hata'], Ekp::VADE_HATA);
$eq('ekp form faiz boş', $ef(['tutar' => '1000', 'vade' => '12'])['hata'], Ekp::FAIZ_HATA);
$r = $ef(['tutar' => '200.000', 'faiz' => '3,5', 'vade' => '36', 'odenen' => '12', 'tur' => 'tuketici', 'vergi' => '1']);
$eq('ekp form sonuç', [$r['hata'], $r['sonuc']['kapama'] ?? null], [null, 164380.36]);
// Form gönderildiğinde işaretsiz kutu: vergi yok
$eq('ekp form vergi kapalı', $ef(['tutar' => '100000', 'faiz' => '3', 'vade' => '12'])['sonuc']['bsmvOran'] ?? null, 0.0);
// Tazminat matrahı = erken ödenen tutar (kalan anapara + işleyen faiz; 6502 md. 37/2)
$r = $ekp(2000000, 2.5, 120, 24, 15, 'konut');
$eq('ekp tazminat matrahı işleyen faiz dahil', [$r['isleyenFaiz'], $r['tazminat']], [23898.68, round((1911894.49 + 23898.68) * 0.02, 2)]);

// Tazminat tavanı (TCMB 2020/7 md. 10/4): tazminat yapılacak faiz indirimini aşamaz — içerikteki örnek
$r = $ekp(1000000, 0.5, 60, 59, 0, 'konut');
$eq('ekp tavan bağlar', $sec($r, ['kalanAnapara', 'tazminatOran', 'tazminatHam', 'faizIndirimi', 'tazminat', 'tazminatTavan', 'kapama', 'kalanTaksitToplam', 'indirim']),
    [19236.71, 1.0, 192.37, 96.18, 96.18, true, 19332.89, 19332.89, 0.0]);
// Faizsiz sabit konut kredisi: faiz indirimi 0 → tazminat 0
$eq('ekp tavan faizsiz', $sec($ekp(120000, 0, 12, 6, 0, 'konut'), ['tazminatHam', 'tazminat', 'tazminatTavan']), [600.0, 0.0, true]);
// Tavan bağlamayan vaka değişmez (içerikteki %2 örneği)
$eq('ekp tavan bağlamaz', $sec($ekp(2000000, 2.5, 120, 24, 0, 'konut'), ['tazminat', 'tazminatTavan']), [38237.89, false]);
