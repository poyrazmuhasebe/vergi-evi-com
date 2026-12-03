<?php
declare(strict_types=1);

/** İcra masrafı (app/tools/icramasrafi): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/icra-masrafi-hesaplama.md §4), hatalar. */

use App\Tools\Icramasrafi\Calculator as Im;

$imP = Im::parametreler(static fn (string $k, string $d): string => $d);
$imB = ['takip_turu' => 'ilamsiz', 'tutar' => 100000.0, 'borclu' => 1.0, 'vekaletname' => 1.0, 'tebligat' => 265.0, 'avans' => 0.0, 'asama' => 'haciz_oncesi', 'tahsil' => 100000.0];
$imH = static fn (array $g, float $vu = 0.0): array => Im::hesapla($g + $imB, $imP, $vu);

$r = $imH([]);
$near('icramasrafi Ö1 açılış', [$r['basvurma'], $r['pesin'], $r['vekalet_suret'], $r['vekalet_pulu_toplam'], $r['tebligat_toplam'], $r['acilis_toplam']], [732, 500, 104, 164, 265, 1765]);
$near('icramasrafi Ö2 e-tebligat', $imH(['borclu' => 3.0, 'tebligat' => 20.0])['acilis_toplam'], 1560);
$near('icramasrafi Ö3 ilamlı', $imH(['takip_turu' => 'ilamli'])['acilis_toplam'], 1265);
$near('icramasrafi Ö4 haciz öncesi', [$r['tahsil_harci'], $r['odenecek_tahsil'], $r['cezaevi'], $r['alacakliya_kalan']], [4550, 4050, 2000, 98000]);
$near('icramasrafi Ö5 haciz sonrası', $imH(['asama' => 'haciz_sonrasi'])['odenecek_tahsil'], 8600);
$near('icramasrafi Ö6 satış', $imH(['asama' => 'satis'])['odenecek_tahsil'], 10880);
$r = $imH(['takip_turu' => 'mts', 'tutar' => 5000.0, 'tahsil' => 5000.0]);
$near('icramasrafi Ö9 MTS alt sınır', [$r['mts_harci'], $r['basvurma'], $r['pesin'], $r['tahsil_harci']], [732, 0, 0, 0]);
$near('icramasrafi Ö9 MTS %2', $imH(['takip_turu' => 'mts', 'tutar' => 60000.0, 'tahsil' => 60000.0])['mts_harci'], 1200);
$r = $imH(['takip_turu' => 'mts', 'tutar' => 60000.0, 'tahsil' => 60000.0, 'asama' => 'haciz_sonrasi']);
$near('icramasrafi MTS mahsup', [$r['tahsil_harci'], $r['mahsup'], $r['odenecek_tahsil']], [5460, 468, 4992]);
$near('icramasrafi vekalet + borçluya', $imH([], 16000.0)['borcluya_yuklenen'], 1765 + 4050 + 16000);
$near('icramasrafi mahsup tahsil harcını aşarsa 0', $imH(['tahsil' => 5000.0])['odenecek_tahsil'], 0);
// Ortak motor: vekalet aracı (AAÜT md. 11)
$eq('icramasrafi vekalet motoru', [Im::vekaletUcreti(100000.0, 1.0, false, '2026-12-02')[0], Im::vekaletUcreti(100000.0, 0.0, false, '2026-12-02')[0],
    Im::vekaletUcreti(50000.0, 1.0, true, '2026-12-02')[0], Im::vekaletUcreti(50000.0, 1.0, false, '2026-10-01')[0]], [16000.0, 0.0, 9375.0, 9000.0]);
// Hatalar
$eq('icramasrafi tür', $err(fn () => $imH(['takip_turu' => 'x'])), 'Takip türünü seçin.');
$eq('icramasrafi tutar', $err(fn () => $imH(['tutar' => null])), "Takip tutarını girin (0'dan büyük, ör. 100.000,00).");
$eq('icramasrafi borçlu', $err(fn () => $imH(['borclu' => 1.5])), 'Borçlu sayısı 1 ile 100 arasında tam sayı olmalı.');
$eq('icramasrafi tahsil', $err(fn () => $imH(['tahsil' => 0.0])), "Tahsil edilen tutarı girin (0'dan büyük).");
// Form yolu
$q = Im::sorgu(['takip_turu' => 'ilamsiz', 'tutar' => '100.000', 'asama' => 'haciz_oncesi'], $imP, '2026-12-02');
$near('icramasrafi sorgu', [$q['sonuc']['acilis_toplam'], $q['sonuc']['vekalet']], [1765, 16000]);
$eq('icramasrafi sorgu hata alanı', Im::sorgu(['takip_turu' => 'ilamsiz', 'asama' => 'satis', 'tutar' => '100', 'avans' => 'x'], $imP, '2026-12-02')['hataAlan'], ['avans']);
$eq('icramasrafi boş açılış', Im::sorgu([], $imP, '2026-12-02')['dolu'], false);
// Denetim A (m1): eksik seçim JS ile aynı hata
$eq('icramasrafi sorgu tür eksik', Im::sorgu(['tutar' => '100.000', 'asama' => 'haciz_oncesi'], $imP, '2026-12-02')['hata'], 'Takip türünü seçin.');
$eq('icramasrafi sorgu aşama eksik', Im::sorgu(['tutar' => '100.000', 'takip_turu' => 'ilamsiz'], $imP, '2026-12-02')['hataAlan'], ['asama']);
