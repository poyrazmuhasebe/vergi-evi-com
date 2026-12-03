<?php
declare(strict_types=1);

/**
 * Teknik SEO (2026-12, docs/seo/SEO_PLANI.md Departman A): tek @graph JSON-LD, araç WebPage/WebApplication bağları, Article alanları,
 * vergi dairesi sayfalaması (index + kendi canonical'ı), parametreli araç adresleri noindex, robots.txt, sitemap lastmod
 * (content_updated_at; changefreq/priority yok), içerik tarihi kuralları, yılsız oran adresleri, favicon/logo/IndexNow dosyaları,
 * açıklama üst sınırı. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\SeoController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Tools;

$stKeepGet = $_GET;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$stRender = static function (string $uri, array $get, callable $fn): string {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['QUERY_STRING'] = http_build_query($get);
    $_GET = $get;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $fn();
    } catch (Throwable) {
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
/** @return array{0:int, 1:array<string, array>} [ld+json blok sayısı, @type => düğüm] */
$stGraph = static function (string $html): array {
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $nodes = [];
    foreach ($m[1] as $json) {
        $d = json_decode($json, true);
        foreach (is_array($d) ? ($d['@graph'] ?? []) : [] as $n) {
            $nodes[(string) ($n['@type'] ?? '')] ??= $n;
        }
    }
    return [count($m[1]), $nodes];
};
$stMeta = static function (string $html, string $re): string {
    return preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
};
$stTool = static function (string $slug, array $get = []) use ($stRender): string {
    $t = Tools::bySlug($slug);
    return $t ? $stRender('/araclar/' . $slug, $get, static fn () => (new App\Controllers\ToolController())->show(new Request(), $t)) : '';
};
$org = url('/') . '#organization';

// Seo::graph: tek blok, @context yalnız kökte, kimliksiz BreadcrumbList/FAQPage'e sayfa adresli @id; panel şeması grafiğe katılır
$stS = new Seo();
$stS->canonical = '/x';
$stS->breadcrumbs([['Ana Sayfa', '/'], ['X', '/x']])->faq([['q' => 'S?', 'a' => 'C.']]);
$stS->customSchema = '{"@context":"https://schema.org","@type":"Thing","name":"özel"}';
$stG = $stS->graph();
$eq('graph: tek @graph, düğüm kimlikleri', [
    $stG['@context'] ?? null, count($stG['@graph'] ?? []), $stG['@graph'][0]['@id'] ?? null, $stG['@graph'][1]['@id'] ?? null,
    isset($stG['@graph'][0]['@context']), $stG['@graph'][2]['name'] ?? null, substr_count($stS->render(), 'application/ld+json'),
], ['https://schema.org', 3, url('/x') . '#breadcrumb', url('/x') . '#faq', false, 'özel', 1]);

// Araç sayfası: tek blok; WebPage → WebApplication/Breadcrumb/FAQ @id bağları; publisher yalnız #organization; unvan yok
$stH = $stTool('kdv-hesaplama');
[$stN, $stT] = $stGraph($stH);
$stP = url('/araclar/kdv-hesaplama');
$eq('araç JSON-LD: tek @graph ve bağlar', [
    $stN, $stT['WebPage']['@id'] ?? null, $stT['WebPage']['mainEntity']['@id'] ?? null, $stT['WebPage']['breadcrumb']['@id'] ?? null,
    $stT['WebPage']['isPartOf']['@id'] ?? null, $stT['WebApplication']['@id'] ?? null, $stT['WebApplication']['publisher'] ?? null,
    $stT['BreadcrumbList']['@id'] ?? null, $stT['FAQPage']['@id'] ?? null, $stT['FAQPage']['isPartOf']['@id'] ?? null,
    isset($stT['WebPage']['reviewedBy']['jobTitle']), preg_match('/mali müşavir|SMMM/iu', $stH) === 1 && preg_match('/mali müşavir|SMMM/iu', json_encode($stT, JSON_UNESCAPED_UNICODE)) === 1,
], [1, $stP . '#webpage', $stP . '#app', $stP . '#breadcrumb', url('/') . '#website', $stP . '#app', Seo::orgRef(),
    $stP . '#breadcrumb', $stP . '#faq', $stP . '#webpage', false, false]);
