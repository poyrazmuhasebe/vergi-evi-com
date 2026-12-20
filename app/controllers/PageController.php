<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\BaslikYili;
use App\Core\CardValue;
use App\Core\Database;
use App\Core\LegalText;
use App\Core\Menu;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;

final class PageController extends Controller
{
    /** Sayfa bölümleri: URL öneki => [başlık, açıklama]. '' = kök (/{slug}). */
    public const SECTIONS = [
        'oranlar' => ['Güncel Oranlar ve Tutarlar', 'Asgari ücret, gelir vergisi dilimleri, SGK prim sınırları, kıdem tazminatı tavanı, gecikme zammı ve diğer yıllık oran ve tutarlar. Yeni yılın değerleri resmî olarak yayımlandığı gün eklenir.'],
        'rehber' => ['Rehberler', 'Şirket kuruluşu, e-Fatura, e-Arşiv ve mevzuat değişiklikleri hakkında adım adım rehberler.'],
    ];

    /** Sayfa içeriği: yasal yer tutucular + oran tabloları (temizleyiciden önce). */
    public static function content(array $page): string
    {
        return RateWidgets::apply(LegalText::apply((string) $page['content']));
    }

    /**
     * Sayfanın güncelleme tarihi (görünür "Son güncelleme", JSON-LD dateModified, article:modified_time, /oranlar kartı, sitemap
     * lastmod — hepsi bu tek kaynaktan): metin tarihi (Seo::contentDate) ile yer tutucuların çektiği verinin tarihinin
     * (RateWidgets::dataDate; OG/panel parametre yazımı) en yenisi. Yer tutucusuz sayfada metin tarihidir.
     */
    public static function modified(array $page): ?string
    {
        $content = (string) ($page['content'] ?? '');
        $d = array_filter([Seo::contentDate($page), RateWidgets::dataDate($content),
            // Değişiklik günlüğü kendi kayıtlarından üretilir: sayfanın tarihi en son olayın tarihidir
            str_contains($content, '{{tablo:degisiklik-gunlugu}}') ? \App\Core\DegisiklikGunlugu::sonTarih() : null]);
        return $d ? (string) max($d) : null;
    }

    /** Sayfanın kalıcı adresi. */
    public static function pathOf(array $page): string
    {
        $sec = (string) ($page['section'] ?? '');
        return ($sec !== '' ? '/' . $sec : '') . '/' . $page['slug'];
    }

    /** /{slug}: statik içerik sayfaları (hakkımızda, gizlilik, KVKK...). */
    public function resolve(Request $req, string $slug): void
    {
        $this->show('', $slug);
    }

    /** /oranlar/{slug}, /rehber/{slug} */
    public function inSection(Request $req, string $slug): void
    {
        $sec = trim((string) strtok(substr($req->path(), 1), '/'));
        if (!isset(self::SECTIONS[$sec])) {
            App::notFound();
        }
        // Yıllı eski adresler (ör. /oranlar/asgari-ucret-2027) kalıcı yılsız adrese 301 (Seo::MOVED_PAGES). Sorgu dizesi korunur.
        $new = Seo::movedSlug($sec, strtolower($slug));
        if ($new !== strtolower($slug)) {
            $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
            header('Location: ' . url('/' . $sec . '/' . $new) . ($qs !== '' ? '?' . $qs : ''), true, 301);
            exit;
        }
        $this->show($sec, $slug);
    }

    /** /rehber okuma listesinde sayfa başına yazı (ötesi ?sayfa=N). */
    public const REHBER_SAYFA = 20;

