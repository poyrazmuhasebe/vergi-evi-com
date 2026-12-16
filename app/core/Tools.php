<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Araç (eklenti) kayıt defteri.
 *
 * Her araç app/tools/<modul>/ klasöründe yaşar ve bir tool.php manifesti döndürür:
 *   return [
 *     'module'  => 'kdv',
 *     'routes'  => function (Router $r, array $tool) { ... },   // isteğe bağlı ek rotalar
 *     'render'  => [Controller::class, 'show'],                   // araç sayfasını çizen metot
 *   ];
 * Araçların adı, slug'ı, kategorisi, aktifliği, sırası ve içerikleri "tools" tablosundadır.
 * Yeni araç = klasör ekle + yönetim panelinden kaydı aç.
 */
final class Tools
{
    private static ?array $manifests = null;
    private static ?array $rows = null;
    private static ?array $categories = null;

    /** @return array<string, array> modül adı => manifest */
    public static function manifests(): array
    {
        if (self::$manifests !== null) {
            return self::$manifests;
        }
        self::$manifests = [];
        foreach (glob(APP_PATH . '/tools/*/tool.php') ?: [] as $file) {
            $m = require $file;
            if (is_array($m) && !empty($m['module'])) {
                self::$manifests[(string) $m['module']] = $m;
            }
        }
        return self::$manifests;
    }

    public static function manifest(string $module): ?array
    {
        return self::manifests()[$module] ?? null;
    }

    /** Tüm araç kayıtları (aktif/pasif), sıralı. */
    public static function all(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        self::$rows = Cache::remember('tools', 3600, static function (): array {
            try {
                return Database::instance()->fetchAll(
                    'SELECT t.*, c.slug AS category_slug, c.name AS category_name
                     FROM tools t LEFT JOIN tool_categories c ON c.id = t.category_id
                     ORDER BY c.sort_order, t.sort_order, t.name'
                );
            } catch (\Throwable $e) {
                Logger::error('Araçlar okunamadı: ' . $e->getMessage());
                return [];
            }
        });
        return self::$rows;
    }

    public static function active(): array
    {
        return array_values(array_filter(self::all(), static fn ($t) => (int) $t['is_active'] === 1));
    }

    /**
     * Sitede "N hesaplama aracı" diye sayılan araç: aktif, yayında (beta sayfası noindex'tir, planned henüz açılmadı) ve hesap aracı
     * (e-Arşiv fatura yardımcısı ayrı bir hizmet olarak anılır). Hakkımızda ({{arac_sayisi}}), llms.txt ve alt bilgideki sayı bu
     * tek tanımdan gelir; bir beta araç açılınca ya da kapanınca sayfalar birbirini tutmazlık etmez.
     */
    public static function hesapAraciMi(array $t): bool
    {
        return (int) ($t['is_active'] ?? 0) === 1 && !in_array((string) ($t['status'] ?? ''), ['beta', 'planned'], true)
            && (string) ($t['module'] ?? '') !== 'earsiv';
    }

    /** @return list<array> yayındaki hesaplama araçları (hesapAraciMi), menü sırasıyla */
    public static function yayindakiHesapAraclari(): array
    {
        return array_values(array_filter(self::active(), [self::class, 'hesapAraciMi']));
    }

    public static function bySlug(string $slug): ?array
    {
        foreach (self::all() as $t) {
            if ($t['slug'] === $slug) {
                return $t;
            }
        }
        return null;
    }

    public static function byModule(string $module): ?array
    {
        foreach (self::all() as $t) {
            if ($t['module'] === $module) {
                return $t;
            }
        }
        return null;
    }

    public static function categories(bool $onlyActive = true): array
    {
        if (self::$categories === null) {
            self::$categories = Cache::remember('tool_categories', 3600, static function (): array {
                try {
                    return Database::instance()->fetchAll('SELECT * FROM tool_categories ORDER BY sort_order, name');
                } catch (\Throwable) {
                    return [];
                }
            });
        }
        return $onlyActive
            ? array_values(array_filter(self::$categories, static fn ($c) => (int) $c['is_active'] === 1))
            : self::$categories;
    }

