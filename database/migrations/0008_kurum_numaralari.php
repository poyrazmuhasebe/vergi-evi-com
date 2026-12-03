<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\KurumRehberi;
use App\Core\Migrator;

// Resmî kurum numaraları rehberi: tablolar, ilk veri (database/content/kurum-numaralari) ve üst menü bağlantısı.
return [
    'description' => 'Resmî kurum numaraları rehberi (kurumlar, kurum_numaralari) ve menü bağlantısı',
    'up' => static function (Database $db): void {
        $o = Migrator::tableOptions($db);
        $auto = $db->driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $uint = $db->driver() === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS kurumlar (id {$auto}, ad VARCHAR(200) NOT NULL, tur VARCHAR(20) NOT NULL DEFAULT 'diger',
            il VARCHAR(60) NOT NULL DEFAULT '', ilce VARCHAR(60) NOT NULL DEFAULT '', kod VARCHAR(20) NOT NULL DEFAULT '', adres VARCHAR(300) NOT NULL DEFAULT '',
            eposta VARCHAR(190) NOT NULL DEFAULT '', web VARCHAR(250) NOT NULL DEFAULT '', aciklama VARCHAR(300) NOT NULL DEFAULT '',
            kaynak_turu VARCHAR(10) NOT NULL DEFAULT 'derleme', kaynak VARCHAR(300) NOT NULL DEFAULT '', is_active TINYINT NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0, updated_at DATETIME NULL)" . $o);
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS kurum_numaralari (id {$auto}, kurum_id {$uint} NOT NULL, birim VARCHAR(160) NOT NULL DEFAULT '',
            telefon VARCHAR(120) NOT NULL DEFAULT '', dahili VARCHAR(80) NOT NULL DEFAULT '', aciklama VARCHAR(300) NOT NULL DEFAULT '',
            kaynak_turu VARCHAR(10) NOT NULL DEFAULT 'derleme', gizli TINYINT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0, updated_at DATETIME NULL)" . $o);
        // İndeksler (schema.sql ile aynı); varsa hata yok sayılır (MySQL CREATE INDEX IF NOT EXISTS desteklemez)
        foreach (['CREATE INDEX idx_kurumlar_tur ON kurumlar (tur, sort_order)', 'CREATE INDEX idx_kurum_numaralari_kurum ON kurum_numaralari (kurum_id, sort_order)'] as $ix) {
            try {
                $db->pdo()->exec($ix);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
        KurumRehberi::importIfEmpty($db);
        if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'header' AND url = ?", ['/kurum-numaralari'])) {
            $db->insert('menu_items', ['location' => 'header', 'parent_id' => 0, 'label' => 'Kurum Numaraları', 'url' => '/kurum-numaralari',
                'item_type' => 'link', 'sort_order' => 26, 'is_active' => 1, 'new_tab' => 0]);
        }
        Cache::clear();
    },
];