    /**
     * /oranlar (canlı gösterge paneli) ve /rehber (okuma listesi): bölümdeki sayfaların dizini.
     */
    public function hub(Request $req): void
    {
        $sec = trim($req->path(), '/');
        if (!isset(self::SECTIONS[$sec])) {
            App::notFound();
        }
        [$title, $desc] = self::SECTIONS[$sec];
        $pages = Database::instance()->fetchAll('SELECT * FROM pages WHERE section = ? AND is_active = 1 ORDER BY sort_order, title', [$sec]);
        foreach ($pages as &$p) {
            $p['path'] = self::pathOf($p);
            $p['date'] = self::modified($p) ?? (((string) ($p['published_at'] ?? '')) ?: null);
            $p['featured'] = (int) ($p['is_featured'] ?? 0) === 1;
            // Kart değeri (oranlar; pages.card_value, CardValue): çözülemezse null → kartta özet. Kart değeri çözülen sayfanın
            // içeriği (tüm canlı tablolar, ör. TCMB kurları) yalnız özet için üretilmez; parametre merkezi girişi özeti her zaman alır.
            $p['card'] = $sec === 'rehber' ? null : CardValue::resolve($p['card_value'] ?? null);
            // Kart başlığı değerin dönemiyle tutarlı: kart değeri bugün yürürlükteki tutardır (CardValue); sayfa başlığı gelecek yılı
            // öne alsa da ("2027 Asgari Ücret", değerler henüz 2026) kartta baştaki yıl değerin yılıyla değiştirilir.
            // Kart değeri yeni yılın durumunu anlatıyorsa ({{yeniyil:…}}, ör. "2027 tarifesi bekleniyor") başlıktaki yıl değerle zaten tutarlıdır.
            $p['card_title'] = $p['card'] !== null && !str_contains((string) ($p['card_value'] ?? ''), '{{yeniyil:')
                ? CardValue::donemBasligi((string) $p['title'], null, BaslikYili::eslemeli('page:' . $p['slug']) ? BaslikYili::yil('page:' . $p['slug']) : null)
                : (string) $p['title'];
            $html = $p['card'] === null || (int) ($p['show_in_menu'] ?? 1) !== 1 ? self::content($p) : '';
            $p['summary'] = $html !== '' ? self::describe($html) : '';
            if ($sec === 'rehber') {
                $p['minutes'] = self::readingMinutes($html);
            }
        }
        unset($p);
        if ($sec === 'rehber') {
            $this->readingList($req, $sec, $title, $desc, $pages);
            return;
        }
        // Öne çıkan canlı değer kartları: is_featured + çözülen kart değeri, sort_order sırasıyla (panelden yönetilir)
        $board = array_values(array_filter($pages, static fn (array $p): bool => $p['featured'] && $p['card'] !== null));
        // Kategorili bölüm (oranlar): sayfalar menüyle aynı sırada kategorilere gruplanır (h2 id = kategori slug'ı = menü çapası);
        // menüde gösterilen kategorisizler "Diğer" grubunda; menüde gizli kategorisizler (ör. parametre merkezi) grupların üstünde
        // giriş kartı ($featured). Kategori yoksa düz liste.
        $groups = [];
        $featured = [];
        $bySlug = array_column($pages, null, 'slug');
        foreach (Menu::sectionColumns($sec, true) as $c) {
            $c['pages'] = array_values(array_filter(array_map(static fn (array $p) => $bySlug[$p['slug']] ?? null, $c['pages'])));
            if ($c['pages']) {
                $groups[] = $c;
            }
        }
        if ($groups) {
            foreach (Menu::sectionHidden($sec) as $h) {
                if (isset($bySlug[$h['slug']])) {
                    // Kart: kısa ad + başlığın ":" sonrası (ör. "Parametre Merkezi" / "Sitede Kullanılan Oran ve Tutarlar")
                    $featured[] = $bySlug[$h['slug']] + ['label' => $h['label'], 'tail' => trim((string) preg_replace('/^[^:]*:?/u', '', (string) $h['title']))];
                }
            }
            $pages = array_merge($featured, ...array_column($groups, 'pages'));
        }
        $seo = Seo::for('section:' . $sec, ['title' => $title, 'description' => $desc, 'canonical' => '/' . $sec]);
        $seo->breadcrumbs([['Ana Sayfa', '/'], [$title, '/' . $sec]]);
        $seo->addSchema(self::collectionSchema($sec, $title, $desc, $pages));
        $this->view('pages/section', ['seo' => $seo, 'title' => $title, 'desc' => $desc, 'pages' => $pages, 'groups' => $groups,
            'featured' => $featured, 'board' => $board, 'section' => $sec]);
    }

