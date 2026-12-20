<?php
declare(strict_types=1);

/**
 * Yanıt motorları (GEO) için teknik sinyaller: sayfa türü başına JSON-LD (rehber, oran, kurum, liste, kurumsal sayfa) tek blok,
 * çözümlenebilir ve zorunlu alanları dolu; düğümler arası @id başvuruları grafikte; Person düğümünde unvan yok; dizinlenen sayfa
 * türleri arasında <title> tekrarı yok; robots.txt'de arama/yapay zekâ botları adıyla açık, her grup kendi kurallarını taşıyor,
 * özel metin bu botları engellerse yakalanıyor; llms.txt'de doğru araç sayısı, tekil oran/rehber sayfaları ve tüm iç
 * bağlantılar 200; ziyaretçi çözümleyicide Gemini ≠ Google, soru anında getiren bot ≠ arama tarayıcısı, yapay zekâ utm_source'u.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\PageController;
use App\Controllers\SeoController;
use App\Core\CardValue;
use App\Core\Database;
use App\Core\KurumRehberi;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Tools;
use App\Core\Ziyaretci\Cozumleyici;

$sgKeep = [$_GET, $_SERVER];
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$sgDb = Database::instance();

$sgRender = static function (string $uri, callable $fn): string {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['QUERY_STRING'] = '';
    $_GET = [];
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
/** @return array{bloklar: int, gecerli: bool, kok: bool, dugumler: list<array>} */
$sgLd = static function (string $html): array {
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $d = isset($m[1][0]) ? json_decode($m[1][0], true) : null;
    return ['bloklar' => count($m[1]), 'gecerli' => is_array($d), 'kok' => is_array($d) && ($d['@context'] ?? '') === 'https://schema.org',
        'dugumler' => is_array($d) ? array_values(array_filter($d['@graph'] ?? [], 'is_array')) : []];
};
$sgTur = static function (array $dugumler, string $tur): ?array {
    foreach ($dugumler as $n) {
        if (($n['@type'] ?? '') === $tur) {
            return $n;
        }
    }
    return null;
};
/** Grafikte breadcrumb/isPartOf/about/mainEntity @id başvurusu olup da düğümü olmayan kimlikler (site düğümleri hariç). */
$sgKopuk = static function (array $dugumler): array {
    $ids = [];
    $topla = static function (array $x) use (&$topla, &$ids): void {
        if (is_string($x['@id'] ?? null) && count($x) > 1) {
            $ids[$x['@id']] = true; // iç içe tam düğüm de (ör. AboutPage.about içindeki Organization) başvuru hedefidir
        }
        foreach ($x as $v) {
            if (is_array($v)) {
                $topla($v);
            }
        }
    };
    $topla($dugumler);
    $kopuk = [];
    foreach ($dugumler as $n) {
        foreach (['breadcrumb', 'about', 'mainEntity', 'hasPart'] as $k) {
            $ref = $n[$k]['@id'] ?? null;
            if (is_string($ref) && count($n[$k]) === 1 && !isset($ids[$ref])) {
                $kopuk[] = $k . '→' . $ref;
            }
        }
    }
    return $kopuk;
};
/** İç içe bütün Person düğümlerinde unvan alanı var mı? */
$sgUnvanli = static function (array $x) use (&$sgUnvanli): bool {
    if (($x['@type'] ?? '') === 'Person' && (isset($x['jobTitle']) || isset($x['hasCredential']) || isset($x['honorificPrefix']))) {
        return true;
    }
    foreach ($x as $v) {
        if (is_array($v) && $sgUnvanli($v)) {
            return true;
        }
    }
    return false;
};

