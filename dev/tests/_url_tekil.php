<?php
declare(strict_types=1);

/**
 * Tekil URL yönlendirmesi (App::canonicalPath): %XX dizilerinin hex rakamları küçültülmemeli, aksi halde sunucu/CDN
 * normalizasyonu (%c3 ↔ %C3) ile sonsuz 301 döngüsü oluşur. Sonuç kendi üzerine uygulandığında değişmemeli (idempotent).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\App;

$cases = [
    '/araclar/%C3%A7ok'        => '/araclar/%C3%A7ok',
    '/araclar/%c3%a7ok'        => '/araclar/%c3%a7ok',
    '/araclar/a%2fb'           => '/araclar/a%2fb',
    '/araclar/A%2Fb'           => '/araclar/a%2Fb',
    '/Araclar/KDV-Hesaplama/'  => '/araclar/kdv-hesaplama',
    '/ARACLAR/%C3%87OK'        => '/araclar/%C3%87ok',
    '//araclar//kdv'           => '/araclar/kdv',
    '/index.php/araclar'       => '/araclar',
    '/index.php'               => '/',
    '/'                        => '/',
    '/%'                       => '/%',
    '/a%ZZB'                   => '/a%zzb',
];
foreach ($cases as $in => $want) {
    $got = App::canonicalPath($in);
    $eq('url tekil: ' . $in, $got, $want);
    $eq('url tekil idempotent: ' . $in, App::canonicalPath($got), $got);
    // CDN/sunucu normalizasyonu %xx → %XX yapsa da yeniden yönlendirme gerekmemeli (döngü yok)
    $norm = (string) preg_replace_callback('/%[0-9a-f]{2}/i', static fn ($m) => strtoupper($m[0]), $got);
    $eq('url tekil normalize sonrası sabit: ' . $in, App::canonicalPath($norm), $norm);
}
