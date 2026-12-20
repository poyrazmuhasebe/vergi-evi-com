<?php
declare(strict_types=1);

/**
 * Sayfa fotoğraflarını (başlık bandı, iki içerik figürü, kapanış; App\Core\PageImages) kaynak görsellerden WebP olarak üretir ve
 * media kayıt listesini (database/content/sayfa-gorselleri.php) yeniden yazar.
 *   php -c dev/php-dev-linux.ini dev/sayfa-gorselleri.php [kaynak klasörü] [--yalniz=<tur>-<slug>]
 * Kaynak (varsayılan: deponun yanındaki vergievi-tanitim/sayfa-gorselleri klasörü; büyük olduğu için depoda değil):
 *   <tur>-<slug>/{baslik,icerik-1,icerik-2,kapanis}.png   (tur: tool | rehber | oran | genel; .jpg/.webp da olur)
 * Çıktı: assets/img/sayfa/<tur>-<slug>-<yer>-<genişlik>.webp. Eksik kaynak atlanır. Tekrar çalıştırılabilir: aynı kaynaktan aynı dosya çıkar,
 * kayıt listesi her seferinde assets/img/sayfa'daki tüm takımlardan baştan yazılır (önceki sayfalar listeden düşmez).
 * Kırpma ortadan: başlık 3:1, içerik 2:1, kapanış 3:1. Her dosya bayt tavanına kadar kalite düşürülerek kodlanır:
 * başlık 1600 px 60 KB / 800 px 30 KB; figür 960 px 40 KB / 480 px 20 KB (sayfa başına toplam ≈200 KB).
 * Yeni kayıtlar mevcut kurulumlara bir migration'ın App\Core\PageImages::seed() çağrısıyla gider (yalnız eksik kayıt eklenir).
 */

use App\Core\Database;
use App\Core\PageImages;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$yalniz = '';
foreach ($args as $i => $a) {
    if (str_starts_with($a, '--yalniz=')) {
        $yalniz = substr($a, 9);
        unset($args[$i]);
    }
}
$kaynak = rtrim((string) (array_values($args)[0] ?? dirname(__DIR__, 2) . '/vergievi-tanitim/sayfa-gorselleri'), '/');
if (!function_exists('imagewebp')) {
    fwrite(STDERR, "GD WebP desteği yok.\n");
    exit(1);
}
$hedef = ROOT_PATH . '/assets/img/sayfa';
if (!is_dir($hedef) && !mkdir($hedef, 0775, true)) {
    fwrite(STDERR, "Hedef klasör oluşturulamadı: $hedef\n");
    exit(1);
}

/** yer => [en/boy oranı, [genişlik => tavan KB]] (büyükten küçüğe) */
$yerler = [
    'baslik' => [3.0, [1600 => 60, 800 => 30]],
    'icerik-1' => [2.0, [960 => 40, 480 => 20]],
    'icerik-2' => [2.0, [960 => 40, 480 => 20]],
    'kapanis' => [3.0, [960 => 40, 480 => 20]],
];
$turler = ['tool', 'rehber', 'oran', 'genel'];

$yukle = static function (string $yol): \GdImage|false {
    return match (strtolower(pathinfo($yol, PATHINFO_EXTENSION))) {
        'png' => imagecreatefrompng($yol),
        'jpg', 'jpeg' => imagecreatefromjpeg($yol),
        'webp' => imagecreatefromwebp($yol),
        default => false,
    };
};

$hata = 0;
$uretilen = 0;
foreach (is_dir($kaynak) ? (glob($kaynak . '/*', GLOB_ONLYDIR) ?: []) : [] as $klasor) {
    $ad = basename($klasor);
    if (!preg_match('~^(' . implode('|', $turler) . ')-([a-z0-9-]+)$~', $ad) || ($yalniz !== '' && $yalniz !== $ad)) {
        continue;
    }
    foreach ($yerler as $yer => [$oran, $boylar]) {
        $dosya = null;
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $uz) {
            if (is_file("$klasor/$yer.$uz")) {
                $dosya = "$klasor/$yer.$uz";
                break;
            }
        }
        if ($dosya === null) {
            continue;
        }
        $im = $yukle($dosya);
        if (!$im) {
            fwrite(STDERR, "Okunamadı: $dosya\n");
            $hata++;
            continue;
        }
        $sw = imagesx($im);
        $sh = imagesy($im);
        // Ortadan kırp: kaynak hedef orandan genişse yanlardan, darsa üstten/alttan
        if ($sw / $sh > $oran) {
            $ch = $sh;
            $cw = (int) round($sh * $oran);
        } else {
            $cw = $sw;
            $ch = (int) round($sw / $oran);
        }
        $cx = intdiv($sw - $cw, 2);
        $cy = intdiv($sh - $ch, 2);
        foreach ($boylar as $enGenis => $tavanKb) {
            // Kaynaktan geniş üretilmez: büyütme bayt ekler, ayrıntı eklemez (dosya adı yine hedef genişliği taşır)
            $w = min($enGenis, $cw);
            $h = (int) round($w / $oran);
            $out = imagecreatetruecolor($w, $h);
            imagecopyresampled($out, $im, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
            $tavan = $tavanKb * 1024;
            $veri = '';
            for ($q = 82; $q >= 40; $q -= 2) {
                ob_start();
                imagewebp($out, null, $q);
                $veri = (string) ob_get_clean();
                if (strlen($veri) <= $tavan) {
                    break;
                }
            }
            $cikti = "$ad-$yer-$enGenis.webp";
            if (strlen($veri) > $tavan) {
                fwrite(STDERR, "Tavan aşıldı: $cikti " . strlen($veri) . " bayt\n");
                $hata++;
                continue;
            }
            file_put_contents("$hedef/$cikti", $veri);
            $uretilen++;
            printf("%-60s %4d×%-4d q%-2d %5.1f KB\n", $cikti, $w, $h, $q, strlen($veri) / 1024);
        }
    }
}

