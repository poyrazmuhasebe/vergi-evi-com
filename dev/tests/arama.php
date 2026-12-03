<?php
declare(strict_types=1);

/**
 * Site içi arama (App\Core\Search) ve /arama/oneri JSON ucu testleri. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 * HTTP bölümü yalnız yerel sunucu (http://localhost:8020) çalışıyorsa koşar.
 */

use App\Core\Request;
use App\Core\Search;
use App\Core\Tools;

// --- Normalleştirme, kök, tokenlar
$eq('arama: normalize Türkçe', Search::normalize('SGK TAKSİT Bağ-Kur IŞIK Kâr Ödeme Çek 4/B'), 'sgk taksit bag kur isik kar odeme cek 4b');
// Tireli sözcükte 4+ harfli parçalar ve birleşik biçim; kısa parçalar (bag, kur) tek başına dizinlenmez. Eğik çizgi ayırır, 4/B hariç.
$eq('arama: tireli sözcük parçalar + birleşik', Search::tokenize('Bağ-Kur e-Arşiv SGK/Bağ-Kur 4/B'), ['bagkur', 'arsiv', 'earsiv', 'sgk', '4b']);
$eq('arama: kök', array_map([Search::class, 'stem'], ['taksitlendirme', 'hesaplama', 'tazminati', 'vergisi', 'kodlari', 'kidem', 'kira', 'maas']),
    ['taksit', 'hesap', 'tazminat', 'verg', 'kod', 'kidem', 'kira', 'maas']);

// --- Beklenen araç ilk sırada (sluglar veritabanında aktif olmalı)
$arExpect = [
    'sgk taksit' => 'sgk-borcu-taksitlendirme-hesaplama',
    'bağkur taksit' => 'sgk-borcu-taksitlendirme-hesaplama',
    'bagkur taksitlendirme' => 'sgk-borcu-taksitlendirme-hesaplama',
    'SGK TAKSİT' => 'sgk-borcu-taksitlendirme-hesaplama',
    'bağ-kur borcu' => 'sgk-borcu-taksitlendirme-hesaplama',
    'kıdem' => 'kidem-tazminati-hesaplama',
    'kidem tazminati' => 'kidem-tazminati-hesaplama',
    'kdv' => 'kdv-hesaplama',
    'katma değer' => 'kdv-hesaplama',
    'netten brüte' => 'netten-brute-maas-hesaplama',
    'maas' => 'maas-hesaplama',
    'kira stopaj' => 'kira-stopaji-hesaplama',
    'iban dogrula' => 'iban-dogrulama',
    'mtv' => 'mtv-hesaplama',
    'otv' => 'otv-hesaplama',
    'tecil' => 'tecil-faizi-hesaplama',
    'kıdm' => 'kidem-tazminati-hesaplama',
    'taksitlendirm' => 'sgk-borcu-taksitlendirme-hesaplama',
    'kdv hesaplama' => 'kdv-hesaplama',
    'vergi kimlik' => 'vkn-dogrulama',
    'tc kimlik no' => 'tckn-dogrulama',
    'ihbar' => 'ihbar-tazminati-hesaplama',
    'smm' => 'serbest-meslek-makbuzu-hesaplama',
    'e-arşiv' => 'e-arsiv-fatura',
    'kidem tazminati nasil hesaplanir' => 'kidem-tazminati-hesaplama',
    'harç' => 'harc-hesaplama',
    'harc' => 'harc-hesaplama',
    'harcırah' => 'harcirah-hesaplama',
    'kur farkı' => 'kur-farki-hesaplama',
    'döviz kuru' => 'doviz-cevirici',
    'döviz değerleme' => 'doviz-degerleme-hesaplama',
    'brütten nete' => 'maas-hesaplama',
];
$arActive = array_column(Tools::active(), 'slug');
foreach ($arExpect as $arQ => $arSlug) {
    $eq('arama: beklenen slug aktif (' . $arSlug . ')', in_array($arSlug, $arActive, true), true);
    $arR = Search::run($arQ);
    $eq('arama: "' . $arQ . '" ilk sonuç', $arR['results'][0]['slug'] ?? null, $arSlug);
}
// SGK taksitlendirme, "sgk taksit" sorgusunda yapılandırma aracından önce gelir; "tecil" sorgusunda ilk 3'te
// Denetim bulguları: yanlış kök/önek eşleşmeleri ilk 3'te olmamalı
$arTop3 = static fn (string $q): array => array_column(array_slice(Search::run($q)['results'], 0, 3), 'slug');
$eq('arama: "altın" Asgari KV getirmez', in_array('asgari-kurumlar-vergisi-hesaplama', $arTop3('altın'), true), false);
$eq('arama: "kur farkı" ilk 3 Kurumlar/SGK taksit/Bağ-Kur içermez', array_values(array_intersect($arTop3('kur farkı'),
    ['kurumlar-vergisi-hesaplama', 'sgk-borcu-taksitlendirme-hesaplama', 'bag-kur-primi-hesaplama'])), []);
