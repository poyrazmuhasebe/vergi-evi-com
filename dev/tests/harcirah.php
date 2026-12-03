<?php
declare(strict_types=1);

/** Harcırah (App\Tools\Harcirah\Harcirah) — dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Harcirah\Harcirah as Hr;

// 2026 (H) cetveli ve dipnotu (7567 s.K.), özel sektör basamakları (1.7–31.12.2026)
$hp = ['gundelik' => ['a1' => 925.0, 'a2' => 900.0, 'b1' => 890.0, 'b2' => 880.0, 'b3' => 870.0, 'b4' => 860.0, 'b5' => 850.0],
    'konaklama' => [[10, 160.0], [90, 50.0], [180, 40.0]],
    'basamaklar' => [[40762.28, 900.0], [40478.69, 890.0], [37957.87, 880.0], [33546.43, 870.0], [27236.51, 860.0], [0.0, 850.0]]];
// İçerikteki örnek: derece 1–4, 5 gün, 4 gece × 1.500, yol 2.400
$h = Hr::kamu('b4', 5, 4, 1500, 2400, $hp);
$near('harcırah örnek', [$h['gundelikTutar'], $h['konaklama'], $h['yol'], $h['toplam']], [4300, 5504, 2400, 12204]);
// İçerikteki 30 günlük örnek: derece 5–15, otel 1.000
$h = Hr::kamu('b5', 30, 30, 1000, 0, $hp);
$near('harcırah 30 gün', [$h['gundelikTutar'], $h['konaklama']], [25500, 18500]);
// Kenar: 90 gün sonrası 2/3 gündelik ve müstehak gündeliğin (566,67) %40'ı = 226,67
$h = Hr::kamu('b5', 100, 100, 1000, 0, $hp);
$near('harcırah 100 gün', [$h['tamGun'], $h['azGun'], $h['gundelikTutar'], $h['konaklama']], [90, 10, 82166.67, 10000 + 80 * 425 + 10 * 226.67]);
// Kenar: konaklama belgesi yoksa (0) ödenmez; özel sektör basamak sınırları
$eq('harcırah otel yok', Hr::kamu('a1', 3, 2, 0, 0, $hp)['konaklama'], 0.0);
$eq('harcırah basamak', [Hr::istisnaGundelik(40762.28, $hp['basamaklar']), Hr::istisnaGundelik(40762.27, $hp['basamaklar']), Hr::istisnaGundelik(27236.50, $hp['basamaklar'])], [900.0, 890.0, 850.0]);
$eq('harcırah basamak orta', [Hr::istisnaGundelik(33000, $hp['basamaklar']), Hr::istisnaGundelik(37500, $hp['basamaklar']), Hr::istisnaGundelik(38000, $hp['basamaklar'])], [860.0, 870.0, 880.0]);
// İçerikteki özel sektör örneği
$o = Hr::ozel(45000, 1200, 5, $hp);
$near('harcırah özel', [$o['istisnaGunluk'], $o['istisna'], $o['vergili']], [900, 4500, 1500]);
// Hatalar
$eq('harcırah 181 gün', $err(fn () => Hr::kamu('b5', 181, 0, 0, 0, $hp)), 'Görev gün sayısı 1 ile 180 arasında tam sayı olmalıdır.');
$eq('harcırah gece fazla', $err(fn () => Hr::kamu('b5', 3, 4, 0, 0, $hp)), 'Konaklama gecesi 0 ile görev gün sayısı arasında olmalıdır.');
$hm = require dirname(__DIR__, 2) . '/app/tools/harcirah/meta.php';
$eq('harcırah meta', [$hm['slug'], $hm['status'], str_contains($hm['content'], '12.204,00'), str_contains($hm['content'], '7567')], ['harcirah-hesaplama', 'live', true, true]);
