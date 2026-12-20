<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Site Adı Portal (portal.alanadi.com) bağlantısı. İdempotent.
 *  - Alt bilgi menüsünün Hakkımızda'nın bulunduğu "Kurumsal" sütununa, İletişim'den önce "Site Adı Portal" bağlantısı (adrese göre
 *    aranır; panelden silinmiş ya da değiştirilmişse yeniden eklenmez çünkü aynı adresli öğe varsa dokunulmaz).
 *  - /hakkimizda: "Site Adı Portal" bölümü (portalın büro ürünü olduğu, sitedeki araçların üyeliksiz kalmaya devam ettiği).
 *    YALNIZ mevcut metin bir önceki varsayılanla birebir aynıysa güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 */
return [
    'description' => 'Alt bilgide ve Hakkımızda sayfasında Site Adı Portal bağlantısı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $url = 'https://portal.alanadi.com/';
        $kolon = (int) $db->value("SELECT parent_id FROM menu_items WHERE location = 'footer' AND url = '/hakkimizda' ORDER BY id LIMIT 1");
        if ($kolon > 0 && !$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND url = ?", [$url])) {
            $db->insert('menu_items', ['location' => 'footer', 'parent_id' => $kolon, 'label' => 'Site Adı Portal (mali müşavirler için)', 'url' => $url,
                'item_type' => 'link', 'new_tab' => 0, 'sort_order' => 28, 'is_active' => 1]);
        }

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $kurumsal = require dirname(__DIR__) . '/content/kurumsal-sayfalar.php';
        $yeni = (string) ($kurumsal['hakkimizda'][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = 'hakkimizda' AND section = ''");
        if ($row && $yeni !== '' && $norm($row['content']) !== $norm($yeni)) {
            if (hash('sha256', $norm($row['content'])) === 'b41049739ffec78b9a90d3dd2088c9f7832b516de122796ca5035e5e963e52e1') {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } elseif (!$db->value("SELECT 1 FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0133:%'")) {
                $not = '/hakkimizda içeriği panelden değiştirilmiş; "Site Adı Portal" bölümünü elle ekleyin (database/content/kurumsal-sayfalar.php)';
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => '0133: ' . $not, 'ip' => '', 'created_at' => $now]);
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, "0133 not: {$not}\n");
                }
            }
        }
        Cache::clear();
    },
];