// Kayıt listesi: assets/img/sayfa'daki her tam takım (yerin tüm boyları var) bir media kaydı
$adlar = [];
try {
    $db = Database::instance();
    foreach ($db->fetchAll('SELECT slug, name FROM tools') as $r) {
        $adlar['tool-' . $r['slug']] = (string) $r['name'];
    }
    foreach ($db->fetchAll('SELECT slug, section, title FROM pages') as $r) {
        $adlar[PageImages::typeOfSection((string) $r['section']) . '-' . $r['slug']] = (string) $r['title'];
    }
    // Liste sayfalarının bantları (tür genel, slug liste adı)
    foreach ($db->fetchAll('SELECT slug, name FROM tool_categories') as $r) {
        $adlar['genel-kategori-' . $r['slug']] = $r['name'] . ' kategorisi';
    }
    $adlar += ['genel-araclar' => 'Tüm araçlar listesi', 'genel-beyanname-takvimi' => 'Beyanname takvimi', 'genel-haberler' => 'Haberler listesi',
        'genel-kurum-numaralari' => 'Kurum numaraları dizini', 'genel-oranlar' => 'Oranlar dizini', 'genel-rehber' => 'Rehberler dizini'];
} catch (\Throwable) {
    // Veritabanı yoksa başlıkta slug kalır
}
$turAdi = ['tool' => 'Araç', 'rehber' => 'Rehber', 'oran' => 'Oran', 'genel' => 'Sayfa'];
$yerAdi = [
    'baslik' => ['başlık bandı', 'Araçta başlığın sağında arkada (sola doğru zemine erir), telefonda ince şerit; okuma sayfasında başlık altında. 3:1, önerilen 1600×533 WEBP, 60 KB altı. Sol taraf sade olmalı.'],
    'icerik-1' => ['içerik figürü 1', 'Metnin ilk üçte birinde, bir ara başlığın önünde. 2:1, önerilen 960×480 WEBP, 40 KB altı. Yazı, logo ve belge içermemeli.'],
    'icerik-2' => ['içerik figürü 2', 'Metnin son üçte birinde, bir ara başlığın önünde (içerik kısaysa gösterilmez). 2:1, önerilen 960×480 WEBP, 40 KB altı.'],
    'kapanis' => ['kapanış', 'İçeriğin sonunda, ilgili araçlar ve kaynaklardan önce. 3:1, önerilen 960×320 WEBP, 40 KB altı.'],
];
$kayitlar = [];
$sira = 0;
$dosyalar = glob($hedef . '/*.webp') ?: [];
sort($dosyalar);
foreach ($dosyalar as $f) {
    if (!preg_match('~/((' . implode('|', $turler) . ')-([a-z0-9-]+?))-(baslik|icerik-1|icerik-2|kapanis)-(\d+)\.webp$~', $f, $m)) {
        continue;
    }
    [, $sayfa, $tur, $slug, $yer, $w] = $m;
    $boylar = array_keys($yerler[$yer][1]);
    if ((int) $w !== $boylar[0]) {
        continue;
    }
    foreach ($boylar as $b) {
        if (!is_file("$hedef/$sayfa-$yer-$b.webp")) {
            continue 2;
        }
    }
    [$gw, $gh] = getimagesize($f) ?: [0, 0];
    $kayitlar[] = [PageImages::key($tur, $slug, $yer), mb_substr($turAdi[$tur] . ': ' . ($adlar[$sayfa] ?? $slug) . ' — ' . $yerAdi[$yer][0], 0, 160),
        'sayfa', 'assets/img/sayfa/' . basename($f), '', $gw, $gh, $yerAdi[$yer][1], 100 + $sira++];
}
$php = "<?php\ndeclare(strict_types=1);\n\n// dev/sayfa-gorselleri.php ile üretilir; elle değiştirilmez. Sayfa fotoğraflarının media kayıtları\n"
    . "// (App\\Core\\PageImages::seed): [mkey, başlık, grup, varsayılan yol, alt, genişlik, yükseklik, kullanım notu, sıra].\nreturn [\n";
foreach ($kayitlar as $k) {
    $php .= '    [' . implode(', ', array_map(static fn ($v): string => var_export($v, true), $k)) . "],\n";
}
$php .= "];\n";
file_put_contents(ROOT_PATH . '/database/content/sayfa-gorselleri.php', $php);
printf("%d dosya üretildi, %d media kaydı listede (database/content/sayfa-gorselleri.php)%s\n", $uretilen, count($kayitlar), $hata ? ", $hata hata" : '');
exit($hata ? 1 : 0);
