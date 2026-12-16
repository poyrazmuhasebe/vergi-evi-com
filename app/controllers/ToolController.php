<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Config;
use App\Core\Embed;
use App\Core\RateLimit;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Search;
use App\Core\Seo;
use App\Core\Tools;

final class ToolController extends Controller
{
    /** Hesap POST'u (/araclar/{slug}, /gom/{slug}) hız sınırı: IP başına dakikada 60 (CSRF istisnası olduğu için). */
    public const POST_SINIRI = 60;
    /** postToQuery'nin bir dizi alanından aktardığı en çok öğe (fazlası sessizce kesilmez; girdi uyarısı verilir). */
    public const DIZI_SINIRI = 300;

    /** Gönderilen form PHP max_input_vars ya da DIZI_SINIRI yüzünden eksik okunduysa kullanıcıya gösterilecek mesaj (araç iskeleti basar). */
    private static ?string $girdiUyarisi = null;

    public static function girdiUyarisi(): ?string
    {
        return self::$girdiUyarisi;
    }
    /** /araclar — tüm araçlar merkezi */
    public function hub(Request $req): void
    {
        $seo = Seo::for('hub', [
            'title' => 'Tüm Vergi, Muhasebe ve Maaş Hesaplama Araçları',
            'description' => 'Vergi, bordro, SGK, faiz ve fatura işlemleri için ücretsiz muhasebe hesaplama araçlarının tam listesi.',
            'canonical' => '/araclar',
        ]);
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Araçlar', '/araclar']]);
        $groups = Tools::grouped();
        $this->itemList($seo, array_merge(...array_map(static fn ($g) => $g['tools'], array_values($groups)) ?: [[]]));
        $this->view('pages/hub', ['seo' => $seo, 'groups' => $groups]);
    }

    /** /kategori/{kategori} */
    public function category(Request $req, string $slug): void
    {
        $cat = Tools::categoryBySlug($slug);
        if (!$cat || (int) $cat['is_active'] !== 1) {
            App::notFound();
        }
        $tools = array_values(array_filter(Tools::active(), static fn ($t) => (int) $t['category_id'] === (int) $cat['id']));
        $seo = Seo::for('category:' . $slug, [
            'title' => $cat['name'] . ' Araçları',
            'description' => $cat['short_desc'],
            'canonical' => '/kategori/' . $slug,
        ]);
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Araçlar', '/araclar'], [$cat['name'], '/kategori/' . $slug]]);
        $this->itemList($seo, $tools);
        // Kategori giriş metnindeki canlı değer yer tutucuları (RateWidgets; araç ve oran sayfalarıyla aynı kural)
        $cat['content'] = RateWidgets::apply((string) ($cat['content'] ?? ''));
        $this->view('pages/category', ['seo' => $seo, 'category' => $cat, 'tools' => $tools]);
    }

    /** /araclar/{slug} */
    public function showBySlug(Request $req, string $slug): void
    {
        $tool = Tools::bySlug(strtolower($slug));
        if (!$tool || (int) $tool['is_active'] !== 1) {
            App::notFound();
        }
        $this->postToQuery($req, $tool);
        $this->show($req, $tool);
    }