// ---------------------------------------------------------------- 1) Sayfa türü başına JSON-LD
$sgSayfa = static fn (string $sec, string $slug) => $sgDb->fetch('SELECT * FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$sec, $slug]);
$sgIlk = static fn (string $sec) => $sgDb->fetch('SELECT * FROM pages WHERE section = ? AND is_active = 1 ORDER BY sort_order, id LIMIT 1', [$sec]);
$sgRehber = $sgIlk('rehber');
$sgOran = $sgSayfa('oranlar', 'asgari-ucret') ?: $sgIlk('oranlar');
$sgKurumlar = array_values(array_filter(KurumRehberi::publicData(), static fn ($k) => ($k['slug'] ?? '') !== '' && !KurumRehberi::inceMi($k)));
$sgKurum = $sgKurumlar[0] ?? null;
$sgKat = Tools::categories()[0] ?? null;

$sgSayfalar = [
    'rehber' => $sgRender('/rehber/' . $sgRehber['slug'], static fn () => (new PageController())->inSection(new Request(), (string) $sgRehber['slug'])),
    'oran' => $sgRender('/oranlar/' . $sgOran['slug'], static fn () => (new PageController())->inSection(new Request(), (string) $sgOran['slug'])),
    'kurum' => $sgKurum ? $sgRender(KurumRehberi::sayfaYolu($sgKurum), static fn () => (new App\Controllers\KurumController())->goster(new Request(), (string) $sgKurum['slug'])) : '',
    'kurum-listesi' => $sgRender('/kurum-numaralari', static fn () => (new App\Controllers\KurumController())->index(new Request())),
    'takvim' => $sgRender('/beyanname-takvimi', static fn () => (new App\Controllers\TakvimController())->index(new Request())),
    'araclar' => $sgRender('/araclar', static fn () => (new App\Controllers\ToolController())->hub(new Request())),
    'kategori' => $sgKat ? $sgRender('/kategori/' . $sgKat['slug'], static fn () => (new App\Controllers\ToolController())->category(new Request(), (string) $sgKat['slug'])) : '',
    'oranlar' => $sgRender('/oranlar', static fn () => (new PageController())->hub(new Request())),
    'rehberler' => $sgRender('/rehber', static fn () => (new PageController())->hub(new Request())),
    'iletisim' => $sgRender('/iletisim', static fn () => (new PageController())->resolve(new Request(), 'iletisim')),
    'editoryal' => $sgRender('/editoryal-ilkeler', static fn () => (new PageController())->resolve(new Request(), 'editoryal-ilkeler')),
    'hakkimizda' => $sgRender('/hakkimizda', static fn () => (new PageController())->resolve(new Request(), 'hakkimizda')),
];
$sgLdler = array_map($sgLd, $sgSayfalar);
$eq('GEO JSON-LD: her sayfa türünde tek blok, çözümlenebilir, @context kökte, kopuk @id başvurusu yok, Person unvansız',
    array_map(static fn ($l) => [$l['bloklar'], $l['gecerli'], $l['kok'], $sgKopuk($l['dugumler']), $sgUnvanli($l['dugumler'])], $sgLdler),
    array_map(static fn () => [1, true, true, [], false], $sgLdler));

// Rehber ve oran: Article zorunlu alanları; yayın tarihi ≤ değişiklik tarihi; yazar/yayıncı sitenin Organization'ı
$sgMakale = static function (array $l) use ($sgTur): array {
    $a = $sgTur($l['dugumler'], 'Article') ?? [];
    return [
        array_values(array_filter(['@id', 'headline', 'description', 'url', 'datePublished', 'dateModified', 'author', 'publisher', 'mainEntityOfPage', 'inLanguage'],
            static fn ($k) => empty($a[$k]))),
        isset($a['datePublished'], $a['dateModified']) && strtotime($a['datePublished']) <= strtotime($a['dateModified']),
        ($a['author']['@id'] ?? '') === Seo::orgId() && ($a['publisher']['@id'] ?? '') === Seo::orgId(),
        $sgTur($l['dugumler'], 'BreadcrumbList') !== null,
    ];
};
$eq('GEO JSON-LD rehber/oran: Article alanları dolu, yayın ≤ değişiklik, yazar ve yayıncı #organization, BreadcrumbList',
    [$sgMakale($sgLdler['rehber']), $sgMakale($sgLdler['oran'])], [[[], true, true, true], [[], true, true, true]]);
// Görünür tarih = JSON-LD dateModified = sitemap lastmod (rehber)
$sgRehberMod = PageController::modified($sgRehber);
$sgArt = $sgTur($sgLdler['rehber']['dugumler'], 'Article') ?? [];
$eq('GEO rehber: dateModified sayfa tarihinden, sitemap lastmod aynı gün', [
    substr((string) ($sgArt['dateModified'] ?? ''), 0, 10),
    str_contains(SeoController::sitemapXml(), '<loc>' . e(url('/rehber/' . $sgRehber['slug'])) . '</loc><lastmod>' . date('Y-m-d', (int) strtotime((string) $sgRehberMod)) . '</lastmod>'),
], [date('Y-m-d', (int) strtotime((string) $sgRehberMod)), true]);

// Kurum: GovernmentOrganization (ad, kalıcı kimlik) + onu anlatan WebPage
$sgGov = $sgTur($sgLdler['kurum']['dugumler'], 'GovernmentOrganization') ?? [];
$sgKw = $sgTur($sgLdler['kurum']['dugumler'], 'WebPage') ?? [];
$eq('GEO JSON-LD kurum: GovernmentOrganization + WebPage (about, isPartOf, breadcrumb, yayıncı)', [
    $sgKurum !== null, $sgGov['name'] ?? null, str_ends_with((string) ($sgGov['@id'] ?? ''), '#kurum'),
    ($sgKw['about']['@id'] ?? '') === ($sgGov['@id'] ?? '-'), ($sgKw['isPartOf']['@id'] ?? '') === url('/') . '#website',
    isset($sgKw['breadcrumb']['@id']), ($sgKw['publisher']['@id'] ?? '') === Seo::orgId(),
], [true, $sgKurum['ad'] ?? null, true, true, true, true, true]);

// Liste sayfaları: CollectionPage (ad, adres, site bağı); ItemList varsa sayı = öğe sayısı
$sgListe = static function (array $l) use ($sgTur): array {
    $c = $sgTur($l['dugumler'], 'CollectionPage') ?? [];
    $il = $c['mainEntity'] ?? null;
    return [
        $c !== [] && !empty($c['name']) && !empty($c['@id']) && !empty($c['url']),
        ($c['isPartOf']['@id'] ?? '') === url('/') . '#website',
        ($c['publisher']['@id'] ?? '') === Seo::orgId(),
        !is_array($il) || ($il['@type'] ?? '') !== 'ItemList' || (int) ($il['numberOfItems'] ?? -1) === count($il['itemListElement'] ?? []),
    ];
};
$sgListeler = ['araclar', 'kategori', 'kurum-listesi', 'takvim', 'oranlar', 'rehberler'];
$eq('GEO JSON-LD liste sayfaları: CollectionPage, site bağı, yayıncı, ItemList sayısı tutarlı',
    array_combine($sgListeler, array_map(static fn ($k) => $sgListe($sgLdler[$k]), $sgListeler)),
    array_combine($sgListeler, array_fill(0, count($sgListeler), [true, true, true, true])));
$sgAraclarIl = ($sgTur($sgLdler['araclar']['dugumler'], 'CollectionPage') ?? [])['mainEntity'] ?? [];
$sgKatTools = $sgKat ? array_filter(Tools::active(), static fn ($t) => (int) $t['category_id'] === (int) $sgKat['id']) : [];
$sgKatC = $sgTur($sgLdler['kategori']['dugumler'], 'CollectionPage') ?? [];
$eq('GEO JSON-LD araç listeleri: tüm araçlar listede; kategori dateModified = araçlarının en yeni içerik tarihi', [
    count($sgAraclarIl['itemListElement'] ?? []) >= count(array_filter(Tools::active(), static fn ($t) => ($t['status'] ?? '') !== 'beta')),
    $sgKatC['dateModified'] ?? null,
], [true, $sgKatTools ? date('c', (int) strtotime((string) max(array_filter(array_map([Seo::class, 'contentDate'], $sgKatTools))))) : null]);

// Kurumsal sayfalar: iletişim ContactPage, editoryal WebPage (içerik tarihiyle); Hakkımızda tam Person düğümü (ad + adres, unvansız)
$sgIlt = $sgTur($sgLdler['iletisim']['dugumler'], 'ContactPage') ?? [];
$sgEdt = $sgTur($sgLdler['editoryal']['dugumler'], 'WebPage') ?? [];
$sgEdtSayfa = $sgSayfa('', 'editoryal-ilkeler');
$sgKisi = $sgTur($sgLdler['hakkimizda']['dugumler'], 'Person');
$sgAd = trim(Settings::get('vs_ad_soyad', ''));
$eq('GEO JSON-LD kurumsal sayfalar: ContactPage, WebPage dateModified, Hakkımızda Person (ad, adres; unvan yok)', [
    ($sgIlt['isPartOf']['@id'] ?? '') === url('/') . '#website', !empty($sgIlt['name']),
    substr((string) ($sgEdt['dateModified'] ?? ''), 0, 10) === date('Y-m-d', (int) strtotime((string) PageController::modified($sgEdtSayfa))),
    $sgAd === '' ? null : [$sgKisi['@id'] ?? null, $sgKisi['name'] ?? null, $sgKisi['url'] ?? null, isset($sgKisi['jobTitle'])],
    (bool) preg_match('/mali müşavir|SMMM|serbest muhasebeci/iu', (string) json_encode($sgLdler['hakkimizda']['dugumler'], JSON_UNESCAPED_UNICODE)),
], [true, true, true, $sgAd === '' ? null : [Seo::personId(), $sgAd, Seo::personId(), false], false]);

// ---------------------------------------------------------------- 2) Dizinlenen sayfa türleri arasında <title> tekrarı yok
$sgBasliklar = []; // tam başlık (küçük harf) => [rota, ...]
$sgEkle = static function (string $rota, Seo $s) use (&$sgBasliklar): void {
    $sgBasliklar[mb_strtolower($s->fullTitle())][] = $rota;
};
foreach (Tools::active() as $t) {
    if (($t['status'] ?? '') !== 'beta') {
        $sgEkle('tool:' . $t['slug'], Seo::for('tool:' . $t['slug'], ['title' => $t['name']]));
    }
}
foreach (Tools::categories() as $c) {
    $sgEkle('category:' . $c['slug'], Seo::for('category:' . $c['slug'], ['title' => $c['name'] . ' Araçları']));
}
foreach ($sgDb->fetchAll('SELECT * FROM pages WHERE is_active = 1') as $p) {
    if (str_contains(App\Core\LegalText::apply((string) $p['content']), App\Core\LegalText::MISSING)) {
        continue; // noindex yasal sayfa
    }
    $s = Seo::for('page:' . $p['slug'], ['title' => $p['title']]);
    $s->title = CardValue::fill($s->title) ?? (string) $p['title'];
    $sgEkle('page:' . $p['slug'], $s);
}
foreach ($sgKurumlar as $k) {
    $sgEkle('kurum:' . $k['slug'], Seo::for('kurum:' . $k['slug'], ['title' => App\Controllers\KurumController::sayfaBasligi($k)]));
}
foreach (['araclar', 'kurum-listesi', 'takvim', 'oranlar', 'rehberler'] as $k) {
    if (preg_match('#<title>(.*?)</title>#s', $sgSayfalar[$k], $m)) {
        $sgBasliklar[mb_strtolower(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'))][] = 'liste:' . $k;
    }
}
$eq('GEO başlık: araç, kategori, oran, rehber, kurumsal, kurum ve liste sayfaları arasında aynı <title> yok',
    array_filter($sgBasliklar, static fn ($r) => count($r) > 1), []);

// ---------------------------------------------------------------- 3) robots.txt
$sgKeepR = [Settings::get('site_indexing', '1'), Settings::get('robots_txt')];
$sgRobots = static function (string $ozel) use ($sgDb): string {
    $sgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['1', 'site_indexing']);
    $sgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$ozel, 'robots_txt']);
    Settings::flush();
    return SeoController::robotsText();
};
$sgHepsi = ['*', ...SeoController::AI_BOTLARI];
try {
    $sgVars = $sgRobots('');
    $sgOzelZararsiz = $sgRobots("User-agent: *\nDisallow: /ozel\n");
    $sgOzelYildiz = $sgRobots("User-agent: *\nDisallow: /\n");
    $sgOzelGpt = $sgRobots("User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nAllow: /\n");
} finally {
    $sgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$sgKeepR[0], 'site_indexing']);
    $sgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$sgKeepR[1], 'robots_txt']);
    Settings::flush();
}
$eq('GEO robots varsayılan: her bot adıyla kendi grubunda; hiçbiri ana sayfa/araç/oran sayfasından engellenmiyor', [
    array_map(static fn ($b) => substr_count($sgVars, "User-agent: {$b}\n"), $sgHepsi),
    SeoController::engellenenBotlar($sgVars, '/', $sgHepsi), SeoController::engellenenBotlar($sgVars, '/araclar/kdv-hesaplama', $sgHepsi),
    SeoController::engellenenBotlar($sgVars, '/oranlar/asgari-ucret', $sgHepsi), SeoController::engellenenBotlar($sgVars, '/llms.txt', $sgHepsi),
    str_contains($sgVars, 'Sitemap: ' . url('/sitemap.xml')),
], [array_fill(0, count($sgHepsi), 1), [], [], [], [], true]);
// Gruplar birleşmez: form adreslerinin Disallow'u adı yazılı her botun kendi grubunda da geçerli olmalı
$eq('GEO robots varsayılan: form adreslerinin Disallow kuralı her grupta (adı yazılı botlar dahil)', [
    SeoController::engellenenBotlar($sgVars, '/hata-bildir?sayfa=/araclar/kdv-hesaplama', $sgHepsi),
    SeoController::engellenenBotlar($sgVars, '/kurum-numaralari?talep=1', $sgHepsi),
    SeoController::engellenenBotlar($sgVars, '/hata-bildir', $sgHepsi),
    substr_count($sgVars, "Disallow: /hata-bildir?\n") === count($sgHepsi),
], [$sgHepsi, $sgHepsi, [], true]);
$eq('GEO robots özel metin: olduğu gibi yayımlanır; yapay zekâ botlarını kesen metin yakalanır', [
    SeoController::engellenenBotlar($sgOzelZararsiz), str_contains($sgOzelZararsiz, 'GPTBot'),
    SeoController::engellenenBotlar($sgOzelYildiz), SeoController::engellenenBotlar($sgOzelGpt),
], [[], false, SeoController::AI_BOTLARI, ['GPTBot']]);
// Değerlendirici: en uzun kural kazanır (eşitlikte Allow), çok satırlı User-agent grubu, joker ve $; yorum ve boş Disallow
$sgR = "# yorum\nUser-agent: a\nUser-agent: b\nDisallow: /\nAllow: /acik\n\nUser-agent: *\nDisallow: /*.pdf$\nDisallow:\n";
$eq('GEO robots değerlendirici: RFC 9309 eşleşmesi', [
    SeoController::engellenenBotlar($sgR, '/', ['a', 'b', 'c']), SeoController::engellenenBotlar($sgR, '/acik/x', ['a', 'B']),
    SeoController::engellenenBotlar($sgR, '/belge.pdf', ['c']), SeoController::engellenenBotlar($sgR, '/belge.pdf?x=1', ['c']),
    SeoController::engellenenBotlar("User-agent: *\nDisallow: /x\nAllow: /x\n", '/x', ['c']),
], [['a', 'b'], [], ['c'], [], []]);
// "$" yalnız desenin sonunda satır sonu çapasıdır; ortadaki "$" sıradan karakterdir
$sgD = "User-agent: *\nDisallow: /fiyat\$\nDisallow: /a\$b\n";
$eq('GEO robots değerlendirici: $ yalnız desen sonunda çapa (RFC 9309)', [
    SeoController::engellenenBotlar($sgD, '/fiyat', ['c']), SeoController::engellenenBotlar($sgD, '/fiyatlar', ['c']),
    SeoController::engellenenBotlar($sgD, '/a$b/x', ['c']), SeoController::engellenenBotlar($sgD, '/a', ['c']),
    SeoController::engellenenBotlar($sgD, '/ab', ['c']),
    SeoController::robotsDeseni('/x$y$'), SeoController::robotsDeseni('/*.pdf$'),
], [['c'], [], ['c'], [], [], '#^/x\\$y$#', '#^/.*\\.pdf$#']);
// Test ve geliştirme veritabanındaki kayıtlı robots ayarı (boş ya da özel) arama/yapay zekâ botlarını engellemez
$eq('GEO robots kayıtlı ayar: arama ve yapay zekâ botları engellenmiyor',
    $sgKeepR[0] === '1' ? SeoController::engellenenBotlar(SeoController::robotsText(), '/', $sgHepsi) : [], []);

