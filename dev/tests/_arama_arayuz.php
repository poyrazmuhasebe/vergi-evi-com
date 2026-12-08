<?php
declare(strict_types=1);

/**
 * Site araması arayüzü: ortak arama kutusu (partials/arama-kutusu.php), /arama gruplu sonuç sayfası
 * (App\Core\AramaSunum + pages/search.php), assets/js/search.js gruplu öneri bileşeni. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 * Kapsam: kişisel veri algılama (PHP ↔ JS aynı kural), adres güvenliği, sözleşme süzgeci, render (ARIA, noindex, CSP, XSS kaçışı).
 */

use App\Core\AramaSunum;
use App\Core\Request;
use App\Core\Search;
use App\Core\Seo;
use App\Core\View;

// --- Kişisel veri biçimi (TCKN/VKN/IBAN): aranmaz, doğrulama aracına
$eq('arama-arayuz: kişisel tür', array_map([AramaSunum::class, 'kisiselTur'], [
    '12345678901', '123 456 789 01', '1234567890', 'TR33 0006 1005 1978 6457 8413 26', 'tr330006100519786457841326',
    '02124531234', '0212 453 12 34', '600', '034254', 'kdv', '2026', '12345678901 kdv', '1234567890123',
    'ali.veli@example.com', '+90 532 123 45 67', 'alo 189', '444 0 189', '2026 kdv 20',
]), ['tckn', 'tckn', 'vkn', 'iban', 'iban', 'telefon', 'telefon', null, null, null, null, 'tckn', null,
    'eposta', 'telefon', null, null, null]);
$aaK = AramaSunum::kisisel('12345678901');
$eq('arama-arayuz: kişisel yönlendirme hedefi', [is_array($aaK), str_ends_with((string) ($aaK['url'] ?? ''), '/araclar/tckn-dogrulama')], [true, true]);
$aaS = AramaSunum::sonuc('12345678901');
$eq('arama-arayuz: kişisel metin/adres çekirdekle aynı', [Search::ara('12345678901', 'oneri')['yonlendir'] ?? null, Search::ara('TR33 0006 1005 1978 6457 8413 26')['yonlendir'] ?? null],
    [AramaSunum::kisisel('12345678901'), AramaSunum::kisisel('TR330006100519786457841326')]);
$eq('arama-arayuz: kişisel sorgu aranmaz', [$aaS['tur'], $aaS['gruplar'], $aaS['en_iyi'], $aaS['yonlendir'] !== null], ['kisisel', [], null, true]);
foreach (['tckn-dogrulama', 'vkn-dogrulama', 'iban-dogrulama'] as $aaSlug) {
    $eq('arama-arayuz: doğrulama aracı etkin: ' . $aaSlug, (int) (App\Core\Tools::bySlug($aaSlug)['is_active'] ?? 0), 1);
}
// JS kuralı PHP ile aynı (assets/js/search.js personalKind)
$aaJs = (string) file_get_contents(ROOT_PATH . '/assets/js/search.js');
$eq('arama-arayuz: JS kişisel kuralı PHP ile aynı', [
    str_contains($aaJs, "if (/TR\\d{24}/.test(s)"), str_contains($aaJs, "d.length === 11 && d[0] !== '0'"), str_contains($aaJs, 'd.length === 10'),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/core/Search.php'), 'strlen($d) === 11 && $d[0] !== \'0\''),
], [true, true, true, true]);

