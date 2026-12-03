<?php
declare(strict_types=1);

/** Peşin gider dağıtımı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err, $d). */

use App\Tools\Pesingider\Calculator as Pg;

// İçerikteki örnek 1: 1 yıllık sigorta poliçesi, ay ortası başlangıç, gün esası
$s = Pg::hesapla(12000.0, '2026-03-15', '2027-03-14', '2026-12-31', 'gun', 'gider');
$eq('peşin gider poliçe gün sayıları', array_column($s['rows'], 'gun'), [17, 30, 31, 30, 31, 31, 30, 31, 30, 31, 31, 28, 14]);
$near('peşin gider poliçe paylar', array_column($s['rows'], 'pay'), [558.90, 986.30, 1019.18, 986.30, 1019.18, 1019.18, 986.30, 1019.18, 986.30, 1019.18, 1019.18, 920.55, 460.27]);
$near('peşin gider poliçe dönem', [$s['toplamGun'], $s['onceki'], $s['cari'], $s['kisa'], $s['uzun']], [365, 0, 9600, 2400, 0]);
$near('peşin gider poliçe toplam = tutar', round(array_sum(array_column($s['rows'], 'pay')), 2), 12000);
$eq('peşin gider poliçe sınıf', [$s['rows'][9]['sinif'], $s['rows'][10]['sinif'], $s['cariBas']], ['cari', 'kisa', '01.01.2026']);
$eq('peşin gider poliçe açılış', $s['kayit'][0], ['tarih' => '15.03.2026', 'aciklama' => 'Peşin ödeme',
    'borc' => [['180 Gelecek Aylara Ait Giderler', 12000.0]], 'alacak' => [['102 Bankalar', 12000.0]]]);
$eq('peşin gider poliçe ay sonu', $s['kayit'][1], ['tarih' => '31.03.2026', 'aciklama' => 'Ay sonu: Mart 2026 payı (sonraki aylarda tablodaki pay)',
    'borc' => [['770 Genel Yönetim Giderleri', 558.9]], 'alacak' => [['180 Gelecek Aylara Ait Giderler', 558.9]]]);
$eq('peşin gider poliçe aktarım yok', [count($s['kayit']), $s['virmanlar']], [2, []]);
// Aynı poliçe ay esası: tam ay 1.000, kuruş farkı son aya
$a = Pg::hesapla(12000.0, '2026-03-15', '2027-03-14', '2026-12-31', 'ay', 'gider');
$near('peşin gider poliçe ay esası', [$a['rows'][0]['pay'], $a['rows'][1]['pay'], $a['rows'][12]['pay'], $a['cari'], $a['kisa']], [548.39, 1000, 451.61, 9548.39, 2451.61]);

// Örnek 2: 2 yıllık kira peşin ödeme, 280 ayrımı ve dönem sonu aktarımları
$k = Pg::hesapla(240000.0, '2026-07-01', '2028-06-30', '2026-12-31', 'ay', 'gider');
$near('peşin gider kira dağılım', [$k['aySayisi'], $k['cari'], $k['kisa'], $k['uzun'], $k['acilisKisa'], $k['acilisUzun']], [24, 60000, 120000, 60000, 120000, 120000]);
$eq('peşin gider kira açılış borç', $k['kayit'][0]['borc'], [['180 Gelecek Aylara Ait Giderler', 120000.0], ['280 Gelecek Yıllara Ait Giderler', 120000.0]]);
$eq('peşin gider kira aktarımlar', $k['virmanlar'], [['tarih' => '31.12.2026', 'tutar' => 60000.0], ['tarih' => '31.12.2027', 'tutar' => 60000.0]]);
$eq('peşin gider kira aktarım kaydı', [$k['kayit'][2]['borc'], $k['kayit'][2]['alacak']], [[['180 Gelecek Aylara Ait Giderler', 60000.0]], [['280 Gelecek Yıllara Ait Giderler', 60000.0]]]);
// Aynı kira 31.12.2027 bilançosunda: 2026 önceki dönem, 2027 cari, 2028 180
$k2 = Pg::hesapla(240000.0, '2026-07-01', '2028-06-30', '2027-12-31', 'ay', 'gider');
$near('peşin gider kira 2027', [$k2['onceki'], $k2['cari'], $k2['kisa'], $k2['uzun']], [60000, 120000, 60000, 0]);