// Başvurulan Organization düğümü her sayfanın grafiğinde (ad + url + logo); kimliksiz kurum publisher'ı #organization'a bağlanır
$stS2 = new Seo();
$stS2->canonical = '/y';
$stS2->addSchema(['@type' => 'CollectionPage', 'name' => 'Y', 'publisher' => ['@type' => 'Organization', 'name' => 'Site Adı']]);
$stG2 = $stS2->graph()['@graph'] ?? [];
$eq('Organization düğümü ve sayfa @id', [
    $stT['Organization']['@id'] ?? null, !empty($stT['Organization']['url']), $stT['Organization']['name'] ?? null,
    $stG2[0]['@id'] ?? null, $stG2[0]['publisher']['@id'] ?? null, $stG2[1]['@type'] ?? null, count($stG2),
], [$org, true, Seo::orgRef()['name'], url('/y') . '#webpage', $org, 'Organization', 2]);

// İçerik tarihi: dateModified ve sitemap lastmod content_updated_at'ten (updated_at toplu güncellemeyi yansıtmaz)
$stDb = Database::instance();
$stKeep = $stDb->fetch('SELECT updated_at, content_updated_at FROM tools WHERE slug = ?', ['kdv-hesaplama']);
$stDb->query('UPDATE tools SET updated_at = ?, content_updated_at = ? WHERE slug = ?', ['2026-12-01 10:00:00', '2026-01-15 09:00:00', 'kdv-hesaplama']);
Tools::flush();
[, $stT2] = $stGraph($stTool('kdv-hesaplama'));
$stXml = SeoController::sitemapXml();
$stDb->query('UPDATE tools SET updated_at = ?, content_updated_at = ? WHERE slug = ?', [$stKeep['updated_at'], $stKeep['content_updated_at'], 'kdv-hesaplama']);
Tools::flush();
$eq('içerik tarihi: dateModified/lastmod content_updated_at', [
    substr((string) ($stT2['WebApplication']['dateModified'] ?? ''), 0, 10), substr((string) ($stT2['WebPage']['dateModified'] ?? ''), 0, 10),
    str_contains($stXml, '<loc>' . $stP . '</loc><lastmod>2026-01-15</lastmod>'),
    str_contains($stXml, 'changefreq'), str_contains($stXml, 'priority'), (bool) preg_match('#<loc>' . preg_quote(url('/'), '#') . '</loc><lastmod>#', $stXml),
], ['2026-01-15', '2026-01-15', true, false, false, true]);
$eq('içerik tarihi: yalnız içerik alanları değişince', [
    Seo::contentChanged(['content' => "a\r\n", 'sort_order' => 1], ['content' => "a\n", 'sort_order' => 2]),
    Seo::contentChanged(['short_desc' => 'a'], ['short_desc' => 'b']), Seo::contentChanged(null, []),
    Seo::contentDate(['content_updated_at' => null, 'updated_at' => '2026-02-02 00:00:00']), Seo::contentDate([]),
], [false, true, true, '2026-02-02 00:00:00', null]);

// Vergi dairesi kodları: süzgeçsiz ?sayfa=N dizine açık, canonical kendi adresi; arama/il süzgeci noindex
$stV1 = $stTool('vergi-dairesi-kodlari', ['sayfa' => '2']);
// Süzgeç tek sayfalık sonuç verir: ?sayfa=1 (sayfa=2 son sayfadan büyük olur ve 301 + exit ile test sürecini bitirirdi)
$stV2 = $stTool('vergi-dairesi-kodlari', ['sayfa' => '1', 'q' => 'kadıköy']);
$stV3 = $stTool('vergi-dairesi-kodlari', ['sayfa' => '1']);
$stRob = '#<meta name="robots" content="([^"]*)"#';
$stCan = '#<link rel="canonical" href="([^"]*)"#';
$eq('vergi dairesi sayfalaması', [
    $stMeta($stV1, $stRob), $stMeta($stV1, $stCan), str_contains($stMeta($stV1, '#<title>([^<]*)</title>#'), '(Sayfa 2)'),
    str_starts_with($stMeta($stV1, '#<meta name="description" content="([^"]*)"#'), 'Sayfa 2 / '),
    $stMeta($stV2, $stRob), $stMeta($stV3, $stCan),
], ['index,follow', url('/araclar/vergi-dairesi-kodlari') . '?sayfa=2', true, true, 'noindex,follow', url('/araclar/vergi-dairesi-kodlari')]);