// Gerçek eşitlik: personalKind node ile aynı örneklerde koşturulur (node yoksa atlanır)
$aaNode = trim((string) shell_exec('command -v node 2>/dev/null'));
if ($aaNode !== '' && preg_match('/  const personalKind = \(q\) => \{.*?\n  \};\n/s', $aaJs, $aaFn)) {
    $aaOrnek = ["123\u{00A0}456\u{2009}789\u{3000}01", "100\u{00A0}000\u{00A0}001\u{00A0}46", "0532\u{00A0}123\u{00A0}45\u{00A0}67", "1000\u{200B}0000146",
    "１００００００１４６", '2026 1600 50 1000', '2010 0000 041', 'tc 100 000 001 46', 'gelir vergisi 2026 158.000', 'kira 2026 1.200.000', 'asgari ücret 2026 22.104,50', '2026 0532 123 45 67', 'vkn 1.234.567.890', '12345678901', '123 456 789 01', '1234567890', 'TR33 0006 1005 1978 6457 8413 26', 'iban tr330006100519786457841326', '02124531234',
        '0212 453 12 34', '600', '034254', 'kdv 12345678901', '1234567890123', '4857 sayılı', 'vkn 123.456.78.90', 'a.b@c.com.tr bilgi',
        '+90 (212) 453 12 34', '0532-123-45-67', 'alo 170', '444 0 486', 'TR33 0006', 'x@y'];
    $aaTmp = tempnam(sys_get_temp_dir(), 'pk') . '.js';
    file_put_contents($aaTmp, $aaFn[0] . 'console.log(JSON.stringify(' . json_encode($aaOrnek, JSON_UNESCAPED_UNICODE) . '.map(personalKind)));');
    $aaOut = json_decode((string) shell_exec(escapeshellarg($aaNode) . ' ' . escapeshellarg($aaTmp)), true);
    @unlink($aaTmp);
    $eq('arama-arayuz: personalKind (JS) = Search::kisiselTur (PHP)', $aaOut, array_map([Search::class, 'kisiselTur'], $aaOrnek));
    // tablo-suzgec.js aynı işlevi birebir taşır (?ara= derin bağlantısı aynı kuralla süzülür)
    $aaTs = (string) file_get_contents(ROOT_PATH . '/assets/js/tablo-suzgec.js');
    $eq('arama-arayuz: tablo-suzgec.js personalKind = search.js personalKind', preg_match('/  const personalKind = \(q\) => \{.*?\n  \};\n/s', $aaTs, $aaFn2) === 1
        && $aaFn2[0] === $aaFn[0], true);
}

// --- Adres güvenliği
$eq('arama-arayuz: href', [
    AramaSunum::href('/araclar/kdv-hesaplama') === path('/araclar/kdv-hesaplama'),
    AramaSunum::href('javascript:alert(1)'), AramaSunum::href('//kotu.example/x'), AramaSunum::href('https://kotu.example/'), AramaSunum::href(''),
], [true, '#', '#', '#', '#']);

