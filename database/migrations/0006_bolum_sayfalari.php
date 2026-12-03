<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /oranlar ve /rehber sayfaları (Faz 2.2–2.3): database/content/oranlar.php ve rehberler.php içeriğinden
 * YALNIZCA eksik sayfalar eklenir; var olan (panelden düzenlenmiş olabilecek) sayfalara dokunulmaz.
 */
return [
    'description' => 'Oran ve rehber sayfaları (/oranlar, /rehber)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        foreach (['oranlar' => 'oranlar.php', 'rehber' => 'rehberler.php'] as $sec => $file) {
            $path = dirname(__DIR__) . '/content/' . $file;
            foreach (is_file($path) ? require $path : [] as $slug => [$title, $html, $order]) {
                if (!$db->value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
                    $db->insert('pages', ['slug' => $slug, 'section' => $sec, 'title' => $title, 'content' => $html, 'sort_order' => $order,
                        'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now]);
                }
            }
        }
        // Üst menüye bölüm bağlantıları (yoksa)
        foreach ([["Oranlar", "/oranlar", 22], ["Rehberler", "/rehber", 24]] as [$label, $url, $order]) {
            if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'header' AND url = ?", [$url])) {
                $db->insert("menu_items", ["location" => "header", "parent_id" => 0, "label" => $label, "url" => $url, "item_type" => "link", "sort_order" => $order, "is_active" => 1, "new_tab" => 0]);
            }
        }
        Cache::clear();
    },
];