    public static function categoryBySlug(string $slug): ?array
    {
        foreach (self::categories(false) as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    /** Kategori => araç listesi (menü için). Kod yalnızca aktif olanları döndürür. */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::categories() as $c) {
            $out[$c['id']] = ['category' => $c, 'tools' => []];
        }
        foreach (self::active() as $t) {
            if (isset($out[$t['category_id']])) {
                $out[$t['category_id']]['tools'][] = $t;
            }
        }
        return array_filter($out, static fn ($g) => $g['tools'] !== []);
    }

    /**
     * Aracın ilgili oran ve rehber sayfaları (database/content/ilgili-sayfalar.php): [['url' => '/oranlar/x', 'title' => …], …].
     * Yalnız etkin sayfalar; veritabanı okunamazsa liste boş döner (araç sayfası bu bölüm olmadan da çalışır).
     * @return array<int, array{url:string, title:string}>
     */
    public static function ilgiliSayfalar(array $tool): array
    {
        static $map = null;
        if ($map === null) {
            $file = ROOT_PATH . '/database/content/ilgili-sayfalar.php';
            $map = is_file($file) ? (array) require $file : [];
        }
        $out = [];
        foreach ((array) ($map[$tool['slug'] ?? ''] ?? []) as $yol) {
            [$bolum, $slug] = explode('/', (string) $yol, 2) + [1 => ''];
            try {
                $title = Database::instance()->value('SELECT title FROM pages WHERE slug = ? AND section = ? AND is_active = 1', [$slug, $bolum]);
            } catch (\Throwable) {
                return [];
            }
            if (is_string($title) && $title !== '') {
                $out[] = ['url' => '/' . $bolum . '/' . $slug, 'title' => $title];
            }
        }
        return $out;
    }

    public static function related(array $tool, int $limit = 4): array
    {
        $all = array_values(array_filter(self::active(), static fn ($t) => $t['id'] !== $tool['id'] && ($t['status'] ?? '') !== 'planned'));
        // Önce konu yakınlığı listesi (database/content/ilgili-araclar.php, sıralı); eksik kalırsa aynı kategori, sonra öne çıkanlar.
        static $map = null;
        if ($map === null) {
            $file = ROOT_PATH . '/database/content/ilgili-araclar.php';
            $map = is_file($file) ? (array) require $file : [];
        }
        $bySlug = array_column($all, null, 'slug');
        $picked = [];
        foreach ((array) ($map[$tool['slug'] ?? ''] ?? []) as $slug) {
            if (isset($bySlug[$slug]) && count($picked) < $limit) {
                $picked[] = $bySlug[$slug];
            }
        }
        if (count($picked) >= $limit) {
            return $picked;
        }
        $pickedIds = array_column($picked, 'id');
        $all = array_values(array_filter($all, static fn ($t) => !in_array($t['id'], $pickedIds, true)));
        $limit -= count($picked);
        $same = array_values(array_filter($all, static fn ($t) => $t['category_id'] === $tool['category_id']));
        if (count($same) >= $limit) {
            return array_merge($picked, array_slice($same, 0, $limit));
        }
        // Aynı kategoride yeterli araç yoksa öne çıkanlar, sonra diğerleriyle tamamlanır (iç bağlantı en az 3)
        $ids = array_column($same, 'id');
        $rest = array_values(array_filter($all, static fn ($t) => !in_array($t['id'], $ids, true)));
        usort($rest, static fn ($a, $b) => (int) $b['is_featured'] <=> (int) $a['is_featured']);
        return array_merge($picked, array_slice(array_merge($same, $rest), 0, $limit));
    }

    public static function flush(): void
    {
        self::$rows = null;
        self::$categories = null;
        Cache::forget('tools');
        Cache::forget('tool_categories');
        Cache::forget('menu');
        Search::flush();
    }
}
