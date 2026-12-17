<?php
declare(strict_types=1);

/**
 * Paylaşım görselleri (Open Graph, 1200×630 PNG) üretir: assets/img/og/<route-anahtarı>.png
 * Yalnız yerelde çalıştırılır (GD + bir TrueType yazı tipi gerekir); çıktı PNG'ler depoya eklenir, sunucuda üretim yapılmaz.
 *   php -c dev/php-dev.ini dev/og-gorselleri.php            -> eksik olanları üretir
 *   php -c dev/php-dev.ini dev/og-gorselleri.php --hepsi    -> hepsini yeniden üretir
 *   ... --ad="Site Adı"                                     -> görsellerdeki site adını zorla (varsayılan: ayarlardaki site_name)
 * Kategori ve araç görsellerinde sağda kategori çizimi (dev/og/cizim/<kategori-slug>.png, şeffaf PNG) yer alır.
 * Yönetimden bir sayfaya özel görsel (SEO → og_image_key) seçilirse o kullanılır; varsayılan görsel Görseller → og-default.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Settings;
use App\Core\Tools;

// Marka yazı tipi Onest (OFL 1.1): dev/fonts/onest/ — woff2'den üretilmiş sabit ağırlıklı TTF'ler (KAYNAK.txt).
$fontDir = __DIR__ . '/fonts/onest';
foreach (['Onest-Bold.ttf', 'Onest-SemiBold.ttf', 'Onest-Regular.ttf'] as $f) {
    if (!is_file("$fontDir/$f")) {
        fwrite(STDERR, "Yazı tipi bulunamadı: $fontDir/$f\n");
        exit(1);
    }
}
$bold = "$fontDir/Onest-Bold.ttf";
$semi = "$fontDir/Onest-SemiBold.ttf";
$reg = "$fontDir/Onest-Regular.ttf";

$hex = static function ($im, string $h): int {
    $h = ltrim($h, '#');
    return imagecolorallocate($im, hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)));
};
/** Metni verilen genişliğe sözcük sözcük sarar. @return string[] */
$wrap = static function (string $text, string $font, float $size, int $width): array {
    $lines = [];
    $line = '';
    foreach (preg_split('/\s+/u', trim($text)) ?: [] as $w) {
        $try = $line === '' ? $w : $line . ' ' . $w;
        $b = imagettfbbox($size, 0, $font, $try);
        if ($line !== '' && ($b[2] - $b[0]) > $width) {
            $lines[] = $line;
            $line = $w;
        } else {
            $line = $try;
        }
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines;
};

// Site adı: --ad="..." > ayarlardaki site_name > 'Site Adı'. Eski ad (geliştirme veritabanında kalmış olabilir) kullanılmaz.
$adArg = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--ad=') && trim(substr($a, 5)) !== '') {
        $adArg = trim(substr($a, 5));
    }
}
$dbSite = trim((string) Settings::get('site_name', ''));
$site = $adArg ?? (($dbSite !== '' && !preg_match('/muhasebe\s+ara/iu', $dbSite)) ? $dbSite : 'Site Adı');
// Tasarım yönü B "Gece Mavisi ve Kum": sabit marka paleti.
$pal = [
    'bg' => '#F5F0E6', 'sand' => '#EEE5D5', 'primary' => '#1F3B61', 'ink' => '#1C2333', 'muted' => '#545C6B',
    'accent' => '#B0442A', 'coral' => '#E2704F',
];

/**
 * Logo işareti: assets/img/brand/logo.svg'deki işaretin şeffaf PNG'si (dev/og/marka.png, 44 birimlik kare).
 * GD SVG okuyamadığı için işaret önceden raster hâle getirildi; büyük çizilmiş olduğundan küçültmede keskin kalır.
 */
$mark = static function ($im, int $x, int $y, int $size): void {
    $m = imagecreatefrompng(__DIR__ . '/og/marka.png');
    imagealphablending($im, true);
    imagecopyresampled($im, $m, $x, $y, 0, 0, $size, $size, imagesx($m), imagesy($m));
    imagedestroy($m);
};

