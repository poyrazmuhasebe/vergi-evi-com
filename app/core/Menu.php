<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Üst/alt menü ağacı. item_type:
 *   link    — sabit bağlantı; kök öğenin alt öğeleri (parent_id) varsa açılır menü olur
 *   tools   — aktif kategori ve araçlardan otomatik mega menü (alt menüde: kategori listesi)
 *   section — url'deki bölümün (/oranlar, /rehber) aktif sayfalarından otomatik açılır menü
 *   button  — üst menünün sağında vurgulu düğme olarak gösterilen bağlantı
 * Otomatik türler sayesinde yeni araç/oran sayfası eklendiğinde menü kendiliğinden güncellenir.
 * Önbellek: 'menu' (menu_items), 'menu_section_v2_<bölüm>' (bölüm sayfaları), 'menu_section_cols_v2_<bölüm>' (bölüm kategorileri);
 * sayfa, sayfa kategorisi ve menü kaydında silinir (forgetSections).
 */
final class Menu
{
    /** Panelde seçilebilen türler => açıklama */
    public const TYPES = [
        'link' => 'Bağlantı (alt öğe eklenirse açılır menü olur)',
        'tools' => 'Araçlar mega menüsü (kategori ve araçlardan otomatik)',
        'section' => 'Bölüm sayfaları (ör. /oranlar; sayfalardan otomatik)',
        'button' => 'Vurgulu düğme (üst menüde sağda)',
    ];

    /** "Diğer" yedek sütununun slug'ı (panelde kategori slug'ı olarak kullanılamaz). */
    public const OTHER_SLUG = 'diger';

    /**
     * Önbellek anahtarı önekleri. Sayfa satırları 0067 ile category_id/show_in_menu taşır; anahtar sürümlü (v2) olduğundan
     * kod migration'dan önce yayına girse de eski ('menu_section_<bölüm>': yalnız slug, title) satırlar okunmaz.
     */
    private const CACHE_PAGES = 'menu_section_v2_';
    private const CACHE_COLS = 'menu_section_cols_v2_';

    public static function tree(string $location): array
    {
        $all = Cache::remember('menu', 3600, static function (): array {
            try {
                return Database::instance()->fetchAll('SELECT * FROM menu_items WHERE is_active = 1 ORDER BY sort_order, id');
            } catch (\Throwable) {
                return [];
            }
        });
        $items = array_values(array_filter($all, static fn ($i) => $i['location'] === $location));
        $roots = [];
        foreach ($items as $i) {
            if ((int) $i['parent_id'] === 0) {
                $i['children'] = array_values(array_filter($items, static fn ($c) => (int) $c['parent_id'] === (int) $i['id']));
                $roots[] = $i;
            }
        }
        return $roots;
    }

    /** "Araçlar" mega menüsü için kategori başına en fazla $perCat araç. */
    public static function toolColumns(int $perCat = 6): array
    {
        $cols = [];
        foreach (Tools::grouped() as $g) {
            $tools = $g['tools'];
            usort($tools, static fn ($a, $b) => [(int) $b['is_featured'], (int) $a['sort_order']] <=> [(int) $a['is_featured'], (int) $b['sort_order']]);
            $cols[] = ['category' => $g['category'], 'tools' => array_slice($tools, 0, $perCat), 'count' => count($g['tools'])];
        }
        return $cols;
    }

    /** Öğenin bölüm adı: url '/oranlar' → 'oranlar' (tanımlı bölüm değilse ''). */
    public static function sectionOf(array $item): string
    {
        $sec = trim((string) $item['url'], '/');
        return isset(\App\Controllers\PageController::SECTIONS[$sec]) ? $sec : '';
    }

