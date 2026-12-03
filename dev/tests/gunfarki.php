<?php
declare(strict_types=1);

/**
 * Tarih ve Gün Farkı (app/tools/gunfarki): içerik örnekleri, kenar durumlar, hatalar.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Gunfarki\Calculator as Gf;

$gfF = static fn (array $r): array => [$r['gun'], $r['hafta'], $r['haftaGun'], $r['ayToplam'], $r['ayGun'], $r['yil'], $r['ay']];
// İçerik örneği: 15.03.2026 – 23.11.2026 → 253 gün, 36 hafta 1 gün, 8 ay 8 gün; dahil 254, 36 h 2 g, 8 ay 9 gün
$r = Gf::fark('2026-03-15', '2026-11-23', false);
$eq('gunfarki örnek', $gfF($r), [253, 36, 1, 8, 8, 0, 8]);
$eq('gunfarki haftanın günü', [$r['basGun'], $r['bitGun']], ['Pazar', 'Pazartesi']);
$eq('gunfarki örnek dahil', $gfF(Gf::fark('2026-03-15', '2026-11-23', true)), [254, 36, 2, 8, 9, 0, 8]);
$eq('gunfarki 15 Ocak–20 Mart', $gfF(Gf::fark('2026-01-15', '2026-03-20', false)), [64, 9, 1, 2, 5, 0, 2]);
// Tam yıl (dahil) ve ters sıralı tarihler
$eq('gunfarki tam yıl', $gfF(Gf::fark('2026-01-01', '2026-12-31', true)), [365, 52, 1, 12, 0, 1, 0]);
$r = Gf::fark('2026-11-23', '2026-03-15', false);
$eq('gunfarki ters', [$r['ters'], $r['gun'], $r['bas']], [true, 253, '2026-03-15']);
// Ekle/çıkar: +90 gün → 21.02.2027 Pazar; −90 gün → 25.08.2026; 31.01 + 1 ay → 28.02 (kırpıldı)
$r = Gf::ekle('2026-11-23', 1, 90, 'gun');
$eq('gunfarki +90 gün', [$r['sonuc'], $r['sonucGun'], $r['fark']], ['2027-02-21', 'Pazar', 90]);
$eq('gunfarki −90 gün', Gf::ekle('2026-11-23', -1, 90, 'gun')['sonuc'], '2026-08-25');
$r = Gf::ekle('2026-01-31', 1, 1, 'ay');
$eq('gunfarki ay sonu kırpma', [$r['sonuc'], $r['kirpildi'], $r['fark']], ['2026-02-28', true, 28]);
// Kenar: artık yıl 29 Şubat + 1 yıl; 31.01 → 01.03 farkı 1 ay 1 gün; aynı gün 0 / dahil 1
$eq('gunfarki 29 şubat + 1 yıl', Gf::ekle('2024-02-29', 1, 1, 'yil')['sonuc'], '2025-02-28');
$eq('gunfarki 31.01–01.03', $gfF(Gf::fark('2026-01-31', '2026-03-01', false)), [29, 4, 1, 1, 1, 0, 1]);
$eq('gunfarki aynı gün', [Gf::fark('2026-05-05', '2026-05-05', false)['gun'], Gf::fark('2026-05-05', '2026-05-05', true)['gun']], [0, 1]);
$eq('gunfarki hafta ekle', Gf::ekle('2026-12-28', 1, 2, 'hafta')['sonuc'], '2027-01-11');
// Takvim dönüşümü gidiş-dönüş
$gfOk = true;
for ($z = Gf::gunNo('1900-01-01'); $z <= Gf::gunNo('2200-12-31'); $z += 97) {
    if (Gf::gunNo(Gf::iso($z)) !== $z) {
        $gfOk = false;
    }
}
$eq('gunfarki takvim gidiş-dönüş', $gfOk, true);

// Hatalar
$gfE = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $x) { return $x->getMessage(); } };
$eq('gunfarki geçersiz tarih', $gfE(fn () => Gf::fark('2026-02-30', '2026-03-01', false)), 'Başlangıç tarihini seçin (1900–2200 arası).');
$eq('gunfarki aralık dışı sonuç', $gfE(fn () => Gf::ekle('2200-06-01', 1, 1, 'yil')), 'Sonuç tarihi 1900–2200 aralığının dışında kalıyor; miktarı küçültün.');
$eq('gunfarki miktar sınırı', $gfE(fn () => Gf::ekle('2026-01-01', 1, 301, 'yil')), 'Miktarı 0 ile 300 yıl arasında tam sayı olarak girin.');
// Form çözümleme
$q = Gf::sorgu(['mod' => 'fark', 'bas' => '2026-03-15', 'bit' => '2026-11-23', 'dahil' => '1']);
$eq('gunfarki sorgu', $q['sonuc']['gun'], 254);
$eq('gunfarki sorgu miktar hatası', Gf::sorgu(['mod' => 'ekle', 'tarih' => '2026-01-01', 'miktar' => '1,5', 'birim' => 'gun'])['hataAlan'], ['miktar']);
$eq('gunfarki parametresiz açılış', [Gf::sorgu([])['hata'], Gf::sorgu([])['dolu']], [null, false]);