// Parametreli araç adresleri (tevkifat ?kod=, hesap girdileri) noindex; izleme parametresi ve ?donem= dizine açık
$eq('parametreli araç adresleri', [
    $stMeta($stTool('kdv-tevkifat-hesaplama', ['kod' => '601']), $stRob),
    $stMeta($stTool('kdv-tevkifat-hesaplama', ['utm_source' => 'x']), $stRob),
    $stMeta($stTool('kdv-hesaplama', ['donem' => '2026']), $stRob),
], ['noindex,follow', 'index,follow', 'index,follow']);

// Oran sayfası: Article (yazar kurum, yayın/içerik tarihi, görsel), og:type article
$stA = $stRender('/oranlar/asgari-ucret', [], static fn () => (new App\Controllers\PageController())->inSection(new Request(), 'asgari-ucret'));
[$stAN, $stAT] = $stGraph($stA);
$stArt = $stAT['Article'] ?? [];
$eq('Article alanları', [
    $stAN, $stArt['author']['@id'] ?? null, $stArt['author']['@type'] ?? null, $stArt['publisher'] ?? null,
    !empty($stArt['datePublished']), !empty($stArt['dateModified']), !empty($stArt['image'][0]), $stArt['mainEntityOfPage']['@id'] ?? null,
    $stMeta($stA, '#<meta property="og:type" content="([^"]*)"#'), str_contains($stA, 'property="article:modified_time"'),
], [1, $org, 'Organization', Seo::orgRef(), true, true, true, url('/oranlar/asgari-ucret'), 'article', true]);
$eq('Article: datePublished ≤ dateModified', strtotime((string) ($stArt['datePublished'] ?? '')) <= strtotime((string) ($stArt['dateModified'] ?? '')), true);

// Yayın tarihi doldurma: taşınan sayfada eski slug'ın git tarihi (taşıma günü değil); hiçbir zaman içerik tarihinden sonra değil;
// önceden yazılmış ters tarih düzeltilir
$stPk = $stDb->fetchAll('SELECT id, published_at, updated_at FROM pages');
$stDb->query('UPDATE pages SET published_at = NULL, updated_at = ? WHERE slug = ?', ['2026-12-31 00:00:00', 'asgari-ucret']);
$stDb->query('UPDATE pages SET published_at = NULL, updated_at = ? WHERE slug = ?', ['2026-01-01 00:00:00', 'kira-artis-orani']);
$stDb->query('UPDATE pages SET published_at = ?, updated_at = ? WHERE slug = ?', ['2026-11-30 00:00:00', '2026-11-29 00:00:00', 'yi-ufe-endeksi']);
Seo::backfillContentDates($stDb);
$stPub = static fn (string $slug): string => (string) $stDb->value('SELECT published_at FROM pages WHERE slug = ?', [$slug]);
$eq('yayın tarihi doldurma', [
    $stPub('asgari-ucret') <= '2026-12-31 00:00:00', // açık repo: sürüm başına tek commit, git tarihi taşıma gününü göstermez
    $stPub('kira-artis-orani') <= '2026-01-01 00:00:00', $stPub('yi-ufe-endeksi'),
    (int) $stDb->value('SELECT COUNT(*) FROM pages WHERE published_at IS NULL OR published_at > updated_at'),
], [true, true, '2026-11-29 00:00:00', 0]);
foreach ($stPk as $r) {
    $stDb->query('UPDATE pages SET published_at = ?, updated_at = ? WHERE id = ?', [$r['published_at'], $r['updated_at'], $r['id']]);
}

