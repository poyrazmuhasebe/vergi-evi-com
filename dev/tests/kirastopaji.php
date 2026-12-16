<?php
declare(strict_types=1);

/** Kira stopajı testleri (dev/test-araclar.php yükler: $eq, $err). */

use App\Tools\Kirastopaji\Calculator as Kira;

$pick = static fn (array $r): array => [$r['brut'], $r['stopaj'], $r['net'], $r['yillikBrut'], $r['yillikStopaj'], $r['yillikNet']];

// İçerikteki örnekler
$eq('kira brütten 12 ay', $pick(Kira::hesapla('brut', 25000, 20, 12)), [25000.0, 5000.0, 20000.0, 300000.0, 60000.0, 240000.0]);
$eq('kira netten', $pick(Kira::hesapla('net', 18000, 20, 1)), [22500.0, 4500.0, 18000.0, 22500.0, 4500.0, 18000.0]);
$eq('kira netten 20.000', Kira::hesapla('net', 20000, 20)['brut'], 25000.0);
// Döküm satırları
$r = Kira::hesapla('brut', 10000, 20, 3);
$eq('kira satır sayısı', count($r['rows']), 3);
$eq('kira satır', $r['rows'][2], ['ay' => 3, 'brut' => 10000.0, 'stopaj' => 2000.0, 'net' => 8000.0]);
// Kuruş: net 1.000,01 → brüt 1.250,01, stopaj 250,00, net 1.000,01; 12 ay toplamı kuruş kaybı olmadan
$eq('kira kuruş', $pick(Kira::hesapla('net', 1000.01, 20, 12)), [1250.01, 250.0, 1000.01, 15000.12, 3000.0, 12000.12]);
// Stopaj 0 (oran değiştirilebilir)
$eq('kira oran 0', $pick(Kira::hesapla('net', 5000, 0, 2)), [5000.0, 0.0, 5000.0, 10000.0, 0.0, 10000.0]);
// Hatalar
$eq('kira 13 ay', $err(fn () => Kira::hesapla('brut', 1000, 20, 13)), 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('kira negatif', $err(fn () => Kira::hesapla('brut', -5, 20)), 'Aylık kira tutarını girin (0\'dan büyük olmalı).');
$eq('kira oran', $err(fn () => Kira::hesapla('net', 1000, 100)), 'Stopaj oranı 0 ile 99 arasında olmalıdır.');

// Düzeltme turu 1: JS kapalıyken (Calculator::form) geçersiz ay sayısı 1 veya 12'ye sessizce kırpılmaz.
$kf = static fn (array $q): array => Kira::form($q, 20.0);
$eq('kira form ay 13', $kf(['tutar' => '1000', 'ay' => '13'])['hata'], 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('kira form ay 0', $kf(['tutar' => '1000', 'ay' => '0'])['hata'], 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('kira form ay harf', $kf(['tutar' => '1000', 'ay' => 'abc'])['hata'], 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('kira form ay ondalık', $kf(['tutar' => '1000', 'ay' => '3.5'])['hata'], 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('kira form ay hatası korunur', $kf(['tutar' => '1000', 'ay' => '13'])['in']['ayGirdi'], '13');
// Hata sırası JS ile aynı: tutar aralığı ay hatasından önce
$eq('kira form sıra', $kf(['tutar' => '-5', 'ay' => '13'])['hata'], 'Aylık kira tutarını girin (0\'dan büyük olmalı).');
$eq('kira form yön', $kf(['tutar' => '1000', 'yon' => 'x'])['hata'], 'Hesap yönü brüt veya net kira olmalıdır.');
$eq('kira form biçim', $kf(['tutar' => '1x'])['hata'], Kira::BICIM_HATA);
$r = $kf(['tutar' => '20.000', 'yon' => 'net', 'ay' => '3']);
$eq('kira form netten', [$r['hata'], $r['sonuc']['brut'] ?? null, $r['sonuc']['yillikStopaj'] ?? null], [null, 25000.0, 15000.0]);
$eq('kira form varsayılan ay', $kf(['tutar' => '1000'])['sonuc']['ay'] ?? null, 12);
$kiraMeta = require dirname(__DIR__, 2) . '/app/tools/kirastopaji/meta.php';
$eq('kira dayanak BKK', str_contains(strip_tags($kiraMeta['content']), '2009/14592 sayılı Bakanlar Kurulu Kararı (Resmî Gazete 03.02.2009, sayı 27130; md. 1/5-a)'), true);
$kiraView = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/kirastopaji/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/kirastopaji.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('kira js hata temizler', str_contains($kiraView, 'temizle(false)') && str_contains($kiraView, 'wrap.hidden = true'), true);