// --- Sözleşme süzgeci: en iyi eşleşme gruplarda tekrarlanmaz, bilinmeyen grup/bozuk öğe atılır, kart korunur
$aaO = static fn (string $b, string $u, string $g = 'araclar'): array => ['baslik' => $b, 'url' => $u, 'ozet' => '', 'ust' => '', 'grup' => $g, 'kaynak' => 'x', 'vurgu' => ['kdv']];
$aaS = AramaSunum::sonuc('kdv', 'sayfa', [
    'tur' => 'bilinmeyen', 'en_iyi' => $aaO('KDV Hesaplama', '/araclar/kdv-hesaplama'), 'oneri' => 'KDV',
    'gruplar' => [
        ['kod' => 'araclar', 'ad' => 'Araçlar', 'toplam' => 5, 'kart' => null, 'ogeler' => [$aaO('KDV Hesaplama', '/araclar/kdv-hesaplama'), $aaO('Tevkifat', '/araclar/kdv-tevkifat-hesaplama'), ['baslik' => '', 'url' => '/x'], 'bozuk']],
        ['kod' => 'gizli', 'ad' => 'Panel', 'toplam' => 1, 'ogeler' => [$aaO('Yönetim', '/yonetim')]],
        ['kod' => 'kayitlar', 'ad' => 'Kodlar ve kayıtlar', 'toplam' => 12, 'kart' => ['metin' => 'Vergi dairesi kodlarında 12 sonuç →', 'url' => '/araclar/vergi-dairesi-kodlari?q=kad%C4%B1k%C3%B6y'], 'ogeler' => []],
        ['kod' => 'takvim', 'ad' => 'Takvim', 'toplam' => 0, 'kart' => null, 'ogeler' => []],
    ],
]);
$eq('arama-arayuz: süzgeç', [
    $aaS['tur'], $aaS['oneri'], $aaS['en_iyi']['baslik'] ?? null, array_column($aaS['gruplar'], 'kod'),
    array_column($aaS['gruplar'][0]['ogeler'], 'url'), $aaS['gruplar'][0]['toplam'], $aaS['gruplar'][1]['kart']['metin'] ?? null, AramaSunum::toplam($aaS),
], ['metin', null, 'KDV Hesaplama', ['araclar', 'kayitlar'], ['/araclar/kdv-tevkifat-hesaplama'], 5, 'Vergi dairesi kodlarında 12 sonuç →', 17]);
// En iyi eşleşmenin grubu yoksa +1; grubun görünen sayısına en iyi eşleşme eklenir (gereksiz "tümü" bağlantısı yok)
$aaT = AramaSunum::sonuc('600', 'sayfa', ['tur' => 'kod', 'en_iyi' => $aaO('600 Yurtiçi Satışlar', '/oranlar/tek-duzen-hesap-plani#hp-600', 'kayitlar'), 'gruplar' => []]);
$eq('arama-arayuz: toplam tek kod', AramaSunum::toplam($aaT), 1);
$eq('arama-arayuz: görünen sayısı', [AramaSunum::gorunen($aaS, $aaS['gruplar'][0], 1), AramaSunum::gorunen($aaS, $aaS['gruplar'][1], 0)], [2, 0]);

// --- Render yardımcısı: denetleyici/görünüm çıktısı + PHP uyarıları
$aaRender = static function (callable $f, array $get = []): array {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $keep = $_GET;
    $_GET = $get;
    $problems = [];
    set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$problems): bool {
        if (!(error_reporting() & $no)) {
            return true; // @ ile bilinçli susturulmuş (ör. önbellek dosyası henüz yok)
        }
        if (str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header') || str_contains($msg, 'Cannot set response code')) {
            return true;
        }
        $problems[] = $msg . ' (' . basename($file) . ':' . $line . ')';
        return true;
    });
    ob_start();
    try {
        $f();
    } catch (Throwable $e) {
        $problems[] = get_class($e) . ': ' . $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return [$html, $problems];
};
$aaSearch = static fn (array $get): array => $aaRender(static function () use ($get): void {
    $_SERVER['REQUEST_URI'] = '/arama?' . http_build_query($get);
    (new App\Controllers\ToolController())->search(new Request());
}, $get);
// Arama kutusu ortak denetimi: form → /arama, öneri ucu, kişisel veri hedefleri, maxlength = Search::MAX_QUERY, etiket
$aaKutu = static function (string $html): array {
    $n = preg_match_all('#<form class="search-form[^"]*" action="[^"]*/arama" data-suggest="[^"]*/arama/oneri" data-kisisel="[^"]+" role="search">\s*<input type="search" name="q"[^>]*maxlength="' . Search::MAX_QUERY . '"#u', $html);
    $eskiKutu = preg_match_all('#<input type="search" name="q"(?![^>]*maxlength)[^>]*>#u', $html);
    return [$n > 0, $eskiKutu, str_contains($html, 'aria-label="Sitede ara"')];
};
// CSP: satır içi çalıştırılabilir betik ve on*= olay niteliği yok
$aaCsp = static function (string $html): array {
    $inline = 0;
    if (preg_match_all('#<script\b([^>]*)>#i', $html, $m)) {
        foreach ($m[1] as $attrs) {
            if (!preg_match('/\bsrc\s*=/i', $attrs) && !preg_match('#type="application/(ld\+)?json"#i', $attrs)) {
                $inline++;
            }
        }
    }
    // Öznitelik değerleri (kaçışlı kullanıcı metni dahil) boşaltılır; yalnız gerçek öznitelik adları denetlenir
    return [$inline, preg_match_all('/<[a-z][^>]*\son[a-z]+\s*=/i', (string) preg_replace('/"[^"]*"/', '""', $html))];
};

