<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/*
 * Ortak Yİ-ÜFE (2003=100) aylık endeks tablosu (Faz 5):
 *  - yiufe_tablosu parametresi (Site Ayarları → Yıllık Parametreler; JSON "YYYY-AA": endeks; app/tools/degerartis/meta.php) — yoksa eklenir
 *  - /oranlar/yi-ufe-endeksi sayfası (database/content/oranlar.php) — yoksa eklenir
 *  - seo_meta: page:yi-ufe-endeksi (database/content/seo.php) — kaydı yoksa ya da boşsa
 * Var olan (panelden düzenlenmiş olabilecek) kayıtlara dokunulmaz.
 */
return [
    'description' => 'Yİ-ÜFE aylık endeks tablosu: parametre, oran sayfası ve SEO kaydı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $root = dirname(__DIR__, 2);

        $meta = require $root . '/app/tools/degerartis/meta.php';
        foreach ($meta['settings'] ?? [] as [$key, $value, $label, $order]) {
            if ($key === 'yiufe_tablosu' && !$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $db->insert('settings', ['skey' => $key, 'svalue' => (string) $value, 'sgroup' => 'parametreler', 'label' => $label,
                    'stype' => 'text', 'sort_order' => (int) $order, 'updated_at' => $now]);
            }
        }

        $pages = require dirname(__DIR__) . '/content/oranlar.php';
        if (isset($pages['yi-ufe-endeksi']) && !$db->value('SELECT 1 FROM pages WHERE slug = ?', ['yi-ufe-endeksi'])) {
            [$title, $html, $order] = $pages['yi-ufe-endeksi'];
            $db->insert('pages', ['slug' => 'yi-ufe-endeksi', 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now]);
        }

        $seo = require dirname(__DIR__) . '/content/seo.php';
        $key = 'page:yi-ufe-endeksi';
        if (isset($seo[$key])) {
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
