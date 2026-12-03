<?php
declare(strict_types=1);

/** Serbest meslek makbuzu testleri (dev/test-araclar.php yükler: $eq, $err). */

use App\Tools\Smm\Calculator as Smm;

$pick = static fn (array $r): array => [$r['brut'], $r['stopaj'], $r['net'], $r['kdv'], $r['tahsil']];

// İçerikteki örnekler
$eq('smm brütten', $pick(Smm::hesapla('brut', 10000, 20, 20)), [10000.0, 2000.0, 8000.0, 2000.0, 10000.0]);
$eq('smm netten', $pick(Smm::hesapla('net', 15000, 20, 20)), [18750.0, 3750.0, 15000.0, 3750.0, 18750.0]);
$eq('smm stopajsız', $pick(Smm::hesapla('brut', 10000, 0, 20)), [10000.0, 0.0, 10000.0, 2000.0, 12000.0]);
$eq('smm tahsilden', $pick(Smm::hesapla('tahsil', 10000, 20, 20)), [10000.0, 2000.0, 8000.0, 2000.0, 10000.0]);
// Tahsilden, KDV %10: brüt = 9.000 / 0,90 = 10.000
$eq('smm tahsil kdv10', $pick(Smm::hesapla('tahsil', 9000, 20, 10)), [10000.0, 2000.0, 8000.0, 1000.0, 9000.0]);
// Kuruş yuvarlama: net 1.000,01 → brüt 1.250,0125 → 1.250,01; stopaj 250,00; net 1.000,01
$eq('smm kuruş', $pick(Smm::hesapla('net', 1000.01, 20, 20)), [1250.01, 250.0, 1000.01, 250.0, 1250.01]);
// Yarım kuruş: brüt 0,03 × %20 = 0,006 → 0,01
$eq('smm yarım kuruş', $pick(Smm::hesapla('brut', 0.03, 20, 20)), [0.03, 0.01, 0.02, 0.01, 0.03]);
// KDV %0
$eq('smm kdv0', $pick(Smm::hesapla('net', 8000, 20, 0)), [10000.0, 2000.0, 8000.0, 0.0, 8000.0]);
// Hatalar
$eq('smm sıfır tutar', $err(fn () => Smm::hesapla('brut', 0, 20, 20)), 'Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
$eq('smm stopaj 100', $err(fn () => Smm::hesapla('net', 100, 100, 20)), 'Stopaj oranı 0 ile 99 arasında olmalıdır.');
$eq('smm yön', $err(fn () => Smm::hesapla('x', 100, 20, 20)), 'Hesap yönü brüt, net veya tahsil edilecek tutar olmalıdır.');

// Düzeltme turu 1: JS kapalıyken (Calculator::form) hata metinleri JS ile aynı; geçersiz girdi varsayılana dönmez.
$sf = static fn (array $q): array => Smm::form($q, 20.0, 20);
$eq('smm form negatif tutar', $sf(['tutar' => '-5'])['hata'], 'Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
$eq('smm form sıfır tutar', $sf(['tutar' => '0'])['hata'], 'Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
$eq('smm form 1 trilyon üstü', $sf(['tutar' => '2.000.000.000.000'])['hata'], 'Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
$eq('smm form biçim', $sf(['tutar' => '12a'])['hata'], Smm::BICIM_HATA);
$eq('smm form oran biçim', $sf(['tutar' => '100', 'oran' => 'x'])['hata'], Smm::BICIM_HATA);
$eq('smm form oran 100', $sf(['tutar' => '100', 'oran' => '100'])['hata'], 'Stopaj oranı 0 ile 99 arasında olmalıdır.');
$eq('smm form kdv geçersiz', $sf(['tutar' => '100', 'kdv' => '18'])['hata'], 'KDV oranı %20, %10, %1 veya %0 olmalıdır.');
$eq('smm form yön geçersiz', $sf(['tutar' => '100', 'yon' => 'x'])['hata'], 'Hesap yönü brüt, net veya tahsil edilecek tutar olmalıdır.');
$r = $sf(['tutar' => '15.000', 'yon' => 'net', 'kdv' => '20']);
$eq('smm form netten', [$r['hata'], $r['sonuc']['brut'] ?? null], [null, 18750.0]);
$r = $sf(['tutar' => '10.000', 'stopajsiz' => '1', 'oran' => 'x']);
$eq('smm form stopajsız oran yok sayılır', [$r['hata'], $r['sonuc']['tahsil'] ?? null], [null, 12000.0]);
$eq('smm form boş', $sf([]), ['in' => ['yon' => 'brut', 'tutar' => '', 'kdv' => 20, 'stopajsiz' => false, 'oran' => '20'], 'sonuc' => null, 'hata' => null]);
$smmView = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/smm/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/smm.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('smm js hata temizler', str_contains($smmView, 'temizle(false)') && !str_contains($smmView, "if (t === null) return;"), true);
