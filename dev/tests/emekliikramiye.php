<?php
declare(strict_types=1);

/** Memur emekli ikramiyesi testleri — dev/test-araclar.php yükler ($eq, $near, $err, $d). Örnekler: docs/arastirma/yeni-araclar/emekli-ikramiyesi-hesaplama.md §4. */

use App\Tools\Emekliikramiye\Calculator as Ei;

$ei = static fn (string $t, float $dr, float $k, float $ek, float $y, float $a = 0, float $o = 0, ?float $kd = null): array
    => Ei::hesapla(['tarih' => $t, 'derece' => $dr, 'kademe' => $k, 'ek' => $ek, 'yil' => $y, 'ay' => $a, 'onceki' => $o, 'kidem' => $kd]);

// Örnek A (resmî, ÇSGB kıdem tavanı belgesi): en yüksek devlet memuru, 30 yıl
$r = $ei('2026-07-01', 1, 4, 8000, 30);
$eq('emekliikramiye A Temmuz', [$r['donemBaslangic'], $r['ek70Orani'], $r['yillik'], $r['ikramiye']], ['2026-07-01', 215.0, 73729.87, 2211896.1]);
$near('emekliikramiye A unsurlar', [$r['unsurGosterge'], $r['unsurEk'], $r['unsurKidem'], $r['unsurTaban'], $r['unsurEk70']], [2363.268, 12604.096, 787.756, 25794.915, 32179.8326], 1e-6);
$eq('emekliikramiye A Ocak = kidem_tavani_1', [$ei('2026-01-01', 1, 4, 8000, 30)['yillik'], $ei('2026-06-30', 1, 4, 8000, 30)['ikramiye']], [64948.77, 1948463.1]);
// Örnek B, C, D (kendi hesap)
$eq('emekliikramiye B öğretmen', [$ei('2026-12-31', 1, 4, 3600, 30)['yillik'], $ei('2026-12-31', 1, 4, 3600, 30)['ikramiye']], [56320.46, 1689613.8]);
$r = $ei('2026-03-01', 3, 5, 0, 22);
$eq('emekliikramiye C', [$r['gosterge'], $r['kidemGosterge'], $r['yillik'], $r['ikramiye']], [1210.0, 440.0, 32264.41, 709817.02]);
$r = $ei('2026-08-01', 1, 1, 2200, 24, 8);
$eq('emekliikramiye D küsurat + 7417 eşiği', [$r['ek70Orani'], $r['yilSayisi'], $r['yillik'], $r['ikramiye']], [55.0, 24.0, 40329.01, 967896.24]);
// 30 yıl sınırı yok (AYM 2014/195), kıdem göstergesi 25 yılda durur, ayrı kıdem yılı
$eq('emekliikramiye 35 yıl', $ei('2026-08-01', 1, 4, 3600, 35)['ikramiye'], 1971216.1);
$eq('emekliikramiye kıdem yılı ayrı', $ei('2026-08-01', 1, 4, 3600, 30, 0, 0, 10)['kidemGosterge'], 200.0);
$eq('emekliikramiye önceki ikramiye', $ei('2026-08-01', 1, 4, 3600, 30, 0, 10)['ikramiye'], 1126409.2);
// Ek md. 70/b eşikleri
$o = static fn (float $ek): float => $ei('2026-08-01', 1, 4, $ek, 10)['ek70Orani'];
$eq('emekliikramiye eşikler', [$o(0), $o(2799), $o(2800), $o(3600), $o(5400), $o(7000), $o(7800), $o(8400), $o(9000)], [55.0, 55.0, 85.0, 145.0, 165.0, 195.0, 215.0, 255.0, 255.0]);
// Hatalar
$eq('emekliikramiye E 1 yıldan az', $err(static fn () => $ei('2026-08-01', 1, 4, 0, 0, 11)), 'Emekli ikramiyesi her tam fiili hizmet yılı için ödenir; 1 yıldan az hizmet için ikramiye hesaplanmaz.');
$eq('emekliikramiye 2027', $err(static fn () => $ei('2027-01-01', 1, 4, 0, 25)), 'Bu tarih için memur maaş katsayıları henüz yayımlanmadı; kayıtlı son katsayı dönemi sona eriyor.');
$eq('emekliikramiye 2025', $err(static fn () => $ei('2025-12-31', 1, 4, 0, 25)), 'Emeklilik tarihi kayıtlı ilk katsayı döneminden önce; bu tarih için katsayı kaydı yok.');
$eq('emekliikramiye kademe yok', $err(static fn () => $ei('2026-08-01', 1, 5, 0, 25)), 'Seçilen derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).');
$eq('emekliikramiye önceki > yıl', $err(static fn () => $ei('2026-08-01', 1, 4, 0, 5, 0, 6)), 'Daha önce ikramiye alınan yıl 0 ile hizmet yılı arasında tam sayı olmalıdır.');
$eq('emekliikramiye ek gösterge', $err(static fn () => $ei('2026-08-01', 1, 4, -1, 5)), 'Ek göstergeyi 0 ile 10.000 arasında girin (ek göstergesiz kadroda 0).');
// Sorgu (form): boş, biçim hatası, hata alanı
$q = Ei::sorgu(['yil' => '30', 'derece' => '1', 'kademe' => '4', 'ek' => '8.000', 'tarih' => '2026-07-01'], '2026-12-02');
$eq('emekliikramiye sorgu', [$q['dolu'], $q['hata'], $q['sonuc']['ikramiye'] ?? null], [true, null, 2211896.1]);
$eq('emekliikramiye sorgu boş', Ei::sorgu([], '2026-12-02')['dolu'], false);
$q = Ei::sorgu(['yil' => 'abc', 'tarih' => '2026-07-01'], '2026-12-02');
$eq('emekliikramiye sorgu biçim', [$q['hata'], $q['hataAlan']], ['Sayıları yalnızca rakamla girin (ondalık için virgül).', ['yil']]);
$eq('emekliikramiye sorgu alan', Ei::sorgu(['yil' => '0', 'ay' => '5', 'derece' => '1', 'kademe' => '4', 'tarih' => '2026-07-01'], '2026-12-02')['hataAlan'], ['yil']);
// Denetim m1: JS kapalıyken boş tarih/derece/kademe varsayılana dönmez
$eq('emekliikramiye boş tarih', Ei::sorgu(['yil' => '30', 'derece' => '1', 'kademe' => '4', 'tarih' => ''], '2026-12-02')['hataAlan'], ['tarih']);
$eq('emekliikramiye boş derece', Ei::sorgu(['yil' => '30', 'kademe' => '4', 'tarih' => '2026-07-01'], '2026-12-02')['hata'], 'Dereceyi seçin (1–15).');
$eq('emekliikramiye boş kademe', Ei::sorgu(['yil' => '30', 'derece' => '1', 'tarih' => '2026-07-01'], '2026-12-02')['hataAlan'], ['kademe']);
$eq('emekliikramiye boş form varsayılanı', array_intersect_key(Ei::sorgu([], '2026-12-02')['in'], ['tarih' => 1, 'derece' => 1, 'kademe' => 1]), ['tarih' => '2026-12-02', 'derece' => '1', 'kademe' => '4']);
