<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Bölüm sayfası kategorileri (Oranlar mega menüsü; docs/planlar/oranlar-mega-menu.md):
 *  - page_categories (section, slug, name, sort_order; UNIQUE(section, slug)) — Yönetim → Sayfa kategorileri.
 *  - pages.category_id (NULL = kategorisiz → menüde "Diğer"), pages.show_in_menu (0 = bölüm menüsünde gösterilmez).
 *  - Varsayılan 4 oran kategorisi ve atamalar database/content/oran-kategorileri.php'den: kategori (section, slug) yoksa
 *    eklenir, var olanın adı/sırası değişmez; sayfa yalnız category_id'si NULL ise atanır (panelden atanmışa dokunulmaz).
 *  - show_in_menu = 0 (parametre-merkezi) yalnız sütun bu çalıştırmada eklendiyse yazılır (panel tercihi ezilmez).
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Bölüm sayfası kategorileri (page_categories, pages.category_id/show_in_menu) ve 4 oran kategorisi',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS page_categories (id {$auto}, section VARCHAR(20) NOT NULL,
            slug VARCHAR(120) NOT NULL, name VARCHAR(160) NOT NULL, sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NULL, updated_at DATETIME NULL)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE UNIQUE INDEX uq_page_categories_section_slug ON page_categories (section, slug)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
        $has = static function (string $col) use ($db): bool {
            try {
                $db->value("SELECT {$col} FROM pages LIMIT 1");
                return true;
            } catch (\Throwable) {
                return false;
            }
        };
        if (!$has('category_id')) {
            $db->pdo()->exec('ALTER TABLE pages ADD COLUMN category_id ' . ($sqlite ? 'INTEGER' : 'INT UNSIGNED') . ' NULL');
            try {
                $db->pdo()->exec('CREATE INDEX idx_pages_category ON pages (category_id)');
            } catch (\Throwable) {
            }
        }
        $data = require dirname(__DIR__) . '/content/oran-kategorileri.php';
        if (!$has('show_in_menu')) {
            $db->pdo()->exec('ALTER TABLE pages ADD COLUMN show_in_menu ' . ($sqlite ? 'INTEGER' : 'TINYINT') . ' NOT NULL DEFAULT 1');
            foreach ($data['menu_gizli'] as $sec => $slugs) {
                foreach ($slugs as $slug) {
                    $db->query('UPDATE pages SET show_in_menu = 0 WHERE section = ? AND slug = ?', [$sec, $slug]);
                }
            }
        }
        $now = Database::now();
        foreach ($data['kategoriler'] as $sec => $list) {
            // Bölümde panelden yönetilen kategori zaten varsa (yeniden koşma) dokunma: silinmiş kategori geri gelmesin
            if ((int) $db->value('SELECT COUNT(*) FROM page_categories WHERE section = ?', [$sec]) > 0) {
                continue;
            }
            foreach ($list as [$slug, $name, $sort, $pages]) {
                $cid = (int) $db->value('SELECT id FROM page_categories WHERE section = ? AND slug = ?', [$sec, $slug]);
                if ($cid === 0) {
                    $cid = $db->insert('page_categories', ['section' => $sec, 'slug' => $slug, 'name' => $name, 'sort_order' => $sort,
                        'created_at' => $now, 'updated_at' => $now]);
                }
                foreach ($pages as $p) {
                    $db->query('UPDATE pages SET category_id = ? WHERE section = ? AND slug = ? AND category_id IS NULL', [$cid, $sec, $p]);
                }
            }
        }
        Cache::clear();
    },
];