$eq('arama: "döviz kuru" ilk 3 Kurumlar/SGK taksit içermez', array_values(array_intersect($arTop3('döviz kuru'),
    ['kurumlar-vergisi-hesaplama', 'sgk-borcu-taksitlendirme-hesaplama'])), []);
$eq('arama: "harç" sorgusunda Harcırah ilk değil', ($arTop3('harç')[0] ?? '') !== 'harcirah-hesaplama', true);
// Sayfa sonuçları (araç dışı hedefler)
$arPg = static fn (string $q): array => array_column(Search::run($q)['pages'], 'url');
$eq('arama: "muhtasar" → beyanname takvimi', in_array('/beyanname-takvimi', $arPg('muhtasar'), true), true);
$eq('arama: "mühtasar" → beyanname takvimi', in_array('/beyanname-takvimi', $arPg('mühtasar'), true), true);
$eq('arama: "kurum numaraları" → kurum rehberi', in_array('/kurum-numaralari', $arPg('kurum numaraları'), true), true);
$eq('arama: sayfa yapısı', array_keys(Search::run('muhtasar')['pages'][0] ?? []), ['name', 'url']);
$arTop = array_column(array_slice(Search::run('tecil')['results'], 0, 3), 'slug');
$eq('arama: "tecil" ilk 3 içinde SGK taksitlendirme', in_array('sgk-borcu-taksitlendirme-hesaplama', $arTop, true), true);

// --- 2 harfli sorgu: yalnız ad/anahtar kelimede sözcük başı önek (UX incelemesi O2: "kd" → "bulunamadı" demesin)
$arSlugs = static fn (string $q): array => array_column(Search::run($q)['results'], 'slug');
$eq('arama: "kd" ilk sonuç KDV', $arSlugs('kd')[0] ?? null, 'kdv-hesaplama');
$eq('arama: "KD" büyük harf', $arSlugs('KD')[0] ?? null, 'kdv-hesaplama');
$eq('arama: "kd" ilk 5 KDV araçları', count(array_filter(array_slice(Search::run('kd')['results'], 0, 5),
    static fn ($t) => str_contains(Search::normalize($t['name'] . ' ' . ($t['keywords'] ?? '')), 'kdv'))), 5);
$eq('arama: "sg" ilk sonuç SGK aracı', str_starts_with(Search::normalize(Search::run('sg')['results'][0]['name'] ?? ''), 'sgk'), true);
$eq('arama: "ss" (ssk kısaltması) SGK araçları', str_contains(Search::normalize(Search::run('ss')['results'][0]['name'] ?? ''), 'sgk'), true);
$eq('arama: "sg" kategori önerisi', in_array('bordro-sgk-tazminat', array_column(Search::run('sg')['categories'], 'slug'), true), true);
$eq('arama: "x" tek harf boş, hatasız', [Search::run('x')['results'], Search::run('x')['suggestion']], [[], null]);
$eq('arama: "zq" eşleşmesiz 2 harf boş', Search::run('zq')['results'], []);
// Yanlış pozitif sınırı: 2 harf açıklama/rehber metninde önek eşleşmez, sözcük ortası eşleşmez
$eq('arama: "kd" sonuçlarının hepsi ad/anahtar kelimede kd ile başlayan sözcük içerir', array_values(array_filter(Search::run('kd')['results'],
    static fn ($t) => !preg_match('/(^| )kd/', Search::normalize($t['name'] . ' ' . ($t['menu_label'] ?? '') . ' ' . str_replace(',', ' ', (string) ($t['keywords'] ?? '')))))), []);
