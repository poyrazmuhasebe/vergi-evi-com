<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sayfa başına SEO meta verisi. Varsayılanlar koddan gelir; admin panelindeki
 * seo_meta kaydı (route_key ile) varsa üzerine yazar.
 * route_key örnekleri: home, hub, category:vergi-hesaplama, tool:kdv-hesaplama, page:hakkimizda
 */
final class Seo
{
    public string $title = '';
    public string $description = '';
    public string $canonical = '';
    /**
     * <link rel="canonical"> basılsın mı. Gömme sayfası (/gom/*) noindex olduğu için farklı adrese canonical vermez (noindex +
     * başka URL'ye canonical çelişkili sinyaldir); $canonical DEĞİŞKENİ boşaltılmaz — JSON-LD @id tabanı (pageUrl) ve og:url ondan türer.
     */
    public bool $canonicalLink = true;
    public string $robots = 'index,follow';
    public string $ogTitle = '';
    public string $ogDescription = '';
    public string $ogImage = '';
    public string $ogType = 'website';
    /** @var array<int, array> */
    public array $schemas = [];
    public array $breadcrumbs = [];
    public string $customSchema = '';
    /** Seo::for'a verilen rota anahtarı (tool:slug, page:slug…): {Yıl} yer tutucusunun yılı rotaya göre seçilir (BaslikYili). */
    public string $routeKey = '';
    /** og:type=article sayfalarında article:published_time / article:modified_time (ISO 8601). */
    public string $publishedTime = '';
    public string $modifiedTime = '';

    /** Organization logosu için kare raster (Google en az 112×112 ister; SVG yerine PNG daha güvenli). */
    public const LOGO_PNG = 'assets/img/brand/logo-512.png';

    /** Ana sayfa meta açıklamasının varsayılanı (ayar home_description ve database/content/seo.php 'home' ile aynı). */
    public const HOME_DESCRIPTION = 'Site Adı (alanadi.com): ücretsiz vergi, muhasebe ve bordro hesaplama araçları, e-Arşiv yardımcısı ve beyanname takvimi. Resmî kurum değildir.';

    /** Markanın arama motorlarındaki diğer yazılışları (WebSite/Organization alternateName). */
    public const ALTERNATE_NAMES = ['Siteadi', 'alanadi.com'];

    /** Organization knowsAbout. */
    public const KNOWS_ABOUT = ['Vergi', 'Muhasebe', 'Bordro', 'Sosyal güvenlik primi (SGK)', 'KDV', 'Gelir vergisi',
        'Kıdem tazminatı', 'Gecikme zammı', 'e-Arşiv fatura', 'Beyanname takvimi'];

    /**
     * Sitenin tek cümlelik tanımı: Hakkımızda sayfasının ilk cümlesiyle (database/content/kurumsal-sayfalar.php) aynı;
     * WebSite/Organization/AboutPage şemalarında description olarak kullanılır.
     */
    public static function siteDescription(): string
    {
        $site = Settings::get('site_name', 'Site Adı');
        return $site . ' (alanadi.com), vergi, muhasebe, bordro ve SGK hesapları için ücretsiz hesaplama araçları sunan bağımsız bir sitedir. '
            . $site . ' resmî bir kurum değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.';
    }

    /** Organization düğümünün kalıcı kimliği; diğer şemalar publisher/author olarak yalnız buna başvurur. */
    public static function orgId(): string
    {
        return url('/') . '#organization';
    }

    /** Siteyi hazırlayan kişinin kalıcı kimliği: Hakkımızda sayfasının "Hazırlayan" bölümü. */
    public static function personId(): string
    {
        return url('/hakkimizda') . '#hazirlayan';
    }

