<?php
declare(strict_types=1);

/**
 * Dış denetim Departman 2 (SEO) düzeltmeleri (docs/denetim/dis-denetim/D2.md, Aşama 3):
 *  S1  /gom: <link rel="canonical"> yok, meta noindex kalır; og:url ve JSON-LD @id tabanı ($seo->canonical) korunur.
 *  S2a Araç sayfasındaki görünür "Son güncelleme" = JSON-LD dateModified = sitemap lastmod (Seo::contentDate).
 *  S2b Oran sayfası tarihi = metin tarihi ile yer tutucu verisinin (settings / yayındaki param_values) tarihinin en yenisi;
 *      kira/TÜFE sayfasında sabit "Son kontrol" yok (migration 0091, sha256 korumalı).
 *  S3  Açıklama kesmesi tam cümle/yan cümlede, "…" yalnız gerçekten kesilince; 0070 oran sayfaları ve vergi dairesi ?sayfa=N.
 *  S4  Kurum sayfası başlıkları ≤ 60 (seo_meta kurum:<slug>, 0091; panel başlığına dokunulmaz).
 *  S5  .ics yanıtında X-Robots-Tag: noindex (HTTP; yerel sunucu yoksa atlanır).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\PageController;
use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Embed;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Tools;

$ddKeepGet = $_GET;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$ddRender = static function (string $uri, array $get, callable $fn): string {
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
$ddMeta = static fn (string $html, string $re): string => preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
$ddGraph = static function (string $html): array {
    $nodes = [];
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    foreach ($m[1] as $json) {
        $d = json_decode($json, true);
        foreach (is_array($d) ? ($d['@graph'] ?? []) : [] as $n) {
            $nodes[(string) ($n['@type'] ?? '')] ??= $n;
        }
    }
    return $nodes;
};
$ddPage = static fn (string $slug): string => $ddRender('/oranlar/' . $slug, [], static fn () => (new PageController())->inSection(new Request(), $slug));
$ddLastmod = static fn (string $xml, string $path): string => preg_match('#<loc>' . preg_quote(url($path), '#') . '</loc><lastmod>([^<]+)</lastmod>#', $xml, $m) ? $m[1] : '';
$ddDb = Database::instance();

// ---------- S1: gömme sayfası ----------
$ddS = new Seo();
$ddS->canonical = '/araclar/kdv-hesaplama';
$ddS->robots = 'noindex,follow';
$ddS->addSchema(['@type' => 'WebPage', 'name' => 'X']);
$ddS->canonicalLink = false;
$ddH = $ddS->render();
$eq('S1: canonicalLink=false → <link> yok; og:url, robots ve JSON-LD @id korunur', [
    str_contains($ddH, 'rel="canonical"'), str_contains($ddH, '<meta property="og:url" content="' . e(url('/araclar/kdv-hesaplama')) . '">'),
    str_contains($ddH, '<meta name="robots" content="noindex,follow">'), $ddS->pageUrl(), ($ddS->graph()['@graph'][0]['@id'] ?? null),
], [false, true, true, url('/araclar/kdv-hesaplama'), url('/araclar/kdv-hesaplama') . '#webpage']);
$ddS2 = new Seo();
$ddS2->canonical = '/x';
$eq('S1: varsayılan sayfalarda canonical basılır', str_contains($ddS2->render(), '<link rel="canonical" href="' . e(url('/x')) . '">'), true);
$ddTool = static fn (string $slug, bool $embed) => $ddRender(($embed ? '/gom/' : '/araclar/') . $slug, [], static function () use ($slug, $embed): void {
    $c = new App\Controllers\ToolController();
    $embed ? $c->embed(new Request(), $slug) : $c->showBySlug(new Request(), $slug);
});
$ddEmbedActive = new ReflectionProperty(Embed::class, 'active');
$ddE = $ddTool('kdv-hesaplama', true);
$ddEmbedActive->setValue(null, false);
$ddN = $ddTool('kdv-hesaplama', false);
$eq('S1: /gom canonical yok + noindex; normal araç sayfası canonical + index', [
    str_contains($ddE, 'rel="canonical"'), $ddMeta($ddE, '#<meta name="robots" content="([^"]*)"#'),
    $ddMeta($ddN, '#<link rel="canonical" href="([^"]*)"#'), $ddMeta($ddN, '#<meta name="robots" content="([^"]*)"#'),
], [false, 'noindex,follow', url('/araclar/kdv-hesaplama'), 'index,follow']);

// ---------- S2a: araç sayfası görünür tarihi = içerik tarihi ----------
$ddSlugT = 'kdv-hesaplama';
$ddKeepT = $ddDb->fetch('SELECT updated_at, content_updated_at FROM tools WHERE slug = ?', [$ddSlugT]);
$ddDb->query('UPDATE tools SET updated_at = ?, content_updated_at = ? WHERE slug = ?', ['2026-12-01 17:53:13', '2026-11-23 00:52:22', $ddSlugT]);
Tools::flush();
$ddA = $ddTool($ddSlugT, false);
$ddAG = $ddGraph($ddA);
$ddAX = SeoController::sitemapXml();
$ddDb->query('UPDATE tools SET updated_at = ?, content_updated_at = ? WHERE slug = ?', [$ddKeepT['updated_at'], $ddKeepT['content_updated_at'], $ddSlugT]);
Tools::flush();
$eq('S2a: görünür tarih, dateModified ve lastmod aynı (içerik tarihi; toplu updated_at değil)', [
    $ddMeta($ddA, '#Son güncelleme: <time datetime="([^"]+)"#'), str_contains($ddA, '23 Kasım 2026'), str_contains($ddA, '1 Aralık 2026'),
    substr((string) ($ddAG['WebPage']['dateModified'] ?? ''), 0, 10), $ddLastmod($ddAX, '/araclar/' . $ddSlugT),
], ['2026-11-23', true, false, '2026-11-23', '2026-11-23']);

// ---------- S2b: oran sayfası tarihi yer tutucu verisini içerir ----------
$ddKira = $ddDb->fetch('SELECT * FROM pages WHERE slug = ? AND section = ?', ['kira-artis-orani', 'oranlar']);
$ddTufe = $ddDb->fetch('SELECT * FROM pages WHERE slug = ? AND section = ?', ['tufe-endeksi-tablosu', 'oranlar']);
$eq('S2b: veri anahtarları yalnız sayfanın okuduğu parametreler', [
    in_array('kira_artis_tablosu', RateWidgets::dataKeys((string) $ddKira['content']), true),
    in_array('yiufe_tablosu', RateWidgets::dataKeys((string) $ddKira['content']), true),
    in_array('enflasyon_tufe_tablosu', RateWidgets::dataKeys((string) $ddTufe['content']), true),
    RateWidgets::dataKeys('<p>Yer tutucusuz metin {{yasal}}</p>'), RateWidgets::dataDate('<p>düz</p>'),
    RateWidgets::dataKeys('{{tablo:doviz-kurlari}}'),
], [true, false, true, [], null, []]);
$ddKeepS = $ddDb->fetchAll("SELECT skey, updated_at FROM settings WHERE skey IN ('kira_artis_tablosu', 'yiufe_tablosu')");
$ddKeepP = [$ddKira['updated_at'], $ddKira['published_at']];
$ddDb->query('UPDATE pages SET updated_at = ?, published_at = ? WHERE id = ?', ['2026-12-02 19:45:24', '2026-11-20 10:00:00', $ddKira['id']]);
$ddDb->query('UPDATE settings SET updated_at = ? WHERE skey = ?', ['2026-12-04 03:00:03', 'kira_artis_tablosu']);
$ddDb->query('UPDATE settings SET updated_at = ? WHERE skey = ?', ['2026-12-05 23:42:56', 'yiufe_tablosu']); // başka sayfanın verisi: kirayı etkilemez
RateWidgets::flush();
$ddK = $ddPage('kira-artis-orani');
$ddKG = $ddGraph($ddK);
$ddKX = SeoController::sitemapXml();
$ddKRow = $ddDb->fetch('SELECT * FROM pages WHERE id = ?', [$ddKira['id']]);
$ddKMod = PageController::modified($ddKRow);
// Metin tarihi veri tarihinden yeniyse metin tarihi geçerli
$ddDb->query('UPDATE settings SET updated_at = ? WHERE skey = ?', ['2026-11-01 00:00:00', 'kira_artis_tablosu']);
RateWidgets::flush();
$ddKMod2 = PageController::modified($ddKRow);
$ddDb->query('UPDATE pages SET updated_at = ?, published_at = ? WHERE id = ?', [$ddKeepP[0], $ddKeepP[1], $ddKira['id']]);
foreach ($ddKeepS as $r) {
    $ddDb->query('UPDATE settings SET updated_at = ? WHERE skey = ?', [$r['updated_at'], $r['skey']]);
}
RateWidgets::flush();
$eq('S2b: görünür tarih, Article dateModified, article:modified_time, sitemap ve /oranlar lastmod veri tarihini içerir', [
    $ddKMod, str_contains($ddK, 'Son güncelleme: 4 Aralık 2026'), substr((string) ($ddKG['Article']['dateModified'] ?? ''), 0, 19),
    substr($ddMeta($ddK, '#<meta property="article:modified_time" content="([^"]*)"#'), 0, 10), $ddLastmod($ddKX, '/oranlar/kira-artis-orani'),
    $ddLastmod($ddKX, '/oranlar') >= '2026-12-04', $ddKMod2,
    strtotime((string) ($ddKG['Article']['datePublished'] ?? '')) <= strtotime((string) ($ddKG['Article']['dateModified'] ?? '')),
], ['2026-12-04 03:00:03', true, '2026-12-04T03:00:03', '2026-12-04', '2026-12-04', true, '2026-12-02 19:45:24', true]);
// Yayındaki dönemli değer (param_values) de veri tarihidir; taslak sayılmaz
$ddPV = $ddDb->fetchAll("SELECT skey, valid_from, updated_at FROM param_values WHERE skey = 'kira_artis_tablosu'");
$ddDb->query("DELETE FROM param_values WHERE skey = 'kira_artis_tablosu' AND valid_from IN ('2099-01-01', '2099-02-01')");
$ddDb->insert('param_values', ['skey' => 'kira_artis_tablosu', 'valid_from' => '2099-01-01', 'svalue' => '', 'status' => 'taslak', 'note' => '', 'updated_at' => '2099-01-01 00:00:00']);
RateWidgets::flush();
$ddPvTaslak = RateWidgets::dataDate((string) $ddKira['content']);
$ddDb->insert('param_values', ['skey' => 'kira_artis_tablosu', 'valid_from' => '2099-02-01', 'svalue' => '', 'status' => 'yayinda', 'note' => '', 'updated_at' => '2098-12-31 00:00:00']);
RateWidgets::flush();
$ddPvYayinda = RateWidgets::dataDate((string) $ddKira['content']);
$ddDb->query("DELETE FROM param_values WHERE skey = 'kira_artis_tablosu' AND valid_from IN ('2099-01-01', '2099-02-01')");
RateWidgets::flush();
$eq('S2b: yayındaki param_values tarihi sayılır, taslak sayılmaz', [$ddPvTaslak !== '2099-01-01 00:00:00', $ddPvYayinda], [true, '2098-12-31 00:00:00']);
unset($ddPV);

// 0091 içerik: sabit "Son kontrol" yok, veri ayı yer tutucusu var; çözülmüş metinde yer tutucu kalmaz
$ddKH = PageController::content($ddKira);
$ddTH = PageController::content($ddTufe);
$eq('S2b: kira/TÜFE sayfasında sabit "Son kontrol" tarihi yok, son veri ayı dinamik', [
    str_contains((string) $ddKira['content'], 'Son kontrol: 23.11.2026'), str_contains((string) $ddKira['content'], 'Tablodaki son veri ayı: {{kira:veri-ay}}'),
    str_contains((string) $ddTufe['content'], '<p>Son kontrol'), str_contains((string) $ddTufe['content'], 'Son kontrol: 02.12.2026</p>'),
    str_contains((string) $ddTufe['content'], 'Tablodaki son veri ayı: {{tufe:son-ay}}.'),
    str_contains($ddKH, '{{'), str_contains($ddTH, '{{'), (bool) preg_match('/Tablodaki son veri ayı: \p{L}+ \d{4} \(TÜİK açıklama tarihi \d{2}\.\d{2}\.\d{4}\)/u', $ddKH),
], [false, true, false, false, true, false, false, true]);

// 0091 koruma: panelden değiştirilmiş içerik ve seo_meta başlığına dokunulmaz; tekrar koşmak değiştirmez (idempotent)
$ddMig = require ROOT_PATH . '/database/migrations/0091_dis_denetim_seo.php';
$ddKurumKey = 'kurum:istanbul-i-no-lu-mali-hizmetler-sosyal-guvenlik-merkezi-anadolu-yakasi';
$ddKeepSeo = $ddDb->fetch('SELECT * FROM seo_meta WHERE route_key = ?', [$ddKurumKey]);
$ddDb->query('UPDATE pages SET content = ? WHERE id = ?', [$ddKira['content'] . "\n<p>Panel notu</p>", $ddKira['id']]);
$ddDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', ['Panelden Başlık', $ddKurumKey]);
$ddNot0 = (int) $ddDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0091:%'");
ob_start();
$ddMig['up']($ddDb);
ob_end_clean();
$ddAfter = [
    str_ends_with((string) $ddDb->value('SELECT content FROM pages WHERE id = ?', [$ddKira['id']]), '<p>Panel notu</p>'),
    $ddDb->value('SELECT title FROM seo_meta WHERE route_key = ?', [$ddKurumKey]),
    (int) $ddDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0091:%'") - $ddNot0,
];
$ddDb->query('UPDATE pages SET content = ? WHERE id = ?', [$ddKira['content'], $ddKira['id']]);
$ddDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', [$ddKeepSeo['title'] ?? '', $ddKurumKey]);
$ddDb->query("DELETE FROM audit_log WHERE detail LIKE '0091:%'");
$ddMig['up']($ddDb); // değişiklik yok (zaten yeni metin ve başlık)
$eq('S2b/S4 0091: panel değişikliği korunur, not düşülür; idempotent', [...$ddAfter,
    (int) $ddDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0091:%'"),
    $ddDb->value('SELECT content FROM pages WHERE id = ?', [$ddKira['id']]) === $ddKira['content'],
], [true, 'Panelden Başlık', 2, 0, true]);
Cache::clear();

// ---------- S3: açıklama kesmesi ----------
$ddLong = 'Birinci cümle burada bitiyor ve epey uzun bir açıklama taşıyor ki sınıra yaklaşsın, okuyan anlasın. İkinci cümle sınırı aşacak kadar uzun olduğu için açıklamaya hiç sığmaz ve atılmalıdır.';
$ddParen = 'Bugün yürürlükteki kanuni (yasal) faiz oranı yıllık %31 (31.07.2026 tarihinden beri), ticari işlerde istenebilecek temerrüt (avans) faizi yıllık %39,75 olup bu cümle uzundur.';
$ddClause = 'Dönem borcu 30.000 TL altındaki kartlarda azami akdi faiz aylık %3,08 ve gecikme faizi aylık %3,38 olarak uygulanır; 180.000 TL üzerinde ise akdi %4,08, gecikme %4,38 uygulanır.';
$eq('S3: tam cümle (… yok), parantez tarihi atılır, yan cümle "." ile biter, kelime kesmesinde "…"', [
    Seo::clip($ddLong, 155), str_ends_with(Seo::clip($ddParen, 155), '%39,75 olup bu cümle uzundur.'), str_contains(Seo::clip($ddParen, 155), '(31.07.2026'),
    str_contains(Seo::clip($ddParen, 155), '(yasal)'), Seo::clip($ddClause, 155),
    str_ends_with(Seo::clip(str_repeat('kelime ', 40), 155), '…'), Seo::clip('Kısa metin.', 155),
    str_contains(Seo::clip('A. ' . str_repeat('b', 200), 160), '…'), // tek kısa cümle (%45'in altında): kelime/karakter kesmesi
], ['Birinci cümle burada bitiyor ve epey uzun bir açıklama taşıyor ki sınıra yaklaşsın, okuyan anlasın.', true, false, true,
    'Dönem borcu 30.000 TL altındaki kartlarda azami akdi faiz aylık %3,08 ve gecikme faizi aylık %3,38 olarak uygulanır.', true, 'Kısa metin.', true]);
// 0070 oran sayfaları: meta açıklama ≤ 160, yarıda kalmaz; oran içeren sabit açıklama yok (yalnız döviz kurlarında oransız seo_meta)
$ddDesc = [];
foreach (['yasal-faiz-orani', 'reeskont-ve-avans-faiz-orani', 'kredi-karti-azami-faiz-oranlari', 'tcmb-doviz-kurlari', 'memur-ve-emekli-zam-oranlari'] as $ddSl) {
    $ddD = $ddMeta($ddPage($ddSl), '#<meta name="description" content="([^"]*)"#');
    $ddDesc[$ddSl] = [mb_strlen($ddD) <= 160 && mb_strlen($ddD) >= 90, str_ends_with($ddD, '…'), str_ends_with($ddD, '.')];
}
$eq('S3: 5 oran sayfası açıklaması 90–160, "…" yok, tam cümle', array_values(array_unique(array_map('json_encode', $ddDesc))), [json_encode([true, false, true])]);
$eq('S3: döviz kurları seo_meta açıklaması rakam içermez; diğer dördünde seo_meta açıklaması yok', [
    (bool) preg_match('/\d/', (string) $ddDb->value('SELECT description FROM seo_meta WHERE route_key = ?', ['page:tcmb-doviz-kurlari'])),
    (int) $ddDb->value("SELECT COUNT(*) FROM seo_meta WHERE description <> '' AND route_key IN ('page:yasal-faiz-orani', 'page:reeskont-ve-avans-faiz-orani', 'page:kredi-karti-azami-faiz-oranlari', 'page:memur-ve-emekli-zam-oranlari')"),
], [false, 0]);
// Vergi dairesi ?sayfa=N: "Sayfa N / T: " öneki açıklamayı taşırmaz, yarıda kesmez
$ddVd = [];
foreach (['2', '9'] as $ddN2) {
    $ddVh = $ddRender('/araclar/vergi-dairesi-kodlari', ['sayfa' => $ddN2], static function (): void {
        $t = Tools::bySlug('vergi-dairesi-kodlari');
        if ($t) {
            (new App\Controllers\ToolController())->show(new Request(), $t);
        }
    });
    $ddD = $ddMeta($ddVh, '#<meta name="description" content="([^"]*)"#');
    $ddVd[] = [str_starts_with($ddD, 'Sayfa ' . $ddN2 . ' / '), mb_strlen($ddD) <= 160, str_ends_with($ddD, '…'), mb_strlen($ddD) > 40];
}
$eq('S3: vergi dairesi sayfalı açıklama', $ddVd, [[true, true, false, true], [true, true, false, true]]);

// ---------- S4: kurum başlıkları ≤ 60 ----------
$ddLongK = [];
foreach ($ddDb->fetchAll('SELECT slug, ad FROM kurumlar WHERE is_active = 1') as $ddK2) {
    $ddT = Seo::for('kurum:' . $ddK2['slug'], ['title' => $ddK2['ad'] . ' Telefon Numaraları'])->fullTitle();
    if (mb_strlen($ddT) > 60) {
        $ddLongK[] = $ddK2['slug'] . ' (' . mb_strlen($ddT) . ')';
    }
}
$ddSgm = Seo::for($ddKurumKey, ['title' => 'x', 'description' => 'Üretilen açıklama.']);
$eq('S4: tüm kurum başlıkları ≤ 60; kısa başlıkta SGM ve yaka, açıklama KurumController\'dan', [
    $ddLongK, $ddSgm->title, $ddSgm->description,
], [[], "İstanbul I No'lu Mali Hizmetler SGM Telefonları (Anadolu)", 'Üretilen açıklama.']);

// ---------- S5: .ics X-Robots-Tag (HTTP; yerel sunucu yoksa atlanır) ----------
$ddCtx = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'timeout' => 5, 'follow_location' => 0]]);
$ddBody = @file_get_contents('http://localhost:8020/beyanname-takvimi.ics', false, $ddCtx);
if ($ddBody === false) {
    echo "Bilgi: http://localhost:8020 yanıt vermiyor; .ics başlık testi atlandı.\n";
} else {
    $ddHdr = [];
    foreach ($http_response_header ?? [] as $h) {
        if (str_contains($h, ':')) {
            [$k, $v] = explode(':', $h, 2);
            $ddHdr[strtolower(trim($k))] = trim($v);
        }
    }
    $eq('S5: .ics X-Robots-Tag noindex, takvim türü', [$ddHdr['x-robots-tag'] ?? '', str_starts_with($ddHdr['content-type'] ?? '', 'text/calendar'),
        str_contains(SeoController::robotsText(), '.ics')], ['noindex', true, false]);
}
$ddSrc = (string) file_get_contents(ROOT_PATH . '/app/controllers/TakvimController.php');
$eq('S5: sendIcs başlığı kodda', (bool) preg_match("#function sendIcs.*?header\('X-Robots-Tag: noindex'\);.*?echo \\\$body#s", $ddSrc), true);

$_GET = $ddKeepGet;
