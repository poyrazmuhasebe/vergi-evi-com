<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/*
 * Kira artış oranı (Faz 4):
 *  - kira_artis_tablosu parametresi (Site Ayarları → Yıllık Parametreler; JSON, aylık TÜFE 12 aylık ortalama değişimi) — yoksa eklenir
 *  - /oranlar/kira-artis-orani sayfası (database/content/oranlar.php) — yoksa eklenir
 *  - seo_meta: page:kira-artis-orani ve tool:kira-artis-orani-hesaplama (database/content/seo.php) — kaydı yoksa ya da boşsa
 * Araç kaydı (kira-artis-orani-hesaplama) Yönetim → Kod ile eşitle ekranından eklenir (app/tools/kiraartis/meta.php).
 * Var olan (panelden düzenlenmiş olabilecek) kayıtlara dokunulmaz.
 */
return [
    'description' => 'Kira artış oranı: aylık oran parametresi, oran sayfası ve SEO kayıtları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $root = dirname(__DIR__, 2);

        $meta = require $root . '/app/tools/kiraartis/meta.php';
        foreach ($meta['settings'] ?? [] as [$key, $value, $label, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $db->insert('settings', ['skey' => $key, 'svalue' => (string) $value, 'sgroup' => 'parametreler', 'label' => $label,
                    'stype' => 'text', 'sort_order' => (int) $order, 'updated_at' => $now]);
            }
        }

        $pages = require dirname(__DIR__) . '/content/oranlar.php';
        if (isset($pages['kira-artis-orani']) && !$db->value('SELECT 1 FROM pages WHERE slug = ?', ['kira-artis-orani'])) {
            [$title, $html, $order] = $pages['kira-artis-orani'];
            $db->insert('pages', ['slug' => 'kira-artis-orani', 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now]);
        }

        $seo = require dirname(__DIR__) . '/content/seo.php';
        foreach (['page:kira-artis-orani', 'tool:kira-artis-orani-hesaplama'] as $key) {
            if (!isset($seo[$key])) {
                continue;
            }
            [$title, $desc] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }
        Settings::flush();
        Cache::clear();
    },
];