    /**
     * /gom/{slug} — gömülebilir araç (başka sitelerde iframe). Aynı render akışı; pages/tool iskeleti Embed::active()
     * iken layouts/embed düzenine geçer (site başlığı/menü/içerik/SSS yok). Hariç araçlar ya da kapalı ayar → 404.
     */
    /**
     * /gom — gömülebilir araçların tanıtım sayfası (dizinlenir): kategoriye göre liste, her aracın kodu ve önizleme bağlantısı,
     * kullanım koşulları. Liste Embed::allows ile süzülür (hariç modüller hiç görünmez). Gömme kapalıysa 404.
     */
    public function embedHub(Request $req): void
    {
        if (!Embed::enabled()) {
            App::notFound();
        }
        $seo = Seo::for('gom', [
            'title' => 'Sitenize Hesaplama Aracı Ekleyin: Ücretsiz Gömme Kodları',
            'description' => 'KDV, maaş, kıdem tazminatı ve diğer hesaplama araçlarını kendi sitenize iframe koduyla ekleyin. Ücretsiz ve reklamsız; oranlar kendiliğinden güncellenir.',
            'canonical' => '/gom',
        ]);
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Araçlar', '/araclar'], ['Sitenize ekleyin', '/gom']]);
        $groups = [];
        foreach (Tools::grouped() as $k => $g) {
            $tools = array_values(array_filter($g['tools'], static fn (array $t): bool => Embed::allows($t)));
            if ($tools) {
                $groups[$k] = ['category' => $g['category'], 'tools' => $tools];
            }
        }
        $this->itemList($seo, array_merge(...array_map(static fn ($g) => $g['tools'], array_values($groups)) ?: [[]]));
        $this->view('pages/gom', ['seo' => $seo, 'groups' => $groups]);
    }

    public function embed(Request $req, string $slug): void
    {
        $tool = Tools::bySlug(strtolower($slug));
        if (!Embed::enabled() || !$tool || !Embed::allows($tool)) {
            App::notFound();
        }
        Embed::activate();
        // Meta robots noindex'e ek güvence: başlık HTML ayrıştırılmadan da okunur (meta noindex,follow ile aynı karar).
        header('X-Robots-Tag: noindex, follow');
        $this->postToQuery($req, $tool);
        $this->show($req, $tool);
    }

    /**
     * Sunucuda hesap yapan istekler için hız sınırı (IP başına dakikada POST_SINIRI): POST ve hesap parametresi taşıyan GET
     * (?tutar=… — yalnız dönem/izleme parametreli ya da parametresiz düz sayfa GET'i sayılmaz). IPv6'da /64 önek tek istemci sayılır.
     * Aşımda 429 (gömmede gömme düzeni ve frame-ancestors). Sayaç dosyaları ara sıra temizlenir (RateLimit::gc).
     */
    private static function hizSiniri(Request $req, array $tool): void
    {
        if (PHP_SAPI === 'cli' && !(Config::isTest() && getenv('MUHASEBE_TEST_HIZ_SINIRI') === '1')) {
            return; // test koşucusu sayfaları süreç içinde üretir (tek "istemci"); sınır yalnız HTTP isteklerine (ve onu sınayan teste)
        }
        $hesap = $req->isPost();
        if (!$hesap) {
            foreach (array_keys($_GET) as $k) {
                if (is_string($k) && !in_array($k, self::HESAPSIZ_PARAM, true) && !str_starts_with($k, 'utm_')) {
                    $hesap = true;
                    break;
                }
            }
        }
        if (!$hesap) {
            return;
        }
        RateLimit::gc();
        if (!RateLimit::hit('arac-hesap:' . self::istemciAnahtari(Request::clientIp()), self::POST_SINIRI, 60)) {
            header('Retry-After: 60');
            \App\Core\View::display('pages/429', ['seo' => Seo::for('429', ['title' => 'Çok fazla istek']), 'tool' => $tool], 429);
            exit;
        }
    }

    /** Hesap sayılmayan sorgu parametreleri (dönem seçimi, izleme). */
    private const HESAPSIZ_PARAM = ['donem', 'fbclid', 'gclid', 'yclid', 'msclkid', 'ref'];

    /** Hız sınırı anahtarı: IPv4 adresin kendisi, IPv6 /64 önek (adres döndürerek sınır aşılmasın). */
    public static function istemciAnahtari(string $ip): string
    {
        return RateLimit::istemci($ip);
    }