// /arama — sonuçlu sorgu
[$aaH, $aaP] = $aaSearch(['q' => 'kdv']);
$eq('arama-arayuz: /arama uyarısız', $aaP, []);
$eq('arama-arayuz: /arama noindex', (bool) preg_match('#<meta name="robots" content="noindex,\s*follow"#', $aaH), true);
$eq('arama-arayuz: /arama kutu', $aaKutu($aaH), [true, 0, true]);
$eq('arama-arayuz: /arama CSP', $aaCsp($aaH), [0, 0]);
$eq('arama-arayuz: /arama yapı', [
    substr_count($aaH, '<h1'), str_contains($aaH, 'En iyi eşleşme'), (bool) preg_match('#<section class="sr-group" aria-labelledby="sr-g-araclar">\s*<h2 id="sr-g-araclar">#', $aaH),
    str_contains($aaH, '<nav class="sr-tabs" aria-label="Sonuç grupları">'), (bool) preg_match('#href="[^"]*/arama\?q=kdv" aria-current="page">Tümü#', $aaH),
], [1, true, true, true, true]);
// Grup başına en çok 10 satır; fazlası ?grup= sekmesinde
preg_match_all('#<section class="sr-group".*?</section>#s', $aaH, $aaSec);
$aaMax = 0;
foreach ($aaSec[0] as $aaBlk) {
    $aaMax = max($aaMax, substr_count($aaBlk, 'class="sr-item"'));
}
$eq('arama-arayuz: grup başına ≤5', [AramaSunum::SAYFA_GRUP_SINIRI, $aaMax <= 5 && $aaMax > 0, str_contains($aaH, 'Bu gruptaki ')], [5, true, true]);
[$aaH, $aaP] = $aaSearch(['q' => 'kdv', 'grup' => 'araclar']);
$eq('arama-arayuz: grup sekmesi', [$aaP, (bool) preg_match('#&amp;grup=araclar" aria-current="page">#', $aaH), str_contains($aaH, 'En iyi eşleşme'), str_contains($aaH, 'Tüm gruplara dön')], [[], true, false, true]);
// Grup sekmesi sayfalama (Search::ara grup kipi): sayfa başına 20, sayfalar ayrık, en iyi eşleşme listede, aralık dışı sayfa → son sayfa
$aaG1 = AramaSunum::grupSayfasi('kdv', 'araclar', 1);
$eq('arama-arayuz: grup sayfası 1', [is_array($aaG1), count($aaG1['ogeler'] ?? []) === min(AramaSunum::SEKME_SAYFA, (int) ($aaG1['toplam'] ?? 0)),
    ($aaG1['sayfaSayisi'] ?? 0) === (int) ceil(($aaG1['toplam'] ?? 0) / AramaSunum::SEKME_SAYFA),
    in_array(Search::ara('kdv', 'sayfa')['en_iyi']['url'] ?? '', array_column($aaG1['ogeler'] ?? [], 'url'), true)], [true, true, true, true]);