// Artık yıl, gün esası: 2028 366 gün, Şubat 29 gün; bilanço başlangıçtan önce (Aralık'ta peşin ödeme)
$l = Pg::hesapla(36600.0, '2028-01-01', '2028-12-31', '2027-12-31', 'gun', 'gider');
$near('peşin gider artık yıl', [$l['toplamGun'], $l['rows'][0]['pay'], $l['rows'][1]['gun'], $l['rows'][1]['pay'], $l['kisa'], $l['cari']], [366, 3100, 29, 2900, 36600, 0]);
$eq('peşin gider artık yıl ödeme varsayımı', [$l['once'], $l['kayit'][0]['tarih'], $l['kayit'][0]['aciklama']], [true, '31.12.2027', 'Peşin ödeme (bilanço gününe kadar)']);
// 29 Şubat başlangıç (ay esası, Şubat 2028 1/29 ay): açılışta 12 ay sınırı 28.02.2029 → 12,0345 ÷ 24,0345 ağırlık 180'de
$l2 = Pg::hesapla(24000.0, '2028-02-29', '2030-02-28', '2028-12-31', 'ay', 'gider');
$near('peşin gider 29 Şubat başlangıç', [$l2['acilisKisa'], $l2['acilisUzun'], $l2['cari'] + $l2['kisa'] + $l2['uzun']], [12017.27, 11982.73, 24000]);

// 12 ay sınırı ayın içine düşer (15.03 başlangıç, 24 ay): Mart 2027 payı gün oranında bölünür — 14 gün 180, 17 gün 280.
// Ay esası: 17/31 + 11 + 14/31 = 12 ağırlık → açılışta tam 120.000 TL 180'de (eskiden Mart 2027 bütünüyle 280'e yazılıyordu).
$m = Pg::hesapla(240000.0, '2026-03-15', '2028-03-14', '2026-12-31', 'ay', 'gider');
$near('peşin gider sınır ayı bölünür (ay)', [$m['acilisKisa'], $m['acilisUzun']], [120000, 120000]);
$near('peşin gider sınır ayı mutabakat (ay)', [$m['acilisKisa'] + array_sum(array_column($m['virmanlar'], 'tutar')), $m['acilisUzun'] - $m['virmanlar'][0]['tutar'], $m['cari'] + $m['kisa'] + $m['uzun']], [240000, $m['uzun'], 240000]);
// Gün esası: 731 gün; 15.03.2026–14.03.2027 = 365 gün → 240.000 × 365 / 731 = 119.835,85
$m = Pg::hesapla(240000.0, '2026-03-15', '2028-03-14', '2026-12-31', 'gun', 'gider');
$mart27 = $m['rows'][12];
$eq('peşin gider sınır ayı satırı', [$mart27['ay'], $mart27['gun']], ['Mart 2027', 31]);
$near('peşin gider sınır ayı bölünür (gün)', [$m['acilisKisa'], $m['acilisUzun'], $m['virmanlar'][0]['tutar'], $m['virmanlar'][1]['tutar'], $m['uzun']], [119835.85, 120164.15, 95868.68, 24295.47, 24295.47]);
$near('peşin gider sınır ayı mutabakat (gün)', [$m['acilisKisa'] + $m['acilisUzun'], $m['acilisKisa'] + array_sum(array_column($m['virmanlar'], 'tutar'))], [240000, 240000]);
// Düzensiz süre ve tutar: 280 bakiyesi = açılış 280 − bilanço gününe kadarki aktarımlar; tüm aktarımlar toplamı = açılış 280
$m = Pg::hesapla(100000.0, '2026-08-20', '2029-05-10', '2026-12-31', 'gun', 'gider');
$near('peşin gider düzensiz mutabakat', [round($m['acilisUzun'] - $m['virmanlar'][0]['tutar'], 2), round(array_sum(array_column($m['virmanlar'], 'tutar')), 2), $m['acilisKisa'] + $m['acilisUzun']], [$m['uzun'], $m['acilisUzun'], 100000]);