    /**
     * /rehber okuma listesi: öne çıkan büyük kart (is_featured, yoksa ilk yazı) + liste (konu etiketi, okuma süresi, güncelleme).
     * Konular = bölüm kategorileri (page_categories); çip yalnız ≥2 yazılı konuda. ?konu=<slug> süzer (yazısı olan her konu geçerli;
     * menüdeki konu başlıkları da buraya gelir: categoryUrl), ?sayfa=N sayfalar (REHBER_SAYFA). Süzülmüş/2+ sayfa: noindex,follow
     * (yazıların kendisi sitemap'te; ince konu sayfaları dizine girmez). Geçersiz konu/sayfa 404.
     * @param array<int, array<string, mixed>> $pages
     */
    private function readingList(Request $req, string $sec, string $title, string $desc, array $pages): void
    {
        $topicOf = [];
        $topics = [];
        foreach (Menu::sectionColumns($sec, true) as $c) {
            if ($c['slug'] === Menu::OTHER_SLUG) {
                continue;
            }
            $topics[$c['slug']] = ['slug' => $c['slug'], 'name' => $c['name'], 'count' => count($c['pages'])];
            foreach ($c['pages'] as $cp) {
                $topicOf[$cp['slug']] = ['slug' => $c['slug'], 'name' => $c['name']];
            }
        }
        foreach ($pages as &$p) {
            $p['topic'] = $topicOf[$p['slug']] ?? null;
        }
        unset($p);
        $total = count($pages);
        $chips = array_values(array_filter($topics, static fn (array $t): bool => $t['count'] >= 2));
        $konu = $req->query('konu', '');
        $sayfaRaw = $req->query('sayfa', '1');
        if (!is_string($konu) || !is_string($sayfaRaw)) {
            App::notFound(); // ?konu[]=… gibi dizi parametre
        }
        if (($konu !== '' && !isset($topics[$konu])) || !preg_match('/^[1-9]\d{0,3}$/', $sayfaRaw)) {
            App::notFound();
        }
        $sayfa = (int) $sayfaRaw;
        if ($konu !== '') {
            $pages = array_values(array_filter($pages, static fn (array $p): bool => ($p['topic']['slug'] ?? '') === $konu));
        }
        // Öne çıkan (süzgeçsiz listede): yalnız 1. sayfada büyük kart; tüm sayfalarda listeden çıkarılır (sayfalar örtüşmesin)
        $hero = null;
        if ($konu === '' && $pages) {
            $i = 0;
            foreach ($pages as $k => $p) {
                if ($p['featured']) {
                    $i = $k;
                    break;
                }
            }
            $hero = $pages[$i];
            array_splice($pages, $i, 1);
        }
        $pageCount = max(1, (int) ceil(count($pages) / self::REHBER_SAYFA));
        if ($sayfa > $pageCount) {
            App::notFound();
        }
        $list = array_slice($pages, ($sayfa - 1) * self::REHBER_SAYFA, self::REHBER_SAYFA);
        if ($sayfa > 1) {
            $hero = null;
        }
        $qs = static function (string $konu, int $sayfa): string {
            $q = array_filter(['konu' => $konu, 'sayfa' => $sayfa > 1 ? (string) $sayfa : '']);
            return '/rehber' . ($q ? '?' . http_build_query($q) : '');
        };
        $seo = Seo::for('section:' . $sec, ['title' => $title, 'description' => $desc, 'canonical' => '/' . $sec]);
        if ($konu !== '' || $sayfa > 1) {
            $seo->canonical = $qs($konu, $sayfa);
            $seo->robots = 'noindex,follow';
            if ($konu !== '') {
                $seo->title = $topics[$konu]['name'] . ' rehberleri' . ($sayfa > 1 ? ' (sayfa ' . $sayfa . ')' : '');
            }
        }
        $seo->breadcrumbs([['Ana Sayfa', '/'], [$title, '/' . $sec]]);
        $visible = array_merge($hero ? [$hero] : [], $list);
        $seo->addSchema(self::collectionSchema($sec, $title, $desc, $visible));
        $this->view('pages/rehber', ['seo' => $seo, 'title' => $title, 'desc' => $desc, 'hero' => $hero, 'list' => $list, 'total' => $total,
            'chips' => $chips, 'konu' => $konu, 'konuAdi' => $konu !== '' ? $topics[$konu]['name'] : '', 'sayfa' => $sayfa, 'sayfaSayisi' => $pageCount,
            'url' => $qs]);
    }

    /**
     * Bölüm kategorisinin adresi: /oranlar gruplu dizinde çapa (#ucret-sgk), /rehber okuma listesinde konu süzgeci (?konu=…).
     * Üst menü kategori başlıkları da bunu kullanır.
     */
    public static function categoryUrl(string $sec, string $slug): string
    {
        if ($sec === 'rehber') {
            // "Diğer" (konusuz yazılar) süzgeç değil: tüm liste
            return $slug === Menu::OTHER_SLUG ? '/rehber' : '/rehber?konu=' . rawurlencode($slug);
        }
        return '/' . $sec . '#' . $slug;
    }