    /**
     * Hazırlayan kişi (Organization founder, araç sayfası reviewedBy): yalnız @id ve ad. jobTitle, hasCredential ya da unvan
     * konmaz; işleten mali müşavir değildir ve vs_unvan bu yüzden şemada kullanılmaz. Ad ayarı (vs_ad_soyad) boşsa null.
     */
    public static function personRef(): ?array
    {
        $ad = trim(Settings::get('vs_ad_soyad', ''));
        return $ad === '' ? null : ['@type' => 'Person', '@id' => self::personId(), 'name' => $ad];
    }

    /** Organization'a başvuru (@id + ad; Seo::graph her sayfada aynı @id'li Organization düğümünü de ekler). */
    public static function orgRef(): array
    {
        return ['@type' => 'Organization', '@id' => self::orgId(), 'name' => Settings::get('org_name', Settings::get('site_name', 'Site Adı'))];
    }

    /**
     * Organization logosu: panelden yüklenmiş logo varsa o, yoksa 512×512 PNG (assets/img/brand/logo-512.png, SVG'den üretildi).
     * @return string|array
     */
    public static function logo(): string|array
    {
        $m = Media::find('logo');
        $custom = $m && !empty($m['file_path']) && is_file(ROOT_PATH . '/' . $m['file_path']);
        if (!$custom && is_file(ROOT_PATH . '/' . self::LOGO_PNG)) {
            return ['@type' => 'ImageObject', '@id' => url('/') . '#logo', 'url' => url(self::LOGO_PNG), 'contentUrl' => url(self::LOGO_PNG),
                'width' => 512, 'height' => 512, 'caption' => Settings::get('site_name', 'Site Adı')];
        }
        return url(Media::relPath('logo'));
    }

    /**
     * sameAs: ayar org_same_as (satır başına bir profil adresi). Sitenin henüz sosyal medya profili yok; ayar boşsa alan basılmaz.
     * @return list<string>
     */
    public static function sameAs(): array
    {
        $out = [];
        foreach (preg_split('/\R/', Settings::get('org_same_as')) ?: [] as $l) {
            $l = trim($l);
            if (preg_match('#^https://[^\s"<>]+$#', $l)) {
                $out[] = $l;
            }
        }
        return array_values(array_unique($out));
    }

    /** Organization JSON-LD (ana sayfa ve Hakkımızda). sameAs yalnız org_same_as ayarı doluysa; founder yalnız hazırlayanın adı girilmişse. */
    public static function organizationSchema(bool $withContext = true): array
    {
        $site = Settings::get('site_name', 'Site Adı');
        return array_filter([
            '@context' => $withContext ? 'https://schema.org' : null,
            '@type' => 'Organization',
            '@id' => url('/') . '#organization',
            'name' => Settings::get('org_name', $site),
            'alternateName' => self::ALTERNATE_NAMES,
            'url' => url('/'),
            'logo' => self::logo(),
            'description' => self::siteDescription(),
            'knowsAbout' => self::KNOWS_ABOUT,
            'email' => Settings::get('contact_email'),
            'sameAs' => self::sameAs() ?: null,
            'founder' => self::personRef(),
        ], static fn ($v) => $v !== '' && $v !== null);
    }