// Gelir tarafı: 2 yıllık kira peşin tahsilat, 380/480
$g = Pg::hesapla(120000.0, '2026-10-01', '2028-09-30', '2026-12-31', 'ay', 'gelir');
$near('peşin gelir dağılım', [$g['cari'], $g['kisa'], $g['uzun'], $g['acilisKisa'], $g['acilisUzun']], [15000, 60000, 45000, 60000, 60000]);
$eq('peşin gelir açılış', [$g['kayit'][0]['aciklama'], $g['kayit'][0]['borc'], $g['kayit'][0]['alacak']],
    ['Peşin tahsilat', [['102 Bankalar', 120000.0]], [['380 Gelecek Aylara Ait Gelirler', 60000.0], ['480 Gelecek Yıllara Ait Gelirler', 60000.0]]]);
$eq('peşin gelir ay sonu', [$g['kayit'][1]['borc'], $g['kayit'][1]['alacak']], [[['380 Gelecek Aylara Ait Gelirler', 5000.0]], [['649 Diğer Olağan Gelir ve Kârlar', 5000.0]]]);
$eq('peşin gelir aktarım', [$g['virmanlar'], $g['kayit'][2]['borc'][0][0], $g['kayit'][2]['alacak'][0][0]],
    [[['tarih' => '31.12.2026', 'tutar' => 15000.0], ['tarih' => '31.12.2027', 'tutar' => 45000.0]], '480 Gelecek Yıllara Ait Gelirler', '380 Gelecek Aylara Ait Gelirler']);

// Kenar: kuruş farkı son aya
$eq('peşin gider kuruş', array_column(Pg::hesapla(100.0, '2026-01-01', '2026-03-31', '2026-12-31', 'ay')['rows'], 'pay'), [33.33, 33.33, 33.34]);
// Kenar: tek gün, özel hesap dönemi (30.06 bilanço)
$t = Pg::hesapla(500.0, '2026-06-30', '2026-06-30', '2026-06-30', 'gun');
$near('peşin gider tek gün', [$t['aySayisi'], $t['cari'], $t['kisa']], [1, 500, 0]);
$eq('peşin gider özel dönem başı', $t['cariBas'], '01.07.2025');

// sorgu (form girdileri) ve hatalar
$q = Pg::sorgu(['tutar' => '12.000,00', 'bas' => '2026-03-15', 'bit' => '2027-03-14', 'bilanco' => '2026-12-31', 'esas' => 'gun', 'tur' => 'gider'], '2026-12-31');
$near('peşin gider sorgu', $q['sonuc']['cari'], 9600);
$eq('peşin gider sorgu boş', [Pg::sorgu([], '2026-12-31')['sonuc'], Pg::sorgu([], '2026-12-31')['in']['bilanco']], [null, '2026-12-31']);
$eq('peşin gider hata biçim', Pg::sorgu(['tutar' => '12a', 'bas' => '2026-01-01', 'bit' => '2026-12-31'], '2026-12-31')['hata'], Pg::H_BICIM);
$eq('peşin gider hata alan', Pg::sorgu(['tutar' => '1000', 'bas' => '2026-05-01', 'bit' => '2026-04-01'], '2026-12-31')['hataAlan'], ['bas', 'bit']);
$eq('peşin gider hata ay sonu', $err(fn () => Pg::hesapla(1000.0, '2026-01-01', '2026-12-31', '2026-12-30')), 'Bilanço günü bir ayın son günü olmalıdır (ör. 31.12.2026).');
$eq('peşin gider hata süre', $err(fn () => Pg::hesapla(1000.0, '2026-01-01', '2036-01-01', '2026-12-31')), 'Hizmet süresi en çok 120 ay olabilir.');
$eq('peşin gider hata tutar', $err(fn () => Pg::hesapla(0.0, '2026-01-01', '2026-12-31', '2026-12-31')), 'Toplam tutarı girin (0\'dan büyük).');
