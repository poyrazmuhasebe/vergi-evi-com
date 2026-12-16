<?php
declare(strict_types=1);

/**
 * /haberler sayfası (HaberController + pages/haberler): 200 yanıt, boş durum, kurum süzgeci, sayfalama, SEO (canonical, noindex,
 * BreadcrumbList), yalnız gov.tr bağlantısı, listede yer almayan kurumun (GİB) sabit bağlantı kartı, menü öğeleri (migration 0118, tekrar çalışınca çoğalmaz) ve sitemap.
 * dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Controllers\HaberController as DC;
use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Duyurular;
use App\Core\Menu;
use App\Core\Request;
use App\Core\View;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$dsDb = Database::instance();

/** Sayfayı ayrı PHP sürecinde, gerçek ön denetleyiciyle (index.php → yönlendirici) ister: [durum kodu, HTML]. */
$dsBetik = sys_get_temp_dir() . '/haberler-istek-' . getmypid() . '.php';
file_put_contents($dsBetik, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "haberler-testi";
parse_str((string) parse_url($argv[1], PHP_URL_QUERY), $_GET);
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); });
require ' . var_export(dirname(__DIR__, 2) . '/index.php', true) . ';
');
$dsGet = static function (array $get) use ($dsBetik): array {
    $uri = '/haberler' . ($get ? '?' . http_build_query($get) : '');
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($dsBetik) . ' ' . escapeshellarg($uri) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m) ? (int) $m[1] : 0;
    $html = (string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out);
    return [$kod, preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $html) ? 'HATA: ' . $html : $html];
};
$dsSay = static fn (string $html): int => substr_count($html, '<li class="rdy-kayit">');

// --- Yardımcılar: adres üretimi; tarih/bulunduğu gün (Duyurular::liste kayıt biçimi)
$eq('adres: süzgeç ve sayfa', [DC::adres('', 1), DC::adres('', 3), DC::adres('sgk', 1), DC::adres('sgk', 2)],
    ['/haberler', '/haberler?sayfa=3', '/haberler?kaynak=sgk', '/haberler?kaynak=sgk&sayfa=2']);
$eq('tarih: kaynaktaki tarih ya da bulunduğu gün; ilk çekimin tarihsizi belirtilmemiş; geçersizse null', [
    DC::tarih(['tarih' => '2026-12-10', 'tarih_kaynakta' => true]),
    DC::tarih(['tarih' => '2026-12-14', 'tarih_kaynakta' => false]),
    DC::tarih(['tarih' => '2026-12-14', 'tarih_kaynakta' => false, 'ilk_cekim' => true]),
    DC::tarih(['tarih' => '2026-12-10', 'tarih_kaynakta' => true, 'ilk_cekim' => true]),
    DC::tarih(['tarih' => '', 'tarih_kaynakta' => false]),
], [['tarih' => '2026-12-10', 'bulundu' => false, 'belirtilmemis' => false], ['tarih' => '2026-12-14', 'bulundu' => true, 'belirtilmemis' => false],
    ['tarih' => '', 'bulundu' => false, 'belirtilmemis' => true], ['tarih' => '2026-12-10', 'bulundu' => false, 'belirtilmemis' => false], null]);