$eq('arama: "dv" (sözcük ortası) KDV getirmez', in_array('kdv-hesaplama', $arSlugs('dv'), true), false);
$eq('arama: "kd" yalnız son kelimede önek ("kd maaş" KDV aramaz)', in_array('kdv-hesaplama', array_slice($arSlugs('kd maaş'), 0, 3), true), false);

// --- Kategoriler, öneri, sınırlar
$eq('arama: "vergi" kategori önerisi', in_array('vergi-hesaplamalari', array_column(Search::run('vergi')['categories'], 'slug'), true), true);
$eq('arama: "sgk" kategori önerisi', in_array('bordro-sgk-tazminat', array_column(Search::run('sgk')['categories'], 'slug'), true), true);
$eq('arama: yazım hatasında öneri', Search::run('kıdm')['suggestion'], 'kıdem');
$eq('arama: doğru sorguda öneri yok', Search::run('kdv')['suggestion'], null);
$arNone = Search::run('qqxzzv');
$eq('arama: anlamsız sorgu sonuçsuz', [$arNone['results'], $arNone['categories']], [[], []]);
$eq('arama: boş sorgu', Search::run('   '), ['q' => '', 'results' => [], 'categories' => [], 'pages' => [], 'suggestion' => null, 'terms' => []]);
$arLong = Search::run(str_repeat('kdv ', 40));
$eq('arama: 80+ karakter kırpılır', [mb_strlen($arLong['q']) <= Search::MAX_QUERY, ($arLong['results'][0]['slug'] ?? null)], [true, 'kdv-hesaplama']);
$arErr = null;
try {
    foreach (["<script>alert(1)</script>", "' OR 1=1 --", '"; DROP TABLE tools; --', "%00\x00\\", '<img src=x onerror=alert(1)>', '((((', '****'] as $arBad) {
        Search::run($arBad);
    }
} catch (\Throwable $e) {
    $arErr = $e->getMessage();
}
$eq('arama: HTML/SQL karakterli sorgular hatasız', $arErr, null);
$eq('arama: tools tablosu sağlam', count(Tools::active()) > 0, true);

// --- Vurgulama (XSS güvenli)
$eq('arama: vurgu', Search::highlight('SGK ve Bağ-Kur Borcu Taksitlendirme', Search::run('bagkur taksit')['terms']),
    'SGK ve <mark>Bağ-Kur</mark> Borcu <mark>Taksitlendirme</mark>');
$eq('arama: vurgu kaçışlı', Search::highlight('<b>KDV</b> & "x"', ['kdv']), '&lt;b&gt;<mark>KDV</mark>&lt;/b&gt; &amp; &quot;x&quot;');
$eq('arama: vurgu terim HTML içeremez', Search::highlight('<script>alert(1)</script>', ['script', '<script>']),
    '&lt;<mark>script</mark>&gt;alert(1)&lt;/<mark>script</mark>&gt;');
$eq('arama: vurgu terimsiz', Search::highlight('A<b>', []), 'A&lt;b&gt;');

// --- Hız: önbellekten dizin + sorgu
$arT = microtime(true);
foreach (['sgk taksit', 'kıdem', 'kira stopaj', 'netten brüte', 'kıdm'] as $arQ) {
    Search::run($arQ);
}
$eq('arama: sorgu başına < 20 ms', (microtime(true) - $arT) / 5 < 0.020, true);

// --- JSON ucu (süreç içi)
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$arKeepGet = $_GET;
$arJson = static function (mixed $q): ?array {
    $_GET = ['q' => $q];
    set_error_handler(static fn (): bool => true); // CLI: "headers already sent"
    ob_start();
    try {
        (new App\Controllers\ToolController())->suggest(new Request());
    } finally {
        $out = (string) ob_get_clean();
        restore_error_handler();
    }
    $j = json_decode($out, true);
    return is_array($j) ? $j : null;
};
$arJ = $arJson('sgk taksit');
// Sözleşme alanları (Search::ara) + geçiş için eski alanlar (items/categories/pages/suggestion) aynı yanıtta
$eq('arama json: biçim', [is_array($arJ), array_keys($arJ ?? []), $arJ['items'][0]['url'] ?? null, count($arJ['items'] ?? []) <= 8,
    array_keys($arJ['items'][0] ?? []), $arJ['en_iyi']['url'] ?? null], [true, ['q', 'tur', 'en_iyi', 'gruplar', 'oneri', 'yonlendir', 'items', 'categories', 'pages', 'suggestion'],
    path('/araclar/sgk-borcu-taksitlendirme-hesaplama'), true, ['name', 'url', 'category', 'desc', 'icon'], path('/araclar/sgk-borcu-taksitlendirme-hesaplama')]);