    /** Tahmini okuma süresi (dakika): içerik metnindeki sözcük sayısı / 200, en az 1. */
    public static function readingMinutes(string $html): int
    {
        $html = (string) preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('#<[^>]+>#', ' $0', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        return max(1, (int) round($words / 200));
    }

    /** CollectionPage + görünen sırayla ItemList. */
    private static function collectionSchema(string $sec, string $title, string $desc, array $pages): array
    {
        return ['@type' => 'CollectionPage', '@id' => url('/' . $sec) . '#webpage', 'name' => $title, 'description' => $desc,
            'url' => url('/' . $sec), 'inLanguage' => 'tr-TR', 'isPartOf' => ['@id' => url('/') . '#website'],
            'breadcrumb' => ['@id' => url('/' . $sec) . '#breadcrumb'], 'publisher' => Seo::orgRef(),
            // Sayfa listesi görünen sırayla (kategorili bölümde grup sırası)
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($pages),
                'itemListElement' => array_map(static fn (array $p, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url($p['path']), 'name' => $p['title']],
                    $pages, array_keys($pages))]];
    }

    private function show(string $sec, string $slug): void
    {
        $slug = strtolower($slug);
        $page = Database::instance()->fetch('SELECT * FROM pages WHERE slug = ? AND section = ? AND is_active = 1', [$slug, $sec]);
        if (!$page) {
            App::notFound();
        }
        RateWidgets::$onbellekSiniri = null;
        $html = self::content($page);
        if (RateWidgets::$onbellekSiniri !== null && !headers_sent() && session_status() !== PHP_SESSION_ACTIVE && Request::hostTrusted()) {
            // Canlı dış veri (TCMB kurları) alınamadı: bayat tablo/not vekil sunucuda 5 dakika (App) yerine kısa süre tutulsun
            header('Cache-Control: public, max-age=' . RateWidgets::$onbellekSiniri);
        }
        $path = self::pathOf($page);
        $seo = Seo::for('page:' . $slug, [
            'title' => $page['title'],
            'description' => self::describe($html),
            'canonical' => $path,
            'og_type' => $sec !== '' ? 'article' : 'website',
        ]);
        // Panelde girilen başlık/açıklamadaki {{ad:anahtar}} (ör. kira oranı ve ayı) parametreden çözülür; böylece ay ve oran
        // değişince başlık elle güncellenmeden değişir. Çözülemeyen yer tutucuda varsayılana (sayfa başlığı / içerik özeti) düşülür.
        foreach (['title' => (string) $page['title'], 'description' => self::describe($html), 'ogTitle' => '', 'ogDescription' => ''] as $k => $yedek) {
            $seo->{$k} = CardValue::fill((string) $seo->{$k}) ?? $yedek;
        }
        // Zorunlu veri sorumlusu bilgisi girilmemiş yasal sayfa arama motoruna açılmaz.
        if (str_contains($html, LegalText::MISSING)) {
            $seo->robots = 'noindex,follow';
        }
        $mod = self::modified($page);
        $crumbs = [['Ana Sayfa', '/']];
        if ($sec !== '') {
            $crumbs[] = [self::SECTIONS[$sec][0], '/' . $sec];
            // Article (oranlar/rehber): yazar ve yayıncı kurum (#organization; kişi adı/unvan yok), yayın ve içerik tarihi, OG görseli.
            $url = url($path);
            $pub = (string) ($page['published_at'] ?? '') ?: $mod;
            $iso = static fn (?string $d): ?string => $d ? date('c', strtotime($d)) : null;
            $seo->publishedTime = (string) $iso($pub);
            $seo->modifiedTime = (string) $iso($mod);
            $seo->addSchema(array_filter([
                '@type' => 'Article',
                '@id' => $url . '#article',
                'headline' => mb_substr((string) $page['title'], 0, 110),
                'description' => self::describe($html),
                'url' => $url,
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url, 'isPartOf' => ['@id' => url('/') . '#website'],
                    'breadcrumb' => ['@id' => $url . '#breadcrumb']],
                'inLanguage' => 'tr-TR',
                'image' => $seo->ogImage !== '' ? [$seo->ogImage] : null,
                'datePublished' => $iso($pub),
                'dateModified' => $iso($mod),
                'author' => ['@type' => 'Organization', '@id' => Seo::orgId(), 'name' => Settings::get('org_name', Settings::get('site_name', 'Site Adı')), 'url' => url('/')],
                'publisher' => Seo::orgRef(),
            ], static fn ($v) => $v !== null));
        }
        $crumbs[] = [$page['title'], $path];
        $seo->breadcrumbs($crumbs);
        if ($sec === 'rehber' || $sec === 'oranlar') {
            // Rehber ve oran sayfasındaki "Sık sorulan sorular" bölümü (<h2> altında <h3> soru + <p> cevap) FAQPage olur; bölüm yoksa
            // şema eklenmez. Soru ve cevap görünen metinden okunur; panelde düzenlenen metinle şema ayrışmaz.
            $seo->faq(self::faqFrom($html));
        }
        if ($sec === '' && $slug === 'hakkimizda') {
            // Varlık (entity) sinyali: AboutPage → Organization; sayfadaki "Sık sorulan sorular" bölümü FAQPage olur.
            $seo->addSchema([
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                '@id' => url($path) . '#webpage',
                'name' => $page['title'],
                'url' => url($path),
                'description' => Seo::siteDescription(),
                'inLanguage' => 'tr-TR',
                'isPartOf' => ['@id' => url('/') . '#website'],
                'about' => Seo::organizationSchema(false),
                'mainEntity' => ['@id' => url('/') . '#organization'],
            ]);
            // Hazırlayan kişinin tam düğümü yalnız burada (diğer sayfalar @id ile başvurur): ad ve sayfadaki bölümün adresi.
            // Meslek unvanı, jobTitle ya da hasCredential bilerek yoktur.
            if (($kisi = Seo::personRef()) !== null) {
                $seo->addSchema($kisi + ['url' => Seo::personId()]);
            }
            $seo->faq(self::faqFrom($html));
        } elseif ($sec === '') {
            // Diğer kurumsal/yasal sayfalar: WebPage (iletişimde ContactPage) + içerik tarihi; @id Seo::graph'ta sayfa adresinden.
            $seo->addSchema(array_filter([
                '@context' => 'https://schema.org',
                '@type' => $slug === 'iletisim' ? 'ContactPage' : 'WebPage',
                'name' => $page['title'],
                'url' => url($path),
                'description' => Seo::fill($seo->description, $seo->routeKey),
                'inLanguage' => 'tr-TR',
                'isPartOf' => ['@id' => url('/') . '#website'],
                'breadcrumb' => ['@id' => url($path) . '#breadcrumb'],
                'publisher' => Seo::orgRef(),
                'dateModified' => $mod ? date('c', (int) strtotime($mod)) : null,
            ], static fn ($v) => $v !== null && $v !== ''));
        }
        $this->view('pages/page', ['seo' => $seo, 'page' => $page, 'html' => $html, 'modified' => $mod]);
    }

    /**
     * Sayfa içeriğindeki "Sık sorulan sorular" başlıklı <h2> bölümünden soru-cevap çiftleri: her <h3> bir soru, ardından
     * gelen <p> paragrafları cevap. Bölüm bir sonraki <h2>'de ya da içerik sonunda biter. Panelde düzenlenen metinle uyumlu kalır.
     * @return array<int, array{q:string,a:string}>
     */
    public static function faqFrom(string $html): array
    {
        if (!preg_match('#<h2[^>]*>\s*S[ıi]k sorulan sorular\s*</h2>(.*?)(?=<h2[\s>]|$)#isu', $html, $m)) {
            return [];
        }
        $out = [];
        preg_match_all('#<h3[^>]*>(.*?)</h3>(.*?)(?=<h3[\s>]|$)#is', $m[1], $pairs, PREG_SET_ORDER);
        foreach ($pairs as [, $q, $a]) {
            $q = trim(html_entity_decode(strip_tags($q), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $a = trim($a);
            if ($q !== '' && trim(strip_tags($a)) !== '') {
                $out[] = ['q' => $q, 'a' => $a];
            }
        }
        return $out;
    }

    /**
     * Sayfa içeriğinden meta açıklama: başlıklar atlanır, bloklar arasına boşluk konur, parantez içi adresler çıkarılır,
     * en fazla 155 karakter; tam cümleler sığdığı kadar (Seo::clip). Panelde seo_meta açıklaması olmayan sayfalar (ör. 0070 oran sayfaları)
     * içindir; oran içeren sabit açıklama yazılmaz (OG oranı değiştirince bayatlar), açıklama her istekte güncel metinden üretilir.
     */
    public static function describe(string $html): string
    {
        $html = (string) preg_replace('#<h[1-6][^>]*>.*?</h[1-6]>#is', ' ', $html);
        $html = (string) preg_replace('#</(p|li|td|th|tr|div|ul|ol|table|blockquote)>|<br\s*/?>#i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('#\s*\(https?://[^)\s]*\)#', '', $text);
        // En fazla 155 karakter, tam cümle/yan cümle sınırında (Seo::clip; "…" yalnız kelime sınırına düşülürse)
        return Seo::clip($text, 155);
    }
}
