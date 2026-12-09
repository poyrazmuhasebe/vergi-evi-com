<?php
declare(strict_types=1);

/**
 * Mobil menü (#mnav) iki seviyeli akordeon: tüm üst düzey bölümler (Araçlar, Oranlar, Kaynaklar…) aynı biçimde
 * <details class="mnav-sec"><summary>…</summary>…</details> — varsayılan kapalı, bulunulan sayfanın bölümü ve kategorisi açık;
 * kategorili bölümlerde içte <details class="mnav-sub"> korunur; "Tüm araçlar (N)" / "Tüm oranlar ve parametreler (N)" bölümün İÇİNDE.
 * Erişilebilirlik: yerel details/summary (genişletilmiş durum tarayıcıdan, JS gerekmez); summary'de çakışan aria-expanded yok;
 * geçerli sayfa aria-current. CSS: chevron geçişi prefers-reduced-motion'da kapalı.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Menu;
use App\Core\Request;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$mmRender = static function (string $uri, callable $fn): string {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    $problems = [];
    set_error_handler(static function (int $no, string $msg) use (&$problems): bool {
        if (!str_contains($msg, 'header')) {
            $problems[] = $msg;
        }
        return true;
    });
    ob_start();
    try {
        $fn();
    } catch (Throwable $e) {
        $problems[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $problems ? 'HATA: ' . implode(' | ', $problems) : $html;
};
$mmXp = static function (string $html): DOMXPath {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8">' . $html);
    libxml_clear_errors();
    return new DOMXPath($doc);
};
$mmPath = static fn (string $u): string => '/' . ltrim(substr($u, strlen(rtrim(path('/'), '/'))), '/');
// Mobil menü özeti: üst düzey öğeler [etiket => ['tur' => details|link, 'acik' => bool, 'alt' => [kategori => açık mı], 'tum' => metin|null]]
$mmOzet = static function (DOMXPath $xp) use ($mmPath): array {
    $nav = $xp->query('//div[@id="mnav"]//nav[@aria-label="Mobil menü"]')->item(0);
    if (!$nav) {
        return ['HATA' => 'mobil menü yok'];
    }
    $o = [];
    foreach ($nav->childNodes as $n) {
        if (!$n instanceof DOMElement) {
            continue;
        }
        if ($n->tagName === 'details') {
            $sum = $xp->query('./summary', $n)->item(0);
            $alt = [];
            foreach ($xp->query('./details', $n) as $d) {
                $alt[trim((string) $xp->query('./summary', $d)->item(0)?->textContent)] = $d->hasAttribute('open');
            }
            $tum = $xp->query('./a[contains(@class,"mnav-all")] | ./ul/li/a[strong]', $n)->item(0);
            $o[trim((string) $sum?->textContent)] = [
                'tur' => 'details', 'sinif' => $n->getAttribute('class'), 'acik' => $n->hasAttribute('open'),
                'ilk' => $n->firstElementChild?->tagName, 'aria' => $sum?->hasAttribute('aria-expanded'),
                'alt' => $alt, 'tum' => $tum ? trim($tum->textContent) : null, 'tumHref' => $tum ? $mmPath($tum->getAttribute('href')) : null,
            ];
        } elseif ($n->tagName === 'a') {
            $o[trim($n->textContent)] = ['tur' => 'link', 'sinif' => $n->getAttribute('class')];
        } else {
            $o['?' . $n->tagName] = ['tur' => $n->tagName, 'sinif' => $n->getAttribute('class')];
        }
    }
    return $o;
};

Menu::forgetSections();
Cache::forget('menu');
$mmToolCount = count(App\Core\Tools::active());
$mmCats = array_map(static fn (array $c): string => (string) $c['category']['name'], Menu::toolColumns());
$mmOranCats = array_column(Menu::sectionColumns('oranlar'), 'name');

// Ana sayfa: tüm bölümler kapalı details, kategori başlığı (<p class="mnav-h">) kalmadı
$xp = $mmXp($mmRender('/', static fn () => (new App\Controllers\HomeController())->index(new Request())));
$o = $mmOzet($xp);
$eq('mobil menü: eski kategori başlığı yok', $xp->query('//div[@id="mnav"]//p[contains(@class,"mnav-h")]')->length, 0);
foreach (['Araçlar', 'Oranlar', 'Kaynaklar'] as $b) {
    $eq("mobil menü (ana sayfa): $b açılır-kapanır bölüm, kapalı, summary ilk çocuk, aria-expanded eklenmemiş",
        [$o[$b]['tur'] ?? null, $o[$b]['sinif'] ?? null, $o[$b]['acik'] ?? null, $o[$b]['ilk'] ?? null, $o[$b]['aria'] ?? null],
        ['details', 'mnav-sec', false, 'summary', false]);
}
$eq('mobil menü: üst düzeyde yalnız bölüm (details) ya da tek bağlantı', array_values(array_diff(array_unique(array_column($o, 'tur')), ['details', 'link'])), []);
$eq('mobil menü: Araçlar içinde kategori akordeonu (kapalı) + "Tüm araçlar (N)" bölümün içinde',
    [$o['Araçlar']['alt'] ?? null, $o['Araçlar']['tum'] ?? null, $o['Araçlar']['tumHref'] ?? null],
    [array_fill_keys($mmCats, false), 'Tüm araçlar (' . $mmToolCount . ')', '/araclar']);
$eq('mobil menü: Oranlar içinde kategori akordeonu + "Tüm oranlar ve parametreler (N)"',
    [array_keys($o['Oranlar']['alt'] ?? []), (bool) preg_match('/^Tüm oranlar ve parametreler \(\d+\)$/u', (string) ($o['Oranlar']['tum'] ?? ''))], [$mmOranCats, true]);
$eq('mobil menü: Kaynaklar düz liste + "Tümü" bağlantısı yok/var tutarlı (alt akordeon yok)', $o['Kaynaklar']['alt'] ?? null, []);
$eq('mobil menü: iki seviyeden derin akordeon yok', $xp->query('//div[@id="mnav"]//details//details//details')->length, 0);

// Araç sayfası: Araçlar ve aracın kategorisi açık, diğer kategoriler ve bölümler kapalı; bağlantı aria-current
$xp = $mmXp($mmRender('/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama')));
$o = $mmOzet($xp);
$acik = array_keys(array_filter($o['Araçlar']['alt'] ?? []));
$eq('mobil menü (araç sayfası): Araçlar açık, yalnız aracın kategorisi açık, Oranlar/Kaynaklar kapalı',
    [$o['Araçlar']['acik'] ?? null, count($acik), $o['Oranlar']['acik'] ?? null, $o['Kaynaklar']['acik'] ?? null], [true, 1, false, false]);
$eq('mobil menü (araç sayfası): geçerli araç bağlantısı açık kategoride ve aria-current',
    $xp->query('//div[@id="mnav"]//details[@open]/details[@open]//a[@aria-current="page"][@href="' . path('/araclar/kdv-hesaplama') . '"]')->length, 1);

// Kategori sayfası: Araçlar + o kategori açık
$cat = Menu::toolColumns()[1] ?? Menu::toolColumns()[0];
$xp = $mmXp($mmRender('/kategori/' . $cat['category']['slug'], static fn () => (new App\Controllers\ToolController())->category(new Request(), (string) $cat['category']['slug'])));
$o = $mmOzet($xp);
$eq('mobil menü (kategori sayfası): Araçlar ve yalnız o kategori açık',
    [$o['Araçlar']['acik'] ?? null, array_keys(array_filter($o['Araçlar']['alt'] ?? []))], [true, [(string) $cat['category']['name']]]);

// /araclar: Araçlar açık, kategoriler kapalı, "Tüm araçlar" aria-current
$xp = $mmXp($mmRender('/araclar', static fn () => (new App\Controllers\ToolController())->hub(new Request())));
$o = $mmOzet($xp);
$eq('mobil menü (/araclar): bölüm açık, kategoriler kapalı, Tüm araçlar aria-current',
    [$o['Araçlar']['acik'] ?? null, array_filter($o['Araçlar']['alt'] ?? []), $xp->query('//div[@id="mnav"]//a[contains(@class,"mnav-all")][@aria-current="page"]')->length], [true, [], 1]);

// Oran sayfası: Oranlar + kategorisi açık, Araçlar kapalı
$xp = $mmXp($mmRender('/oranlar/asgari-ucret', static fn () => (new App\Controllers\PageController())->inSection(new Request(), 'asgari-ucret')));
$o = $mmOzet($xp);
$eq('mobil menü (oran sayfası): Oranlar ve tek kategorisi açık, Araçlar kapalı',
    [$o['Oranlar']['acik'] ?? null, count(array_filter($o['Oranlar']['alt'] ?? [])), $o['Araçlar']['acik'] ?? null], [true, 1, false]);

// Kaynaklar altındaki sayfa (rehber dizini): Kaynaklar açık
$xp = $mmXp($mmRender('/rehber', static fn () => (new App\Controllers\PageController())->hub(new Request())));
$o = $mmOzet($xp);
$eq('mobil menü (/rehber): Kaynaklar açık, diğerleri kapalı', [$o['Kaynaklar']['acik'] ?? null, $o['Araçlar']['acik'] ?? null, $o['Oranlar']['acik'] ?? null], [true, false, false]);

// CSS: chevron/açılma animasyonu hareket azaltma tercihine uyar; bölüm başlığı odak halkası görünür
$css = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
$eq('mobil menü CSS: prefers-reduced-motion altında .mnav geçişleri kapalı', (bool) preg_match('/prefers-reduced-motion:\s*reduce\)\s*\{[^}]*\.mnav[^{]*\{[^}]*transition:\s*none/s', $css), true);
$eq('mobil menü CSS: summary odak halkası', (bool) preg_match('/\.mnav summary:focus-visible\s*\{[^}]*outline/', $css), true);

// Menü düğmesinde iki simge (☰ / X; CSS aria-expanded'e göre gösterir); açıkken arka plan inert + kaydırma kilidi (site.js)
$xp = $mmXp($mmRender('/rehber', static fn () => (new App\Controllers\PageController())->hub(new Request())));
$mmBtn = $xp->query('//button[@data-mnav]')->item(0);
$mmUse = $mmBtn ? array_map(static fn ($u) => (string) $u->getAttribute('href'), iterator_to_array($xp->query('.//use', $mmBtn))) : [];
$js = (string) file_get_contents(ROOT_PATH . '/assets/js/site.js');
$eq('mobil menü: düğmede menü + kapat simgesi, CSS X geçişi, JS inert/kilit/Esc odak', [
    count(array_filter($mmUse, static fn ($h) => str_ends_with($h, '#menu'))), count(array_filter($mmUse, static fn ($h) => str_ends_with($h, '#close'))),
    (bool) preg_match('/\[data-mnav\]\[aria-expanded="true"\] \.ico-close\{display:inline-block\}/', $css),
    (bool) preg_match('/html\.mnav-acik\{[^}]*overflow:hidden/', $css),
    str_contains($js, "el.inert = open") && str_contains($js, "getElementById('icerik')") && str_contains($js, ".site-footer"),
    (bool) preg_match("/e\.key === 'Escape' && mbtn && mnav\?\.classList\.contains\('is-open'\)\) \{ setMnav\(false\); mbtn\.focus\(\); \}/", $js),
], [1, 1, true, true, true, true]);

// Kaydırma kilidi yalnız html'de. html'in overflow'u görünür değilken body'ye verilen overflow pencereye aktarılmaz; body kendi
// kaydırma kutusu olur ve yapışkan üst bilgi (.site-header, body'nin çocuğu) body'nin 0'daki kaydırmasına göre konumlanır: aşağı
// kaydırılmış sayfada menü ve X düğmesi ekranın üstünde, görünmeyen yerde açılır, arka plan inert olduğu için sayfa kilitlenir.
// Ön yüz CSS'inde body'yi seçen (son bileşiği body olan) hiçbir kural overflow vermemeli. Tarayıcıda: dev/tarayici/mobil-menu.py.
$mmBodyOverflow = [];
foreach (glob(ROOT_PATH . '/assets/css/*.css') ?: [] as $mmCssFile) {
    if (in_array(basename($mmCssFile), ['admin.css', 'kurulum.css'], true)) {
        continue;
    }
    $mmSrc = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($mmCssFile));
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $mmSrc, $mmRules, PREG_SET_ORDER);
    foreach ($mmRules as [, $mmSel, $mmDecl]) {
        if (!preg_match('/(^|;)\s*overflow(-[xy])?\s*:\s*(?!visible)/', trim($mmDecl))) {
            continue;
        }
        foreach (explode(',', $mmSel) as $mmOne) {
            if (preg_match('/(^|[\s>+~])body(?![\w-])[^\s>+~]*$/', trim($mmOne))) {
                $mmBodyOverflow[] = basename($mmCssFile) . ': ' . trim($mmOne);
            }
        }
    }
}
$eq('mobil menü CSS: body\'ye overflow verilmez (yapışkan üst bilgi body kaydırmasına bağlanmasın)', $mmBodyOverflow, []);
$eq('mobil menü CSS: yüksekliği üst bilgi kenarlığını ve çerez bandını düşer (sayfa sonunda üst bilgi yukarı itilmez, son öğe bandın altında kalmaz)', [
    (bool) preg_match('/\.mnav\{[^}]*max-height:calc\(100dvh - var\(--header-h\) - 1px - var\(--mnav-alt\)\)/', $css),
    (bool) preg_match('/html\.has-cookie-bar \.mnav\{--mnav-alt:var\(--cookie-h/', $css),
], [true, true]);