    /** Hesap formunun POST gövdesini araçların okuduğu sorgu parametrelerine aktarır. */
    private function postToQuery(Request $req, array $tool = []): void
    {
        self::hizSiniri($req, $tool);
        self::$girdiUyarisi = null;
        if (self::girdiKesildi($req->isPost() ? $_POST : $_GET)) {
            // Eksik okunmuş satırlarla hesap yapılmaz (boş sonuç ya da yanıltıcı satır hatası yerine açık mesaj): hesap girdileri
            // atılır, form boş gösterilir; dönem seçimi korunur.
            self::$girdiUyarisi = 'Çok fazla satır ya da alan gönderildi; bu kadar büyük bir liste tek seferde işlenemiyor (en çok '
                . number_format(max(1, (int) ini_get('max_input_vars')), 0, ',', '.') . ' alan, bir listede en çok ' . self::DIZI_SINIRI
                . ' satır). Satır sayısını azaltın ya da listeyi parçalara bölerek hesaplayın.';
            foreach (array_keys($_GET) as $k) {
                if (is_string($k) && $k !== 'donem' && !str_starts_with($k, '_')) {
                    unset($_GET[$k]);
                }
            }
            header('Cache-Control: no-store');
            return;
        }
        if ($req->isPost()) {
            // Araçlar girdileri sorgu parametresinden okur; POST gövdesi aynı yere aktarılır (yalnızca metin değerler, sınırlı boyut).
            // Böylece JS kapalıyken de hesap yapılır ama tutarlar adres satırına/erişim günlüğüne yazılmaz.
            $n = 0;
            foreach ($_POST as $k => $v) {
                if (!is_string($k) || str_starts_with($k, '_')) {
                    continue;
                }
                if (++$n > 100) {
                    break;
                }
                if (is_string($v)) {
                    $_GET[$k] = mb_substr($v, 0, 20000);
                } elseif (is_array($v)) {
                    $_GET[$k] = array_slice(array_map(static fn ($x) => is_string($x) ? mb_substr($x, 0, 500) : '', $v), 0, self::DIZI_SINIRI);
                }
            }
            header('Cache-Control: no-store');
        }
    }

    /**
     * Girdi eksik okundu mu? PHP max_input_vars aşılınca fazla değişkenleri uyarıyla atar (araç kısmi listeyle yanlış/boş sonuç
     * verirdi); ayrıca bir dizi alanı DIZI_SINIRI'nı aşarsa postToQuery onu keserdi. İkisi de "çok fazla satır" sayılır.
     * @param array<mixed> $girdi
     */
    public static function girdiKesildi(array $girdi): bool
    {
        $max = (int) ini_get('max_input_vars');
        $n = 0;
        $diziAsimi = false;
        $say = static function (array $a, int $derinlik) use (&$say, &$n, &$diziAsimi): void {
            foreach ($a as $v) {
                if (is_array($v)) {
                    if ($derinlik === 0 && count($v) > self::DIZI_SINIRI) {
                        $diziAsimi = true;
                    }
                    $say($v, $derinlik + 1);
                } else {
                    $n++;
                }
            }
        };
        $say($girdi, 0);
        if ($diziAsimi || ($max > 0 && $n >= $max)) {
            return true;
        }
        $son = error_get_last();
        return is_array($son) && str_contains((string) ($son['message'] ?? ''), 'Input variables exceeded');
    }