// --- Görünüm kendi başına da güvenli: veri katmanı süzmese bile gov.tr dışı bağlantı basılmaz, başlık kaçışlanır
$dsKaynaklar = Duyurular::kaynaklar();
$dsK = array_keys($dsKaynaklar);
$dsHam = View::render('pages/haberler', [
    'seo' => App\Core\Seo::for('haberler', ['canonical' => '/haberler']), 'kaynaklar' => $dsKaynaklar, 'kaynak' => '', 'sayfa' => 1,
    'toplamSayfa' => 1, 'toplam' => 5, 'kurumlarTam' => Duyurular::kurumMetni(), 'kayitlar' => [
        ['kaynak' => $dsK[0], 'baslik' => 'Eski tarihsiz', 'url' => 'https://www.sgk.gov.tr/eski', 'tarih' => '2026-12-15', 'tarih_kaynakta' => false, 'ilk_cekim' => true],
        ['kaynak' => $dsK[0], 'baslik' => 'Resmî <b>başlık</b>', 'url' => 'https://www.sgk.gov.tr/resmi-1', 'tarih' => '2026-12-10', 'tarih_kaynakta' => true],
        ['kaynak' => $dsK[0], 'baslik' => 'Sahte kayıt', 'url' => 'https://sgk.gov.tr.kotu.example/x', 'tarih' => '2026-12-11', 'tarih_kaynakta' => false],
        ['kaynak' => $dsK[0], 'baslik' => 'Betik kaydı', 'url' => 'javascript:alert(1)//sgk.gov.tr', 'tarih' => '2026-12-11', 'tarih_kaynakta' => false],
        ['kaynak' => $dsK[0], 'baslik' => 'Düz http', 'url' => 'http://www.sgk.gov.tr/x', 'tarih' => '2026-12-11', 'tarih_kaynakta' => false],
    ],
]);
$eq('görünüm: gov.tr bağlantısı yeni sekmede (noopener, ekran okuyucu notu), diğerleri bağlantısız; başlık kaçışlanır', [
    str_contains($dsHam, '<a href="https://www.sgk.gov.tr/resmi-1" target="_blank" rel="noopener noreferrer">'),
    str_contains($dsHam, 'yeni sekmede açılır'),
    str_contains($dsHam, 'kotu.example'), str_contains($dsHam, 'javascript:'), str_contains($dsHam, 'http://www.sgk'),
    str_contains($dsHam, 'Sahte kayıt'), str_contains($dsHam, 'Resmî &lt;b&gt;başlık&lt;/b&gt;'),
    substr_count($dsHam, '<span class="rdy-tahmini">(bulunduğu gün)</span>'), str_contains($dsHam, '<time datetime="2026-12-10">10 Aralık 2026</time>'),
    str_contains($dsHam, 'Tarih belirtilmemiş</span>'), str_contains($dsHam, '2026-12-15'),
    str_contains($dsHam, '"Bulunduğu gün": kurumun sayfasında yayım tarihi yok'), str_contains($dsHam, '"Tarih belirtilmemiş": liste ilk kurulduğunda'),
], [true, true, false, false, false, true, true, 3, true, true, false, true, true]);
$eq('görünüm: giriş metni sorumluluk cümlesiyle başlar, kurumlar kaynak listesinden; GİB yalnız çekilen Dijital VD kaynağı olarak (kart adı değil)', [
    (bool) preg_match('#<p class="lead">Asıl metin ve bağlayıcı hâli kurumun sitesindedir#u', $dsHam),
    str_contains($dsHam, e(Duyurular::kurumMetni()) . '.</p>'), str_contains($dsHam, 'Gelir İdaresi'), str_contains($dsHam, 'GİB'),
], [true, true, Duyurular::KAYNAKLAR['dijitalgib']['aktif'], Duyurular::KAYNAKLAR['dijitalgib']['aktif']]);
$dsNotlu = View::render('pages/haberler', [
    'seo' => App\Core\Seo::for('haberler', ['canonical' => '/haberler']), 'kaynaklar' => $dsKaynaklar, 'kaynak' => '', 'sayfa' => 1,
    'toplamSayfa' => 1, 'toplam' => 2, 'kurumlarTam' => Duyurular::kurumMetni(), 'kayitlar' => [
        ['kaynak' => 'tbmm', 'baslik' => 'Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7594)',
            'url' => 'https://www.tbmm.gov.tr/Yasama/Kanun/16814ED0-898A-4315-8025-019FC7EFDCDF', 'tarih' => '2026-08-09', 'tarih_kaynakta' => true],
        ['kaynak' => 'tcmb', 'baslik' => 'Faiz Oranlarına İlişkin Basın Duyurusu (2026-53)',
            'url' => 'https://www.tcmb.gov.tr/wps/wcm/connect/tr/tcmb+tr/main+menu/duyurular/basin/2026/duy2026-53', 'tarih' => '2026-12-10', 'tarih_kaynakta' => true],
    ],
]);
$eq('görünüm: kaynak notu (TBMM kabul tarihi) yalnız o kaynağın kaydının altında; yeni kurum çipleri ve adları', [
    substr_count($dsNotlu, '<p class="rdy-kayit-not">'),
    (bool) preg_match('~Kanun No\. 7594\)<.*?</h2>\s*<p class="rdy-kayit-not">Tarih TBMM&#039;de kabul tarihidir, yürürlük tarihi değildir~su', $dsNotlu),
    (bool) preg_match('#duy2026-53.*?</h2>\s*</li>#s', $dsNotlu),
    array_map(static fn ($k) => str_contains($dsNotlu, 'href="/haberler?kaynak=' . $k . '"'), ['kgk', 'tcmb', 'tuik', 'tbmm']),
    str_contains($dsNotlu, '<span class="rd-topic">TBMM</span>'),
], [1, true, true, [true, true, true, true], true]);
$eq('görünüm (main): satır içi stil ya da olay niteliği yok', (bool) preg_match('/\sstyle=|\son[a-z]+=/i', (string) preg_replace('#^.*?<main[^>]*>|</main>.*$#s', '', $dsHam)), false);