$draw = static function (string $file, string $ust, string $baslik, string $alt, ?string $cizim = null) use ($bold, $semi, $reg, $hex, $wrap, $site, $pal, $mark): void {
    $W = 1200;
    $H = 630;
    $im = imagecreatetruecolor($W, $H);
    imagefilledrectangle($im, 0, 0, $W, $H, $hex($im, $pal['bg']));
    // Kategori çizimi varsa sağ sütunda durur ve metin sütunu daralır; yoksa sağda kesilmiş, çok açık kum tonunda ev silueti
    // (markanın ev biçimi; metnin arkasında kalabilir, kontrastı düşük).
    $metinSag = 96;
    if ($cizim !== null && is_file($cizim) && ($ci = imagecreatefrompng($cizim))) {
        imagealphablending($im, true);
        $cw = imagesx($ci);
        $ch = imagesy($ci);
        $k = min(360 / $cw, 360 / $ch);
        $dw = (int) round($cw * $k);
        $dh = (int) round($ch * $k);
        imagecopyresampled($im, $ci, 1150 - $dw, (int) round(($H - $dh) / 2), 0, 0, $dw, $dh, $cw, $ch);
        imagedestroy($ci);
        $metinSag = 420;
    } else {
        imagefilledpolygon($im, [1010, 150, 1290, 360, 1290, $H, 730, $H, 730, 360], $hex($im, $pal['sand']));
    }
    imagefilledrectangle($im, 0, 0, 24, $H, $hex($im, $pal['primary']));          // sol şerit (lacivert)
    imagefilledrectangle($im, 24, $H - 8, $W, $H, $hex($im, $pal['coral']));      // alt ince çizgi (mercan)
    $ink = $hex($im, $pal['ink']);
    $muted = $hex($im, $pal['muted']);
    $x = 96;
    // Üst etiket (kategori / bölüm) — mercan, yarı kalın
    imagettftext($im, 24, 0, $x, 120, $hex($im, $pal['accent']), $semi, mb_strtoupper(strtr($ust, ['i' => 'İ', 'ı' => 'I']), 'UTF-8'));
    // Başlık + açıklama yerleşimi: metin bloğunun alt sınırı işaretin üstünde kalmalı (çakışma yok).
    // Sıra: başlık en çok 3 satır; açıklama 2 satır sığmazsa 1 satıra iner (…), o da sığmazsa başlık küçülür.
    $markSize = 52;
    $markTop = $H - 112;              // işaretin üst noktası (aşağıda çizilir)
    $limit = $markTop - 22;           // metin bloğunun en alt pikseli için sınır (≥ 12 px boşluk + pay)
    $descent = static fn (string $font, float $sz, string $t): int => (int) max(0, imagettfbbox($sz, 0, $font, $t)[1]);
    // GD yazı boyutunu punto olarak alır ve 96 dpi'de çizer: 1 pt = 96/72 px. Satır adımları piksel cinsinden hesaplanır;
    // punto değeriyle hesaplanırsa adım glif yüksekliğinden kısa kalır ve Ü/Ö/İ noktaları üst satırın alt uzantılarına değer.
    $px = static fn (float $pt): float => $pt * 96 / 72;
    $altAdim = (int) round($px(26) * 1.2);   // açıklama satır adımı (26 pt ≈ 34,7 px)
    $altSatirlar = $alt !== '' ? $wrap($alt, $reg, 26, $W - $x - $metinSag - 24) : [];
    $plan = null;
    for ($size = 62.0; $size >= 32 && $plan === null; $size -= 4) {
        $lines = $wrap($baslik, $bold, $size, $W - $x - $metinSag);
        if (count($lines) > 3) {
            continue;
        }
        $adim = $px($size) * 1.2;                            // başlık satır adımı
        $yEnd = 228 + (count($lines) - 1) * $adim;          // son başlık satırının tabanı
        $titleBottom = (int) $yEnd + $descent($bold, $size, end($lines));
        foreach ([2, 1, 0] as $n) {
            $d = array_slice($altSatirlar, 0, $n);
            if ($n > 0 && $n < count($altSatirlar)) {     // kesildiyse son satırı … ile bitir
                $son = $d[$n - 1] . '…';
                while (mb_strlen($son) > 2 && (imagettfbbox(26, 0, $reg, $son)[2] - imagettfbbox(26, 0, $reg, $son)[0]) > $W - $x - $metinSag - 24) {
                    $son = rtrim(mb_substr($son, 0, -2)) . '…';
                }
                $d[$n - 1] = $son;
            }
            $bottom = $titleBottom;
            $yy = $yEnd + $px($size) * 0.3 + 24 + $px(26);  // başlığın alt uzantısı + boşluk + açıklamanın üst payı
            foreach ($d as $l) {
                $bottom = (int) $yy + $descent($reg, 26, $l);
                $yy += $altAdim;
            }
            if ($bottom <= $limit && ($n > 0 || $altSatirlar === [] || $size <= 36)) {
                $plan = [$size, $lines, $d, $bottom, $adim, $yEnd];
                break;
            }
        }
    }
    if ($plan === null) {
        $lines = array_slice($wrap($baslik, $bold, 32, $W - $x - $metinSag), 0, 3);
        $plan = [32.0, $lines, [], 0, $px(32) * 1.2, 228 + (count($lines) - 1) * $px(32) * 1.2];
    }
    [$size, $lines, $descLines, $bottom, $adim, $yEnd] = $plan;
    $GLOBALS['ogAltSinir'][basename($file)] = $markTop - $bottom; // doğrulama: metin ile işaret arası boşluk
    $y = 228;
    foreach ($lines as $l) {
        imagettftext($im, $size, 0, $x, (int) $y, $ink, $bold, $l);
        $y += $adim;
    }
    $y = $yEnd + $px($size) * 0.3 + 24 + $px(26);
    foreach ($descLines as $l) {
        imagettftext($im, 26, 0, $x, (int) $y, $muted, $reg, $l);
        $y += $altAdim;
    }
    // Logo: işaret ve kelime markası ("Vergi" mürekkep, "Evi" mercan — logo.svg ile aynı)
    $mark($im, $x, $markTop, $markSize);
    $tx = $x + (int) round($markSize * 40 / 44) + 12;
    $base = $markTop + (int) round($markSize * 33 / 44);
    if ($site === 'Site Adı' && preg_match('/^(\S+)\s+(\S+)$/u', $site, $mm)) {
        imagettftext($im, 32, 0, $tx, $base, $ink, $bold, $mm[1]);
        imagettftext($im, 32, 0, $tx + imagettfbbox(32, 0, $bold, $mm[1] . ' ')[2], $base, $hex($im, $pal['accent']), $bold, $mm[2]);
    } else {
        imagettftext($im, 32, 0, $tx, $base, $ink, $bold, $site);
    }
    @mkdir(dirname($file), 0775, true);
    imagetruecolortopalette($im, true, 128); // düz renkli tasarım: palet PNG çok daha küçük
    imagepng($im, $file, 9);
    imagedestroy($im);
};