    public function show(Request $req, array $tool): void
    {
        // İçerik ve SSS'deki canlı değer yer tutucuları ({{kira:oran}} vb., RateWidgets): sayfa metni, SSS ve FAQPage JSON-LD aynı
        // çözülmüş metni kullanır. Dönem seçiminden ÖNCE: değerler bugün yürürlükteki parametrelerdir (?donem= metni değiştirmez).
        $tool['content'] = RateWidgets::apply((string) ($tool['content'] ?? ''));
        $faq = json_decode((string) ($tool['faq_json'] ?? ''), true);
        $faq = RateWidgets::faq(is_array($faq) ? $faq : []);
        // Dönem seçimi (?donem=2027 ya da formdaki "Parametre dönemi"); geçersizse varsayılan dönem.
        \App\Core\Tax::setPeriod($req->query('donem'));
        $seo = Seo::for('tool:' . $tool['slug'], [
            'title' => $tool['name'],
            'description' => $tool['short_desc'],
            'canonical' => '/araclar/' . $tool['slug'],
        ]);
        // Parametreleri tam doğrulanmamış (beta) araçlar açık ama arama motorlarına dizinletilmez.
        // Gömme sayfası (/gom) da dizinlenmez (X-Robots-Tag başlığı embed()'de; <link rel="canonical"> layouts/embed'de kapanır).
        if (($tool['status'] ?? '') === 'beta' || Embed::active()) {
            $seo->robots = 'noindex,follow';
        }
        $crumbs = [['Ana Sayfa', '/'], ['Araçlar', '/araclar']];
        if (!empty($tool['category_slug'])) {
            $crumbs[] = [$tool['category_name'], '/kategori/' . $tool['category_slug']];
        }
        $crumbs[] = [$tool['name'], '/araclar/' . $tool['slug']];
        $seo->breadcrumbs($crumbs);
        // JSON-LD tek grafik (Seo::graph): WebPage (#webpage) → mainEntity WebApplication (#app), breadcrumb (#breadcrumb),
        // hasPart FAQPage (#faq); publisher yalnız #organization başvurusu. Tarih: içerik tarihi (Seo::contentDate), toplu güncelleme değil.
        $page = url('/araclar/' . $tool['slug']);
        $mod = Seo::contentDate($tool);
        $kontrol = tool_reviewer($tool);
        $seo->addSchema(array_filter([
            '@type' => 'WebPage',
            '@id' => $page . '#webpage',
            'url' => $page,
            'name' => $tool['name'],
            'description' => $tool['short_desc'],
            'inLanguage' => 'tr-TR',
            'isPartOf' => ['@id' => url('/') . '#website'],
            'breadcrumb' => ['@id' => $page . '#breadcrumb'],
            'mainEntity' => ['@id' => $page . '#app'],
            'hasPart' => $faq ? ['@id' => $page . '#faq'] : null,
            'publisher' => Seo::orgRef(),
            'dateModified' => $mod ? date('c', strtotime($mod)) : null,
            // İnceleyen: yalnız ad (unvan yok — işleten mali müşavir değildir; vs_unvan bilinçli olarak kullanılmaz). Hazırlayan kişi
            // (vs_ad_soyad) Hakkımızda'daki kimliğiyle (@id) bağlanır; ad ayarı boşsa aracın kendi inceleyen adı kimliksiz kalır.
            'reviewedBy' => $kontrol !== '' ? (Seo::personRef() ?? ['@type' => 'Person', 'name' => $kontrol]) : null,
            'lastReviewed' => $kontrol !== '' && $mod ? date('Y-m-d', strtotime($mod)) : null,
        ], static fn ($v) => $v !== null));
        $seo->addSchema(array_filter([
            '@type' => 'WebApplication',
            '@id' => $page . '#app',
            'name' => $tool['name'],
            'url' => $page,
            'description' => $tool['short_desc'],
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'tr-TR',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'TRY'],
            'dateModified' => $mod ? date('c', strtotime($mod)) : null,
            'publisher' => Seo::orgRef(),
        ], static fn ($v) => $v !== null));
        $seo->faq($faq);
        if ($faq) {
            $seo->schemas[array_key_last($seo->schemas)]['isPartOf'] = ['@id' => $page . '#webpage'];
        }
        // Hesap/seçim parametreli GET adresleri (ör. ?kod=601, ?tutar=…) dizinlenmez; canonical araç sayfasıdır. Dizine açık kalanlar:
        // izleme parametreleri, ?donem= (canonical ana sayfa) ve aracın kendi kararı (ör. vergi dairesi ?sayfa=N, tool.php).
        foreach (array_keys($_GET) as $k) {
            if (!is_string($k) || !(in_array($k, ['donem', 'sayfa', 'gclid', 'fbclid', 'msclkid', 'yclid'], true) || str_starts_with($k, 'utm_'))) {
                $seo->robots = 'noindex,follow';
                break;
            }
        }

