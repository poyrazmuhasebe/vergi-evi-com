<?php
declare(strict_types=1);

/**
 * Hakkımızda ve varlık (entity) sinyalleri: tanım cümlesi, "resmî kurum değil" ifadesi, AboutPage/FAQPage ve
 * WebSite/Organization alternateName JSON-LD'si, ana sayfa meta açıklaması, /llms.txt metni, {{isleten_cumlesi}} yer tutucusu
 * (işleten için meslek unvanı kullanılmaz)
 * ve migration 0030 (yalnız eski varsayılan değerler güncellenir).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Settings;

$hkKeepGet = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$hkRender = static function (string $uri, callable $fn): string {
    $_SERVER['REQUEST_URI'] = $uri;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $fn();
    } catch (Throwable) {
        // yönlendirme/çıkış istisnaları: üretilen çıktı yine denetlenir
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
/** @return array<string, array> @type => şema (ilk geçen) ; null = geçersiz JSON var */
$hkSchemas = static function (string $html): ?array {
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $out = [];
    foreach ($m[1] as $json) {
        $d = json_decode($json, true);
        if (!is_array($d)) {
            return null;
        }
        foreach (isset($d['@graph']) && is_array($d['@graph']) ? $d['@graph'] : [$d] as $node) { // tek @graph bloğu (Seo::graph)
            $out[(string) ($node['@type'] ?? '')] ??= $node;
        }
    }
    return $out;
};