// --- Boş durum (tablo boş): 200, açıklayıcı metin, sayfalama yok
$dsDb->pdo()->exec('DELETE FROM resmi_duyurular');
Duyurular::onbellekTemizle();
[$dsKod, $dsHtml] = $dsGet([]);
$eq('boş liste: 200, boş durum metni, liste ve sayfalama yok', [$dsKod, str_contains($dsHtml, 'Henüz toplanmış haber ya da duyuru yok'),
    $dsSay($dsHtml), str_contains($dsHtml, 'sr-pager'), str_contains($dsHtml, '<h1>Resmî kurum haberleri ve duyuruları</h1>')], [200, true, 0, false, true]);

// --- Listede okunmayan duyuru arşivi için sabit bağlantı kartı (gib.gov.tr): liste boşken de görünür, yalnız resmî adrese, dış
// bağlantı olarak; Dijital Vergi Dairesi duyuruları listede olduğundan metin bunu söyler
$eq('bağlantı kartları: GİB duyuru arşivi kartı, adres https + gov.tr, metin listedeki Dijital VD duyurularını anar, tanıtım dili yok', [
    array_column(Duyurular::baglantiKartlari(), 'url', 'kod'),
    count(array_filter(Duyurular::BAGLANTI_KARTLARI, static fn ($k) => Duyurular::guvenliUrl($k['url']) === null)),
    str_contains(Duyurular::BAGLANTI_KARTLARI['gib']['metin'], 'Dijital Vergi Dairesi duyuruları bu listede')
        && !str_contains(Duyurular::BAGLANTI_KARTLARI['gib']['metin'], 'okumaya kapalı'),
    Duyurular::KAYNAKLAR['dijitalgib']['aktif'],
], [['gib' => 'https://gib.gov.tr/duyuru-arsivi/guncel'], 0, true, true]);
$dsKart = preg_match('#<aside class="rdy-kartlar"[^>]*>.*?</aside>#s', $dsHtml, $dsM) ? $dsM[0] : '';
$eq('bağlantı kartı: sayfada görünür, doğru href, yeni sekme + noopener, dış bağlantı notu, başlık h2, listenin üstünde', [
    $dsKart !== '',
    str_contains($dsKart, '<a href="https://gib.gov.tr/duyuru-arsivi/guncel" target="_blank" rel="noopener noreferrer">gib.gov.tr duyuru arşivi'),
    str_contains($dsKart, '<span class="sr-only"> (dış bağlantı, kurumun sitesi yeni sekmede açılır)</span>'),
    str_contains($dsKart, 'class="ico rdy-dis"') || str_contains($dsKart, 'rdy-dis'),
    (bool) preg_match('#<h2 class="rdy-kart-ad" id="rdy-kart-gib">Gelir İdaresi Başkanlığı \(GİB\)</h2>#u', $dsKart),
    str_contains($dsKart, 'aria-labelledby="rdy-kart-gib"'),
    strpos($dsHtml, 'rdy-kartlar') < strpos($dsHtml, 'Henüz toplanmış haber'),
    substr_count($dsHtml, 'href="https://gib.gov.tr/duyuru-arsivi/guncel"'),
], [true, true, true, true, true, true, true, 1]);

// --- Veri: ilk kaynaktan 33, ikinci kaynaktan 2 görünür + 1 gizli kayıt (toplam 35 görünür → 2 sayfa)
$dsEkle = static function (string $kaynak, int $i, int $gizli = 0) use ($dsDb): void {
    $url = 'https://www.' . $kaynak . '.gov.tr/duyuru/' . $i;
    $dsDb->insert('resmi_duyurular', ['kaynak' => $kaynak, 'baslik' => 'Deneme duyurusu ' . $kaynak . ' ' . $i, 'url' => $url,
        'url_ozet' => Duyurular::urlOzet($url), 'yayim_tarihi' => $i % 5 === 0 ? null : date('Y-m-d', strtotime('2026-12-14') - $i * 86400),
        'bulundu' => '2026-12-14 02:00:00', 'gizli' => $gizli]);
};
for ($i = 1; $i <= 33; $i++) {
    $dsEkle($dsK[0], $i);
}
$dsEkle($dsK[1], 1);
$dsEkle($dsK[1], 2);
$dsEkle($dsK[1], 3, 1);
Duyurular::onbellekTemizle();

