<?php
declare(strict_types=1);

/**
 * Tekil URL yönlendirmesi (App::canonicalPath): %XX dizilerinin hex rakamları küçültülmemeli, aksi halde sunucu/CDN
 * normalizasyonu (%c3 ↔ %C3) ile sonsuz 301 döngüsü oluşur. Ayrılmamış ASCII karakterlerin ve eğik çizginin kodlaması çözülür
 * (hız sınırını farklı yazımla atlatmaya karşı). Sonuç kendi üzerine uygulandığında değişmemeli (idempotent).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\App;

$cases = [
    '/araclar/%C3%A7ok'        => '/araclar/%C3%A7ok',
    '/araclar/%c3%a7ok'        => '/araclar/%c3%a7ok',
    // Kodlanmış eğik çizgi: Request onu ayırıcı okur, tekil biçimde de ayırıcıdır
    '/araclar/a%2fb'           => '/araclar/a/b',
    '/araclar/A%2Fb'           => '/araclar/a/b',
    '/araclar%2F%2Fkdv'        => '/araclar/kdv',
    // Ayrılmamış ASCII karakterlerin kodlaması çözülür (RFC 3986, yüzde kodlaması normalleştirmesi); büyük harf küçülür
    '/%61raclar/kdv'           => '/araclar/kdv',
    '/%41RACLAR/%4B%44%56'     => '/araclar/kdv',
    '/a%2Db%5Fc%7E%2E%30'      => '/a-b_c~.0',
    '/%69ndex.php/araclar'     => '/araclar',
    '/%C3%A7%61'               => '/%C3%A7a',
    // Ayrılmış ya da ASCII dışı kodlama çözülmez (çift kodlama tek adımda açılmaz)
    '/a%2541'                  => '/a%2541',
    '/a%3Fb%20c%25'            => '/a%3Fb%20c%25',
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