$eq('arama-arayuz: grup sekmesi kişisel/geçersiz', [AramaSunum::grupSayfasi('12345678901', 'araclar', 1), AramaSunum::grupSayfasi('kdv', 'panel', 1)], [null, null]);
foreach (['araclar', 'sorular', 'kayitlar', 'sayfalar'] as $aaKod) {
    $aaGa = AramaSunum::grupSayfasi('kdv', $aaKod, 1);
    if (($aaGa['sayfaSayisi'] ?? 1) < 2) {
        continue;
    }
    $aaGb = AramaSunum::grupSayfasi('kdv', $aaKod, 2);
    $aaGz = AramaSunum::grupSayfasi('kdv', $aaKod, 999);
    $eq('arama-arayuz: grup sayfaları ayrık: ' . $aaKod, [array_intersect(array_column($aaGa['ogeler'], 'url'), array_column($aaGb['ogeler'], 'url')), $aaGb['sayfa'], $aaGz['sayfa']],
        [[], 2, $aaGa['sayfaSayisi']]);
    [$aaH, $aaP] = $aaSearch(['q' => 'kdv', 'grup' => $aaKod, 'sayfa' => '2']);
    $eq('arama-arayuz: sayfalama gezinmesi: ' . $aaKod, [$aaP, str_contains($aaH, 'aria-label="Sonuç sayfaları"'), str_contains($aaH, 'Sayfa 2 / ' . $aaGa['sayfaSayisi']),
        (bool) preg_match('#href="[^"]*grup=' . $aaKod . '" rel="prev"#', $aaH)], [[], true, true, true]);
    break;
}
[$aaH, $aaP] = $aaSearch(['q' => 'kdv', 'grup' => '<x>']);
$eq('arama-arayuz: geçersiz grup yok sayılır', [$aaP, str_contains($aaH, 'En iyi eşleşme'), str_contains($aaH, '<x>')], [[], true, false]);

// /arama — XSS yükü sorguda: kaçışlı, ham etiket/öznitelik yok
$aaXss = '"><script>alert(1)</script><img src=x onerror=alert(1)>';
[$aaH, $aaP] = $aaSearch(['q' => $aaXss]);
$eq('arama-arayuz: XSS kaçışı', [$aaP, str_contains($aaH, '<script>alert(1)'), str_contains($aaH, '<img src=x'), str_contains($aaH, '&lt;script&gt;alert(1)'), $aaCsp($aaH)],
    [[], false, false, true, [0, 0]]);

// /arama — kişisel veri: değer sayfaya geri yazılmaz, doğrulama aracı önerilir
[$aaH, $aaP] = $aaSearch(['q' => '12345678901']);
$eq('arama-arayuz: kişisel sayfa', [$aaP, str_contains($aaH, '12345678901'), str_contains($aaH, '/araclar/tckn-dogrulama'), str_contains($aaH, 'sr-yonlendir')], [[], false, true, true]);

// /arama — sonuçsuz: ipucu, sık kullanılan araçlar, kategoriler
[$aaH, $aaP] = $aaSearch(['q' => 'qxzwvbn plrkt']);
$eq('arama-arayuz: sonuçsuz', [$aaP, str_contains($aaH, 'için sonuç bulunamadı'), str_contains($aaH, 'Sık kullanılan araçlar'), str_contains($aaH, '<h2 class="search-empty-h">Kategoriler</h2>')], [[], true, true, true]);
// /arama — boş ve tek harf
[$aaH, $aaP] = $aaSearch([]);
$eq('arama-arayuz: boş sorgu', [$aaP, str_contains($aaH, 'Sık kullanılan araçlar')], [[], true]);
[$aaH, $aaP] = $aaSearch(['q' => 'k']);
$eq('arama-arayuz: tek harf', [$aaP, str_contains($aaH, 'en az 2 harf')], [[], true]);