// ---------------------------------------------------------------- 4) llms.txt
$sgLlms = SeoController::llmsText();
$sgAktif = Tools::yayindakiHesapAraclari();
$sgTekil = $sgDb->fetchAll("SELECT section, slug, title FROM pages WHERE is_active = 1 AND section <> ''");
preg_match_all('#\]\((https?://[^)\s]+)\)(?::\s*(.*))?#', $sgLlms, $sgLm);
$sgTaban = rtrim(url('/'), '/');
$sgIc = array_values(array_unique(array_filter($sgLm[1], static fn ($u) => str_starts_with($u, $sgTaban . '/'))));
preg_match_all('#<loc>(.*?)</loc>#', SeoController::sitemapXml(), $sgSm);
$sgSitemap = array_flip(array_map(static fn ($u) => html_entity_decode($u, ENT_QUOTES | ENT_XML1, 'UTF-8'), $sgSm[1]));
$eq('GEO llms.txt: gerçek araç sayısı, tekil oran ve rehber sayfaları açıklamalı, haberler, tarih; tahmini sayı yok', [
    str_contains($sgLlms, '- ' . count($sgAktif) . ' ücretsiz araç'), str_contains($sgLlms, "100'ü aşkın"),
    array_values(array_filter($sgTekil, static fn ($p) => !preg_match('#\]\(' . preg_quote(url('/' . $p['section'] . '/' . $p['slug']), '#') . '\): \S.{20,}#u', $sgLlms))),
    str_contains($sgLlms, '](' . url('/haberler') . ')'), (bool) preg_match('/son güncellenme tarihi: \d{4}-\d{2}-\d{2}\./u', $sgLlms),
    str_contains($sgLlms, '{{') || str_contains($sgLlms, '{Yıl}') || str_contains($sgLlms, '%,') || str_contains($sgLlms, '( '),
], [true, false, [], true, true, false]);
// Haberler satırı yalnız gerçekten çekilen kaynakları sayar: bağlantı kartının kurum adı ("Gelir İdaresi Başkanlığı (GİB)") kaynak
// gibi anılmaz; GİB yalnız çekilen Dijital Vergi Dairesi kaynağı olarak geçer
$sgHaberSatiri = preg_match('#^- \[Resmî kurum haberleri[^\n]*$#mu', $sgLlms, $sgHm) ? $sgHm[0] : '';
$sgKartKurumlari = array_map(static fn (array $k): string => (string) $k['kurum'], App\Core\Duyurular::BAGLANTI_KARTLARI);
$eq('GEO llms.txt: haberler satırında kaynak listesi Duyurular::kurumMetni ile aynı, kaynak olmayan kurum adı yok', [
    $sgHaberSatiri !== '' && str_contains($sgHaberSatiri, App\Core\Duyurular::kurumMetni(false, PHP_INT_MAX)),
    (bool) preg_match('/\bGİB\b|Gelir İdaresi/u', $sgHaberSatiri),
    array_values(array_filter($sgKartKurumlari, static fn (string $k): bool => str_contains($sgHaberSatiri, $k))),
], [true, App\Core\Duyurular::KAYNAKLAR['dijitalgib']['aktif'], []]);
$eq('GEO llms.txt: güven sayfaları (hesaplama yöntemi, değişiklik günlüğü) Ana bölümler altında', [
    str_contains($sgLlms, '](' . url('/hesaplama-yontemi-ve-kaynaklar') . '): '),
    str_contains($sgLlms, '](' . url('/degisiklik-gunlugu') . '): '),
], [true, true]);
$eq('GEO llms.txt: her iç bağlantı site haritasında (site haritası adresi hariç)',
    array_values(array_filter($sgIc, static fn ($u) => !isset($sgSitemap[$u]) && $u !== url('/sitemap.xml'))), []);