    /**
     * 'section' öğesinin otomatik alt bağlantıları: bölümdeki aktif ve menüde gösterilen (show_in_menu) sayfalar (sıra, başlık).
     * Menüde başlığın ":" öncesi kısa kısmı gösterilir ("2027 Asgari Ücret: Brüt…" → "2027 Asgari Ücret").
     * $limit 0 = sınırsız (varsayılan; eski 12 sınırı oranlarda 17 sayfanın 5'ini menüden düşürüyordu).
     * @return array<int, array{label: string, url: string}>
     */
    public static function sectionLinks(string $sec, int $limit = 0): array
    {
        if ($sec === '') {
            return [];
        }
        $rows = array_values(array_filter(self::sectionPages($sec), static fn ($r) => (int) ($r['show_in_menu'] ?? 1) === 1));
        $out = [];
        foreach ($limit > 0 ? array_slice($rows, 0, $limit) : $rows as $r) {
            $out[] = ['label' => self::shortLabel((string) $r['title']), 'url' => '/' . $sec . '/' . $r['slug']];
        }
        return $out;
    }

    /**
     * Bölümün kategorili sütunları (Oranlar mega menüsü ve /oranlar gruplu liste; sözleşme docs/planlar/oranlar-mega-menu.md):
     * [['slug' => 'ucret-sgk', 'name' => 'Ücret ve SGK', 'pages' => [['slug', 'title', 'label', 'url'], …]], …]
     * Sıra: kategori sort_order (eşitse ad, id), sayfa sort_order + başlık. Yalnız aktif sayfalar; sayfası olmayan kategori atlanır.
     * Kategorisiz (veya bölüme ait olmayan kategoriye bağlı) aktif sayfalar en sonda 'diger' / "Diğer" sütununda (boşsa yok).
     * Bölümde hiç kategori yoksa [] (arayüz düz listeye düşer; ör. rehber).
     * $includeHidden false (menü): show_in_menu = 0 sayfalar (ör. parametre-merkezi) sütunlara girmez;
     * true (/oranlar dizini): show_in_menu = 0 sayfa bir kategorideyse o sütunda yer alır; kategorisizse "Diğer"e GİRMEZ —
     * bunlar ayrı giriş olarak sectionHidden() ile alınır (tek sayfalık zayıf "Diğer" grubu oluşmasın).
     * Önbellek: self::CACHE_COLS . <bölüm> (forgetSections ile silinir).
     * @return array<int, array{slug: string, name: string, pages: array<int, array{slug: string, title: string, label: string, url: string}>}>
     */
    public static function sectionColumns(string $sec, bool $includeHidden = false): array
    {
        if (!isset(\App\Controllers\PageController::SECTIONS[$sec])) {
            return [];
        }
        $cats = self::sectionCategories($sec);
        if (!$cats) {
            return [];
        }
        $byId = [];
        foreach ($cats as $c) {
            $byId[(int) $c['id']] = ['slug' => (string) $c['slug'], 'name' => (string) $c['name'], 'pages' => []];
        }
        $other = [];
        foreach (self::sectionPages($sec) as $r) {
            $hidden = (int) ($r['show_in_menu'] ?? 1) !== 1;
            if ($hidden && (!$includeHidden || !isset($byId[(int) ($r['category_id'] ?? 0)]))) {
                continue;
            }
            $p = ['slug' => (string) $r['slug'], 'title' => (string) $r['title'], 'label' => self::shortLabel((string) $r['title']),
                'url' => '/' . $sec . '/' . $r['slug']];
            $cid = (int) ($r['category_id'] ?? 0);
            if (isset($byId[$cid])) {
                $byId[$cid]['pages'][] = $p;
            } else {
                $other[] = $p;
            }
        }
        $out = array_values(array_filter($byId, static fn ($c) => $c['pages'] !== []));
        if ($other) {
            $out[] = ['slug' => self::OTHER_SLUG, 'name' => 'Diğer', 'pages' => $other];
        }
        return $out;
    }

