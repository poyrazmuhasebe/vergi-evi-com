<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;
use App\Core\Takvim;

/*
 * 2027 Beyanname ve Ödeme Takvimi (/beyanname-takvimi):
 *  - takvim tablosu + ilk veri (database/content/beyanname-takvimi-2027.php; tablo boşsa)
 *  - seo_meta 'takvim' kaydı (yoksa ya da başlık ve açıklaması boşsa)
 *  - üst menüye "Beyanname Takvimi" bağlantısı (yoksa; Oranlar'ın yanına)
 */
return [
    'description' => 'Beyanname ve ödeme takvimi (takvim tablosu, 2027 verisi), SEO kaydı ve menü bağlantısı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $auto = $db->driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS takvim (id {$auto}, tarih DATE NOT NULL, baslik VARCHAR(200) NOT NULL,
            aciklama VARCHAR(1000) NOT NULL DEFAULT '', tur VARCHAR(20) NOT NULL DEFAULT 'diger', arac_slug VARCHAR(120) NOT NULL DEFAULT '',
            kaynak VARCHAR(300) NOT NULL DEFAULT '', is_active TINYINT NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL, updated_at DATETIME NULL)" . Migrator::tableOptions($db));
        try {
            $db->pdo()->exec('CREATE INDEX idx_takvim_tarih ON takvim (tarih, sort_order)');
        } catch (\Throwable) {
            // indeks zaten var
        }
        Takvim::importIfEmpty($db);

        $seo = require dirname(__DIR__) . '/content/seo.php';
        if (isset($seo['takvim'])) {
            [$title, $desc] = $seo['takvim'];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', ['takvim']);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => 'takvim', 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'header' AND url = ?", ['/beyanname-takvimi'])) {
            $db->insert('menu_items', ['location' => 'header', 'parent_id' => 0, 'label' => 'Beyanname Takvimi', 'url' => '/beyanname-takvimi',
                'item_type' => 'link', 'sort_order' => 23, 'is_active' => 1, 'new_tab' => 0]);
        }
        Cache::clear();
    },
];