$out = ROOT_PATH . '/assets/img/og';
$all = in_array('--hepsi', $argv, true);
$items = [
    // route anahtarı => [üst etiket, başlık, alt metin]
    'og-default' => ['Ücretsiz hesaplama araçları', $site, 'Vergi, bordro, SGK ve e-Arşiv için güncel oranlarla hesaplama araçları'],
    // Ana sayfa görseli H1 ile aynı başlığı taşır (panelden H1 değişirse görsel yeniden üretilmeli)
    'home' => ['Ücretsiz hesaplama araçları', Settings::get('home_h1', 'KDV, kıdem tazminatı ve maaş hesaplama, formülü ve dayanağıyla'), 'Tevkifat, stopaj, gecikme zammı, harç ve e-Arşiv fatura'],
    'hub' => ['Tüm araçlar', 'Muhasebe ve vergi hesaplama araçları', 'Kategorilere göre tüm araçlar'],
    'section:oranlar' => ['Oranlar', 'Güncel oranlar ve tutarlar', 'Asgari ücret, gelir vergisi dilimleri, SGK tavanı, kıdem tavanı'],
    'section:rehber' => ['Rehberler', 'e-Fatura, e-Arşiv ve mevzuat rehberleri', ''],
    'page:kurum-numaralari' => ['Kurum numaraları', 'Resmî kurum numaraları', 'Vergi daireleri, SGK merkezleri ve diğer kurumların servis ve dahili numaraları'],
    'takvim' => ['Beyanname takvimi', 'Vergi beyanname ve ödeme takvimi', 'KDV, muhtasar, geçici vergi, SGK ve e-Defter son günleri; takviminize ekleyin'],
];
foreach (Tools::categories() as $c) {
    $items['category:' . $c['slug']] = ['Kategori', $c['name'], (string) $c['short_desc'], (string) $c['slug']];
}
foreach (Tools::active() as $t) {
    $items['tool:' . $t['slug']] = [(string) ($t['category_name'] ?? 'Araç'), $t['name'], (string) $t['short_desc'], (string) ($t['category_slug'] ?? '')];
}
foreach (Database::instance()->fetchAll("SELECT slug, title, section FROM pages WHERE is_active = 1 AND section <> ''") as $p) {
    $items['page:' . $p['slug']] = [$p['section'] === 'oranlar' ? 'Oranlar' : 'Rehber', $p['title'], ''];
}
$n = 0;
foreach ($items as $key => $it) {
    [$ust, $baslik, $alt] = $it;
    $kat = $it[3] ?? '';
    $file = $out . '/' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($key)) . '.png';
    // Fotoğraftan kırpılmış .jpg paylaşım görseli olan sayfaya yazılı kart üretilmez (Seo önce .jpg'yi kullanır).
    if (is_file(substr($file, 0, -4) . '.jpg') || (!$all && is_file($file))) {
        continue;
    }
    $draw($file, $ust, $baslik, mb_strlen($alt) > 140 ? mb_substr($alt, 0, 137) . '…' : $alt, $kat !== '' ? __DIR__ . '/og/cizim/' . $kat . '.png' : null);
    $n++;
}
echo "$n görsel üretildi → assets/img/og/\n";
if (!empty($GLOBALS['ogAltSinir'])) {
    asort($GLOBALS['ogAltSinir']);
    $enDar = array_slice($GLOBALS['ogAltSinir'], 0, 5, true);
    echo 'Metin–işaret en dar boşluklar (px): ' . implode(', ', array_map(static fn ($k, $v) => "$k=$v", array_keys($enDar), $enDar)) . "\n";
    if (min($GLOBALS['ogAltSinir']) < 12) {
        fwrite(STDERR, "UYARI: metin işarete 12 px'ten yakın!\n");
        exit(1);
    }
}