// Ana sayfa, /araclar ve 404 aynı arama kutusunu kullanır; üst menüde (masaüstü paneli + mobil) iki kutu
[$aaH, $aaP] = $aaRender(static function (): void {
    $_SERVER['REQUEST_URI'] = '/';
    (new App\Controllers\HomeController())->index(new Request());
});
$eq('arama-arayuz: ana sayfa kutuları', [$aaP, $aaKutu($aaH), preg_match_all('#data-kisisel=#', $aaH), str_contains($aaH, 'hero-search'), $aaCsp($aaH)], [[], [true, 0, true], 3, true, [0, 0]]);
// Ana sayfa üst bölümü: çizim ve üst etiket yok; sağ sütunda takvimden yaklaşan kayıtlar (takvim sayfasındaki kayda çapa)
$aaYk = App\Core\Takvim::yaklasan(App\Core\Takvim::active(), (new DateTimeImmutable('today'))->format('Y-m-d'));
$eq('ana sayfa: yaklaşan son günler, çizimsiz üst bölüm, simge yalnız öne çıkan kartlarda', [
    preg_match_all('#<li><a href="[^"]*/beyanname-takvimi\#t-\d+">#', $aaH), str_contains($aaH, 'hero-art'), str_contains($aaH, 'hero-kicker'), str_contains($aaH, 'tek yerde'),
    preg_match_all('#<a class="tcard"[^>]*>\s*<span class="ico-box">#', $aaH) === preg_match_all('#<a class="tcard"#', $aaH),
], [count($aaYk), false, false, false, true]);
[$aaH, $aaP] = $aaRender(static function (): void {
    $_SERVER['REQUEST_URI'] = '/araclar';
    (new App\Controllers\ToolController())->hub(new Request());
});
$eq('arama-arayuz: /araclar kutusu öneri bağlı', [$aaP, $aaKutu($aaH), preg_match_all('#data-kisisel=#', $aaH)], [[], [true, 0, true], 3]);
$eq('/araclar: kartlarda ve kategori başlıklarında simge kutusu yok', [preg_match_all('#<a class="tcard"#', $aaH) > 100, str_contains($aaH, 'ico-box'), str_contains($aaH, 'cat-ico')], [true, false, false]);
[$aaH, $aaP] = $aaRender(static function (): void {
    $_SERVER['REQUEST_URI'] = '/yok-boyle-sayfa';
    $seo = Seo::for('404', ['title' => 'Sayfa bulunamadı']);
    $seo->robots = 'noindex,follow';
    echo View::render('pages/404', ['seo' => $seo]);
});
$eq('arama-arayuz: 404 kutusu', [$aaP, $aaKutu($aaH), preg_match_all('#data-kisisel=#', $aaH)], [[], [true, 0, true], 3]);
// Görünümlerde genel arama formu yalnız ortak parçadan (kod tekrarı yok)
$aaTekrar = [];
foreach (array_merge(glob(ROOT_PATH . '/app/views/pages/*.php') ?: [], glob(ROOT_PATH . '/app/views/layouts/*.php') ?: []) as $aaF) {
    if (preg_match('#action="<\?= e\(path\(\'/arama\'\)\) \?>"#', (string) file_get_contents($aaF))) {
        $aaTekrar[] = basename($aaF);
    }
}
$eq('arama-arayuz: arama formu yalnız partials/arama-kutusu', $aaTekrar, []);

// --- search.js statik denetimi: innerHTML yok, ARIA combobox/listbox, iptal edilebilir istek, sözleşme alanları
$eq('arama-arayuz: search.js', [
    (bool) preg_match('/\.(innerHTML|outerHTML)\b/', $aaJs), str_contains($aaJs, 'insertAdjacentHTML'), str_contains($aaJs, 'document.write'), (bool) preg_match('/\beval\(/', $aaJs),
    str_contains($aaJs, "'combobox'"), str_contains($aaJs, "'listbox'"), str_contains($aaJs, "'option'"), str_contains($aaJs, 'aria-activedescendant'),
    str_contains($aaJs, "'group'"), str_contains($aaJs, 'aria-labelledby'), str_contains($aaJs, 'new AbortController()'), str_contains($aaJs, 'en_iyi'),
    str_contains($aaJs, 'yonlendir'), str_contains($aaJs, 'Tüm sonuçlar'), str_contains($aaJs, 'Bunu mu demek istediniz'),
    str_contains($aaJs, 'window.visualViewport'), (bool) preg_match('/setAttribute\(\s*\'style\'/', $aaJs),
], [false, false, false, false, true, true, true, true, true, true, true, true, true, true, true, true, false]);
