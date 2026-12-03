<?php
declare(strict_types=1);

/** Proforma fatura testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err). */

use App\Tools\Proforma\Calculator as Pf;

$pfOran = [0, 1, 10, 20];
// İçerikteki örnek: 3 kalem, iki KDV oranı
$pfS = Pf::oku([
    ['m' => '4', 'f' => '3.750,00', 'i' => '10', 'k' => '20'],
    ['m' => '1', 'f' => '2000', 'i' => '', 'k' => '20'],
    ['m' => '', 'f' => '', 'i' => '', 'k' => '20'],          // boş satır atlanır
    ['m' => '12', 'f' => '87,45', 'i' => '5', 'k' => '10'],
], $pfOran);
$eq('pf satır no', array_column($pfS, 'no'), [1, 2, 4]);
$near('pf 3. satır', [$pfS[2]['tutar'], $pfS[2]['iskonto'], $pfS[2]['net'], $pfS[2]['kdv']], [1049.40, 52.47, 996.93, 99.69]);
$pfT = Pf::toplam($pfS);
$near('pf toplamlar', [$pfT['araToplam'], $pfT['iskonto'], $pfT['matrah'], $pfT['kdv'], $pfT['genelToplam']], [18049.40, 1552.47, 16496.93, 3199.69, 19696.62]);
$near('pf kdv dökümü', $pfT['kdvDokum'], [10 => ['matrah' => 996.93, 'kdv' => 99.69], 20 => ['matrah' => 15500.0, 'kdv' => 3100.0]]);
$eq('pf yazıyla', Pf::yaziyla($pfT['genelToplam']), 'Yalnız on dokuz bin altı yüz doksan altı Türk lirası altmış iki kuruş');
// Meta içeriği örnekteki tutarları içeriyor
$pfMeta = require dirname(__DIR__, 2) . '/app/tools/proforma/meta.php';
$eq('pf içerik örneği', str_contains($pfMeta['content'], '19.696,62') && str_contains($pfMeta['content'], 'altmış iki kuruş'), true);

// Kenar: %0 KDV, %100 iskonto, kuruş yuvarlaması (0,335 × 3 = 1,005 → 1,01)
$pfS = Pf::oku([['m' => '3', 'f' => '0,335', 'i' => '100', 'k' => '0'], ['m' => '1,5', 'f' => '10', 'i' => '', 'k' => '1']], $pfOran);
$pfT = Pf::toplam($pfS);
$near('pf kenar', [$pfS[0]['tutar'], $pfS[0]['net'], $pfS[1]['kdv'], $pfT['genelToplam']], [1.01, 0.0, 0.15, 15.15]);
$eq('pf kenar döküm sırası', array_keys($pfT['kdvDokum']), [0, 1]);
// Kenar: döviz yazıyla ve yalnız kuruş
$eq('pf usd', Pf::yaziyla(100.05, 'USD'), 'Yalnız yüz Amerikan doları beş sent');
$eq('pf yalnız kuruş', Pf::yaziyla(0.5), 'Yalnız elli kuruş');
$eq('pf euro bin', Pf::yaziyla(1000, 'EUR'), 'Yalnız bin avro');

// Hatalar
$eq('pf hata boş', $err(fn () => Pf::oku([['m' => '', 'f' => '', 'i' => '', 'k' => '20']], $pfOran)), 'En az bir kalem için miktar ve birim fiyat girin.');
$eq('pf hata miktar', $err(fn () => Pf::oku([['m' => '1', 'f' => '5', 'k' => '20'], ['m' => '0', 'f' => '5', 'k' => '20']], $pfOran)), '2. kalem: miktarı girin (0\'dan büyük bir sayı, ör. 2 ya da 1,5).');
$eq('pf hata iskonto', $err(fn () => Pf::oku([['m' => '1', 'f' => '5', 'i' => '120', 'k' => '20']], $pfOran)), '1. kalem: iskonto oranı 0 ile 100 arasında olmalıdır.');
$eq('pf hata kdv', $err(fn () => Pf::oku([['m' => '1', 'f' => '5', 'i' => '', 'k' => '18']], $pfOran)), '1. kalem: KDV oranını listeden seçin.');
$eq('pf hata satır sayısı', $err(fn () => Pf::oku(array_fill(0, 51, ['m' => '1', 'f' => '1', 'k' => '20']), $pfOran)), 'En fazla 50 kalem girilebilir.');
$eq('pf hata negatif fiyat', $err(fn () => Pf::oku([['m' => '1', 'f' => '-5', 'i' => '', 'k' => '20']], $pfOran)), '1. kalem: birim fiyat negatif olamaz; indirim için iskonto oranını kullanın.');
