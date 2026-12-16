<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /haberler (resmî kurum haberleri ve duyuruları) menüye ve SEO kaydına girer. Yalnız eksikse eklenir; panelden silinmiş ya da
 * değiştirilmiş öğe adresine göre aranır, yeniden çoğaltılmaz.
 *   - Üst menü: "Haberler" kök bağlantısı, Beyanname Takvimi ile Kaynaklar arasında.
 *   - Alt menü: "Kaynaklar" sütununa "Resmî Kurum Haberleri".
 *   - seo_meta 'haberler': kayıt yoksa ya da başlığı ve açıklaması boşsa database/content/seo.php'den. Başlıkta kurum adı yer
 *     tutucudur ({kurumlar}); sayfa adları koddaki kaynak listesinden doldurur. Önceki taslağın GİB'i kaynak gösteren metnine eşit
 *     kayıt da yenisine çevrilir (GİB çekilmiyor; panelden değiştirilmiş metne dokunulmaz).
 */
return [
    'description' => 'Resmî kurum haberleri sayfası: üst ve alt menü bağlantısı, SEO başlığı',
    'up' => static function (Database $db): void {
        if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'header' AND url = ?", ['/haberler'])) {
            $db->insert('menu_items', ['location' => 'header', 'parent_id' => 0, 'label' => 'Haberler', 'url' => '/haberler',
                'item_type' => 'link', 'sort_order' => 35, 'is_active' => 1, 'new_tab' => 0]);
        }

        $kolon = (int) $db->value("SELECT id FROM menu_items WHERE location = 'footer' AND parent_id = 0 AND label = 'Kaynaklar' ORDER BY id LIMIT 1");
        if ($kolon > 0 && !$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND url = ?", ['/haberler'])) {
            $db->insert('menu_items', ['location' => 'footer', 'parent_id' => $kolon, 'label' => 'Resmî Kurum Haberleri', 'url' => '/haberler',
                'item_type' => 'link', 'sort_order' => 25, 'is_active' => 1, 'new_tab' => 0]);
        }

        $seo = require dirname(__DIR__) . '/content/seo.php';
        if (isset($seo['haberler'])) {
            [$title, $desc] = $seo['haberler'];
            $now = date('Y-m-d H:i:s');
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', ['haberler']);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => 'haberler', 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif ((trim((string) $row['title']) === '' && trim((string) $row['description']) === '')
                || (string) $row['title'] === 'Resmî Kurum Haberleri: GİB, SGK ve Bakanlık Duyuruları') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }
        Cache::clear();
    },
];
