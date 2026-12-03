<?php
declare(strict_types=1);

/**
 * Oranlar kategorili mega menüsü ve /oranlar gruplu dizini (docs/planlar/oranlar-mega-menu.md, arayüz):
 * masaüstü mega menü + mobil akordeon sütunları Menu::sectionColumns ile aynı, kategori başlıkları /oranlar#<slug> çapasına gider
 * ve çapalar /oranlar'daki h2 id'leriyle eşleşir; menüden gizli sayfa (parametre merkezi) yalnız alt "Tüm oranlar…" sayısında;
 * kategorisiz bölüm (rehber) düz açılır listede kalır; araç mega menüsü aynı ortak şablonla (partials/mega-menu) çıkar.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\Menu;
use App\Core\Request;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$omRender = static function (string $uri, callable $fn): string {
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
$omXp = static function (string $html): DOMXPath {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8">' . $html);
    libxml_clear_errors();
    return new DOMXPath($doc);
};
$omPath = static fn (string $u): string => '/' . ltrim(substr($u, strlen(rtrim(path('/'), '/'))), '/');
$omHub = static fn (): string => $omRender('/oranlar', static fn () => (new App\Controllers\PageController())->hub(new Request()));

Menu::forgetSections();
Cache::forget('menu');
$omCols = Menu::sectionColumns('oranlar');
$omAll = Menu::sectionColumns('oranlar', true);
$omDb = Database::instance();
$omActive = (int) $omDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1");
$omHidden = (int) $omDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1 AND show_in_menu = 0");
$eq('oran menü: 4 kategori (Diğer yok)', array_column($omCols, 'slug'), ['ucret-sgk', 'vergi-harclar', 'enflasyon-endeks-faiz', 'muhasebe']);

$html = $omHub();
$eq('oran menü: /oranlar uyarısız', str_starts_with($html, 'HATA'), false);
$xp = $omXp($html);
$panel = $xp->query('//li[contains(@class,"dd-mega")][a[@href="' . path('/oranlar') . '"]]/div[contains(@class,"mega")]')->item(0);
$eq('oran menü: masaüstü mega panel var', $panel !== null, true);
if ($panel) {
    $heads = array_map(static fn ($a) => $omPath($a->getAttribute('href')), iterator_to_array($xp->query('.//p[@class="mega-h"]/a', $panel)));
    $eq('oran menü: 4 kategori başlığı, /oranlar#çapa', $heads, ['/oranlar#ucret-sgk', '/oranlar#vergi-harclar', '/oranlar#enflasyon-endeks-faiz', '/oranlar#muhasebe']);
    $links = array_map(static fn ($a) => $omPath($a->getAttribute('href')), iterator_to_array($xp->query('.//div[@class="mega-col"]//li/a', $panel)));
    $exp = [];
    foreach ($omCols as $c) {
        foreach ($c['pages'] as $p) {
            $exp[] = $p['url'];
        }
    }
    $eq('oran menü: sütunlarda menüde gösterilen tüm sayfalar, sırasıyla (gizli = ' . $omHidden . ')', [$links, count($links)], [$exp, $omActive - $omHidden]);
    $eq('oran menü: sütunlarda "Tümü" bağlantısı yok', $xp->query('.//li[@class="mega-more"]', $panel)->length, 0);
    $all = $xp->query('./a[@class="all"]', $panel)->item(0);
    $eq('oran menü: alt bağlantı → /oranlar, tüm aktif sayfa sayısı, aria-current (/oranlar)',
        [$all ? $omPath($all->getAttribute('href')) : '', $all ? trim($all->textContent) : '', $all ? $all->getAttribute('aria-current') : ''],
        ['/oranlar', 'Tüm oranlar ve parametreler (' . $omActive . ') →', 'page']);
    $li = $panel->parentNode;
    $eq('oran menü: data-dd + tetikleyici aria-controls + is-current', [$li->hasAttribute('data-dd'), $xp->query('./a[@data-dd-trigger]', $li)->item(0)?->getAttribute('aria-controls') === $panel->getAttribute('id'),
        str_contains($li->getAttribute('class'), 'is-current')], [true, true, true]);
    $style = $panel->getAttribute('style');
    $eq('oran menü: --mega-cols 4 sütun (1024–1199: 4)', $style, '--mega-cols:4;--mega-cols-md:4');
}
// Çapalar /oranlar'daki kategori h2 id'leriyle eşleşir; sayfalar h3, sıra menüyle aynı (gizli sayfalar dahil)
$ids = array_map(static fn ($h) => $h->getAttribute('id'), iterator_to_array($xp->query('//main//section[contains(@class,"sec-group")]/h2[@id]')));
$eq('oran dizini: h2 id = kategori slug (menü çapaları)', $ids, array_column($omAll, 'slug'));
$h3 = array_map(static fn ($a) => $omPath($a->getAttribute('href')), iterator_to_array($xp->query('//main//section[contains(@class,"sec-group")]//h3/a')));
$expAll = [];
foreach ($omAll as $c) {
    foreach ($c['pages'] as $p) {
        $expAll[] = $p['url'];
    }
}
$omHid = array_column(Menu::sectionHidden('oranlar'), 'url');
$eq('oran dizini: gruplar + giriş kartı = tüm aktif sayfalar, menü sırasıyla', [$h3, count($h3) + count($omHid)], [$expAll, $omActive]);
$feat = array_map(static fn ($a) => $omPath($a->getAttribute('href')), iterator_to_array($xp->query('//main//a[contains(@class,"sec-feature")]')));
$eq('oran dizini: gizli kategorisiz sayfa (parametre merkezi) "Diğer" yerine kategorilerin üstünde kart', [$feat, $omHid, in_array(Menu::OTHER_SLUG, array_column($omAll, 'slug'), true),
    $xp->query('//main//a[contains(@class,"sec-feature")]/following::nav[@aria-label="Kategoriler"]')->length], [['/oranlar/parametre-merkezi'], ['/oranlar/parametre-merkezi'], false, 1]);
$eq('oran dizini: tek h1, sayfa başlıkları h2 değil', [$xp->query('//main//h1')->length, $xp->query('//main//ul[@class="rate-list"]//h2')->length], [1, 0]);
preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
$list = null;
foreach ($m[1] as $j) {
    foreach ((array) (json_decode($j, true)['@graph'] ?? [json_decode($j, true)]) as $n) {
        if (($n['@type'] ?? '') === 'CollectionPage') {
            $list = $n['mainEntity'] ?? null;
        }
    }
}
$eq('oran dizini: ItemList görünen sırayla', [$list['numberOfItems'] ?? null, array_column($list['itemListElement'] ?? [], 'url')],
    [$omActive, array_map(static fn ($u) => url($u), array_merge($omHid, $expAll))]);

// Mobil akordeon: açılır-kapanır Oranlar bölümü (details.mnav-sec) + içte kategori başına <details>, aynı bağlantılar; alt "Tüm oranlar…"
// (bölüm yapısının ayrıntısı dev/tests/_mobil_menu.php)
$mob = $xp->query('//div[@id="mnav"]//details[@class="mnav-sec"]/summary[normalize-space()="Oranlar"]')->item(0);
$eq('oran mobil: kategori başlığı var', $mob !== null, true);
if ($mob) {
    $subs = [];
    $mLinks = [];
    for ($n = $mob->nextSibling; $n; $n = $n->nextSibling) {
        if ($n instanceof DOMElement && $n->tagName === 'details') {
            $subs[] = trim($xp->query('./summary', $n)->item(0)->textContent);
            foreach ($xp->query('.//a', $n) as $a) {
                $mLinks[] = $omPath($a->getAttribute('href'));
            }
        } elseif ($n instanceof DOMElement) {
            $eq('oran mobil: alt bağlantı', [$n->getAttribute('class'), $omPath($n->getAttribute('href')), trim($n->textContent)],
                ['mnav-link mnav-all', '/oranlar', 'Tüm oranlar ve parametreler (' . $omActive . ')']);
            break;
        }
    }
    $eq('oran mobil: akordeon kategorileri + bağlantılar', [$subs, $mLinks], [array_column($omCols, 'name'), $exp ?? []]);
}

// Bir oran sayfasında: bağlantı aria-current, üst öğe is-current
$xp2 = $omXp($omRender('/oranlar/asgari-ucret', static fn () => (new App\Controllers\PageController())->inSection(new Request(), 'asgari-ucret')));
$eq('oran menü: geçerli sayfa aria-current (masaüstü + mobil)', $xp2->query('//a[@aria-current="page"][@href="' . path('/oranlar/asgari-ucret') . '"]')->length, 2);

// Araç mega menüsü aynı ortak şablonla: kategori "Tümü (N)" + "Tüm araçlar (N) →"
$tp = $xp->query('//li[contains(@class,"dd-mega")][a[@href="' . path('/araclar') . '"]]/div[contains(@class,"mega")]')->item(0);
$eq('araç menü: ortak şablon (mega-more her sütunda, alt bağlantı)', $tp ? [$xp->query('.//div[@class="mega-col"]', $tp)->length === $xp->query('.//li[@class="mega-more"]', $tp)->length,
    (bool) preg_match('/^Tüm araçlar \(\d+\) →$/u', trim((string) $xp->query('./a[@class="all"]', $tp)->item(0)?->textContent))] : null, [true, true]);

// 3'ten az sütunlu bölüm (rehber: 0071 ile 2 konu) → düz açılır liste (dd-list), mega yok (main.php; 2 sütunlu mega boş görünür)
Menu::forgetSections();
$eq('rehber: 3\'ten az konu sütunu', count(Menu::sectionColumns('rehber')) < 3, true);
$omDb->query("INSERT INTO menu_items (location, label, url, item_type, parent_id, sort_order, is_active, new_tab) VALUES ('header', 'Rehber bölümü', '/rehber', 'section', 0, 99, 1, 0)");
$rid = (int) $omDb->value("SELECT MAX(id) FROM menu_items WHERE label = 'Rehber bölümü'");
Cache::forget('menu');
$xp3 = $omXp($omHub());
$rli = $xp3->query('//nav[@class="nav"]//li[a[@aria-controls="dd-' . $rid . '"]]')->item(0);
$eq('rehber: düz liste (dd-list), tüm sayfalar + "Tümü: …" bağlantısı', $rli ? [$rli->getAttribute('class'), $xp3->query('.//div[contains(@class,"dd-list")]//li/a', $rli)->length, trim((string) $xp3->query('.//a[@class="all"]', $rli)->item(0)?->textContent)] : null,
    ['dd', count(Menu::sectionLinks('rehber')), 'Tümü: Rehber bölümü →']);
$omDb->query('DELETE FROM menu_items WHERE id = ?', [$rid]);
Cache::forget('menu');
// Rehber dizini okuma listesi (kategori grubu yok; ayrıntı dev/tests/_hub_tasarim.php)
$xp4 = $omXp($omRender('/rehber', static fn () => (new App\Controllers\PageController())->hub(new Request())));
$eq('rehber dizini: okuma listesi (grup yok)', [$xp4->query('//section[contains(@class,"sec-group")]')->length, $xp4->query('//ul[@class="rd-list"]/li/h3')->length > 0], [0, true]);