    /**
     * Bölümün menüde gizli (show_in_menu = 0), kategorisiz aktif sayfaları — /oranlar dizininde ayrı giriş kartı için
     * (ör. parametre-merkezi). Kategorisi olan gizli sayfa burada yok (sectionColumns($sec, true) kendi sütununda verir).
     * @return array<int, array{slug: string, title: string, label: string, url: string}>
     */
    public static function sectionHidden(string $sec): array
    {
        if (!isset(\App\Controllers\PageController::SECTIONS[$sec])) {
            return [];
        }
        $catIds = array_map('intval', array_column(self::sectionCategories($sec), 'id'));
        $out = [];
        foreach (self::sectionPages($sec) as $r) {
            if ((int) ($r['show_in_menu'] ?? 1) !== 1 && !in_array((int) ($r['category_id'] ?? 0), $catIds, true)) {
                $out[] = ['slug' => (string) $r['slug'], 'title' => (string) $r['title'], 'label' => self::shortLabel((string) $r['title']),
                    'url' => '/' . $sec . '/' . $r['slug']];
            }
        }
        return $out;
    }

    /** Bölümün kategorileri (sort_order, name, id); tablo yoksa (0067 öncesi) []. */
    private static function sectionCategories(string $sec): array
    {
        return Cache::remember(self::CACHE_COLS . $sec, 3600, static function () use ($sec): array {
            try {
                return Database::instance()->fetchAll('SELECT id, slug, name FROM page_categories WHERE section = ? ORDER BY sort_order, name, id', [$sec]);
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /** Bölümün aktif sayfaları (sort_order, title) — sectionLinks ve sectionColumns'un ortak önbellekli sorgusu. */
    private static function sectionPages(string $sec): array
    {
        return Cache::remember(self::CACHE_PAGES . $sec, 3600, static function () use ($sec): array {
            try {
                return Database::instance()->fetchAll('SELECT slug, title, category_id, show_in_menu FROM pages WHERE section = ? AND is_active = 1 ORDER BY sort_order, title', [$sec]);
            } catch (\Throwable) {
                // Migration 0067 öncesi şema (category_id/show_in_menu yok): eski davranış
                try {
                    return array_map(static fn ($r) => $r + ['category_id' => null, 'show_in_menu' => 1],
                        Database::instance()->fetchAll('SELECT slug, title FROM pages WHERE section = ? AND is_active = 1 ORDER BY sort_order, title', [$sec]));
                } catch (\Throwable) {
                    return [];
                }
            }
        });
    }

    /** Menü etiketi: başlığın ":" öncesi kısmı. */
    private static function shortLabel(string $title): string
    {
        $label = trim((string) preg_replace('/\s*:.*$/su', '', $title));
        return $label !== '' ? $label : $title;
    }

    /** Bölüm sayfaları ve kategori sütunları önbelleğini temizler (sayfa / sayfa kategorisi / menü kaydı ve silmesinde). */
    public static function forgetSections(): void
    {
        foreach (array_keys(\App\Controllers\PageController::SECTIONS) as $sec) {
            Cache::forget(self::CACHE_PAGES . $sec);
            Cache::forget(self::CACHE_COLS . $sec);
            Cache::forget('menu_section_' . $sec); // 0067 öncesi anahtar (slug, title satırları)
        }
    }

    /** Geçerli yol bu öğenin (veya alt yollarının) altında mı? aria-current vurgusu için. */
    public static function isActive(string $url, string $current): bool
    {
        if ($url === '' || preg_match('#^(https?:|mailto:|tel:|\#)#i', $url)) {
            return false;
        }
        $url = '/' . trim((string) strtok($url, '#?'), '/');
        if ($url === '/') {
            return $current === '/';
        }
        return $current === $url || str_starts_with($current, $url . '/');
    }

    public static function href(array $item): string
    {
        $u = (string) $item['url'];
        if ($u === '') {
            return '#';
        }
        return preg_match('#^(https?:|mailto:|tel:)#i', $u) ? $u : path($u);
    }
}
