<?php
declare(strict_types=1);

/**
 * Ana sayfa fotoğraflarını (hero, "Yaklaşan son günler" şeridi, kategori kartları) kaynak PNG'lerden WebP olarak üretir.
 * Kaynak dosyalar büyük olduğu için depoda değil; klasör yolu argümanla verilir:
 *   php -c dev/php-dev-linux.ini dev/anasayfa-gorselleri.php /yol/kaynak-klasoru
 * Çıktı assets/img/anasayfa/. Her dosya bir bayt tavanına kadar kalite düşürülerek kodlanır (önce yüksek kalite denenir);
 * tavan sayfanın hızını korumak için: hero geniş 150 KB, dar 70 KB, takvim 40 KB, kategori 25 KB, araç karosu 45 KB (880 px) / 20 KB (440 px).
 * Yalnız PHP GD gerekir (WebP desteğiyle); AVIF üretilmez, paylaşımlı sunucudaki GD'de yok.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$kaynak = rtrim((string) ($argv[1] ?? ''), '/');
if ($kaynak === '' || !is_dir($kaynak)) {
    fwrite(STDERR, "Kullanım: php dev/anasayfa-gorselleri.php <kaynak PNG klasörü>\n");
    exit(1);
}
if (!function_exists('imagewebp')) {
    fwrite(STDERR, "GD WebP desteği yok.\n");
    exit(1);
}
$hedef = dirname(__DIR__) . '/assets/img/anasayfa';
if (!is_dir($hedef) && !mkdir($hedef, 0775, true)) {
    fwrite(STDERR, "Hedef klasör oluşturulamadı: $hedef\n");
    exit(1);
}

/**
 * Kırpma kesirlerle verilir (x0, y0, x1, y1 ∈ 0..1) ki kaynak yeniden farklı çözünürlükte üretilse de aynı kadraj çıksın.
 * Genişlik kaynağın kırpılmış genişliğini aşmaz: büyütme bayt ekler ama ayrıntı eklemez.
 */
$isler = [];
foreach (['gunduz' => '0-hero-gunduz.png', 'gece' => '0-hero-gece.png'] as $tema => $dosya) {
    // Geniş: tam kadraj; solda boş duvar metnin arkasına, sağda masa.
    $isler[] = [$dosya, "hero-$tema-genis.webp", [0, 0, 1, 1], 1920, 150];
    // Dar (telefon): neredeyse kare kadraj; üstte duvar (başlığın arkası), altta masa (başlık altında zemine erir). Gece
    // kadrajında masa lambası da kalır.
    $isler[] = [$dosya, "hero-$tema-dar.webp", [0.40, 0, 0.88, 1], 900, 70];
}
// Takvim şeridi 3:1 (kaynak 16:9: tam genişlikte yüksekliğin 16/27'si); takvim yaprağını çeviren el ortada.
foreach ([1120, 560] as $w) {
    $isler[] = ['1-takvim.png', "takvim-$w.webp", [0, 0.214, 1, 0.214 + 16 / 27], $w, 40];
}
// Kategori kartında görsel en çok 112 CSS pikseli genişliğinde: 320 px iki kat, 480 px üç kat yoğunluklu ekrana yeter.
$kategoriler = ['vergi-hesaplamalari' => '2-vergi.png', 'bordro-sgk-tazminat' => '3-bordro.png', 'faiz-ve-gecikme' => '4-faiz.png',
    'harc-ve-yargi-giderleri' => '5-harc.png', 'donem-sonu-ve-degerleme' => '6-donem.png', 'ticari-hesaplamalar' => '7-ticari.png',
    'fatura-ve-belge' => '8-fatura.png', 'dogrulama-araclari' => '9-dogrulama.png'];
foreach ($kategoriler as $slug => $dosya) {
    foreach ([480, 320] as $w) {
        $isler[] = [$dosya, "kategori-$slug-$w.webp", [0, 0, 1, 1], $w, 25];
    }
}
// "Sık kullanılan araçlar" fotoğraf karoları: kaynak 3:2 (araclar/<slug>.png), dosya 16:9 kırpılır (yüksekliğin 0,84375'i, ortadan);
// karo daha basık olduğundan CSS yine ortadan kırpar. 440 px telefonun iki sütunu (2x) ve masaüstünün üç sütunu (karo en çok 429 px), 880 px yoğun ekran.
foreach (['kdv-hesaplama', 'kdv-tevkifat-hesaplama', 'gelir-vergisi-hesaplama', 'serbest-meslek-makbuzu-hesaplama', 'maas-hesaplama',
    'kidem-tazminati-hesaplama', 'sgk-borcu-taksitlendirme-hesaplama', 'gecikme-zammi-hesaplama', 'kira-artis-orani-hesaplama'] as $slug) {
    $isler[] = ["araclar/$slug.png", "arac-$slug-880.webp", [0, 0.078125, 1, 0.921875], 880, 45];
    $isler[] = ["araclar/$slug.png", "arac-$slug-440.webp", [0, 0.078125, 1, 0.921875], 440, 20];
}

$onbellek = [];
$hata = 0;
foreach ($isler as [$dosya, $cikti, $kirp, $enGenis, $tavanKb]) {
    $yol = "$kaynak/$dosya";
    if (!is_file($yol)) {
        fwrite(STDERR, "Kaynak yok: $yol\n");
        $hata++;
        continue;
    }
    $im = $onbellek[$dosya] ??= imagecreatefrompng($yol);
    $sw = imagesx($im);
    $sh = imagesy($im);
    [$x0, $y0, $x1, $y1] = $kirp;
    $cx = (int) round($sw * $x0);
    $cy = (int) round($sh * $y0);
    $cw = (int) round($sw * ($x1 - $x0));
    $ch = (int) round($sh * ($y1 - $y0));
    $w = min($enGenis, $cw);
    $h = (int) round($ch * $w / $cw);
    $out = imagecreatetruecolor($w, $h);
    imagecopyresampled($out, $im, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    $tavan = $tavanKb * 1024;
    $veri = '';
    for ($q = 80; $q >= 50; $q -= 2) {
        ob_start();
        imagewebp($out, null, $q);
        $veri = (string) ob_get_clean();
        if (strlen($veri) <= $tavan) {
            break;
        }
    }
    if (strlen($veri) > $tavan) {
        fwrite(STDERR, "Tavan aşıldı: $cikti " . strlen($veri) . " bayt\n");
        $hata++;
    }
    file_put_contents("$hedef/$cikti", $veri);
    printf("%-44s %4d×%-4d q%-2d %6.1f KB\n", $cikti, $w, $h, $q, strlen($veri) / 1024);
}
exit($hata ? 1 : 0);