    /** WebSite JSON-LD (ana sayfa). */
    public static function websiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => Settings::get('site_name', 'Site Adı'),
            '@id' => url('/') . '#website',
            'alternateName' => self::ALTERNATE_NAMES,
            'url' => url('/'),
            'description' => self::siteDescription(),
            'inLanguage' => 'tr-TR',
            'publisher' => self::orgRef(),
        ];
    }

    /**
     * İçerik tarihi (sitemap lastmod, JSON-LD dateModified): content_updated_at — yalnız içerik/SSS/açıklama değişince güncellenir
     * (dev/setup.php --sync, App\Core\CodeSync::apply, yönetim paneli). Boşsa (henüz doldurulmamış) updated_at'e düşer.
     */
    public static function contentDate(array $row): ?string
    {
        $v = (string) ($row['content_updated_at'] ?? '') ?: (string) ($row['updated_at'] ?? '');
        return $v !== '' && strtotime($v) !== false ? $v : null;
    }

    /** İçerik tarihini etkileyen araç alanları (sıra, menü etiketi, durum, anahtar kelime gibi alanlar etkilemez). */
    public const CONTENT_FIELDS = ['name', 'short_desc', 'intro', 'content', 'faq_json'];

    /** Eski ve yeni satır arasında içerik alanlarından biri değişti mi? (satır sonu ve sondaki boşluk farkı yok sayılır) */
    public static function contentChanged(?array $old, array $new, array $fields = self::CONTENT_FIELDS): bool
    {
        if ($old === null) {
            return true;
        }
        $n = static fn ($v): string => rtrim(str_replace("\r\n", "\n", (string) $v));
        foreach ($fields as $f) {
            if (array_key_exists($f, $new) && $n($old[$f] ?? '') !== $n($new[$f])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Kalıcı adresi değişen sayfalar (eski yol => yeni yol). Yıl, adreste değil başlıkta: her yıl aynı URL güncellenir, bağlantı
     * değeri birikir. Eski adresler PageController'da 301 ile yeniye gider; migration 0035 veritabanındaki slug'ları taşır,
     * dev/seed-data.php ve dev/setup.php içerik dosyalarındaki eski anahtarları bu tabloyla çevirir.
     */
    public const MOVED_PAGES = [
        'oranlar' => [
            'asgari-ucret-2027' => 'asgari-ucret',
            'gelir-vergisi-dilimleri-2027' => 'gelir-vergisi-dilimleri',
            'sgk-taban-tavan-2027' => 'sgk-taban-tavan',
            'kidem-tazminati-tavani-2027' => 'kidem-tazminati-tavani',
            'yeniden-degerleme-orani-2027' => 'yeniden-degerleme-orani',
        ],
    ];

    /** Bölüm sayfasının güncel slug'ı (taşınmışsa yenisi). */
    public static function movedSlug(string $section, string $slug): string
    {
        return self::MOVED_PAGES[$section][$slug] ?? $slug;
    }

    /**
     * İçerik tarihlerinin ilk değeri (migration 0035 ve dev/setup.php --sync; yalnız boş olanlar doldurulur, idempotent):
     *  - tools.content_updated_at: aracın meta.php dosyasının son commit tarihi (git log -1 --format=%cI), git yoksa dosyanın
     *    değişiklik zamanı; meta.php'si olmayan araçta updated_at.
     *  - pages.published_at: sayfa slug'ının database/content dosyasına ilk eklendiği commit tarihi (git log -S), yoksa updated_at.
     * Tarihler koda gömülmez; her ortamda o ortamın git geçmişinden okunur.
     */
    public static function backfillContentDates(Database $db): int
    {
        $n = 0;
        $mods = [];
        foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
            $m = require $f;
            if (is_array($m) && !empty($m['slug'])) {
                $mods[(string) $m['slug']] = $f;
            }
        }
        foreach ($db->fetchAll('SELECT id, slug, updated_at FROM tools WHERE content_updated_at IS NULL') as $t) {
            $f = $mods[$t['slug']] ?? null;
            $d = $f !== null ? (self::gitDate(['log', '-1', '--format=%cI', '--', substr($f, strlen(ROOT_PATH) + 1)]) ?? self::mtime($f)) : null;
            $d ??= $t['updated_at'] ?: Database::now();
            $db->query('UPDATE tools SET content_updated_at = ? WHERE id = ?', [$d, $t['id']]);
            $n++;
        }
        $files = ['oranlar' => 'database/content/oranlar.php', 'rehber' => 'database/content/rehberler.php',
            '' => ['database/content/kurumsal-sayfalar.php', 'database/content/yasal-metinler.php']];
        foreach ($db->fetchAll('SELECT id, slug, section, updated_at FROM pages WHERE published_at IS NULL') as $p) {
            // Taşınan sayfada önce eski slug aranır (yeni anahtar dosyaya taşıma günü eklenir; o tarih yayın tarihi değildir).
            // Bulunan tüm tarihlerin en eskisi alınır ve içerik tarihini (updated_at) asla geçmez: datePublished ≤ dateModified.
            $old = array_search($p['slug'], self::MOVED_PAGES[$p['section']] ?? [], true);
            $dates = [];
            foreach ((array) ($files[$p['section']] ?? []) as $file) {
                foreach (array_filter([is_string($old) ? $old : null, (string) $p['slug']]) as $key) {
                    $dates[] = self::gitDate(['log', '--reverse', '--format=%cI', '-S', "'" . $key . "' =>", '--', $file]);
                }
            }
            $dates[] = $p['updated_at'] ?: null;
            $dates = array_filter($dates, static fn ($x) => is_string($x) && $x !== '');
            $d = $dates ? min($dates) : Database::now();
            $db->query('UPDATE pages SET published_at = ? WHERE id = ?', [$d, $p['id']]);
            $n++;
        }
        // Önceden doldurulmuş ya da elle girilmiş ters tarih (yayın > içerik tarihi) düzeltilir.
        $n += $db->query('UPDATE pages SET published_at = updated_at WHERE updated_at IS NOT NULL AND published_at > updated_at')->rowCount();
        return $n;
    }

    /** git çıktısının ilk satırındaki tarih (Y-m-d H:i:s, yerel saat) ya da null (git yok, exec kapalı, depo değil). */
    private static function gitDate(array $args): ?string
    {
        if (!function_exists('proc_open') || !is_dir(ROOT_PATH . '/.git')) {
            return null;
        }
        // safe.directory: üretimde depo root'a ait, eşitleme www-data ile çalışır (yalnız okuma: git log).
        $cmd = array_merge(['git', '-c', 'safe.directory=*', '-C', ROOT_PATH], $args);
        $pr = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($pr)) {
            return null;
        }
        $out = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($pr) !== 0) {
            return null;
        }
        $line = trim((string) strtok($out, "\n"));
        $ts = $line !== '' ? strtotime($line) : false;
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    private static function mtime(string $file): ?string
    {
        $t = @filemtime($file);
        return $t !== false ? date('Y-m-d H:i:s', $t) : null;
    }

    public static function for(string $routeKey, array $defaults = []): self
    {
        $s = new self();
        $s->routeKey = $routeKey;
        $s->title = (string) ($defaults['title'] ?? '');
        $s->description = (string) ($defaults['description'] ?? '');
        $s->canonical = (string) ($defaults['canonical'] ?? '');
        $s->ogType = (string) ($defaults['og_type'] ?? 'website');

        try {
            $row = Database::instance()->fetch('SELECT * FROM seo_meta WHERE route_key = ?', [$routeKey]);
        } catch (\Throwable) {
            $row = null;
        }
        if ($row) {
            $s->title = $row['title'] ?: $s->title;
            $s->description = $row['description'] ?: $s->description;
            $s->canonical = $row['canonical'] ?: $s->canonical;
            $s->robots = $row['robots'] ?: $s->robots;
            $s->ogTitle = (string) ($row['og_title'] ?? '');
            $s->ogDescription = (string) ($row['og_description'] ?? '');
            if (!empty($row['og_image_key'])) {
                $s->ogImage = url(Media::relPath((string) $row['og_image_key']));
            }
            $s->customSchema = (string) ($row['schema_json'] ?? '');
        }
        if ($s->ogImage === '') {
            // Sayfaya özel paylaşım görseli (dev/og-gorselleri.php üretir): assets/img/og/<route-anahtarı>.png
            // Yılsız adrese taşınan sayfa (MOVED_PAGES) görsel yeniden üretilene kadar eski anahtarlı dosyayı kullanır.
            $keys = [$routeKey];
            foreach (self::MOVED_PAGES as $map) {
                if (str_starts_with($routeKey, 'page:') && ($old = array_search(substr($routeKey, 5), $map, true)) !== false) {
                    $keys[] = 'page:' . $old;
                }
            }
            // Fotoğraflı rehberlerde .jpg (sayfanın ilk fotoğrafından kırpılmış) yazılı karttan önce gelir.
            foreach ($keys as $k) {
                foreach (['.jpg', '.png'] as $ext) {
                    $file = 'img/og/' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($k)) . $ext;
                    $full = ROOT_PATH . '/assets/' . $file;
                    if (is_file($full)) {
                        $s->ogImage = url('assets/' . $file) . '?v=' . filemtime($full);
                        break 2;
                    }
                }
            }
            if ($s->ogImage === '') {
                $s->ogImage = url(Media::relPath('og-default'));
            }
        }
        return $s;
    }

    public function addSchema(array $schema): self
    {
        $this->schemas[] = $schema;
        return $this;
    }

    /** @param array<int, array{0:string,1:string}> $items [ad, yol] */
    public function breadcrumbs(array $items): self
    {
        $this->breadcrumbs = $items;
        $list = [];
        foreach ($items as $i => [$name, $p]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => url($p)];
        }
        return $this->addSchema(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list]);
    }

    /** @param array<int, array{q:string,a:string}> $faq */
    public function faq(array $faq): self
    {
        if (!$faq) {
            return $this;
        }
        $items = array_map(static fn ($f) => [
            '@type' => 'Question',
            'name'  => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $f['a'], '<p><br><strong><ul><ol><li><a>')],
        ], $faq);
        return $this->addSchema(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items]);
    }

    /**
     * Başlık/açıklamadaki {Yıl} yer tutucusu. Rota verilirse yıl BaslikYili'ndan: değeri yeni yıl için henüz yayında olmayan araç
     * önceki yılı gösterir. Rotasız ya da eşlemesiz rotada parametre yılı (seçili dönem).
     */
    public static function fill(string $s, ?string $routeKey = null): string
    {
        return str_contains($s, '{Yıl}') ? str_replace('{Yıl}', (string) BaslikYili::yil($routeKey), $s) : $s;
    }

    /** Başlık + " | Site adı"; toplam 60 karakteri aşacaksa site adı eklenmez (arama sonucunda kesilmesin). */
    public function fullTitle(): string
    {
        $site = Settings::get('site_name', 'Site Adı');
        $title = self::fill($this->title, $this->routeKey);
        if ($title === '') {
            return $site;
        }
        if (str_contains($title, $site)) {
            return $title;
        }
        $full = $title . ' | ' . $site;
        return mb_strlen($full) <= 60 ? $full : $title;
    }

    public function render(): string
    {
        $title = $this->fullTitle();
        $canonical = $this->canonical !== '' ? url($this->canonical) : '';
        $h = [];
        $h[] = '<title>' . e($title) . '</title>';
        $this->description = self::clip(self::fill($this->description, $this->routeKey));
        $this->ogTitle = self::fill($this->ogTitle, $this->routeKey);
        $this->ogDescription = self::fill($this->ogDescription, $this->routeKey);
        if ($this->description !== '') {
            $h[] = '<meta name="description" content="' . e($this->description) . '">';
        }
        $h[] = '<meta name="robots" content="' . e($this->robots) . '">';
        if ($canonical !== '' && $this->canonicalLink) {
            $h[] = '<link rel="canonical" href="' . e($canonical) . '">';
        }
        $h[] = '<meta property="og:locale" content="tr_TR">';
        $h[] = '<meta property="og:type" content="' . e($this->ogType) . '">';
        $h[] = '<meta property="og:site_name" content="' . e(Settings::get('site_name', 'Site Adı')) . '">';
        $h[] = '<meta property="og:title" content="' . e($this->ogTitle ?: $title) . '">';
        if (($this->ogDescription ?: $this->description) !== '') {
            $h[] = '<meta property="og:description" content="' . e($this->ogDescription ?: $this->description) . '">';
        }
        if ($canonical !== '') {
            $h[] = '<meta property="og:url" content="' . e($canonical) . '">';
        }
        if ($this->ogImage !== '') {
            $h[] = '<meta property="og:image" content="' . e($this->ogImage) . '">';
            $ogPath = strtolower(parse_url($this->ogImage, PHP_URL_PATH) ?? '');
            $ogJpg = str_contains($ogPath, '/img/og/') && str_ends_with($ogPath, '.jpg');
            if (str_ends_with($ogPath, '.png') || $ogJpg) {
                $h[] = '<meta property="og:image:type" content="' . ($ogJpg ? 'image/jpeg' : 'image/png') . '">';
                $h[] = '<meta property="og:image:width" content="1200">';
                $h[] = '<meta property="og:image:height" content="630">';
                $h[] = '<meta property="og:image:alt" content="' . e($this->ogTitle ?: $title) . '">';
            }
        }
        if ($this->ogType === 'article') {
            if ($this->publishedTime !== '') {
                $h[] = '<meta property="article:published_time" content="' . e($this->publishedTime) . '">';
            }
            if ($this->modifiedTime !== '') {
                $h[] = '<meta property="article:modified_time" content="' . e($this->modifiedTime) . '">';
            }
        }
        $h[] = '<meta name="twitter:card" content="summary_large_image">';

        $graph = $this->graph();
        if ($graph !== null) {
            $h[] = '<script type="application/ld+json">' . self::json($graph) . '</script>';
        }
        return implode("\n", $h);
    }

    /** Sayfanın kendi adresi (canonical; yoksa boş) — JSON-LD düğüm kimliklerinin (#webpage, #breadcrumb, #faq) tabanı. */
    public function pageUrl(): string
    {
        return $this->canonical !== '' ? url($this->canonical) : '';
    }

    /**
     * Sayfanın tüm JSON-LD düğümleri tek blokta: {"@context", "@graph": [...]}. Düğümlerdeki @context çıkarılır; kimliksiz
     * BreadcrumbList ve FAQPage düğümlerine sayfa adresine bağlı @id verilir (WebPage bunlara @id ile başvurur).
     * Panelden girilen özel şema (seo_meta.schema_json) da aynı grafiğe eklenir (kendi @graph'ı varsa düğümleri).
     */
    public function graph(): ?array
    {
        $nodes = $this->schemas;
        if ($this->customSchema !== '') {
            $decoded = json_decode($this->customSchema, true);
            if (is_array($decoded)) {
                if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                    $nodes = array_merge($nodes, array_values(array_filter($decoded['@graph'], 'is_array')));
                } elseif (array_is_list($decoded)) {
                    $nodes = array_merge($nodes, array_values(array_filter($decoded, 'is_array')));
                } else {
                    $nodes[] = $decoded;
                }
            }
        }
        if (!$nodes) {
            return null;
        }
        $base = $this->pageUrl();
        $out = [];
        $hasOrg = false;
        $pageIds = ['WebPage' => '#webpage', 'CollectionPage' => '#webpage', 'AboutPage' => '#webpage', 'ContactPage' => '#webpage',
            'BreadcrumbList' => '#breadcrumb', 'FAQPage' => '#faq'];
        foreach ($nodes as $node) {
            unset($node['@context']);
            $type = is_string($node['@type'] ?? null) ? $node['@type'] : '';
            if ($base !== '' && !isset($node['@id']) && isset($pageIds[$type])) {
                $node = ['@id' => $base . $pageIds[$type]] + $node;
            }
            // Kimliksiz kurum publisher/author'u sitenin Organization düğümüne bağlanır (tek varlık).
            foreach (['publisher', 'author'] as $k) {
                if (is_array($node[$k] ?? null) && ($node[$k]['@type'] ?? '') === 'Organization' && !isset($node[$k]['@id'])) {
                    $node[$k] = self::orgRef();
                }
            }
            $hasOrg = $hasOrg || self::hasFullOrg($node);
            $out[] = $node;
        }
        // Her sayfada başvurulan Organization düğümü grafikte bulunur (ana sayfa/Hakkımızda dışında kısa biçim: ad, adres, logo).
        if (!$hasOrg && str_contains(self::json($out), self::orgId())) {
            $out[] = array_filter(['@type' => 'Organization', '@id' => self::orgId(),
                'name' => Settings::get('org_name', Settings::get('site_name', 'Site Adı')), 'url' => url('/'), 'logo' => self::logo()]);
        }
        return ['@context' => 'https://schema.org', '@graph' => $out];
    }

    /** Meta açıklamanın üst sınırı: üstü arama sonucunda kesilir (asıl düzeltme metnin kendisini kısaltmaktır; bu bir güvenlik ağı). */
    public const DESCRIPTION_MAX = 160;

    /**
     * En fazla $max karakter (cümle ortasından kesme yok). Aşan metinde sırayla:
     *  1. Baştan tam cümleler (". ", "! ", "? " + büyük harf) sığdığı kadar alınır; sığmayan ilk cümle önce rakam içeren parantez
     *     açıklamaları ("(31.07.2026 tarihinden beri)") atılarak, olmazsa son "; " yan cümlesinde "." ile bitirilerek denenir.
     *     Sonuç en az $max'ın %45'i ise "…" KONMAZ (metin kesilmedi, tam cümleyle bitti).
     *  2. Aksi hâlde kelime sınırında kesilir ve "…" eklenir ("…" yalnız gerçekten yarıda kalan metinde).
     */
    public static function clip(string $s, int $max = self::DESCRIPTION_MAX): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        if (mb_strlen($s) <= $max) {
            return $s;
        }
        $out = '';
        foreach (preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u', $s) ?: [] as $sentence) {
            $join = static fn (string $x): string => $out === '' ? $x : $out . ' ' . $x;
            if (mb_strlen($join($sentence)) <= $max) {
                $out = $join($sentence);
                continue;
            }
            $kisa = trim((string) preg_replace('/\s*\([^()]*\d[^()]*\)/u', '', $sentence));
            if ($kisa !== $sentence && mb_strlen($join($kisa)) <= $max) {
                $out = $join($kisa);
            } elseif (($p = mb_strrpos(mb_substr($kisa, 0, max(0, $max - mb_strlen($join('')))), '; ')) !== false && $p > 0) {
                $out = $join(rtrim(mb_substr($kisa, 0, $p), ' ,:–-') . '.');
            }
            break;
        }
        if ($out !== '' && mb_strlen($out) <= $max && mb_strlen($out) >= (int) ceil($max * 0.45)) {
            return $out;
        }
        $cut = mb_substr($s, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');
        // Sondaki boşluk/noktalama (nokta dahil: "…" önünde "." kalmaz); bayt tabanlı rtrim çok baytlı "–" ile UTF-8 bozabileceğinden /u
        return (string) preg_replace('/[\s,;:.\-–]+$/u', '', $sp !== false && $sp > $max - 40 ? mb_substr($cut, 0, $sp) : $cut) . '…';
    }

    /** Düğümde (iç içe dahil) tam Organization (@id + url) var mı? (ör. ana sayfa, Hakkımızda AboutPage.about) */
    private static function hasFullOrg(array $node): bool
    {
        if (($node['@id'] ?? '') === self::orgId() && isset($node['url'])) {
            return true;
        }
        foreach ($node as $v) {
            if (is_array($v) && self::hasFullOrg($v)) {
                return true;
            }
        }
        return false;
    }

    /** JSON-LD içinde </script> kırılmasına karşı güvenli kodlama. */
    public static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