$eq('arama json: q < 2 boş', $arJson('k'), ['q' => 'k', 'tur' => 'metin', 'en_iyi' => null, 'gruplar' => [], 'oneri' => null, 'yonlendir' => null,
    'items' => [], 'categories' => [], 'pages' => [], 'suggestion' => null]);
$eq('arama json: pages path() ile, en çok 3', [($arJson('muhtasar')['pages'][0] ?? null), count($arJson('vergi')['pages'] ?? []) <= 3],
    [['name' => 'Beyanname ve Ödeme Takvimi', 'url' => path('/beyanname-takvimi')], true]);
$eq('arama json: en fazla 8', count($arJson('hesaplama')['items'] ?? []), 8);
$eq('arama json: 80 karakter', mb_strlen((string) ($arJson(str_repeat('ğ', 200))['q'] ?? '')), 80);
$eq('arama json: dizi parametre', $arJson(['kdv'])['q'] ?? null, '');
$_GET = $arKeepGet;

// --- HTTP: yalnız yerel sunucu çalışıyorsa
$arFetch = static function (string $p): ?array {
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'timeout' => 5, 'follow_location' => 0]]);
    $body = @file_get_contents('http://localhost:8020' . $p, false, $ctx);
    if ($body === false) {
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
    return ['code' => $code, 'h' => $hdr, 'body' => $body];
};
$arR = $arFetch('/arama/oneri?q=' . rawurlencode('bağkur taksit'));
if ($arR === null) {
    echo "Bilgi: http://localhost:8020 yanıt vermiyor; arama HTTP testleri atlandı.\n";
} else {
    $arD = json_decode($arR['body'], true);
    $eq('arama HTTP: 200 JSON, önbelleklenebilir, çerezsiz', [$arR['code'], $arR['h']['content-type'][0] ?? '', $arR['h']['cache-control'][0] ?? '',
        isset($arR['h']['set-cookie']), $arD['items'][0]['name'] ?? null],
        [200, 'application/json; charset=utf-8', 'public, max-age=60', false, 'SGK ve Bağ-Kur Borcu Taksitlendirme Hesaplama']);
    $arR = $arFetch('/arama/oneri?q[]=x');
    $eq('arama HTTP: dizi q güvenli', [$arR['code'] ?? 0, json_decode($arR['body'] ?? '', true)['items'] ?? null], [200, []]);
    $arR = $arFetch('/arama/oneri?q=' . rawurlencode('<script>alert(1)</script>'));
    $eq('arama HTTP: HTML karakterli q kaçışlı JSON', [$arR['code'] ?? 0, str_contains($arR['body'] ?? '', '<script>'), is_array(json_decode($arR['body'] ?? '', true))], [200, false, true]);
    $arR = $arFetch('/arama/oneri?q=kd');
    $eq('arama HTTP: "kd" önerisi KDV ile başlar', [$arR['code'] ?? 0, str_starts_with(json_decode($arR['body'] ?? '', true)['items'][0]['name'] ?? '', 'KDV')], [200, true]);
    $arR = $arFetch('/arama/oneri?q=x');
    $eq('arama HTTP: tek harf boş, hatasız', [$arR['code'] ?? 0, json_decode($arR['body'] ?? '', true)['items'] ?? null], [200, []]);
    $arR = $arFetch('/arama?q=' . rawurlencode('sgk taksit'));
    $eq('arama HTTP: sayfa 200 ve araç listede', [$arR['code'] ?? 0, str_contains($arR['body'] ?? '', '/araclar/sgk-borcu-taksitlendirme-hesaplama')], [200, true]);
}