        $manifest = Tools::manifest((string) $tool['module']);
        $data = ['seo' => $seo, 'tool' => $tool, 'faq' => $faq, 'related' => Tools::related($tool), 'ilgiliSayfalar' => Tools::ilgiliSayfalar($tool)];

        if ($manifest && isset($manifest['render']) && is_callable($manifest['render'])) {
            ($manifest['render'])($req, $tool, $data);
            return;
        }
        // Modülü henüz yazılmamış araçlar: bilgilendirici "yakında" sayfası
        $this->view('pages/tool-coming', $data);
    }

    /** /arama/oneri hız sınırı: IP başına dakikada (her tuş vuruşu bir istek olabilir; tarayıcı yanıtı 5 dk önbellekler). */
    public const ONERI_SINIRI = 240;
    /** /arama sonuç sayfası: IP başına dakikada en çok bu kadar istek (aşımda 429 sayfa; insan kullanımı dakikada birkaç arama). */
    public const ARAMA_SINIRI = 60;

    /**
     * /arama — gruplu site araması (Search::ara, yüzey 'sayfa'; sonuç görünüme hazır verilir, görünüm yeniden aramaz).
     * Sorgu anonim arama günlüğüne yazılır (App\Core\Arama\Gunluk; kişisel veri biçimli sorgular asla).
     */
    public function search(Request $req): void
    {
        if (PHP_SAPI !== 'cli') {
            RateLimit::gc();
            if (!RateLimit::hit('arama-sayfa:' . self::istemciAnahtari(Request::clientIp()), self::ARAMA_SINIRI, 60)) {
                header('Retry-After: 60');
                \App\Core\View::display('pages/429', ['seo' => Seo::for('429', ['title' => 'Çok fazla arama isteği']),
                    'baslik' => 'Çok fazla arama isteği',
                    'aciklama' => 'Kısa sürede çok sayıda arama yapıldı; sınır bir dakika içinde kalkar.'], 429);
                return;
            }
        }
        $q = self::queryParam($req);
        $sonuc = Search::ara($q, 'sayfa', true);
        $seo = Seo::for('search', [
            'title' => 'Sitede Ara',
            'description' => 'Hesaplama araçları, oranlar, beyanname takvimi, hesap planı, vergi dairesi ve kurum numaraları içinde arama yapın.',
            'canonical' => '/arama',
        ]);
        $seo->robots = 'noindex,follow';
        $grup = $req->query('grup', '');
        $grup = is_string($grup) && isset(Search::GRUP_ADLARI[$grup]) ? $grup : '';
        // ?grup= sekmesinin sayfalı tam listesini görünüm Search::ara grup kipiyle alır (AramaSunum::grupSayfasi)
        $this->view('pages/search', ['seo' => $seo, 'q' => $q, 'sonuc' => $sonuc, 'grup' => $grup]);
    }

    /**
     * GET /arama/oneri?q=… — anlık arama önerileri (JSON). Oturum başlatmaz (App::run), 60 sn önbelleklenebilir (panel değişikliği tarayıcıda en çok 1 dk bayat).
     * Sözleşme: {"q","tur","en_iyi","gruplar","oneri","yonlendir"} — Search::ara(q, 'oneri').
     * Geçiş (bir sürüm daha): eski {"items":[{name,url,category,desc,icon}] (≤8),"categories":[{name,url}],"pages":[{name,url}] (≤3),
     * "suggestion"} aynı yanıtta, aynı sıralamadan türetilir. IP başına dakikada ONERI_SINIRI istek (aşımda 429).
     */
    public function suggest(Request $req): void
    {
        if (PHP_SAPI !== 'cli') {
            RateLimit::gc();
            if (!RateLimit::hit('arama-oneri:' . self::istemciAnahtari(Request::clientIp()), self::ONERI_SINIRI, 60)) {
                http_response_code(429);
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                header('Retry-After: 60');
                header('X-Robots-Tag: noindex');
                echo '{"hata":"Çok fazla istek. Lütfen biraz sonra tekrar deneyin."}';
                return;
            }
        }
        $q = self::queryParam($req);
        $d = Search::araDetay($q, 'oneri', true);
        $out = $d['sonuc'] + ['items' => [], 'categories' => [], 'pages' => [], 'suggestion' => $d['sonuc']['oneri']];
        if ($out['tur'] !== 'kisisel') {
            $byId = [];
            foreach (Tools::active() as $t) {
                $byId[(int) $t['id']] = $t;
            }
            $catById = [];
            foreach (Tools::categories(true) as $c) {
                $catById[(int) $c['id']] = $c;
            }
            foreach ($d['tam'] as $liste) {
                foreach ($liste as $o) {
                    $b = $o['b'];
                    if ($o['kod'] === 'arac' && count($out['items']) < 8 && ($t = $byId[(int) $b['ref']] ?? null)) {
                        $out['items'][] = ['name' => (string) $t['name'], 'url' => path('/araclar/' . $t['slug']),
                            'category' => (string) ($t['category_name'] ?? ''), 'desc' => (string) $t['short_desc'], 'icon' => (string) ($t['icon'] ?: 'calc')];
                    } elseif ($o['kod'] === 'kategori' && count($out['categories']) < 3 && ($c = $catById[(int) $b['ref']] ?? null)) {
                        $out['categories'][] = ['name' => (string) $c['name'], 'url' => path('/kategori/' . $c['slug'])];
                    } elseif ($o['kod'] === 'sayfa' && count($out['pages']) < 3) {
                        $out['pages'][] = ['name' => (string) $b['baslik'], 'url' => path($b['url'])];
                    }
                }
            }
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        // Kişisel veri biçimli sorgunun yanıtı paylaşılan önbelleklerde tutulmasın
        header('Cache-Control: ' . ($out['tur'] === 'kisisel' ? 'no-store' : 'public, max-age=60'));
        header('X-Robots-Tag: noindex');
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Arama sorgusu: dizi/geçersiz değerler boş, en fazla Search::MAX_QUERY karakter. */
    private static function queryParam(Request $req): string
    {
        $q = $req->query('q', '');
        if (!is_string($q)) {
            return '';
        }
        return Search::temizle($q);
    }

    private function itemList(Seo $seo, array $tools): void
    {
        if (!$tools) {
            return;
        }
        $items = [];
        foreach (array_values($tools) as $i => $t) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url('/araclar/' . $t['slug']), 'name' => $t['name']];
        }
        // Liste sayfası CollectionPage; tarihi, listelenen araçların en yeni içerik tarihi (sitemap lastmod ile aynı kaynak)
        $tarihler = array_filter(array_map([Seo::class, 'contentDate'], $tools));
        $base = $seo->pageUrl();
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'CollectionPage',
            'name' => Seo::fill($seo->title, $seo->routeKey), 'description' => Seo::fill($seo->description, $seo->routeKey) ?: null,
            'url' => $base ?: null, 'inLanguage' => 'tr-TR', 'isPartOf' => ['@id' => url('/') . '#website'],
            'breadcrumb' => $base !== '' ? ['@id' => $base . '#breadcrumb'] : null, 'publisher' => Seo::orgRef(),
            'dateModified' => $tarihler ? date('c', (int) strtotime((string) max($tarihler))) : null,
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]], static fn ($v) => $v !== null));
    }
}