// İç bağlantılar gerçekten 200 döner: her biri ayrı PHP sürecinde ön denetleyiciden (App::run) geçirilir; yanıt gövdesi atılır
$sgDir = sys_get_temp_dir() . '/seo-geo-' . getmypid();
@mkdir($sgDir, 0700);
$sgScript = $sgDir . '/istek.php';
file_put_contents($sgScript, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = ' . var_export((string) $_SERVER['HTTP_HOST'], true) . '; $_SERVER["REMOTE_ADDR"] = "192.0.2.67";
$_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0 (compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot)"; $_SERVER["HTTP_ACCEPT_LANGUAGE"] = "tr";
$_GET = [];
ob_start();
register_shutdown_function(static function (): void {
    while (ob_get_level() > 0) { ob_end_clean(); }
    echo "@@KOD:" . (int) http_response_code();
});
require ' . var_export(ROOT_PATH . '/app/bootstrap.php', true) . ';
App\Core\App::instance()->run();
');
$sgIni = ($i = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($i) : '';
$sgKodlar = [];
$sgBek = [];
foreach (array_chunk($sgIc, 8) as $parca) {
    foreach ($parca as $u) {
        $yol = substr($u, strlen($sgTaban)) ?: '/';
        $sgBek[$u] = popen(escapeshellarg(PHP_BINARY) . $sgIni . ' ' . escapeshellarg($sgScript) . ' ' . escapeshellarg($yol) . ' 2>&1', 'r');
    }
    foreach ($sgBek as $u => $h) {
        $o = (string) stream_get_contents($h);
        pclose($h);
        $sgKodlar[$u] = preg_match('/@@KOD:(\d+)\s*$/', $o, $mm) ? (int) $mm[1] : 0;
    }
    $sgBek = [];
}
@unlink($sgScript);
@rmdir($sgDir);
$eq('GEO llms.txt: iç bağlantıların hepsi 200 (' . count($sgIc) . ' adres)', [count($sgIc) > 40, array_filter($sgKodlar, static fn ($k) => $k !== 200)], [true, []]);

// ---------------------------------------------------------------- 5) Ziyaretçi çözümleyici: yapay zekâ kaynakları
$eq('GEO çözümleyici: Gemini/Bard Google organik sayılmaz; Google yine organik; yeni asistan alan adları', [
    Cozumleyici::kaynak('https://gemini.google.com/app/abc?q=gizli', 'alanadi.com'),
    Cozumleyici::kaynak('https://bard.google.com/', 'alanadi.com'),
    Cozumleyici::kaynak('android-app://com.google.android.apps.bard/', 'alanadi.com'),
    Cozumleyici::kaynak('https://www.google.com/search?q=kdv', 'alanadi.com'),
    Cozumleyici::kaynak('https://copilot.microsoft.com/chats/x', 'alanadi.com'),
    Cozumleyici::kaynak('https://claude.ai/chat/x', 'alanadi.com'),
    Cozumleyici::kanal('gemini.google.com', 'Gemini', '', '/araclar/kdv-hesaplama'),
    Cozumleyici::kanal('google.com', 'Google', '', '/araclar/kdv-hesaplama'),
], [['gemini.google.com', 'Gemini'], ['bard.google.com', 'Gemini'], ['com.google.android.apps.bard', 'Gemini'], ['google.com', 'Google'],
    ['copilot.microsoft.com', 'Copilot'], ['claude.ai', 'Claude'], 'asistan', 'organik']);
$eq('GEO çözümleyici: soru anında getiren bot, arama tarayıcısı ve eğitim tarayıcısı ayrı adlarla', [
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-User/1.0; +https://www.anthropic.com)'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-SearchBot/1.0; +https://www.anthropic.com)'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +https://www.anthropic.com)'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)'),
    Cozumleyici::bot('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)'),
], ['ChatGPT-User (soru anında)', 'OAI-SearchBot (ChatGPT arama)', 'GPTBot (OpenAI)', 'Claude-User (soru anında)', 'Claude-SearchBot (Claude arama)',
    'Claude (Anthropic)', 'Perplexity-User (soru anında)', 'Perplexity']);
$eq('GEO çözümleyici: bot adları sütun sınırında (40) ve hepsi farklı', [
    max(array_map('mb_strlen', ['ChatGPT-User (soru anında)', 'OAI-SearchBot (ChatGPT arama)', 'Claude-SearchBot (Claude arama)', 'Perplexity-User (soru anında)', 'MistralAI-User (soru anında)'])) <= 40,
], [true]);
$eq('GEO çözümleyici: yapay zekâ utm_source değerleri tanınır; serbest utm metni yok sayılır', [
    Cozumleyici::utmAsistan('chatgpt.com'), Cozumleyici::utmAsistan(' ChatGPT.com '), Cozumleyici::utmAsistan('perplexity'),
    Cozumleyici::utmAsistan('copilot.com'), Cozumleyici::utmAsistan('gemini'), Cozumleyici::utmAsistan('claude.ai'),
    Cozumleyici::utmAsistan('bulten-aralik'), Cozumleyici::utmAsistan(''),
], [['chatgpt.com', 'ChatGPT'], ['chatgpt.com', 'ChatGPT'], ['perplexity.ai', 'Perplexity'], ['copilot.microsoft.com', 'Copilot'],
    ['gemini.google.com', 'Gemini'], ['claude.ai', 'Claude'], ['', ''], ['', '']]);

// Giriş kaynağı (Kayit::yaz kuyruk satırının k/s/r alanları): Referer'sız utm_source=chatgpt.com ziyareti asistan kaynağı; Referer
// motoru ve site içi gezinti utm'den önce gelir; serbest ya da dizi utm değeri yok sayılır
$sgH = 'alanadi.com';
$eq('GEO ziyaretçi giriş kaynağı: utm_source yalnız Referer motor vermediğinde ve dış/boş Referer ile; serbest değer yazılmaz', [
    Cozumleyici::giris('', $sgH, '', 'chatgpt.com'),
    Cozumleyici::giris('', $sgH, '', 'perplexity'),
    Cozumleyici::giris('https://www.google.com/', $sgH, '', 'chatgpt.com'),
    Cozumleyici::giris('https://forum.ornek.org/konu/1', $sgH, '', 'chatgpt.com'),
    Cozumleyici::giris('https://alanadi.com/araclar?x=1', $sgH, '', 'chatgpt.com'),
    Cozumleyici::giris('', $sgH, '', 'kampanya-adi@ornek.com'),
    Cozumleyici::giris('', $sgH, '', ['dizi']),
    Cozumleyici::giris('https://gemini.google.com/', $sgH, '', null),
], [
    ['chatgpt.com', 'ChatGPT', ''], ['perplexity.ai', 'Perplexity', ''], ['google.com', 'Google', ''], ['chatgpt.com', 'ChatGPT', ''],
    ['', '', '/araclar'], ['', '', ''], ['', '', ''], ['gemini.google.com', 'Gemini', ''],
]);
$sgKayitKod = (string) file_get_contents(ROOT_PATH . '/app/core/ziyaretci/Kayit.php');
$eq('GEO ziyaretçi kaydı: kuyruk satırı giriş kaynağını Cozumleyici::giris ile ve utm_source ile üretir',
    (bool) preg_match('/Cozumleyici::giris\(\$ref, \$host, Request::basePath\(\), \$_GET\[\'utm_source\'\] \?\? null\)/', $sgKayitKod), true);

[$_GET, $_SERVER] = $sgKeep;