[$dsKod, $dsHtml] = $dsGet([]);
$eq('liste: 200, 30 kayıt, sayfa 1/2, sonraki bağlantısı, dizinlenir, canonical sade', [$dsKod, $dsSay($dsHtml),
    str_contains($dsHtml, 'Sayfa 1 / 2'), str_contains($dsHtml, 'href="/haberler?sayfa=2" rel="next"'),
    str_contains($dsHtml, '<meta name="robots" content="index,follow">'),
    (bool) preg_match('#<link rel="canonical" href="[^"]*/haberler">#', $dsHtml),
    str_contains($dsHtml, '"BreadcrumbList"'), str_contains($dsHtml, 'Deneme duyurusu ' . $dsK[1] . ' 3<')],
    [200, 30, true, true, true, true, true, false]);
$eq('SEO: başlık ve açıklama yalnız çekilen kurumları anar (GİB Dijital VD kaynağı olarak, Ticaret var); açıklama ≤ 160', [
    (bool) preg_match('#<title>Duyurular: ' . preg_quote(e(Duyurular::kurumMetni(true)), '#') . '#u', $dsHtml),
    (bool) preg_match('#<title>[^<]*GİB|<meta name="description" content="[^"]*GİB#u', $dsHtml), (bool) preg_match('#<meta name="description" content="[^"]*Ticaret[^"]*">#u', $dsHtml),
    preg_match('#<meta name="description" content="([^"]*)">#u', $dsHtml, $dsAc) === 1 && mb_strlen(html_entity_decode($dsAc[1], ENT_QUOTES, 'UTF-8')) <= App\Core\Seo::DESCRIPTION_MAX,
    str_contains($dsAc[1] ?? '', 'TBMM')], [true, Duyurular::KAYNAKLAR['dijitalgib']['aktif'], true, true, true]);
$eq('giriş metni kurumların tam adlarıyla', str_contains($dsHtml, e(Duyurular::kurumMetni(false, PHP_INT_MAX)) . '.</p>'), true);
$eq('bağlantı kartı: kayıtlı listede de çiplerden ve listeden önce', [str_contains($dsHtml, 'id="rdy-kart-gib"'),
    strpos($dsHtml, 'rdy-kartlar') < strpos($dsHtml, 'aria-label="Kuruma göre süz"'),
    strpos($dsHtml, 'rdy-kartlar') < strpos($dsHtml, '<ol class="rdy-liste">')], [true, true, true]);
$eq('liste: tüm kurumlar çipi seçili, her kurum için süzgeç bağlantısı', [
    str_contains($dsHtml, 'href="/haberler" aria-current="page">Tüm kurumlar'),
    count(array_filter($dsK, static fn ($k) => str_contains($dsHtml, 'href="/haberler?kaynak=' . $k . '"'))) === count($dsK),
], [true, true]);

[$dsKod, $dsHtml] = $dsGet(['sayfa' => '2']);
$eq('sayfa 2: 5 kayıt, önceki bağlantısı, canonical kendi adresi, başlıkta sayfa', [$dsKod, $dsSay($dsHtml),
    str_contains($dsHtml, 'href="/haberler" rel="prev"'), (bool) preg_match('#<link rel="canonical" href="[^"]*/haberler\?sayfa=2">#', $dsHtml),
    str_contains($dsHtml, '(Sayfa 2)</title>') || (bool) preg_match('#<title>[^<]*\(Sayfa 2\)#', $dsHtml),
    (bool) preg_match('#<meta name="description" content="Sayfa 2: [^"]{20,}">#u', $dsHtml)], [200, 5, true, true, true, true]);

[$dsKod, $dsHtml] = $dsGet(['sayfa' => 'abc']);
$eq('geçersiz sayfa → 1. sayfa', [$dsKod, $dsSay($dsHtml), str_contains($dsHtml, 'Sayfa 1 / 2')], [200, 30, true]);

[$dsKod, $dsHtml] = $dsGet(['kaynak' => $dsK[1]]);
$eq('süzgeç: yalnız o kurum, gizli kayıt yok, çip seçili, noindex + canonical ana liste, sayfalama yok', [$dsKod, $dsSay($dsHtml),
    str_contains($dsHtml, 'Deneme duyurusu ' . $dsK[0]), str_contains($dsHtml, 'Deneme duyurusu ' . $dsK[1] . ' 3'),
    str_contains($dsHtml, 'href="/haberler?kaynak=' . $dsK[1] . '" aria-current="page"'),
    str_contains($dsHtml, '<meta name="robots" content="noindex,follow">'),
    (bool) preg_match('#<link rel="canonical" href="[^"]*/haberler">#', $dsHtml), str_contains($dsHtml, 'sr-pager')],
    [200, 2, false, false, true, true, true, false]);