// Yılsız oran adresleri: kalıcı slug veritabanında, eskisi taşınma tablosunda
$stOld = [];
foreach (Seo::MOVED_PAGES as $sec => $map) {
    foreach ($map as $old => $new) {
        $stOld[] = [(bool) $stDb->value('SELECT 1 FROM pages WHERE slug = ? AND section = ?', [$new, $sec]),
            (bool) $stDb->value('SELECT 1 FROM pages WHERE slug = ?', [$old]), Seo::movedSlug($sec, $old) === $new];
    }
}
$eq('yılsız oran adresleri', array_unique(array_map('json_encode', $stOld)), [json_encode([true, false, true])]);

// robots.txt: /hata-bildir? taranmaz; /arama yalnız noindex (çifte engel yok)
$stKeepR = [Settings::get('site_indexing', '1'), Settings::get('robots_txt')];
$stDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['1', 'site_indexing']);
$stDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['', 'robots_txt']);
Settings::flush();
$stR = SeoController::robotsText();
$stDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$stKeepR[0], 'site_indexing']);
$stDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$stKeepR[1], 'robots_txt']);
Settings::flush();
$eq('robots.txt', [str_contains($stR, "Disallow: /hata-bildir?\n"), str_contains($stR, 'Disallow: /arama'), str_contains($stR, 'Disallow: /kurum-numaralari?talep=')],
    [true, false, true]);

// Organization: 512×512 PNG logo, sameAs yalnız ayar doluysa; açıklama üst sınırı
$stOrg = Seo::organizationSchema();
$eq('Organization logo ve sameAs', [$stOrg['logo']['width'] ?? null, str_ends_with((string) ($stOrg['logo']['url'] ?? ''), 'logo-512.png'), isset($stOrg['sameAs'])],
    [512, true, false]);
$stLong = str_repeat('kelime ', 40);
$eq('açıklama ≤ 160 karakter', [mb_strlen(Seo::clip($stLong)) <= 160, str_ends_with(Seo::clip($stLong), '…'), Seo::clip('kısa'), mb_strlen(Seo::clip(str_repeat('a', 300)))],
    [true, true, 'kısa', 160]);

// Statik dosyalar: /favicon.ico (16/32/48), logo PNG 512, IndexNow anahtar dosyası (adı = içeriği, 32 hex)
$stIco = (string) @file_get_contents(ROOT_PATH . '/favicon.ico');
$stPng = @getimagesize(ROOT_PATH . '/assets/img/brand/logo-512.png') ?: [0, 0];
$stKeys = array_values(array_filter(glob(ROOT_PATH . '/*.txt') ?: [], static fn ($f) => (bool) preg_match('#/[0-9a-f]{32}\.txt$#', $f)));
$eq('favicon.ico, logo PNG, IndexNow anahtarı', [
    substr($stIco, 0, 4) === "\0\0\1\0", strlen($stIco) >= 6 ? unpack('v', substr($stIco, 4, 2))[1] : 0, [$stPng[0], $stPng[1]],
    min(count($stKeys), 1) === count($stKeys) ? 1 : 0, $stKeys ? trim((string) file_get_contents($stKeys[0])) === basename($stKeys[0], '.txt') : true, // açık repo: IndexNow anahtarı kuruluma özgü, depoda yok
], [true, 3, [512, 512], 1, true]);

$_GET = $stKeepGet;

// Denetim C10: kesmede "…" önünde nokta/virgül/tire kalmaz; çok baytlı harf (ğ, ş, ı) bozulmaz
$stNokta = str_repeat('Kelime ', 18) . 'sonu geldi. ' . str_repeat('Devam ', 30);
$stCik = Seo::clip($stNokta);
$eq('açıklama kesmesi: "…" önünde nokta yok, UTF-8 geçerli', [str_contains($stCik, '.…'), str_contains($stCik, ',…'), mb_check_encoding(Seo::clip(str_repeat('ağış ', 60)), 'UTF-8'),
    (bool) preg_match('/[.,;:\-–\s]…$/u', Seo::clip(str_repeat('abc. ', 60)))], [false, false, true, false]);