$hkHtml = $hkRender('/hakkimizda', static fn () => (new App\Controllers\PageController())->resolve(new Request(), 'hakkimizda'));
$hkText = html_entity_decode(strip_tags($hkHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$hkS = $hkSchemas($hkHtml) ?? [];
$eq('hakkımızda: tanım, resmî kurum değil, işleten, indekslenir', [
    str_contains($hkText, 'Site Adı (alanadi.com), vergi, muhasebe, bordro ve SGK hesapları için ücretsiz hesaplama araçları sunan bağımsız bir sitedir.'),
    str_contains($hkText, 'Site Adı resmî bir kurum değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.'),
    str_contains($hkText, 'dijital.gib.gov.tr') && str_contains($hkText, 'turkiye.gov.tr'),
    str_contains($hkText, 'tarafından hazırlanır'), // ad girilmemiş: işleten cümlesi yok
    str_contains($hkHtml, '{{') || str_contains($hkHtml, 'henüz girilmedi'),
    str_contains($hkHtml, '<meta name="robots" content="index,follow">'),
], [true, true, true, false, false, true]);

$hkFaq = array_map(static fn ($q) => $q['name'], $hkS['FAQPage']['mainEntity'] ?? []);
$eq('hakkımızda: JSON-LD AboutPage + FAQPage', [
    $hkSchemas($hkHtml) !== null,
    $hkS['AboutPage']['about']['@type'] ?? null,
    $hkS['AboutPage']['about']['alternateName'] ?? null,
    str_starts_with((string) ($hkS['AboutPage']['description'] ?? ''), 'Site Adı (alanadi.com), '),
    $hkFaq,
    str_contains((string) ($hkS['FAQPage']['mainEntity'][1]['acceptedAnswer']['text'] ?? ''), 'resmî bir kurum değildir'),
], [true, 'Organization', ['Siteadi', 'alanadi.com'], true,
    ['Site Adı nedir?', 'Site Adı resmî bir kurum mu?', 'Site Adı sitesini kim hazırlıyor?', 'Site Adı vergi dairesi mi?', 'Hesaplamalar ücretsiz mi?',
        'Veriler nereden alınıyor?'], true]);
$eq('hakkımızda: SSS ayrıştırma bölüm dışını almaz', App\Controllers\PageController::faqFrom('<h2>Sık sorulan sorular</h2><h3>S1?</h3><p>C1</p><h2>Diğer</h2><h3>X?</h3><p>Y</p>'),
    [['q' => 'S1?', 'a' => '<p>C1</p>']]);

$hkHome = $hkRender('/', static fn () => (new App\Controllers\HomeController())->index(new Request()));
$hkHs = $hkSchemas($hkHome) ?? [];
$eq('ana sayfa: meta açıklama ve WebSite/Organization varlık bilgisi', [
    (bool) preg_match('#<meta name="description" content="Site Adı \(alanadi\.com\)[^"]*">#u', $hkHome),
    mb_strlen(App\Core\Seo::HOME_DESCRIPTION) <= 155,
    $hkHs['WebSite']['alternateName'] ?? null,
    $hkHs['Organization']['alternateName'] ?? null,
    str_starts_with((string) (is_array($hkHs['Organization']['logo'] ?? null) ? ($hkHs['Organization']['logo']['url'] ?? '') : ($hkHs['Organization']['logo'] ?? '')), 'http'), // URL ya da ImageObject (512 PNG)
    count($hkHs['Organization']['knowsAbout'] ?? []) > 3,
    isset($hkHs['Organization']['sameAs']),
    ($hkHs['Organization']['description'] ?? '') === ($hkHs['WebSite']['description'] ?? '-'),
], [true, true, ['Siteadi', 'alanadi.com'], ['Siteadi', 'alanadi.com'], true, true, false, true]);
$_GET = $hkKeepGet;

$hkLlms = App\Controllers\SeoController::llmsText();
$eq('llms.txt: ad, alternatif adlar, resmî kurum değil, mutlak bağlantılar', [
    str_starts_with($hkLlms, "# Site Adı\n\n> Site Adı (alanadi.com), "),
    str_contains($hkLlms, 'Siteadi, alanadi.com'),
    str_contains($hkLlms, 'Resmî bir kurum değildir'),
    (bool) preg_match('#\]\(https?://[^)]+/hakkimizda\)#', $hkLlms),
    (bool) preg_match('#\]\(https?://[^)]+/kategori/vergi-hesaplamalari\)#', $hkLlms),
], [true, true, true, true, true]);

// Meslek unvanı (SMMM vb.) işleten için hiçbir yerde kullanılmaz
$hkJ = static fn (array $a): string => (string) json_encode($a, JSON_UNESCAPED_UNICODE);
$hkUnvan = static fn (string $s): bool => (bool) preg_match('/\bsmmm\b(?!-)|serbest muhasebeci|mali müşavir \(|mali müşavir tarafından/iu', $s);
$eq('işleten için meslek unvanı geçmez (hakkımızda, ana sayfa, llms.txt, içerik dosyası)', [
    // menüdeki "SMMM ücret tarifesi" aracı yüzünden tüm sayfa değil: JSON-LD ve sayfa içeriği
    $hkUnvan(implode(' ', array_map($hkJ, $hkS))), $hkUnvan(implode(' ', array_map($hkJ, $hkHs))),
    $hkUnvan(App\Controllers\SeoController::llmsText()),
    $hkUnvan((require ROOT_PATH . '/database/content/kurumsal-sayfalar.php')['hakkimizda'][1]),
], [false, false, false, false]);

// {{isleten_cumlesi}}: ad girilmişse yalnız ad (unvan ayarı dolu olsa bile)
$hkDb = App\Core\Database::instance();
$hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Ayşe Örnek', 'vs_ad_soyad']);
Settings::flush();
$eq('yer tutucu isleten_cumlesi: ad girilmiş', App\Core\LegalText::apply('{{isleten_cumlesi}}'), 'Site, Ayşe Örnek tarafından hazırlanır ve güncellenir. ');
$hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['', 'vs_ad_soyad']);
Settings::flush();

// Migration 0030: yalnız önceki varsayılana eşit değerler güncellenir
$hkMig = require ROOT_PATH . '/database/migrations/0030_hakkimizda_varlik.php';
$hkYeni = (require ROOT_PATH . '/database/content/kurumsal-sayfalar.php')['hakkimizda'][1];
$hkSeed = '<p>{{site_adi}}, mali müşavirlerin, ön muhasebe çalışanlarının ve işletme sahiplerinin günlük hesaplarını hızlı ve doğru yapabilmesi için hazırlanmış ücretsiz bir araç setidir.</p><p>Her aracın formülü ilgili kanun ve tebliğe dayanır; kullanılan oran ve tutarlar sayfada açıkça gösterilir ve Resmî Gazete\'de yayımlanan değişikliklerle güncellenir.</p>'; // 0029 sonrası ilk seed
$hkEskiAcik = 'KDV, tevkifat, maaş, kıdem tazminatı, gecikme zammı hesaplama ve e-Arşiv fatura kesme. 2026 mevzuatıyla güncel, ücretsiz ve kayıt gerektirmez.';
$hkVal = static fn (string $sql, array $p) => $hkDb->value($sql, $p);
$hkDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$hkSeed . "\r\n", 'hakkimizda']);
$hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$hkEskiAcik, 'home_description']);
$hkDb->query('UPDATE seo_meta SET description = ? WHERE route_key = ?', ['Panelde yazılmış açıklama', 'home']);
$hkMig['up']($hkDb);
$hkA = [
    $hkVal('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']) === $hkYeni,
    $hkVal('SELECT svalue FROM settings WHERE skey = ?', ['home_description']),
    $hkVal('SELECT description FROM seo_meta WHERE route_key = ?', ['home']),
];
$hkDb->query('UPDATE pages SET content = ? WHERE slug = ?', ['<p>Panelde düzenlenmiş metin.</p>', 'hakkimizda']);
$hkMig['up']($hkDb);
$hkA[] = $hkVal('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']);
$eq('migration 0030: eski varsayılan güncellenir, panel değeri korunur', $hkA,
    [true, App\Core\Seo::HOME_DESCRIPTION, 'Panelde yazılmış açıklama', '<p>Panelde düzenlenmiş metin.</p>']);
$hkDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$hkYeni, 'hakkimizda']);
$hkDb->query('UPDATE seo_meta SET description = ? WHERE route_key = ?', [(require ROOT_PATH . '/database/content/seo.php')['home'][1], 'home']);
App\Core\Cache::clear();
Settings::flush();

// Ana sayfa açıklaması yuvarlak sayı ("100'ü aşkın") taşımaz: varsayılan, içerik dosyası, seed ve kayıtlı değerler
$hkYuvarlak = static fn (string $s): bool => (bool) preg_match("/100\\s*['’‘]?\\s*ü aşkın/u", $s);
$hkSeed = '';
// Kapanış içinde: seed dosyasının yerel değişkenleri ($now, $tools…) test kapsamına sızmasın
foreach (((static fn (): array => require ROOT_PATH . '/dev/seed-data.php')())['settings'] ?? [] as $hkS) {
    if (($hkS[0] ?? '') === 'home_description') {
        $hkSeed = (string) $hkS[1];
    }
}
$eq('ana sayfa açıklaması: "100\'ü aşkın" yok (Seo::HOME_DESCRIPTION, content/seo.php, seed, settings, seo_meta, ana sayfa)', [
    $hkYuvarlak(App\Core\Seo::HOME_DESCRIPTION), $hkYuvarlak((require ROOT_PATH . '/database/content/seo.php')['home'][1]), $hkYuvarlak($hkSeed),
    $hkYuvarlak((string) $hkVal("SELECT svalue FROM settings WHERE skey = 'home_description'", [])),
    $hkYuvarlak((string) $hkVal("SELECT description FROM seo_meta WHERE route_key = 'home'", [])),
    $hkYuvarlak(html_entity_decode($hkRender('/', static fn () => (new App\Controllers\HomeController())->index(new Request())), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
    $hkSeed === App\Core\Seo::HOME_DESCRIPTION,
], [false, false, false, false, false, false, true]);

// Migration 0124: eski varsayılan sayısız ifadeyle değişir; panelde düzenlenmiş değer korunur ve not düşülür; ikinci koşu değiştirmez
$hkMig124 = require ROOT_PATH . '/database/migrations/0124_ana_sayfa_aciklamasi_sayisiz.php';
$hkEski124 = "Site Adı (alanadi.com): 100'ü aşkın ücretsiz vergi, muhasebe ve bordro hesaplama aracı, e-Arşiv yardımcısı ve beyanname takvimi. Resmî kurum değildir.";
$hkSakla124 = [$hkVal("SELECT svalue FROM settings WHERE skey = 'home_description'", []), $hkVal("SELECT default_value FROM settings WHERE skey = 'home_description'", []),
    $hkVal("SELECT description FROM seo_meta WHERE route_key = 'home'", [])];
$hkDb->query("UPDATE settings SET svalue = ?, default_value = ? WHERE skey = 'home_description'", [$hkEski124, $hkEski124]);
$hkDb->query("UPDATE seo_meta SET description = ? WHERE route_key = 'home'", [$hkEski124]);
$hkNot124 = static fn (): int => (int) $hkVal("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0124:%'", []);
$hkNotOnce = $hkNot124();
$hkMig124['up']($hkDb);
$hkC = [$hkVal("SELECT svalue FROM settings WHERE skey = 'home_description'", []), $hkVal("SELECT default_value FROM settings WHERE skey = 'home_description'", []),
    $hkVal("SELECT description FROM seo_meta WHERE route_key = 'home'", []), $hkNot124() - $hkNotOnce];
$hkPanel = "Panelde yazılmış: 100’ü aşkın araç";
$hkDb->query("UPDATE settings SET svalue = ? WHERE skey = 'home_description'", [$hkPanel]);
$hkDb->query("UPDATE seo_meta SET description = ? WHERE route_key = 'home'", ['Panelde yazılmış açıklama']);
$hkMig124['up']($hkDb);
$hkC[] = $hkVal("SELECT svalue FROM settings WHERE skey = 'home_description'", []);
$hkC[] = $hkVal("SELECT description FROM seo_meta WHERE route_key = 'home'", []);
$hkC[] = $hkNot124() - $hkNotOnce;
$eq('migration 0124: eski varsayılan güncellenir; panel değeri korunur, yalnız "100\'ü aşkın" kalan için not', $hkC, [
    App\Core\Seo::HOME_DESCRIPTION, App\Core\Seo::HOME_DESCRIPTION, (require ROOT_PATH . '/database/content/seo.php')['home'][1], 0,
    $hkPanel, 'Panelde yazılmış açıklama', 1]);
$hkDb->query("UPDATE settings SET svalue = ?, default_value = ? WHERE skey = 'home_description'", [$hkSakla124[0], $hkSakla124[1]]);
$hkDb->query("UPDATE seo_meta SET description = ? WHERE route_key = 'home'", [$hkSakla124[2]]);
$hkDb->query("DELETE FROM audit_log WHERE detail LIKE '0124:%'");
App\Core\Cache::clear();
Settings::flush();

// Hesaplama aracı sayısı tek tanımdan: Hakkımızda ({{arac_sayisi}}) ve llms.txt aynı sayıyı söyler; "Tüm araçlar (N)" bağlantısı
// ise /araclar listesindeki kart sayısını (beta ve e-Arşiv dahil) gösterir
$hkSayi = count(App\Core\Tools::yayindakiHesapAraclari());
$hkHkSayfa = $hkRender('/hakkimizda', static fn () => (new App\Controllers\PageController())->resolve(new Request(), 'hakkimizda'));
$hkAltBilgi = preg_match('#<footer\b.*?Tüm araçlar \((\d+)\)#su', $hkHkSayfa, $hkFm) ? (int) $hkFm[1] : null;
$hkListe = count(App\Core\Tools::active());
$hkLlms = preg_match('/^- (\d+) ücretsiz araç:/mu', App\Controllers\SeoController::llmsText(), $hkLm) ? (int) $hkLm[1] : null;
$eq('araç sayısı: Hakkımızda ve llms.txt eşit (aktif, beta/planned değil, e-Arşiv hariç); alt bilgi /araclar listesiyle eşit', [
    (int) App\Core\LegalText::apply('{{arac_sayisi}}'), $hkLlms, $hkAltBilgi,
    str_contains(html_entity_decode(strip_tags($hkHkSayfa), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $hkSayi . ' ücretsiz hesaplama aracı'),
], [$hkSayi, $hkSayi, $hkListe, true]);
// Tanım sınırları: beta, planned, pasif ve e-Arşiv sayılmaz
$eq('Tools::hesapAraciMi: tanım', array_map([App\Core\Tools::class, 'hesapAraciMi'], [
    ['is_active' => 1, 'status' => 'live', 'module' => 'kdv'], ['is_active' => 1, 'status' => 'beta', 'module' => 'kdv'],
    ['is_active' => 1, 'status' => 'planned', 'module' => ''], ['is_active' => 0, 'status' => 'live', 'module' => 'kdv'],
    ['is_active' => 1, 'status' => 'live', 'module' => 'earsiv'],
]), [true, false, false, false, false]);

// Migration 0031: vs_unvan yalnız eski varsayılan ('Serbest Muhasebeci Mali Müşavir') ise boşaltılır; etiket yalnız eskiyse
$hkUnvanEtiket = 'Unvan (isteğe bağlı; işleten için meslek unvanı yalnız gerçekten varsa yazılır)';
$hkUv = static fn (): array => array_values((array) $hkDb->fetch('SELECT svalue, label FROM settings WHERE skey = ?', ['vs_unvan']));
$hkB = [$hkUv()]; // test veritabanı: kurulum + migration'lar sonrası
$hkMig31 = require ROOT_PATH . '/database/migrations/0031_unvan_temizle.php';
$hkDb->query('UPDATE settings SET svalue = ?, label = ? WHERE skey = ?', ['Serbest Muhasebeci Mali Müşavir', 'Unvan', 'vs_unvan']);
$hkMig31['up']($hkDb);
$hkB[] = $hkUv();
$hkMig31['up']($hkDb); // idempotent
$hkB[] = $hkUv();
$hkDb->query('UPDATE settings SET svalue = ?, label = ? WHERE skey = ?', ['Ekonomist', 'Panel etiketi', 'vs_unvan']);
$hkMig31['up']($hkDb);
$hkB[] = $hkUv();
$eq('migration 0031: eski unvan boşaltılır, başka değer ve etiket korunur, idempotent', $hkB,
    [['', $hkUnvanEtiket], ['', $hkUnvanEtiket], ['', $hkUnvanEtiket], ['Ekonomist', 'Panel etiketi']]);

// Araç sayfası JSON-LD: unvan boşken reviewedBy'da jobTitle yok; publisher Organization @id'ye bağlı
$hkDb->query('UPDATE settings SET svalue = ?, label = ? WHERE skey = ?', ['Serbest Muhasebeci Mali Müşavir', 'Unvan', 'vs_unvan']);
$hkMig31['up']($hkDb);
$hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Ayşe Örnek', 'vs_ad_soyad']);
Settings::flush();
$hkTool = $hkRender('/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama'));
$hkTs = $hkSchemas($hkTool) ?? [];
$hkSec = $hkDb->fetch("SELECT section, slug FROM pages WHERE section = 'oranlar' AND is_active = 1 ORDER BY id LIMIT 1");
$hkArt = $hkSec ? ($hkSchemas($hkRender('/oranlar/' . $hkSec['slug'], static fn () => (new App\Controllers\PageController())->inSection(new Request(), (string) $hkSec['slug']))) ?? []) : [];
$hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['', 'vs_ad_soyad']);
Settings::flush();
$hkOrgId = App\Core\Seo::organizationSchema()['@id'] ?? null;
$eq('araç sayfası JSON-LD: jobTitle yok, unvan geçmez, publisher @id = Organization @id', [
    isset($hkTs['WebPage']['reviewedBy']['name']),
    str_contains($hkTool, 'jobTitle'),
    $hkUnvan(implode(' ', array_map($hkJ, $hkTs))),
    $hkTs['WebApplication']['publisher']['@id'] ?? null,
    $hkOrgId === url('/') . '#organization',
    $hkArt['Article']['publisher']['@id'] ?? null,
], [true, false, false, $hkOrgId, true, $hkOrgId]);

// Hazırlayan kişi: Organization founder ve araç reviewedBy aynı Person @id'sine (Hakkımızda #hazirlayan) bağlı; yalnız ad, unvan yok.
// Ad ayarı boşsa founder basılmaz. sameAs yalnız ayar doluysa ve yalnız https adresleri.
$hkKisi = static function (string $ad, string $sameAs) use ($hkDb): void {
    $hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$ad, 'vs_ad_soyad']);
    $hkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$sameAs, 'org_same_as']);
    Settings::flush();
};
$hkKisi('Ayşe Örnek', "https://www.linkedin.com/company/ornek\njavascript:alert(1)\nhttp://duz.example");
$hkOrgK = App\Core\Seo::organizationSchema();
$hkToolK = $hkSchemas($hkRender('/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama'))) ?? [];
$hkKisi('', '');
$hkOrgBos = App\Core\Seo::organizationSchema();
$hkToolBos = $hkSchemas($hkRender('/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama'))) ?? [];
$hkPid = url('/hakkimizda') . '#hazirlayan';
$eq('JSON-LD hazırlayan: founder ve reviewedBy aynı Person @id, yalnız ad; boş ayarda founder ve sameAs yok', [
    $hkOrgK['founder'] ?? null, $hkToolK['WebPage']['reviewedBy']['@id'] ?? null, $hkOrgK['sameAs'] ?? null,
    array_key_exists('founder', $hkOrgBos), array_key_exists('sameAs', $hkOrgBos), isset($hkToolBos['WebPage']['reviewedBy']['@id']),
    (bool) preg_match('#id="hazirlayan"#', (require ROOT_PATH . '/database/content/kurumsal-sayfalar.php')['hakkimizda'][1]),
], [['@type' => 'Person', '@id' => $hkPid, 'name' => 'Ayşe Örnek'], $hkPid, ['https://www.linkedin.com/company/ornek'], false, false, false, true]);
