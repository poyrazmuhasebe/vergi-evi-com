<?php
declare(strict_types=1);

/**
 * Gömülebilir araçlar (/gom/{slug}) ve yazdırma iskeleti.
 * - Birim: hariç liste, frame-ancestors ayrıştırma, gömme kodu, embed render (layout, form action, noindex, canonical).
 * - HTTP (yerel sunucu http://localhost:8020 çalışıyorsa): hariç araçlar 404, başlıklar, çerez yok. Sunucu yoksa atlanır.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Embed;
use App\Core\Request;
use App\Core\Settings;
use App\Core\Tools;

// Hariç modüller: e-Arşiv ve kişisel veri araçları asla gömülmez
foreach (Embed::EXCLUDED_MODULES as $gmMod) {
    $gmT = Tools::byModule($gmMod);
    $eq('gömme: hariç ' . $gmMod, $gmT ? Embed::allows($gmT) : false, false);
}
$gmKdv = Tools::bySlug('kdv-hesaplama');
$eq('gömme: kdv gömülebilir', $gmKdv ? Embed::allows($gmKdv) : null, true);
$eq('gömme: pasif araç gömülemez', $gmKdv ? Embed::allows(['is_active' => 0] + $gmKdv) : null, false);
$eq('gömme: modülsüz araç gömülemez', Embed::allows(['module' => '', 'is_active' => 1, 'slug' => 'x']), false);
$gmEmbeddable = array_values(array_filter(Tools::active(), static fn ($t) => Embed::allows($t)));
$eq('gömme: en az 30 araç gömülebilir', count($gmEmbeddable) >= 30, true);

// Gömme kodu
$gmCode = $gmKdv ? Embed::code($gmKdv) : '';
$eq('gömme kodu: iframe nitelikleri', [
    str_contains($gmCode, 'src="' . url('/gom/kdv-hesaplama') . '"'), str_contains($gmCode, 'width="100%"'),
    str_contains($gmCode, 'height="760"'), str_contains($gmCode, 'loading="lazy"'), str_contains($gmCode, 'title="KDV Hesaplama"'),
], [true, true, true, true, true]);

// frame-ancestors: ayar önbelleğine geçici değer enjekte edilir
$gmProp = new ReflectionProperty(Settings::class, 'cache');
$gmKeep = $gmProp->getValue();
$gmSet = static function (string $v) use ($gmProp, $gmKeep): void {
    $gmProp->setValue(null, array_merge(Settings::all(), ['embed_izinli_alanlar' => $v]));
};
$gmSet('');
$eq('frame-ancestors: boş → *', Embed::frameAncestors(), '*');
$gmSet("ornek.com.tr, *.musavir.com\nhttps://site.example:8443/ javascript:alert(1) 'none' kotu\"alan");
$eq('frame-ancestors: liste, geçersizler atlanır', Embed::frameAncestors(), "'self' ornek.com.tr *.musavir.com https://site.example:8443");
$gmProp->setValue(null, $gmKeep);

// Embed render (CLI): layouts/embed, form action /gom, noindex, canonical; site başlığı/içerik/SSS yok
$gmActive = new ReflectionProperty(Embed::class, 'active');
$keepGetG = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$gmRender = static function (string $slug, bool $embed): string {
    $_SERVER['REQUEST_URI'] = ($embed ? '/gom/' : '/araclar/') . $slug;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $c = new App\Controllers\ToolController();
        $embed ? $c->embed(new Request(), $slug) : $c->showBySlug(new Request(), $slug);
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
$gmH = $gmRender('kdv-hesaplama', true);
$eq('embed: düzen ve içerik', [
    str_contains($gmH, 'class="is-embed"'),
    str_contains($gmH, '<meta name="robots" content="noindex,follow">'),
    str_contains($gmH, 'rel="canonical"'), // Noindex gömme sayfası farklı adrese canonical vermez
    str_contains($gmH, 'action="' . e(path('/gom/kdv-hesaplama')) . '" target="_self"'),
    str_contains($gmH, 'action="' . e(path('/araclar/kdv-hesaplama')) . '"'),
    str_contains($gmH, 'class="site-header"'), str_contains($gmH, 'class="site-footer"'),
    str_contains($gmH, 'Sıkça sorulan sorular'), str_contains($gmH, 'İlgili araçlar'), str_contains($gmH, 'cerez-bandi'),
    str_contains($gmH, 'application/ld+json'), str_contains($gmH, 'embed-code'),
    (bool) preg_match('#Kaynak: <a href="' . preg_quote(e(url('/araclar/kdv-hesaplama')), '#') . '" target="_blank" rel="noopener">#', $gmH),
], [true, true, false, true, false, false, false, false, false, false, false, false, true]);
$gmActive->setValue(null, false);

// Normal araç sayfası: gömme bölümü (açık ayar) ve yazdırma başlığı; hariç araçta gömme bölümü yok
$gmN = $gmRender('kdv-hesaplama', false);
$eq('araç sayfası: gömme kodu ve yazdırma başlığı', [
    str_contains($gmN, 'Bu aracı sitenize ekleyin'), str_contains($gmN, 'data-copy-embed'), str_contains($gmN, 'print-head'),
    str_contains($gmN, 'data-print-inputs'), str_contains($gmN, e(url('/araclar/kdv-hesaplama')) . '</p>'), Embed::active(),
], [Embed::enabled(), Embed::enabled(), true, true, true, false]);
// Brütten nete ve netten brüte araçları formun altındaki bilgi kutusuyla birbirine bağlanır; gömmede kutu basılmaz
$gmTy = static function (string $h, string $hedef): array {
    $kutu = preg_match_all('~<p class="alert alert-info ters-yon[^"]*">(.*?)</p>~s', $h, $m) === 1 ? $m[1][0] : '';
    return [$kutu !== '', str_contains($kutu, 'href="' . e(path('/araclar/' . $hedef)) . '"')];
};
$eq('maaş araçları: karşı araca bilgi kutusu', [
    $gmTy($gmRender('maas-hesaplama', false), 'netten-brute-maas-hesaplama'),
    $gmTy($gmRender('netten-brute-maas-hesaplama', false), 'maas-hesaplama'),
], [[true, true], [true, true]]);
$eq('maaş araçları: gömmede bilgi kutusu yok', [
    str_contains($gmRender('maas-hesaplama', true), 'ters-yon'), str_contains($gmRender('netten-brute-maas-hesaplama', true), 'ters-yon'),
], [false, false]);
$gmActive->setValue(null, false);
// Kıdemde brüt ücret yardım satırı önce bordroyu gösterir; yürürlükteki yıl içindeki çıkışta netten brüte tablosunun çıkış ayı satırına bağlanır; gömmede yalnız ilk cümle kalır
$gmKy = static function (string $h): array {
    $yardim = preg_match('~<input type="text" name="brut".*?<small>(.*?)</small>~s', $h, $m) === 1 ? $m[1] : '';
    return [
        str_contains($yardim, 'Çıkış tarihindeki aylık brüt (çıplak) ücret; son bordroda yazar.'),
        str_contains($yardim, 'href="' . e(path('/araclar/netten-brute-maas-hesaplama')) . '"'),
        str_contains($yardim, 'çıkış ayının "Gereken brüt"') && str_contains($yardim, 'çıkış ' . e(App\Core\Tax::get('parametre_yili')) . ' içindeyse'), str_contains($yardim, 'target='),
    ];
};
$eq('kıdem: brüt ücret yardımında netten brüte bağlantısı', $gmKy($gmRender('kidem-tazminati-hesaplama', false)), [true, true, true, false]);
$eq('kıdem: gömmede brüt ücret yardımında bağlantı yok', $gmKy($gmRender('kidem-tazminati-hesaplama', true)), [true, false, false, false]);
$gmActive->setValue(null, false);
$gmV = $gmRender('vkn-dogrulama', false);
$eq('araç sayfası: VKN\'de gömme kodu yok', str_contains($gmV, 'Bu aracı sitenize ekleyin'), false);

// Gömme kodundaki atıf: iframe dışında, bağlantı metni yalnız marka adı, kanonik araç sayfasına; nofollow/gizleme yok
$gmAtif = $gmKdv ? Embed::atif($gmKdv) : '';
$eq('gömme kodu: atıf satırı iframe dışında, marka adı çapası', [
    str_contains($gmCode, '</iframe>' . "\n" . $gmAtif),
    (bool) preg_match('#^<p[^>]*>Hesaplama: <a href="' . preg_quote(e(url('/araclar/kdv-hesaplama')), '#') . '">([^<]*)</a></p>$#', $gmAtif, $gmAm),
    $gmAm[1] ?? null, str_contains($gmAtif, 'display:none'), str_contains($gmAtif, 'nofollow'),
], [true, true, e(Settings::get('site_name', 'Site Adı')), false, false]);

// /gom tanıtım sayfası: dizinlenir, yalnız gömülebilir araçlar, her birinde kod ve önizleme; JSON-LD geçerli
$_SERVER['REQUEST_URI'] = '/gom';
set_error_handler(static fn () => true);
ob_start();
try {
    (new App\Controllers\ToolController())->embedHub(new Request());
} finally {
    $gmHub = (string) ob_get_clean();
    restore_error_handler();
}
preg_match_all('#<details class="embed-code" id="gom-([a-z0-9-]+)">#', $gmHub, $gmHm);
$gmHariç = array_values(array_filter(array_map(static fn ($m) => Tools::byModule($m)['slug'] ?? null, Embed::EXCLUDED_MODULES)));
preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $gmHub, $gmLd);
$eq('/gom: dizinlenir, gömülebilir araçların tamamı, hariçler yok, kod ve önizleme, geçerli JSON-LD', [
    str_contains($gmHub, '<meta name="robots" content="index,follow">'), str_contains($gmHub, 'rel="canonical" href="' . e(url('/gom')) . '"'),
    str_contains($gmHub, '<h1>Hesaplama araçlarını sitenize ekleyin</h1>'),
    count($gmHm[1]), array_values(array_intersect($gmHm[1], $gmHariç)),
    substr_count($gmHub, 'data-embed-code'), str_contains($gmHub, 'href="' . e(path('/gom/kdv-hesaplama')) . '" rel="nofollow"'),
    $gmLd[1] !== [] && array_filter($gmLd[1], static fn ($j) => !is_array(json_decode($j, true))) === [],
    Embed::active(),
], [true, true, true, count($gmEmbeddable), [], count($gmEmbeddable), true, true, false]);
$eq('araç sayfası: /gom tanıtım sayfasına bağlantı', str_contains($gmN, 'href="' . e(path('/gom')) . '"'), Embed::enabled());
$_GET = $keepGetG;

// HTTP: yalnız yerel sunucu çalışıyorsa
$gmBase = 'http://localhost:8020';
$gmFetch = static function (string $p, string $method = 'GET', string $body = '') use ($gmBase): ?array {
    $ctx = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 5, 'follow_location' => 0,
        'header' => $body !== '' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '', 'content' => $body]]);
    $html = @file_get_contents($gmBase . $p, false, $ctx);
    if ($html === false) {
        return null;
    }
    $hdr = [];
    $code = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) {
            $code = (int) $m[1];
        } elseif (str_contains($h, ':')) {
            [$k, $v] = explode(':', $h, 2);
            $hdr[strtolower(trim($k))][] = trim($v);
        }
    }
    return ['code' => $code, 'h' => $hdr, 'body' => $html];
};
$gmProbe = $gmFetch('/robots.txt');
if ($gmProbe === null) {
    echo "Bilgi: http://localhost:8020 yanıt vermiyor; gömme HTTP testleri atlandı.\n";
} else {
    foreach (['vkn-dogrulama', 'tckn-dogrulama', 'iban-dogrulama', 'e-arsiv-fatura', 'olmayan-arac'] as $gmS) {
        $eq('HTTP /gom/' . $gmS . ' → 404', $gmFetch('/gom/' . $gmS)['code'] ?? null, 404);
    }
    $gmR = $gmFetch('/gom/kdv-hesaplama');
    $eq('HTTP /gom: 200, X-Frame-Options yok, frame-ancestors var, çerez yok', [
        $gmR['code'], isset($gmR['h']['x-frame-options']),
        str_contains($gmR['h']['content-security-policy'][0] ?? '', "; frame-ancestors ") && str_starts_with($gmR['h']['content-security-policy'][0] ?? '', "default-src 'self'; script-src 'self'"), isset($gmR['h']['set-cookie']),
        str_contains($gmR['body'], 'content="noindex,follow"'), str_contains($gmR['body'], 'rel="canonical"'),
        $gmR['h']['x-robots-tag'][0] ?? '',
    ], [200, false, true, false, true, false, 'noindex, follow']);
    $gmP = $gmFetch('/gom/kdv-hesaplama', 'POST', 'tutar=1000&oran=20&tip=haric');
    $eq('HTTP POST /gom: CSRF\'siz hesap, çerez yok', [$gmP['code'], str_contains($gmP['body'], '1.200,00&nbsp;TL'), isset($gmP['h']['set-cookie']), isset($gmP['h']['x-frame-options'])], [200, true, false, false]);
    $gmA = $gmFetch('/araclar/kdv-hesaplama');
    $gmCsp = $gmA['h']['content-security-policy'][0] ?? '';
    $eq('HTTP normal sayfa: SAMEORIGIN, CSP frame-ancestors \'self\', script-src satır içi izinsiz', [$gmA['h']['x-frame-options'][0] ?? '', str_ends_with($gmCsp, "frame-ancestors 'self'"),
        (bool) preg_match('/script-src [^;]*;/', $gmCsp, $gmM) && !str_contains($gmM[0], 'unsafe-inline')], ['SAMEORIGIN', true, true]);
    $gmT = $gmFetch('/gom');
    $eq('HTTP /gom tanıtım: 200, SAMEORIGIN (çerçevelenmez), dizinlenir', [$gmT['code'] ?? null, $gmT['h']['x-frame-options'][0] ?? '',
        isset($gmT['h']['x-robots-tag'])], [200, 'SAMEORIGIN', false]);
    $gm404 = $gmFetch('/gom/vkn-dogrulama');
    $eq('HTTP /gom 404 sayfası çerçevelenemez', $gm404['h']['x-frame-options'][0] ?? '', 'SAMEORIGIN');
}
