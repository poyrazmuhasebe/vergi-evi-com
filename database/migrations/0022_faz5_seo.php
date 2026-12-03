<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Faz 5 araçlarının SEO başlık/açıklamaları (database/content/seo.php). Yalnız kaydı olmayan ya da boş olan rotalara yazılır.
 * Araç kayıtları Yönetim → Kod ile eşitle ekranından eklenir (her aracın meta.php'si).
 */
return [
    'description' => 'Faz 5 araçları: SEO kayıtları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $slugs = ['yillik-izin-hesaplama', 'issizlik-maasi-hesaplama', 'gecici-vergi-hesaplama', 'kar-dagitimi-hesaplama',
            'binek-oto-gider-kisitlamasi-hesaplama', 'yeniden-degerleme-hesaplama', 'pismanlik-zammi-hesaplama', 'yasal-faiz-hesaplama'];
        foreach ($slugs as $slug) {
            $key = 'tool:' . $slug;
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
        Cache::clear();
    },
];