[$dsKod, $dsHtml] = $dsGet(['kaynak' => $dsK[0], 'sayfa' => '2']);
$eq('süzgeç + sayfa: kalan 3 kayıt, önceki bağlantısı süzgeci korur', [$dsKod, $dsSay($dsHtml),
    str_contains($dsHtml, 'href="/haberler?kaynak=' . $dsK[0] . '" rel="prev"')], [200, 3, true]);

// --- Menü: üstte "Haberler", altta Kaynaklar sütununda; migration tekrar çalışınca çoğalmaz
$dsMig = require dirname(__DIR__, 2) . '/database/migrations/0118_haberler_menusu.php';
$dsMig['up']($dsDb);
Cache::clear();
$dsUst = array_values(array_filter(Menu::tree('header'), static fn ($m) => $m['url'] === '/haberler'));
$dsAlt = [];
foreach (Menu::tree('footer') as $m) {
    foreach ($m['children'] as $c) {
        if ($c['url'] === '/haberler') {
            $dsAlt[] = $m['label'] . ' > ' . $c['label'];
        }
    }
}
$eq('menü: üstte tek "Haberler" (Takvim ile Kaynaklar arası), altta Kaynaklar sütununda; seo_meta kaydı', [
    array_map(static fn ($m) => [$m['label'], (int) $m['sort_order']], $dsUst), $dsAlt,
    (int) $dsDb->value("SELECT COUNT(*) FROM menu_items WHERE url = '/haberler'"),
    (string) $dsDb->value("SELECT title FROM seo_meta WHERE route_key = 'haberler'"),
], [[['Haberler', 35]], ['Kaynaklar > Resmî Kurum Haberleri'], 2, 'Duyurular: {kurumlar}']);
// Önceki taslağın GİB'li başlığı taşıyan kayıt yenisine çevrilir; panelden değiştirilmiş başlığa dokunulmaz
$dsDb->update('seo_meta', ['title' => 'Resmî Kurum Haberleri: GİB, SGK ve Bakanlık Duyuruları'], 'route_key = :k', ['k' => 'haberler']);
$dsMig['up']($dsDb);
$dsEski = (string) $dsDb->value("SELECT title FROM seo_meta WHERE route_key = 'haberler'");
$dsDb->update('seo_meta', ['title' => 'Elle yazılmış başlık'], 'route_key = :k', ['k' => 'haberler']);
$dsMig['up']($dsDb);
$eq('0118: GİB\'li eski başlık güncellenir, elle yazılmışa dokunulmaz', [$dsEski, (string) $dsDb->value("SELECT title FROM seo_meta WHERE route_key = 'haberler'")],
    ['Duyurular: {kurumlar}', 'Elle yazılmış başlık']);
$dsDb->update('seo_meta', ['title' => 'Duyurular: {kurumlar}'], 'route_key = :k', ['k' => 'haberler']);
Cache::clear();
[, $dsHtml] = $dsGet([]);
$eq('menü: masaüstü ve mobil menüde bağlantı, sayfada aria-current', [
    (bool) preg_match('#<nav class="nav" aria-label="Ana menü">.*?href="/haberler" aria-current="page">Haberler</a>.*?</nav>#s', $dsHtml),
    (bool) preg_match('#<nav aria-label="Mobil menü">.*?href="/haberler"[^>]*>Haberler</a>.*?</nav>#s', $dsHtml),
], [true, true]);

[$dsKod] = $dsGet(['kaynak' => 'bilinmeyen']);
[$dsKod2] = $dsGet(['sayfa' => '99']);
[$dsKod3] = $dsGet(['kaynak' => $dsK[1], 'sayfa' => '2']);
$eq('404: bilinmeyen kurum, son sayfadan ötesi', [$dsKod, $dsKod2, $dsKod3], [404, 404, 404]);

// --- Sitemap
$eq('sitemap: /haberler var', (bool) preg_match('#<loc>[^<]*/haberler</loc>#', SeoController::sitemapXml()), true);

$dsDb->pdo()->exec('DELETE FROM resmi_duyurular');
Duyurular::onbellekTemizle();
@unlink($dsBetik);
